<?php
require_once __DIR__ . '/includes/bootstrap.php';
header('Content-Type: application/json');
if (!csrf_ok()) { echo json_encode(['ok' => false, 'message' => 'Session expired, please refresh.']); exit; }
$email = post('email');
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { echo json_encode(['ok' => false, 'message' => 'Please enter a valid email.']); exit; }
db_exec('INSERT IGNORE INTO newsletter (email) VALUES (?)', [mb_substr($email, 0, 150)]);
echo json_encode(['ok' => true, 'message' => 'Subscribed — you will receive board updates.']);
