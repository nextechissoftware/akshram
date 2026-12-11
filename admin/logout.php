<?php
require_once __DIR__ . '/_init.php';
if (admin()) log_action('Logged out');
$_SESSION = [];
session_destroy();
redirect(base_url('admin/login.php'));
