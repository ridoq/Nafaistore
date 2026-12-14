<?php
/**
 * NAFA iSTORE — Lightweight .env Loader
 * Memuat variabel lingkungan dari file .env di root project tanpa library eksternal.
 */

if (!function_exists('load_env')) {
    function load_env(string $path): void {
        if (!is_file($path) || !is_readable($path)) {
            return;
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return;
        }

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }

            if (str_starts_with($trimmed, 'export ')) {
                $trimmed = trim(substr($trimmed, 7));
            }

            $eqPos = strpos($trimmed, '=');
            if ($eqPos === false) {
                continue;
            }

            $key = trim(substr($trimmed, 0, $eqPos));
            if ($key === '') {
                continue;
            }

            $rawValue = trim(substr($trimmed, $eqPos + 1));
            $value = $rawValue;

            if ($rawValue !== '') {
                $firstChar = $rawValue[0];
                $lastChar = $rawValue[strlen($rawValue) - 1];
                if (($firstChar === '"' && $lastChar === '"') || ($firstChar === "'" && $lastChar === "'")) {
                    $value = substr($rawValue, 1, -1);
                    if ($firstChar === '"') {
                        $value = str_replace(['\\n', '\\r', '\\"', '\\\\'], ["\n", "\r", '"', '\\'], $value);
                    }
                } else {
                    $hashPos = strpos($rawValue, ' #');
                    if ($hashPos !== false) {
                        $value = trim(substr($rawValue, 0, $hashPos));
                    }
                }
            }

            // Jangan timpa env sistem yang sudah diset lebih dulu
            if (getenv($key) === false && !array_key_exists($key, $_ENV) && !array_key_exists($key, $_SERVER)) {
                putenv("{$key}={$value}");
                $_ENV[$key] = $value;
                $_SERVER[$key] = $value;
            }
        }
    }
}

if (!function_exists('env')) {
    /**
     * Ambil nilai environment variable dengan fallback default.
     */
    function env(string $key, $default = null) {
        if (array_key_exists($key, $_ENV)) {
            $value = $_ENV[$key];
        } elseif (array_key_exists($key, $_SERVER)) {
            $value = $_SERVER[$key];
        } else {
            $envVal = getenv($key);
            if ($envVal === false) {
                return $default;
            }
            $value = $envVal;
        }

        if (!is_string($value)) {
            return $value;
        }

        switch (strtolower($value)) {
            case 'true':
            case '(true)':
                return true;
            case 'false':
            case '(false)':
                return false;
            case 'null':
            case '(null)':
                return null;
            case 'empty':
            case '(empty)':
                return '';
        }

        return $value;
    }
}

if (!defined('APP_ENV_LOADED')) {
    define('APP_ENV_LOADED', true);
    load_env(dirname(__DIR__) . '/.env');
}
