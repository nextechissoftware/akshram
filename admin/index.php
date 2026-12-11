<?php
require_once __DIR__ . '/_init.php';
require_login();
$st = [];
foreach (db_all('SELECT status, COUNT(*) n FROM enquiries GROUP BY status') as $r) $st[$r['status']] = (int)$r['n'];
$total = array_sum($st);
$k = [['Total enquiries', $total, 'bi-inbox', '#6366f1'], ['New (uncontacted)', isset($st['new']) ? $st['new'] : 0, 'bi-bell', '#ef4444'],
      ['In progress', (isset($st['proposal_sent']) ? $st['proposal_sent'] : 0) + (isset($st['in_progress']) ? $st['in_progress'] : 0), 'bi-hourglass-split', '#f59e0b'], ['Completed', isset($st['completed']) ? $st['completed'] : 0, 'bi-award', '#10b981']];
$labels = []; $series = [];
$byMonth = [];
foreach (db_all('SELECT created_at FROM enquiries WHERE created_at >= ?', [date('Y-m-01 00:00:00', strtotime('first day of -5 month'))]) as $r) { $mk = substr((string)$r['created_at'], 0, 7); $byMonth[$mk] = (isset($byMonth[$mk]) ? $byMonth[$mk] : 0) + 1; }
for ($i = 5; $i >= 0; $i--) { $m = date('Y-m', strtotime("first day of -$i month")); $labels[] = date('M', strtotime($m . '-01')); $series[] = isset($byMonth[$m]) ? $byMonth[$m] : 0; }
$bySvc = [];
foreach (db_all('SELECT service, COUNT(*) n FROM enquiries GROUP BY service ORDER BY n DESC LIMIT 6') as $r) $bySvc[] = ['s' => ($r['service'] === null || $r['service'] === '') ? '—' : $r['service'], 'n' => (int)$r['n']];
$recent = db_all('SELECT * FROM enquiries ORDER BY id DESC LIMIT 8');
admin_header('Dashboard', 'dashboard');
?>
<div class="welcome">
  <span class="w-emoji">👋</span>
  <h2>Good <?= date('H') < 12 ? 'morning' : (date('H') < 17 ? 'afternoon' : 'evening') ?>, <?= e(explode(' ', admin()['name'])[0]) ?>!</h2>
  <p><?= date('l, d F Y') ?> · <?= isset($st['new']) && $st['new'] ? '<b>' . (int)$st['new'] . ' new</b> consultation request(s) are waiting for you.' : 'No new requests right now — great time to post a board update.' ?></p>
  <div class="w-actions"><a href="enquiries.php?status=new" class="btn"><i class="bi bi-inbox"></i> Open enquiries</a><a href="manage.php?m=updates&action=edit" class="btn"><i class="bi bi-megaphone"></i> Post board update</a><a href="content.php" class="btn"><i class="bi bi-brush"></i> Edit homepage</a><a href="newsletter.php" class="btn"><i class="bi bi-send"></i> Send newsletter</a></div>
</div>
<div class="row g-3 mb-4"><?php foreach ($k as $c): ?><div class="col-sm-6 col-xl-3"><a href="enquiries.php" class="card-x kpi text-reset text-decoration-none" style="--k:<?= $c[3] ?>"><span class="ic" style="background:linear-gradient(135deg,<?= $c[3] ?>,color-mix(in srgb,<?= $c[3] ?> 60%,#000))"><i class="bi <?= $c[2] ?>"></i></span><div><b data-count="<?= (int)$c[1] ?>">0</b><small><?= e($c[0]) ?></small></div></a></div><?php endforeach; ?></div>
<div class="row g-3 mb-4">
  <div class="col-lg-8"><div class="card-x h-100"><div class="card-h"><h2>Enquiries — last 6 months</h2></div><div class="card-b"><canvas id="c1" height="120"></canvas></div></div></div>
  <div class="col-lg-4"><div class="card-x h-100"><div class="card-h"><h2>Top services requested</h2></div><div class="card-b"><?php foreach ($bySvc as $s): $w = $total ? round($s['n'] / $total * 100) : 0; ?><div class="mb-3"><div class="d-flex justify-content-between small"><span><?= e($s['s']) ?></span><b><?= $s['n'] ?></b></div><div class="progress" style="height:6px"><div class="progress-bar" style="width:<?= $w ?>%;background:var(--p)"></div></div></div><?php endforeach; ?><?php if (!$bySvc): ?><div class="empty"><i class="bi bi-bar-chart"></i>No data yet</div><?php endif; ?></div></div></div>
</div>
<div class="card-x"><div class="card-h"><h2>Latest enquiries</h2><a class="ms-auto small" href="enquiries.php">View all</a></div><div class="table-responsive"><table class="table table-x table-hover mb-0"><thead><tr><th>Ref</th><th>Name</th><th>School</th><th>Service</th><th>Readiness</th><th>Status</th><th>Date</th></tr></thead><tbody>
<?php foreach ($recent as $r): ?><tr style="cursor:pointer" onclick="location='enquiries.php?id=<?= $r['id'] ?>'"><td class="fw-semibold"><?= e($r['ref_no']) ?></td><td><?= e($r['name']) ?><div class="small text-muted"><?= e($r['phone']) ?></div></td><td><?= e($r['school_name']) ?><div class="small text-muted"><?= e(trim($r['city'] . ', ' . $r['state'], ', ')) ?></div></td><td><?= e($r['service']) ?></td><td><?= $r['readiness'] !== null ? (int)$r['readiness'] . '%' : '—' ?></td><td><?= status_pill($r['status']) ?></td><td class="small"><?= fmt_date($r['created_at']) ?></td></tr><?php endforeach; ?>
</tbody></table><?php if (!$recent): ?><div class="empty"><i class="bi bi-inbox"></i>No enquiries yet — they appear when visitors book a consultation.</div><?php endif; ?></div></div>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>new Chart(document.getElementById('c1'),{type:'line',data:{labels:<?= json_encode($labels) ?>,datasets:[{data:<?= json_encode($series) ?>,borderColor:getComputedStyle(document.documentElement).getPropertyValue('--p').trim(),backgroundColor:'rgba(15,118,110,.12)',fill:true,tension:.4,pointRadius:4}]},options:{plugins:{legend:{display:false}},scales:{y:{beginAtZero:true,ticks:{precision:0}},x:{grid:{display:false}}}}});</script>
<?php admin_footer();
