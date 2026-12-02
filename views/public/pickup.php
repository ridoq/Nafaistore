<?php
/**
 * NAFA iSTORE — Pickup In Store Entry Point
 * PBL SMT3 SIB Polinema
 */
require_once dirname(__DIR__, 2) . '/config/app.php';
require_once APP_ROOT . '/views/includes/helpers.php';

$qs = !empty($_SERVER['QUERY_STRING']) ? preg_replace('/^page=[^&]*&?/', '', $_SERVER['QUERY_STRING']) : '';
$target = base_url('index.php?page=checkout' . ($qs !== '' ? '&' . ltrim($qs, '&') : ''));
header('Location: ' . $target);
exit;
