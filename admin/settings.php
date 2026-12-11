<?php
require_once __DIR__ . '/_init.php';
require_login();
require_super();
$groups = [
    'Brand' => ['name' => 'Organisation name', 'short_name' => 'Short name (header)', 'tagline' => 'Tagline', 'about_short' => 'Short description|textarea', 'established' => 'Established year'],
    'Home hero' => ['hero_title' => 'Headline (wrap a word in *stars* to highlight)', 'hero_sub' => 'Sub-headline|textarea'],
    'Stats' => ['stat_schools' => 'Schools guided', 'stat_success' => 'Success rate %', 'stat_states' => 'States served', 'stat_years' => 'Years of experience'],
    'Contact' => ['phone' => 'Phone', 'whatsapp' => 'WhatsApp', 'email' => 'Email', 'address' => 'Address', 'city' => 'City', 'state' => 'State', 'pincode' => 'PIN', 'timings' => 'Office hours', 'map_query' => 'Google Maps search text'],
    'Social' => ['facebook' => 'Facebook', 'instagram' => 'Instagram', 'linkedin' => 'LinkedIn', 'youtube' => 'YouTube'],
    'About page' => ['vision' => 'Vision|textarea', 'mission' => 'Mission|textarea', 'story' => 'Our story (blank line = new paragraph)|textarea'],
];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_csrf_or_die();
    $st = db()->prepare('INSERT INTO settings (skey, svalue) VALUES (?, ?) ON DUPLICATE KEY UPDATE svalue=VALUES(svalue)');
    foreach ($groups as $fs) foreach ($fs as $k => $l) $st->execute([$k, post($k)]);
    log_action('Updated settings');
    flash('success', 'Settings saved.');
    redirect('settings.php');
}
admin_header('Site Settings', 'settings');
?>
<form method="post"><?= csrf_field() ?><div class="row g-3">
<?php foreach ($groups as $g => $fs): ?><div class="col-xl-6"><div class="card-x h-100"><div class="card-h"><h2><?= e($g) ?></h2></div><div class="card-b"><div class="row g-3">
<?php foreach ($fs as $k => $l): list($label, $type) = array_pad(explode('|', $l), 2, 'text'); ?><div class="<?= $type === 'textarea' ? 'col-12' : 'col-md-6' ?>"><label class="form-label"><?= e($label) ?></label><?php if ($type === 'textarea'): ?><textarea class="form-control" rows="4" name="<?= $k ?>"><?= e(setting($k)) ?></textarea><?php else: ?><input class="form-control" name="<?= $k ?>" value="<?= e(setting($k)) ?>"><?php endif; ?></div><?php endforeach; ?>
</div></div></div></div><?php endforeach; ?>
</div><div class="py-3"><button class="btn btn-primary btn-lg px-5">Save settings</button></div></form>
<?php admin_footer();
