<?php
require_once __DIR__ . '/_init.php';
if (admin()) redirect(base_url('admin/index.php'));
$error = '';
$_SESSION['login_fails'] = isset($_SESSION['login_fails']) ? $_SESSION['login_fails'] : 0;
$locked = $_SESSION['login_fails'] >= 5 && time() - (isset($_SESSION['login_last']) ? $_SESSION['login_last'] : 0) < 300;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($locked) {
        $error = 'Too many failed attempts. Please wait 5 minutes.';
    } elseif (!csrf_ok()) {
        $error = 'Session expired. Please try again.';
    } else {
        $u = db_one('SELECT * FROM admins WHERE (username=? OR email=?) AND is_active=1', [post('username'), post('username')]);
        if ($u && password_verify(post('password'), $u['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = $u['id'];
            $_SESSION['admin_seen'] = time();
            $_SESSION['login_fails'] = 0;
            db_exec('UPDATE admins SET last_login=NOW() WHERE id=?', [$u['id']]);
            if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) db_exec('UPDATE admins SET password_hash=? WHERE id=?', [password_hash(post('password'), PASSWORD_DEFAULT), $u['id']]);
            log_action('Logged in');
            redirect(base_url('admin/index.php'));
        }
        $_SESSION['login_fails']++;
        $_SESSION['login_last'] = time();
        usleep(400000);
        $error = 'Invalid username or password.';
    }
}
?><!DOCTYPE html>
<html lang="en" data-bs-theme="light"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title>Admin Login · <?= e(setting('name')) ?></title>
<script>try{var t=localStorage.getItem('adm-theme');if(t)document.documentElement.setAttribute('data-bs-theme',t);}catch(e){}</script>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?= base_url('admin/assets/admin.css') . '?v=' . @filemtime(__DIR__ . '/assets/admin.css') ?>" rel="stylesheet">
<?php $lp = setting('color_primary', theme('primary', '#4f46e5')); if (!preg_match('/^#[0-9a-fA-F]{6}$/', $lp)) $lp = '#4f46e5'; ?>
<style>:root{--p:<?= e($lp) ?>}</style>
</head><body>
<div class="login-wrap">
  <div class="login-art">
    <div class="la-brand"><span><?= e(initials(setting('short_name', setting('name')))) ?></span><?= e(setting('name')) ?></div>
    <div>
      <h2>Your website,<br>beautifully under control.</h2>
      <p class="opacity-75 fs-5 mb-0">Update content, track enquiries and send newsletters — all from one place.</p>
      <div class="la-feats"><span><i class="bi bi-lightning-charge"></i> Instant updates</span><span><i class="bi bi-inbox"></i> Lead inbox</span><span><i class="bi bi-send"></i> Newsletters</span><span><i class="bi bi-shield-lock"></i> Secure</span></div>
    </div>
    <small class="opacity-50">© <?= date('Y') ?> <?= e(setting('name')) ?></small>
  </div>
  <div class="login-box">
    <form method="post" autocomplete="on">
      <h1 class="h3 mb-1">Welcome back 👋</h1>
      <p class="text-muted mb-4">Sign in to the admin console</p>
      <?php if (get('timeout')): ?><div class="alert alert-warning py-2"><i class="bi bi-clock-history"></i> Session timed out. Please log in again.</div><?php endif; ?>
      <?php if ($error): ?><div class="alert alert-danger py-2"><i class="bi bi-exclamation-circle"></i> <?= e($error) ?></div><?php endif; ?>
      <?= csrf_field() ?>
      <div class="mb-3"><label class="form-label">Username or email</label><div class="input-group"><span class="input-group-text"><i class="bi bi-person"></i></span><input class="form-control" name="username" required autofocus value="<?= e(post('username')) ?>"></div></div>
      <div class="mb-4"><label class="form-label">Password</label>
        <div class="input-group"><span class="input-group-text"><i class="bi bi-lock"></i></span><input class="form-control" type="password" name="password" id="pw" required><button type="button" class="btn btn-light border" onclick="pw.type=pw.type==='password'?'text':'password'" aria-label="Show password"><i class="bi bi-eye"></i></button></div></div>
      <button class="btn btn-primary btn-lg w-100">Sign in <i class="bi bi-arrow-right"></i></button>
      <p class="text-center mt-4 mb-0"><a href="<?= base_url('index.php') ?>" class="text-muted small"><i class="bi bi-arrow-left"></i> Back to website</a></p>
    </form>
  </div>
</div>
</body></html>
