<?php
require_once __DIR__ . '/includes/bootstrap.php';
$PAGE = ['key' => 'services', 'title' => 'Services'];
$services = db_all('SELECT * FROM services WHERE is_active=1 ORDER BY sort_order, id');
include ROOT . '/includes/header.php';
page_hero('Affiliation services for *CBSE* and *CISCE* schools.', 'Pick a single service or hand us the complete journey — from feasibility to post-affiliation compliance.', 'Services');
?>
<section class="sec pt-4">
  <div class="container">
    <?php foreach ($services as $s): ?>
    <div class="svc-row" id="<?= e($s['slug']) ?>">
      <div class="svc-img reveal-up" style="background-image:url('<?= e(img_url($s['image'])) ?>')"></div>
      <div>
        <span class="eyebrow"><?= e($s['board']) ?> · <?= e($s['timeline']) ?></span>
        <h2 class="title reveal-up" style="font-size:2rem"><?= e($s['title']) ?></h2>
        <p class="muted reveal-up"><?= e($s['summary']) ?></p>
        <ul class="deliv reveal-up mb-4"><?php foreach (array_slice(array_filter(array_map('trim', explode("\n", (string)$s['deliverables']))), 0, 4) as $d): ?><li><i class="bi bi-check-circle-fill"></i><?= e($d) ?></li><?php endforeach; ?></ul>
        <a class="btn-x btn-dark reveal-up" href="<?= e(base_url('service.php?s=' . $s['slug'])) ?>"><span>View details</span><i class="bi bi-arrow-up-right"></i></a>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</section>
<?php include ROOT . '/includes/footer.php';
