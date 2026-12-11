<?php
if (session_status() === PHP_SESSION_NONE) {
    session_name('hef_' . substr(md5(__DIR__), 0, 8));
    session_start();
}
define('ROOT', dirname(__DIR__));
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
