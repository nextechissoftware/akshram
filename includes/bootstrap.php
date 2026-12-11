<?php
if (session_status() === PHP_SESSION_NONE) {
    session_name('hef_' . substr(md5(__DIR__), 0, 8));
    session_start();
}
define('ROOT', dirname(__DIR__));
set_exception_handler(function ($ex) {
    error_log('[site] ' . get_class($ex) . ': ' . $ex->getMessage() . ' in ' . $ex->getFile() . ':' . $ex->getLine());
    if (!headers_sent()) http_response_code(500);
    $detail = !empty($_SESSION['admin_id']) ? htmlspecialchars(get_class($ex) . ': ' . $ex->getMessage() . ' — ' . basename($ex->getFile()) . ':' . $ex->getLine(), ENT_QUOTES, 'UTF-8') : 'Please try again in a moment.';
    echo '<div style="font-family:system-ui;max-width:760px;margin:60px auto;padding:24px;border:1px solid #e5e7eb;border-radius:14px;background:#fff;color:#111"><h2 style="margin:0 0 8px">Something went wrong</h2><p style="margin:0;word-break:break-word">' . $detail . '</p></div>';
});
require ROOT . '/config/config.php';
require ROOT . '/includes/db.php';
require ROOT . '/includes/functions.php';
require ROOT . '/includes/helpers.php';
require ROOT . '/includes/mailer.php';
$SCHOOL = json_decode((string)@file_get_contents(ROOT . '/config/site.json'), true) ?: [];
$THEME = ['primary' => '#0f766e', 'secondary' => '#15201d', 'accent' => '#f2b84b'];
if (!defined('SKIP_INSTALL_CHECK') && !is_installed()) {
    http_response_code(503);
    echo '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Setup required</title><body style="font-family:system-ui;background:#0b1437;color:#fff;display:grid;place-items:center;min-height:100vh;margin:0"><div style="text-align:center"><h1>' . e(school('name')) . '</h1><p>Database not set up yet.</p><a style="color:#0b1437;background:#f5b544;padding:12px 22px;border-radius:12px;text-decoration:none;font-weight:700" href="' . e(base_url('setup.php')) . '">Run setup.php →</a></div>';
    exit;
}
