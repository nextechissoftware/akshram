<?php
require_once __DIR__ . '/includes/bootstrap.php';
http_response_code(404);
$PAGE = ['key' => '404', 'title' => 'Page not found'];
include ROOT . '/includes/header.php';
page_hero('This page is not *affiliated* with us.', 'The page you are looking for does not exist or has moved.', '404');
echo '<section class="sec text-center"><a class="btn-x btn-dark" href="' . e(base_url('index.php')) . '"><span>Go to homepage</span><i class="bi bi-house"></i></a></section>';
include ROOT . '/includes/footer.php';
