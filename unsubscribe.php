<?php
require_once __DIR__ . '/includes/bootstrap.php';
$email = get('e');
$ok = $email !== '' && unsubscribe_valid($email, get('t'));
if ($ok && $_SERVER['REQUEST_METHOD'] === 'POST' && csrf_ok()) {
    db_exec('DELETE FROM newsletter WHERE email=?', [$email]);
    $done = true;
}
?><!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>Unsubscribe · <?= e(setting('name')) ?></title>
<style>body{margin:0;min-height:100vh;display:grid;place-items:center;background:#f4f4f1;font-family:system-ui,Arial,sans-serif;color:#222;padding:16px}.c{max-width:460px;background:#fff;border-radius:16px;padding:36px;text-align:center;box-shadow:0 10px 40px rgba(0,0,0,.06)}h1{font-size:22px}p{color:#666;line-height:1.6}button,a.b{display:inline-block;margin-top:10px;padding:12px 22px;border-radius:10px;border:0;background:#222;color:#fff;font-size:15px;cursor:pointer;text-decoration:none}</style></head><body><div class="c">
<h1><?= e(setting('name')) ?></h1>
<?php if (!empty($done)): ?><p>You have been unsubscribed. <b><?= e($email) ?></b> will no longer receive our newsletter.</p><a class="b" href="<?= e(base_url('index.php')) ?>">Back to website</a>
<?php elseif ($ok): ?><p>Stop receiving newsletters at <b><?= e($email) ?></b>?</p><form method="post"><?= csrf_field() ?><button>Yes, unsubscribe me</button></form>
<?php else: ?><p>This unsubscribe link is invalid or has expired.</p><a class="b" href="<?= e(base_url('index.php')) ?>">Back to website</a><?php endif; ?>
</div></body></html>
