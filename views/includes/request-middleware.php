<?php
/**
 * NAFA iSTORE — Centralized Request Middleware & Router Dispatcher
 * Menyatukan pemeriksaan autentikasi, hak akses role, metode HTTP, dan token CSRF
 * untuk Front Controller (`index.php`) maupun seluruh HTTP Controller (`controllers/*.php`).
 */

/**
 * Menentukan apakah request mengharapkan respons JSON (AJAX / Fetch API).
 */
function is_json_request(bool $forceJson = false): bool {
    return $forceJson
        || (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower((string)$_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
        || str_contains((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')
        || (($_POST['format'] ?? $_GET['format'] ?? '') === 'json');
}

/**
 * Mengirim respons error HTTP terstandar (JSON atau teks biasa) lalu menghentikan eksekusi.
 */
function send_middleware_error(int $statusCode, string $message, bool $asJson = false): void {
    http_response_code($statusCode);
    if ($asJson) {
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
        }
        echo json_encode([
            'ok' => false,
            'success' => false,
            'msg' => $message,
            'message' => $message,
        ], JSON_UNESCAPED_UNICODE);
    } else {
        echo $message;
    }
    exit;
}

/**
 * Menormalkan kebijakan role autentikasi menjadi array role atau null jika publik.
 *
 * @param mixed $authPolicy false|null|'staff'|'auth'|'super_admin'|string[]
 * @return string[]|null
 */
function normalize_auth_roles($authPolicy): ?array {
    if ($authPolicy === false || $authPolicy === null || $authPolicy === '') {
        return null;
    }
    if ($authPolicy === true || $authPolicy === 'staff' || $authPolicy === 'auth') {
        return ['super_admin', 'admin'];
    }
    if ($authPolicy === 'super_admin') {
        return ['super_admin'];
    }
    if (is_array($authPolicy)) {
        return $authPolicy;
    }
    return [(string)$authPolicy];
}

/**
 * Menjalankan pipeline middleware request (Auth/Role -> Metode HTTP -> CSRF) sebelum handler.
 */
function run_route_middleware(array $policy = []): void {
    $asJson = is_json_request(!empty($policy['json']));
    $roles = normalize_auth_roles($policy['auth'] ?? null);

    if ($roles !== null) {
        require_once __DIR__ . '/auth-guard.php';
        if ($asJson) {
            if (empty($_SESSION['user_id'])) {
                send_middleware_error(401, 'Sesi autentikasi telah berakhir. Silakan login ulang.', true);
            }
            $currentRole = $_SESSION['user_role'] ?? 'guest';
            if (!empty($roles) && !in_array($currentRole, $roles, true)) {
                send_middleware_error(403, 'Akses ditolak: Anda tidak memiliki izin untuk aksi ini.', true);
            }
        }
        require_auth($roles);
    }

    $requirePostCsrf = !empty($policy['post']) || !empty($policy['csrf']);
    if ($requirePostCsrf) {
        require_post_and_csrf($asJson);
        return;
    }

    if (!empty($policy['methods']) && is_array($policy['methods'])) {
        $allowedMethods = array_map('strtoupper', $policy['methods']);
        $requestMethod = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        if (!in_array($requestMethod, $allowedMethods, true)) {
            send_middleware_error(405, 'Metode request tidak diizinkan untuk endpoint ini.', $asJson);
        }
    }
}

/**
 * Menjalankan Front Controller router menggunakan tabel rute deklaratif + middleware.
 */
function dispatch_front_controller(array $routes, string $pageParam = 'page', string $defaultKey = 'home'): void {
    $rawPage = strtolower(trim((string)($_GET[$pageParam] ?? $defaultKey)));
    $routeKey = trim($rawPage, "/ \t\n\r\0\x0B");
    if ($routeKey === '') {
        $routeKey = $defaultKey;
    }

    $route = $routes[$routeKey] ?? ($routes[$defaultKey] ?? null);
    if ($route === null) {
        send_middleware_error(404, 'Halaman tidak ditemukan.');
    }

    run_route_middleware($route);

    if (!empty($route['callable']) && is_callable($route['callable'])) {
        ($route['callable'])();
        return;
    }

    if (!empty($route['view'])) {
        require APP_ROOT . '/' . ltrim((string)$route['view'], '/');
        return;
    }

    if (!empty($route['redirect'])) {
        header('Location: ' . base_url(ltrim((string)$route['redirect'], '/')));
        exit;
    }
}

/**
 * Menjalankan action router controller secara terpusat dengan kebijakan middleware default.
 */
function dispatch_controller_routes(
    string $controllerClass,
    string $entryFilename,
    array $routes,
    string $defaultAction = 'index',
    array $defaultPolicy = [],
    bool $force = false
): void {
    $scriptFile = basename((string)($_SERVER['SCRIPT_FILENAME'] ?? ''));
    $isFrontDispatch = defined('APP_FRONT_DISPATCH_CONTROLLER') && APP_FRONT_DISPATCH_CONTROLLER === true;
    if (!$force && !$isFrontDispatch && $scriptFile !== basename($entryFilename)) {
        return;
    }

    $action = trim((string)($_GET['action'] ?? $_POST['action'] ?? ''));
    $routeKey = ($action !== '' && isset($routes[$action])) ? $action : $defaultAction;
    $route = array_merge($defaultPolicy, $routes[$routeKey] ?? []);

    run_route_middleware($route);

    if (!empty($route['callable']) && is_callable($route['callable'])) {
        ($route['callable'])();
        return;
    }

    $handler = (string)($route['handler'] ?? $defaultAction);
    $args = [];
    if (!empty($route['args']) && is_callable($route['args'])) {
        $args = (array)($route['args'])();
    }

    $controller = new $controllerClass();
    $controller->{$handler}(...$args);
}
