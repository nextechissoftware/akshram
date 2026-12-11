<?php
require_once __DIR__ . '/_init.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] === 'POST') { admin_csrf_or_die(); db_exec('DELETE FROM newsletter WHERE id=?', [(int)post('id')]); flash('success', 'Removed.'); redirect('subscribers.php'); }
$rows = db_all('SELECT * FROM newsletter ORDER BY id DESC');
admin_header('Newsletter Subscribers', 'subscribers');
?>
<div class="toolbar"><span class="text-muted"><?= count($rows) ?> subscribers</span><a href="export.php?t=subscribers" class="btn btn-light border ms-auto"><i class="bi bi-filetype-csv"></i> Export</a></div>
<div class="card-x" style="max-width:760px"><table class="table table-x mb-0"><thead><tr><th>Email</th><th>Subscribed</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= e($r['email']) ?></td><td><?= fmt_date($r['created_at']) ?></td><td class="text-end"><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-sm btn-light border text-danger" data-confirm="Remove subscriber?"><i class="bi bi-trash"></i></button></form></td></tr><?php endforeach; ?>
</tbody></table><?php if (!$rows): ?><div class="empty"><i class="bi bi-bell"></i>No subscribers yet.</div><?php endif; ?></div>
<?php admin_footer();
