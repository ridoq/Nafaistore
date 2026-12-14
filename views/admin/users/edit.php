<?php
/**
 * Pengeditan informasi profil staf dilakukan mandiri oleh masing-masing akun
 * melalui halaman Profil & Ganti Password.
 */
require_once dirname(__DIR__, 3) . '/config/app.php';
require_once APP_ROOT . '/views/includes/helpers.php';
require_once APP_ROOT . '/views/includes/auth-guard.php';

require_super_admin();

header('Location: ' . base_url('views/admin/users/index.php?tab=admin'));
exit;
