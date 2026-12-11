<?php
require_once __DIR__ . '/includes/bootstrap.php';
$s = db_one('SELECT * FROM services WHERE slug=? AND is_active=1', [get('s')]);
if (!$s) { http_response_code(404); include __DIR__ . '/404.php'; exit; }
$PAGE = ['key' => 'services', 'title' => $s['title'], 'desc' => $s['summary']];
$others = db_all('SELECT * FROM services WHERE is_active=1 AND id<>? ORDER BY sort_order LIMIT 3', [$s['id']]);
include ROOT . '/includes/header.php';
page_hero($s['title'], $s['summary'], 'Services');
?>
<section class="sec">
  <div class="container">
    <div class="row g-5">
      <div class="col-lg-7">
        <div class="svc-img mb-5 reveal-up" style="background-image:url('<?= e(img_url($s['image'])) ?>')"></div>
        <span class="eyebrow">Overview</span>
        <?php foreach (preg_split('/\n\s*\n/', (string)$s['details']) as $p): ?><p class="muted reveal-up"><?= e($p) ?></p><?php endforeach; ?>
        <div class="panel mt-4 reveal-up"><h3 class="h5 mb-3">What you get</h3><ul class="deliv"><?php foreach (array_filter(array_map('trim', explode("\n", (string)$s['deliverables']))) as $d): ?><li><i class="bi bi-check-circle-fill"></i><?= e($d) ?></li><?php endforeach; ?></ul></div>
      </div>
      <div class="col-lg-5">
        <div class="panel reveal-up" style="position:sticky;top:110px">
          <span class="eyebrow"><?= e($s['board']) ?></span>
          <h3 class="h4">Typical timeline: <?= e($s['timeline']) ?></h3>
          <p class="muted">Share a few details and a senior consultant will call you within one working day.</p>
          <a class="btn-x btn-gold w-100 justify-content-center" href="<?= e(base_url('contact.php?service=' . urlencode($s['title']) . '#consult')) ?>"><span>Enquire about this service</span><i class="bi bi-arrow-right"></i></a>
          <a class="btn-x btn-dark w-100 justify-content-center mt-2" href="<?= e(wa_link(setting('whatsapp', setting('phone')), 'Hello, I want to know about ' . $s['title'])) ?>" target="_blank" rel="noopener"><i class="bi bi-whatsapp"></i><span>Chat on WhatsApp</span></a>
        </div>
      </div>
    </div>
    <h2 class="title mt-5 pt-4" style="font-size:1.8rem">Related services</h2>
    <div class="row g-4 mt-1"><?php foreach ($others as $o): ?><div class="col-md-4"><a class="spot-card reveal-card" href="<?= e(base_url('service.php?s=' . $o['slug'])) ?>"><span class="sc-ic"><i class="bi <?= e($o['icon']) ?>"></i></span><h3><?= e($o['title']) ?></h3><p><?= e($o['summary']) ?></p><span class="sc-foot"><span><i class="bi bi-clock"></i> <?= e($o['timeline']) ?></span><i class="bi bi-arrow-up-right sc-arrow"></i></span></a></div><?php endforeach; ?></div>
  </div>
</section>
<?php include ROOT . '/includes/footer.php';
