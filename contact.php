<?php
require_once __DIR__ . '/includes/bootstrap.php';
$PAGE = ['key' => 'contact', 'title' => 'Contact & Free Consultation'];
$services = array_column(db_all('SELECT title FROM services WHERE is_active=1 ORDER BY sort_order'), 'title');
$states = ['Andhra Pradesh', 'Assam', 'Bihar', 'Chhattisgarh', 'Delhi', 'Goa', 'Gujarat', 'Haryana', 'Himachal Pradesh', 'Jammu & Kashmir', 'Jharkhand', 'Karnataka', 'Kerala', 'Madhya Pradesh', 'Maharashtra', 'Odisha', 'Punjab', 'Rajasthan', 'Tamil Nadu', 'Telangana', 'Uttar Pradesh', 'Uttarakhand', 'West Bengal', 'Other'];
$errors = [];
$done = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) $errors[] = 'Session expired — please submit again.';
    $d = ['name' => post('name'), 'designation' => post('designation'), 'school_name' => post('school_name'), 'city' => post('city'), 'state' => post('state'),
          'board' => post('board'), 'service' => post('service'), 'phone' => post('phone'), 'email' => post('email'), 'message' => post('message')];
    if (strlen($d['name']) < 2) $errors[] = 'Please enter your name.';
    if (!preg_match('/^[0-9+\- ]{10,15}$/', $d['phone'])) $errors[] = 'Please enter a valid mobile number.';
    if ($d['email'] !== '' && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email.';
    if (!in_array($d['board'], ['CBSE', 'CISCE', 'Not decided', ''], true)) $d['board'] = '';
    if ($d['state'] !== '' && !in_array($d['state'], $states, true)) $d['state'] = '';
    if (!$errors && !throttle('consult', 20)) $errors[] = 'Please wait a few seconds before submitting again.';
    if (!$errors) {
        foreach ($d as $k => $v) $d[$k] = $v === '' ? null : mb_substr($v, 0, $k === 'message' ? 3000 : 190);
        $r = post('readiness');
        $d['readiness'] = $r !== '' && ctype_digit($r) && (int)$r <= 100 ? (int)$r : null;
        $n = (int)db_val('SELECT COUNT(*) FROM enquiries') + 1;
        do { $d['ref_no'] = 'AE-' . date('Y') . '-' . str_pad((string)$n++, 4, '0', STR_PAD_LEFT); } while (db_val('SELECT id FROM enquiries WHERE ref_no=?', [$d['ref_no']]));
        $d['ip'] = client_ip();
        db_insert('enquiries', $d);
        notify_admin('New consultation request ' . $d['ref_no'], ['Reference' => $d['ref_no'], 'Name' => $d['name'], 'Designation' => $d['designation'], 'School' => $d['school_name'], 'City' => $d['city'], 'State' => $d['state'], 'Board' => $d['board'], 'Service' => $d['service'], 'Mobile' => $d['phone'], 'Email' => $d['email'], 'Readiness score' => $d['readiness'] !== null ? $d['readiness'] . '%' : '', 'Message' => $d['message']]);
        $done = $d['ref_no'];
    }
}
$pre = ['service' => get('service'), 'readiness' => get('readiness')];
include ROOT . '/includes/header.php';
page_hero("Let's talk about your *school.*", 'Free 30-minute consultation with a senior affiliation consultant. No obligation.', 'Contact');
?>
<section class="sec" id="consult">
  <div class="container">
    <div class="row g-5">
      <div class="col-lg-4">
        <div class="d-flex flex-column gap-3">
          <div class="contact-tile reveal-up"><i class="bi bi-telephone"></i><div><strong>Call / WhatsApp</strong><a href="<?= e(phone_link(setting('phone'))) ?>"><?= e(setting('phone')) ?></a></div></div>
          <div class="contact-tile reveal-up"><i class="bi bi-envelope"></i><div><strong>Email</strong><a href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a></div></div>
          <div class="contact-tile reveal-up"><i class="bi bi-geo-alt"></i><div><strong>Office</strong><span><?= e(setting('address')) ?>, <?= e(setting('city')) ?>, <?= e(setting('state')) ?> <?= e(setting('pincode')) ?></span></div></div>
          <div class="contact-tile reveal-up"><i class="bi bi-clock"></i><div><strong>Hours</strong><span><?= e(setting('timings')) ?></span></div></div>
          <div class="reveal-up" style="border-radius:18px;overflow:hidden;height:240px"><iframe title="Map" src="https://www.google.com/maps?q=<?= rawurlencode(setting('map_query')) ?>&output=embed" style="border:0;width:100%;height:100%" loading="lazy"></iframe></div>
        </div>
      </div>
      <div class="col-lg-8">
        <?php if ($done): ?>
        <div class="success-box reveal-up"><div class="tick"><i class="bi bi-check-lg"></i></div><h2 class="h3">Thank you! We've received your request.</h2><p class="muted">Your reference number is <b><?= e($done) ?></b>. A consultant will call you within one working day.</p><a href="<?= base_url('index.php') ?>" class="btn-x btn-dark"><span>Back to home</span></a></div>
        <?php else: ?>
        <div class="panel reveal-up">
          <h2 class="h3 mb-1">Book a free consultation</h2>
          <p class="muted mb-4">Tell us about your school — the more we know, the more useful the first call will be.</p>
          <?php if ($pre['readiness'] !== ''): ?><div class="alert alert-warning py-2"><i class="bi bi-ui-checks"></i> Your readiness score (<?= (int)$pre['readiness'] ?>%) will be shared with our consultant.</div><?php endif; ?>
          <?php if ($errors): ?><div class="alert alert-danger"><?= implode('<br>', array_map('e', $errors)) ?></div><?php endif; ?>
          <form method="post" class="row g-3 form-x" action="contact.php#consult">
            <?= csrf_field() ?>
            <input type="hidden" name="readiness" value="<?= e(post('readiness', $pre['readiness'])) ?>">
            <div class="col-md-6"><label>Your name *</label><input class="form-control" name="name" required value="<?= e(post('name')) ?>"></div>
            <div class="col-md-6"><label>Designation</label><select class="form-select" name="designation"><?php foreach (['Chairman / Trustee', 'Manager / Secretary', 'Principal', 'Founder (new school)', 'Other'] as $o): ?><option <?= post('designation') === $o ? 'selected' : '' ?>><?= $o ?></option><?php endforeach; ?></select></div>
            <div class="col-md-6"><label>Mobile *</label><input class="form-control" name="phone" required pattern="[0-9+\- ]{10,15}" value="<?= e(post('phone')) ?>"></div>
            <div class="col-md-6"><label>Email</label><input type="email" class="form-control" name="email" value="<?= e(post('email')) ?>"></div>
            <div class="col-md-6"><label>School / proposed school name</label><input class="form-control" name="school_name" value="<?= e(post('school_name')) ?>"></div>
            <div class="col-md-3"><label>City</label><input class="form-control" name="city" value="<?= e(post('city')) ?>"></div>
            <div class="col-md-3"><label>State</label><select class="form-select" name="state"><option value="">Select</option><?php foreach ($states as $o): ?><option <?= post('state') === $o ? 'selected' : '' ?>><?= $o ?></option><?php endforeach; ?></select></div>
            <div class="col-md-4"><label>Board</label><select class="form-select" name="board"><?php foreach (['CBSE', 'CISCE', 'Not decided'] as $o): ?><option <?= post('board') === $o ? 'selected' : '' ?>><?= $o ?></option><?php endforeach; ?></select></div>
            <div class="col-md-8"><label>Service needed</label><select class="form-select" name="service"><?php foreach ($services as $o): ?><option <?= post('service', $pre['service']) === $o ? 'selected' : '' ?>><?= e($o) ?></option><?php endforeach; ?><option>Not sure — need guidance</option></select></div>
            <div class="col-12"><label>Tell us about your school</label><textarea class="form-control" name="message" rows="4" placeholder="Current status, classes, land, any earlier application…"><?= e(post('message')) ?></textarea></div>
            <div class="col-12"><button class="btn-x btn-gold btn-lg border-0"><span>Request free consultation</span><i class="bi bi-arrow-right"></i></button></div>
          </form>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>
<?php include ROOT . '/includes/footer.php';
