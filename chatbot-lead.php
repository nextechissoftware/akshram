<?php
/* Saves a call-back request collected by the chatbot into the enquiries inbox. */
require_once __DIR__ . '/includes/bootstrap.php';
header('Content-Type: application/json');
$out = function ($ok, $msg, $ref = null) { echo json_encode(['ok' => $ok, 'message' => $msg, 'ref' => $ref]); exit; };
if (!csrf_ok()) $out(false, 'Session expired — please refresh the page.');
$name = post('name'); $phone = post('phone'); $topic = post('topic');
if (strlen($name) < 2) $out(false, 'Please share your name.');
if (!preg_match('/^[0-9+\- ]{10,15}$/', $phone)) $out(false, 'Please share a valid mobile number.');
if (!throttle('chatlead', 30)) $out(false, 'We already have your request — our team will call you soon.');
$n = (int)db_val('SELECT COUNT(*) FROM enquiries') + 1;
do { $ref = 'AE-' . date('Y') . '-' . str_pad((string)$n++, 4, '0', STR_PAD_LEFT); } while (db_val('SELECT id FROM enquiries WHERE ref_no=?', [$ref]));
db_insert('enquiries', ['ref_no' => $ref, 'name' => mb_substr($name, 0, 120), 'phone' => mb_substr($phone, 0, 20), 'service' => 'Chatbot call-back',
    'message' => 'Call-back requested via website chatbot.' . ($topic !== '' ? "\nTopic / last question: " . mb_substr($topic, 0, 500) : ''), 'ip' => client_ip()]);
notify_admin('New chatbot call-back request ' . $ref, ['Reference' => $ref, 'Name' => $name, 'Mobile' => $phone, 'Topic' => $topic]);
$out(true, 'Saved', $ref);
