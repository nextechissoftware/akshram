<?php
require_once __DIR__ . '/_init.php';
require_login();

$texts = [
    'hero_pill'     => ['Small badge above the headline', 'text'],
    'hero_title'    => ['Headline (wrap a word in *stars* to make it the green italic highlight)', 'text'],
    'hero_sub'      => ['Sub-headline', 'textarea'],
    'manifesto'     => ['Promise statement (words light up on scroll)', 'textarea'],
    'founder_name'    => ['Founder — name', 'text'],
    'founder_role'    => ['Founder — designation', 'text'],
    'founder_message' => ['Founder — message (shown on the About page)', 'textarea'],
    'tracker_title' => ['Tracker card title', 'text'],
    'bot_name'      => ['Chatbot name', 'text'],
    'bot_welcome'   => ['Chatbot welcome message', 'textarea'],
];
$images = [
    'hero_image'   => ['Hero photo (wide, 1600×900+)', 'assets/img/campus1.jpg'],
    'why_image1'   => ['"Why us" — large photo', 'assets/img/class2.jpg'],
    'why_image2'   => ['"Why us" — small photo', 'assets/img/seminar.jpg'],
    'about_image1' => ['About page — large photo', 'assets/img/team.jpg'],
    'about_image2' => ['About page — small photo', 'assets/img/campus2.jpg'],
    'logo'         => ['Logo (PNG/SVG-like PNG, transparent background)', ''],
    'founder_photo' => ['Founder photo (square)', 'assets/img/logo-badge.png'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_csrf_or_die();
    $st = db()->prepare('INSERT INTO settings (skey, svalue) VALUES (?, ?) ON DUPLICATE KEY UPDATE svalue=VALUES(svalue)');
    try {
        foreach ($texts as $k => $f) $st->execute([$k, post($k)]);
        foreach (list_formats() as $k => $f) {
            $clean = implode("\n", array_map(function ($r) { return is_array($r) ? implode(' | ', $r) : $r; }, parse_list($k, post('list_' . $k))));
            $st->execute(['list_' . $k, $clean]);
        }
        foreach (['color_primary', 'color_accent'] as $k) {
            $v = post($k);
            if (!empty($_POST[$k . '__reset'])) $v = '';
            if ($v === '' || preg_match('/^#[0-9a-fA-F]{6}$/', $v)) $st->execute([$k, $v]);
        }
        foreach ($images as $k => $f) {
            $up = upload_file($k, 'site', 'image', 6);
            if ($up) $st->execute([$k, $up]);
            elseif (!empty($_POST[$k . '__reset'])) $st->execute([$k, $f[1]]);
        }
        log_action('Updated homepage & branding');
        flash('success', 'Homepage & branding saved. <a href="' . e(base_url('index.php')) . '" target="_blank">View website →</a>');
    } catch (RuntimeException $ex) {
        flash('error', e($ex->getMessage()));
    }
    redirect('content.php');
}
admin_header('Homepage & Branding', 'content');
$cp = setting('color_primary') ?: '#0f766e';
$ca = setting('color_accent') ?: '#f2b84b';
?>
<form method="post" enctype="multipart/form-data">
<?= csrf_field() ?>
<div class="row g-4">
  <div class="col-xl-7">
    <div class="card-x mb-4"><div class="card-h"><span class="h-ic"><i class="bi bi-stars"></i></span><h2>Hero section</h2></div><div class="card-b"><div class="row g-3">
      <?php foreach ($texts as $k => $f): ?>
      <div class="col-12"><label class="form-label"><?= e($f[0]) ?></label><?php if ($f[1] === 'textarea'): ?><textarea class="form-control" rows="3" name="<?= $k ?>"><?= e(setting($k)) ?></textarea><?php else: ?><input class="form-control" name="<?= $k ?>" value="<?= e(setting($k)) ?>"><?php endif; ?></div>
      <?php endforeach; ?>
    </div></div></div>

    <div class="card-x mb-4"><div class="card-h"><span class="h-ic"><i class="bi bi-list-ul"></i></span><h2>Lists & steps</h2></div><div class="card-b">
      <p class="text-muted small mb-3"><i class="bi bi-info-circle"></i> One item per line. Separate parts with <code>|</code>. Icons are Bootstrap icon names like <code>bi-award</code>, <code>bi-geo-alt</code>, <code>bi-folder-check</code> — <a href="https://icons.getbootstrap.com/" target="_blank" rel="noopener">browse icons</a>.</p>
      <?php foreach (list_formats() as $k => $f): ?>
      <div class="mb-3"><label class="form-label d-flex justify-content-between"><span><?= e($f[0]) ?></span><small class="text-muted fw-normal"><?= e($f[1]) ?></small></label>
        <textarea class="form-control font-monospace small" rows="<?= $f[2] > 1 ? 6 : 4 ?>" name="list_<?= $k ?>"><?= e(list_to_lines($k)) ?></textarea></div>
      <?php endforeach; ?>
    </div></div>
  </div>

  <div class="col-xl-5">
    <div class="card-x mb-4"><div class="card-h"><span class="h-ic"><i class="bi bi-palette"></i></span><h2>Brand colours</h2></div><div class="card-b"><div class="row g-3">
      <?php foreach (['color_primary' => ['Primary (headings highlight, buttons)', $cp], 'color_accent' => ['Accent (badges, highlights)', $ca]] as $k => $f): ?>
      <div class="col-6"><label class="form-label"><?= e($f[0]) ?></label><input type="color" class="form-control form-control-color w-100" name="<?= $k ?>" value="<?= e($f[1]) ?>"><div class="form-check mt-1"><input class="form-check-input" type="checkbox" name="<?= $k ?>__reset" id="r<?= $k ?>"><label class="form-check-label small" for="r<?= $k ?>">Reset to default</label></div></div>
      <?php endforeach; ?>
    </div></div></div>

    <div class="card-x mb-4"><div class="card-h"><span class="h-ic"><i class="bi bi-images"></i></span><h2>Photos & logo</h2></div><div class="card-b"><div class="row g-3">
      <?php foreach ($images as $k => $f): $v = setting($k); ?>
      <div class="col-12"><div class="img-field">
        <div class="img-thumb"><?php if ($v): ?><img id="pv_<?= $k ?>" src="<?= e(img_url($v)) ?>" alt=""><?php else: ?><img id="pv_<?= $k ?>" class="d-none" alt=""><i class="bi bi-image"></i><?php endif; ?></div>
        <div class="flex-grow-1"><label class="form-label mb-1"><?= e($f[0]) ?></label><input type="file" class="form-control form-control-sm" name="<?= $k ?>" accept="image/*" data-preview="pv_<?= $k ?>">
          <?php if ($v && $v !== $f[1]): ?><div class="form-check mt-1"><input class="form-check-input" type="checkbox" name="<?= $k ?>__reset" id="ri<?= $k ?>"><label class="form-check-label small" for="ri<?= $k ?>"><?= $f[1] ? 'Restore default photo' : 'Remove logo' ?></label></div><?php endif; ?></div>
      </div></div>
      <?php endforeach; ?>
    </div></div></div>

    <div class="card-x tip-card"><div class="card-b"><h3 class="h6"><i class="bi bi-lightbulb"></i> Where else to edit</h3>
      <ul class="small mb-0"><li><a href="settings.php">Site Settings</a> — name, tagline, stats, contact, social, about text</li><li><a href="manage.php?m=services">Services</a>, <a href="manage.php?m=updates">Board Updates</a>, <a href="manage.php?m=testimonials">Testimonials</a>, <a href="manage.php?m=team">Team</a>, <a href="manage.php?m=faqs">FAQs</a></li><li><a href="email-settings.php">Email / SMTP</a> — newsletter & enquiry alerts</li></ul></div></div>
  </div>
</div>
<div class="save-bar"><span class="text-muted small d-none d-md-inline"><i class="bi bi-info-circle"></i> Changes go live as soon as you save.</span><button class="btn btn-primary btn-lg px-5"><i class="bi bi-check2"></i> Save changes</button></div>
</form>
<?php admin_footer();
