<?php
require_once __DIR__ . '/includes/bootstrap.php';
$PAGE = ['key' => 'updates', 'title' => 'Board Updates'];
$cat = get('cat');
$rows = $cat !== '' ? db_all('SELECT * FROM updates WHERE is_active=1 AND category=? ORDER BY publish_date DESC', [$cat]) : db_all('SELECT * FROM updates WHERE is_active=1 ORDER BY publish_date DESC');
$cats = array_column(db_all('SELECT DISTINCT category FROM updates WHERE is_active=1 ORDER BY category'), 'category');
include ROOT . '/includes/header.php';
page_hero('Board *updates* & affiliation guides.', 'Circulars, deadlines and practical checklists — summarised by our consultants.', 'Updates');
?>
<section class="sec">
  <div class="container" style="max-width:960px">
    <div class="d-flex flex-wrap gap-2 mb-4">
      <a href="updates.php" class="btn-x <?= $cat === '' ? 'btn-dark' : 'btn-ghost text-dark border' ?>">All</a>
      <?php foreach ($cats as $c): ?><a href="?cat=<?= urlencode($c) ?>" class="btn-x <?= $cat === $c ? 'btn-dark' : 'btn-ghost text-dark border' ?>"><?= e($c) ?></a><?php endforeach; ?>
    </div>
    <div class="upd-list">
      <?php foreach ($rows as $u): ?>
      <article class="upd reveal-up" id="u<?= $u['id'] ?>" style="grid-template-columns:1fr">
        <span class="upd-cat"><?= e($u['category']) ?> · <?= fmt_date($u['publish_date']) ?></span>
        <strong style="font-size:1.25rem"><?= e($u['title']) ?></strong>
        <p class="muted mb-2"><?= nl2br(e($u['summary'])) ?></p>
        <div class="d-flex gap-3"><?php if ($u['link']): ?><a href="<?= e($u['link']) ?>" target="_blank" rel="noopener" class="link-x">Official source <i class="bi bi-box-arrow-up-right"></i></a><?php endif; ?><?php if ($u['attachment']): ?><a href="<?= e(img_url($u['attachment'])) ?>" target="_blank" class="link-x">Download <i class="bi bi-download"></i></a><?php endif; ?></div>
      </article>
      <?php endforeach; ?>
      <?php if (!$rows): ?><p class="muted py-5 text-center">No updates yet.</p><?php endif; ?>
    </div>
  </div>
</section>
<?php include ROOT . '/includes/footer.php';
