<?php
/**
 * ============================================================
 *  DATABASE CONFIGURATION
 * ============================================================
 *  XAMPP defaults: host=localhost, user=root, password=(empty)
 *  On live hosting (Hostinger/cPanel): copy config.local.example.php
 *  to config.local.php and put the live DB details there (that file
 *  is not in git, so a deploy never overwrites it).
 *  setup.php will create the database (if allowed) + all tables.
 * ============================================================
 */
if (is_file(__DIR__ . '/config.local.php')) require __DIR__ . '/config.local.php';
$__h = strtolower(preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? 'localhost')));
if (!defined('DB_NAME') && !in_array($__h, ['localhost', '127.0.0.1', '[::1]'], true) && !preg_match('/\.(localhost|test|trycloudflare\.com)$/', $__h) && is_file(__DIR__ . '/config.live.php')) require __DIR__ . '/config.live.php';
defined('DB_HOST') || define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
defined('DB_PORT') || define('DB_PORT', getenv('DB_PORT') ?: '3306');
defined('DB_USER') || define('DB_USER', getenv('DB_USER') ?: 'root');
defined('DB_PASS') || define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
defined('DB_NAME') || define('DB_NAME', 'hef_forum_pro');

date_default_timezone_set('Asia/Kolkata');
error_reporting(E_ALL);
ini_set('display_errors', '0');
