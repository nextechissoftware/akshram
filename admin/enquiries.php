<?php
require_once __DIR__ . '/_init.php';
require_login();
$S = enquiry_statuses();
$id = (int)get('id');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_csrf_or_die();
    if (post('do') === 'delete') { db_exec('DELETE FROM enquiries WHERE id=?', [$id]); log_action("Deleted enquiry #$id"); flash('success', 'Enquiry deleted.'); redirect('enquiries.php'); }
    if (isset($S[post('status')])) { db_exec('UPDATE enquiries SET status=?, admin_note=? WHERE id=?', [post('status'), post('admin_note'), $id]); log_action("Enquiry #$id → " . post('status')); flash('success', 'Enquiry updated.'); }
    redirect('enquiries.php?id=' . $id);
}
if ($id) {
    $q = db_one('SELECT * FROM enquiries WHERE id=?', [$id]);
    if (!$q) redirect('enquiries.php');
    admin_header('Enquiry ' . $q['ref_no'], 'enquiries');
    ?>
    <div class="mb-3"><a href="enquiries.php"><i class="bi bi-arrow-left"></i> All enquiries</a></div>
    <div class="row g-3">
      <div class="col-lg-8"><div class="card-x"><div class="card-h"><h2><?= e($q['name']) ?></h2><span class="ms-2"><?= status_pill($q['status']) ?></span></div><div class="card-b">
        <dl class="row detail mb-0"><?php foreach (['Reference' => $q['ref_no'], 'Designation' => $q['designation'], 'School' => $q['school_name'], 'City / State' => trim($q['city'] . ', ' . $q['state'], ', '), 'Board' => $q['board'], 'Service' => $q['service'], 'Mobile' => $q['phone'], 'Email' => $q['email'], 'Readiness score' => $q['readiness'] !== null ? $q['readiness'] . '%' : '', 'Received' => fmt_date($q['created_at'], 'd M Y, h:i A')] as $k => $v): ?><div class="col-sm-6"><dt><?= e($k) ?></dt><dd><?= e($v ?: '—') ?></dd></div><?php endforeach; ?>
          <div class="col-12"><dt>Message</dt><dd class="fw-normal"><?= nl2br(e($q['message'] ?: '—')) ?></dd></div></dl>
        <div class="d-flex flex-wrap gap-2"><a class="btn btn-success" target="_blank" href="<?= e(wa_link($q['phone'], 'Hello ' . $q['name'] . ', thank you for contacting ' . setting('name') . ' (Ref ' . $q['ref_no'] . ').')) ?>"><i class="bi bi-whatsapp"></i> WhatsApp</a><a class="btn btn-light border" href="<?= e(phone_link($q['phone'])) ?>"><i class="bi bi-telephone"></i> Call</a><?php if ($q['email']): ?><a class="btn btn-light border" href="mailto:<?= e($q['email']) ?>?subject=<?= rawurlencode('Your consultation request ' . $q['ref_no']) ?>"><i class="bi bi-envelope"></i> Email</a><?php endif; ?></div>
      </div></div></div>
      <div class="col-lg-4">
        <form method="post" class="card-x"><div class="card-h"><h2>Pipeline</h2></div><div class="card-b"><?= csrf_field() ?>
          <select class="form-select mb-3" name="status"><?php foreach ($S as $k => $v): ?><option value="<?= $k ?>" <?= $q['status'] === $k ? 'selected' : '' ?>><?= $v[0] ?></option><?php endforeach; ?></select>
          <label class="form-label">Internal notes</label><textarea class="form-control mb-3" name="admin_note" rows="5"><?= e($q['admin_note']) ?></textarea>
          <button class="btn btn-primary w-100">Save</button></div></form>
        <form method="post" class="mt-3"><?= csrf_field() ?><input type="hidden" name="do" value="delete"><button class="btn btn-outline-danger w-100" data-confirm="Delete this enquiry permanently?"><i class="bi bi-trash"></i> Delete</button></form>
      </div>
    </div>
    <?php admin_footer(); exit;
}
$f = get('status'); $qq = get('q'); $w = '1'; $p = [];
if (isset($S[$f])) { $w .= ' AND status=?'; $p[] = $f; }
if ($qq !== '') { $w .= ' AND (name LIKE ? OR school_name LIKE ? OR phone LIKE ? OR ref_no LIKE ? OR city LIKE ?)'; array_push($p, "%$qq%", "%$qq%", "%$qq%", "%$qq%", "%$qq%"); }
$rows = db_all("SELECT * FROM enquiries WHERE $w ORDER BY id DESC LIMIT 300", $p);
$cnt = []; foreach (db_all('SELECT status, COUNT(*) n FROM enquiries GROUP BY status') as $c) $cnt[$c['status']] = $c['n'];
admin_header('Consultation Enquiries', 'enquiries');
?>
<div class="toolbar">
  <div class="status-pills d-flex flex-wrap gap-2"><a href="enquiries.php" class="<?= $f === '' ? 'on' : '' ?>">All (<?= array_sum($cnt) ?>)</a><?php foreach ($S as $k => $v): ?><a href="?status=<?= $k ?>" class="<?= $f === $k ? 'on' : '' ?>"><?= $v[0] ?> (<?= isset($cnt[$k]) ? $cnt[$k] : 0 ?>)</a><?php endforeach; ?></div>
  <form class="d-flex gap-2 ms-auto"><input type="hidden" name="status" value="<?= e($f) ?>"><input class="form-control" name="q" value="<?= e($qq) ?>" placeholder="Search name, school, phone…"><button class="btn btn-light border"><i class="bi bi-search"></i></button></form>
  <a class="btn btn-light border" href="export.php?t=enquiries"><i class="bi bi-filetype-csv"></i> Export</a>
</div>
<div class="card-x"><div class="table-responsive"><table class="table table-x table-hover mb-0"><thead><tr><th>Ref</th><th>Name</th><th>School</th><th>Board / Service</th><th>Readiness</th><th>Status</th><th>Date</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr style="cursor:pointer" onclick="location='enquiries.php?id=<?= $r['id'] ?>'"><td class="fw-semibold"><?= e($r['ref_no']) ?></td><td><?= e($r['name']) ?><div class="small text-muted"><?= e($r['phone']) ?></div></td><td><?= e($r['school_name']) ?><div class="small text-muted"><?= e(trim($r['city'] . ', ' . $r['state'], ', ')) ?></div></td><td><?= e($r['board']) ?><div class="small text-muted"><?= e($r['service']) ?></div></td><td><?= $r['readiness'] !== null ? (int)$r['readiness'] . '%' : '—' ?></td><td><?= status_pill($r['status']) ?></td><td class="small"><?= fmt_date($r['created_at']) ?></td></tr><?php endforeach; ?>
</tbody></table><?php if (!$rows): ?><div class="empty"><i class="bi bi-inbox"></i>No enquiries found.</div><?php endif; ?></div></div>
<?php admin_footer();
