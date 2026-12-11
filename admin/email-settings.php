<?php
require_once __DIR__ . '/_init.php';
require_login();
require_super();
$keys = ['smtp_host', 'smtp_port', 'smtp_secure', 'smtp_user', 'mail_from', 'mail_from_name', 'mail_reply_to', 'notify_email', 'site_url'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_csrf_or_die();
    $st = db()->prepare('INSERT INTO settings (skey, svalue) VALUES (?, ?) ON DUPLICATE KEY UPDATE svalue=VALUES(svalue)');
    foreach ($keys as $k) {
        $v = post($k);
        if ($k === 'smtp_secure' && !in_array($v, ['tls', 'ssl', 'none'], true)) $v = 'tls';
        if ($k === 'smtp_port') $v = (string)max(1, min(65535, (int)$v ?: 587));
        $st->execute([$k, $v]);
    }
    if (post('smtp_pass') !== '') $st->execute(['smtp_pass', post('smtp_pass')]);
    if (!empty($_POST['clear_pass'])) $st->execute(['smtp_pass', '']);
    log_action('Updated email / SMTP settings');
    if (post('do') === 'test') {
        $to = post('test_to') ?: admin()['email'];
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            flash('error', 'Enter a valid address to send the test email to.');
        } else {
            $r = send_mail($to, 'Test email from ' . setting('name'), email_layout('Test email', '<h2 style="margin:0 0 10px">It works! 🎉</h2><p>Your website can now send emails — newsletters to subscribers and alerts for new enquiries.</p>'));
            flash($r === true ? 'success' : 'error', $r === true ? 'Test email sent to ' . e($to) . '. Check the inbox (and spam folder).' : 'Sending failed: ' . e($r));
        }
    } else {
        flash('success', 'Email settings saved.');
    }
    redirect('email-settings.php');
}
admin_header('Email / SMTP', 'email');
$sec = setting('smtp_secure', 'tls');
?>
<form method="post">
<?= csrf_field() ?>
<div class="row g-3">
  <div class="col-xl-7">
    <div class="card-x mb-3"><div class="card-h"><h2>SMTP server</h2><span class="ms-auto badge <?= mailer_configured() ? 'text-bg-success' : 'text-bg-warning' ?>"><?= mailer_configured() ? 'Configured' : 'Not configured' ?></span></div><div class="card-b"><div class="row g-3">
      <div class="col-md-8"><label class="form-label">SMTP host</label><input class="form-control" name="smtp_host" value="<?= e(setting('smtp_host')) ?>" placeholder="smtp.gmail.com"></div>
      <div class="col-md-4"><label class="form-label">Port</label><input class="form-control" name="smtp_port" value="<?= e(setting('smtp_port', '587')) ?>"></div>
      <div class="col-md-4"><label class="form-label">Encryption</label><select class="form-select" name="smtp_secure"><?php foreach (['tls' => 'TLS (port 587)', 'ssl' => 'SSL (port 465)', 'none' => 'None'] as $k => $l): ?><option value="<?= $k ?>" <?= $sec === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
      <div class="col-md-8"><label class="form-label">Username</label><input class="form-control" name="smtp_user" value="<?= e(setting('smtp_user')) ?>" autocomplete="off" placeholder="yourschool@gmail.com"></div>
      <div class="col-md-8"><label class="form-label">Password / App password</label><input class="form-control" type="password" name="smtp_pass" value="" autocomplete="new-password" placeholder="<?= setting('smtp_pass') !== '' ? '•••••••• (saved — leave blank to keep)' : 'Not set' ?>"></div>
      <div class="col-md-4 d-flex align-items-end"><?php if (setting('smtp_pass') !== ''): ?><div class="form-check"><input class="form-check-input" type="checkbox" name="clear_pass" id="cp"><label class="form-check-label small" for="cp">Remove saved password</label></div><?php endif; ?></div>
    </div></div></div>
    <div class="card-x"><div class="card-h"><h2>Sender & alerts</h2></div><div class="card-b"><div class="row g-3">
      <div class="col-md-6"><label class="form-label">From email</label><input class="form-control" type="email" name="mail_from" value="<?= e(setting('mail_from')) ?>" placeholder="Usually the same as SMTP username"></div>
      <div class="col-md-6"><label class="form-label">From name</label><input class="form-control" name="mail_from_name" value="<?= e(setting('mail_from_name', setting('name'))) ?>"></div>
      <div class="col-md-6"><label class="form-label">Reply-to (optional)</label><input class="form-control" type="email" name="mail_reply_to" value="<?= e(setting('mail_reply_to')) ?>"></div>
      <div class="col-md-6"><label class="form-label">Send new-enquiry alerts to</label><input class="form-control" name="notify_email" value="<?= e(setting('notify_email')) ?>" placeholder="office@… (comma-separate several)"><div class="form-text">An email is sent here for every new admission / enquiry / application.</div></div>
      <div class="col-12"><label class="form-label">Public website URL (used in email links)</label><input class="form-control" name="site_url" value="<?= e(setting('site_url')) ?>" placeholder="https://www.yourschool.in — leave blank to detect automatically"></div>
    </div></div></div>
  </div>
  <div class="col-xl-5">
    <div class="card-x mb-3"><div class="card-h"><h2>Send a test email</h2></div><div class="card-b">
      <label class="form-label">Send to</label><input class="form-control mb-3" type="email" name="test_to" value="<?= e(admin()['email']) ?>">
      <button class="btn btn-outline-primary w-100" name="do" value="test"><i class="bi bi-send"></i> Save & send test</button>
    </div></div>
    <div class="card-x"><div class="card-h"><h2><i class="bi bi-google"></i> Using Gmail?</h2></div><div class="card-b small">
      <ol class="ps-3 mb-0"><li>Turn on 2-Step Verification on the Google account.</li><li>Create an <b>App password</b> (Google Account → Security → App passwords).</li><li>Host <code>smtp.gmail.com</code>, port <code>587</code>, TLS, username = the Gmail address, password = the 16-character app password.</li><li>Gmail allows roughly 500 emails/day; for bigger lists use Brevo, Zoho or Amazon SES SMTP.</li></ol>
      <p class="mt-2 mb-0 text-muted">On Hostinger/cPanel you can also use the hosting email account's SMTP details.</p>
    </div></div>
  </div>
</div>
<div class="py-3"><button class="btn btn-primary btn-lg px-5" name="do" value="save">Save settings</button></div>
</form>
<?php admin_footer();
