<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
require_once APP_ROOT . '/views/includes/helpers.php';

// Registrasi publik dinonaktifkan (Role hanya Super Admin & Admin)
header('Location: ' . base_url('views/auth/login.php?error=' . urlencode('Pendaftaran akun publik tidak tersedia. Akun staf dikelola oleh Super Admin.')));
exit;
