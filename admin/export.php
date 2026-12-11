<?php
require_once __DIR__ . '/_init.php';
require_login();
$sets = ['enquiries' => 'SELECT ref_no, name, designation, school_name, city, state, board, service, phone, email, readiness, status, message, admin_note, created_at FROM enquiries ORDER BY id DESC', 'subscribers' => 'SELECT email, created_at FROM newsletter ORDER BY id DESC'];
$t = get('t');
if (!isset($sets[$t])) exit('Unknown export');
$rows = db_all($sets[$t]);
log_action("Exported $t CSV");
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $t . '-' . date('Y-m-d') . '.csv"');
$o = fopen('php://output', 'w');
fwrite($o, "\xEF\xBB\xBF");
if ($rows) fputcsv($o, array_keys($rows[0]));
foreach ($rows as $r) fputcsv($o, array_map(function ($v) { return is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'" . $v : $v; }, $r));
