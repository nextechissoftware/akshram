<?php
require_once __DIR__ . '/includes/bootstrap.php';
$PAGE = ['key' => 'about', 'title' => 'About Us'];
$team = db_all('SELECT * FROM team ORDER BY sort_order, id');
include ROOT . '/includes/header.php';
page_hero('Educators helping *educators* build recognised schools.', setting('about_short'), 'About');
?>
<section class="sec">
  <div class="container">
    <div class="row g-5 align-items-center">
      <div class="col-lg-6"><div class="depth-photos"><img src="<?= e(img_url(setting('about_image1'))) ?>" class="dp1" data-speed="-0.1" alt="Our team"><img src="<?= e(img_url(setting('about_image2'))) ?>" class="dp2" data-speed="0.1" alt="School campus"><div class="dp-badge" data-speed="0.2"><i class="bi bi-calendar-check"></i><div><b>Since <?= e(setting('established')) ?></b><small>guiding school founders</small></div></div></div></div>
      <div class="col-lg-6"><span class="eyebrow">Our story</span><h2 class="title reveal-up">One accountable partner for your school's <em>affiliation</em></h2>
        <?php foreach (preg_split('/\n\s*\n/', setting('story')) as $p): ?><p class="muted reveal-up"><?= e($p) ?></p><?php endforeach; ?></div>
    </div>
  </div>
</section>
<?php if (setting('founder_name')): ?>
<section class="sec pt-0">
  <div class="container">
    <div class="founder-card reveal-up">
      <div class="founder-id"><img src="<?= e(img_url(setting('founder_photo'), 'assets/img/logo-badge.png')) ?>" alt="<?= e(setting('founder_name')) ?>"><div><span class="eyebrow">From the founder</span><h3><?= e(setting('founder_name')) ?></h3><small><?= e(setting('founder_role')) ?></small></div></div>
      <blockquote><i class="bi bi-quote"></i><?= e(setting('founder_message')) ?></blockquote>
    </div>
  </div>
</section>
<?php endif; ?>
<section class="sec sec-soft">
  <div class="container"><div class="row g-4">
    <div class="col-md-6"><div class="vm reveal-up"><i class="bi bi-eye"></i><h3>Vision</h3><p><?= e(setting('vision')) ?></p></div></div>
    <div class="col-md-6"><div class="vm alt reveal-up"><i class="bi bi-bullseye"></i><h3>Mission</h3><p><?= e(setting('mission')) ?></p></div></div>
  </div></div>
</section>
<section class="sec">
  <div class="container">
    <div class="text-center mb-5"><span class="eyebrow">Leadership</span><h2 class="title reveal-up">The people behind your <em>file</em></h2></div>
    <div class="row g-4 justify-content-center">
      <?php foreach ($team as $t): ?><div class="col-md-6 col-lg-4"><div class="team-card reveal-card"><?php if ($t['photo']): ?><img src="<?= e(img_url($t['photo'])) ?>" alt="<?= e($t['name']) ?>"><?php endif; ?><h3><?= e($t['name']) ?></h3><div class="role"><?= e($t['designation']) ?></div><p><?= e($t['bio']) ?></p><?php if ($t['linkedin']): ?><a href="<?= e($t['linkedin']) ?>" target="_blank" rel="noopener"><i class="bi bi-linkedin"></i></a><?php endif; ?></div></div><?php endforeach; ?>
    </div>
  </div>
</section>
<?php include ROOT . '/includes/footer.php';
