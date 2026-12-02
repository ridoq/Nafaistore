<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
require_once APP_ROOT . '/views/includes/helpers.php';

header('Location: ' . base_url('views/auth/login.php'));
exit;
