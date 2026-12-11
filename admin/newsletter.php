<?php
require_once __DIR__ . '/_init.php';
require_login();
db()->exec("CREATE TABLE IF NOT EXISTS `campaigns` (`id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, `subject` VARCHAR(200) NOT NULL, `heading` VARCHAR(200), `body` TEXT, `btn_text` VARCHAR(60), `btn_link` VARCHAR(255), `recipients` INT NOT NULL DEFAULT 0, `sent` INT NOT NULL DEFAULT 0, `failed` INT NOT NULL DEFAULT 0, `last_error` VARCHAR(255), `sent_by` INT UNSIGNED, `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

function campaign_html($d, $unsub)
{
    $body = ($d['heading'] !== '' ? '<h2 style="margin:0 0 16px;font-size:22px;color:#111">' . e($d['heading']) . '</h2>' : '') . text_to_email_html($d['body']);
    if ($d['btn_text'] !== '' && $d['btn_link'] !== '') {
        $link = preg_match('~^https?://~', $d['btn_link']) ? $d['btn_link'] : site_absolute_url($d['btn_link']);
        $body .= '<p style="margin:22px 0 0"><a href="' . e($link) . '" style="display:inline-block;background:#111;color:#fff;padding:12px 22px;border-radius:8px;text-decoration:none;font-weight:bold">' . e($d['btn_text']) . '</a></p>';
    }
    return email_layout($d['subject'], $body, 'You are receiving this because you subscribed on our website. <a href="' . e($unsub) . '" style="color:#888">Unsubscribe</a>');
}

$subs = (int)db_val('SELECT COUNT(*) FROM newsletter');
$d = ['subject' => post('subject'), 'heading' => post('heading'), 'body' => post('body'), 'btn_text' => post('btn_text'), 'btn_link' => post('btn_link')];
$preview = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_csrf_or_die();
    $do = post('do');
    $err = [];
    if (strlen($d['subject']) < 3) $err[] = 'Please write a subject.';
    if (strlen($d['body']) < 5) $err[] = 'Please write the message.';
    if ($err) {
        flash('error', implode(' ', $err));
    } elseif ($do === 'preview') {
        $preview = campaign_html($d, '#');
    } elseif ($do === 'test') {
        $to = admin()['email'] ?: setting('mail_from');
        $r = filter_var($to, FILTER_VALIDATE_EMAIL) ? send_mail($to, '[TEST] ' . $d['subject'], campaign_html($d, unsubscribe_url($to))) : 'Add an email address to your profile first.';
        flash($r === true ? 'success' : 'error', $r === true ? 'Test sent to ' . e($to) . '.' : 'Test failed: ' . e($r));
    } elseif ($do === 'send') {
        if (!mailer_configured()) {
            flash('error', 'Configure Email / SMTP first.');
        } elseif ($subs === 0) {
            flash('error', 'There are no subscribers yet.');
        } else {
            @set_time_limit(0);
            $cid = db_insert('campaigns', ['subject' => $d['subject'], 'heading' => $d['heading'], 'body' => $d['body'], 'btn_text' => $d['btn_text'], 'btn_link' => $d['btn_link'], 'recipients' => $subs, 'sent_by' => admin()['id']]);
            $sent = 0; $failed = 0; $last = null;
            try {
                $m = make_mailer();
                $m->SMTPKeepAlive = true;
                foreach (db_all('SELECT email FROM newsletter ORDER BY id') as $row) {
                    $r = send_mail($row['email'], $d['subject'], campaign_html($d, unsubscribe_url($row['email'])), $m);
                    if ($r === true) $sent++; else { $failed++; $last = $r; }
                    if (($sent + $failed) % 25 === 0) db_update('campaigns', ['sent' => $sent, 'failed' => $failed], $cid);
                }
                $m->smtpClose();
            } catch (Throwable $ex) {
                $last = $ex->getMessage();
            }
            db_update('campaigns', ['sent' => $sent, 'failed' => $failed, 'last_error' => $last ? mb_substr($last, 0, 250) : null], $cid);
            log_action("Sent newsletter \"{$d['subject']}\" to $sent subscribers");
            flash($failed ? 'error' : 'success', "Newsletter sent to <b>$sent</b> subscriber(s)" . ($failed ? ", <b>$failed failed</b> — " . e($last) : '.'));
            redirect('newsletter.php');
        }
    }
}
$history = db_all('SELECT c.*, a.name FROM campaigns c LEFT JOIN admins a ON a.id=c.sent_by ORDER BY c.id DESC LIMIT 20');
admin_header('Send Newsletter', 'newsletter');
?>
<?php if (!mailer_configured()): ?><div class="alert alert-warning"><i class="bi bi-exclamation-triangle"></i> Email is not configured yet. <?php if (admin()['role'] === 'superadmin'): ?><a href="email-settings.php">Set up SMTP</a> to start sending.<?php else: ?>Ask a super admin to set up Email / SMTP.<?php endif; ?></div><?php endif; ?>
<div class="row g-3">
  <div class="col-xl-7">
    <form method="post" class="card-x"><div class="card-h"><h2>Compose</h2><span class="ms-auto text-muted small"><i class="bi bi-people"></i> <?= $subs ?> subscriber<?= $subs == 1 ? '' : 's' ?></span></div><div class="card-b">
      <?= csrf_field() ?>
      <div class="mb-3"><label class="form-label">Subject *</label><input class="form-control" name="subject" maxlength="200" required value="<?= e($d['subject']) ?>" placeholder="e.g. Admissions open for session 2026-27"></div>
      <div class="mb-3"><label class="form-label">Heading</label><input class="form-control" name="heading" maxlength="200" value="<?= e($d['heading']) ?>"></div>
      <div class="mb-3"><label class="form-label">Message *</label><textarea class="form-control" name="body" rows="10" required placeholder="Write normally. Leave a blank line between paragraphs. Links are made clickable automatically."><?= e($d['body']) ?></textarea></div>
      <div class="row g-3 mb-3"><div class="col-md-5"><label class="form-label">Button text (optional)</label><input class="form-control" name="btn_text" value="<?= e($d['btn_text']) ?>" placeholder="Apply now"></div><div class="col-md-7"><label class="form-label">Button link</label><input class="form-control" name="btn_link" value="<?= e($d['btn_link']) ?>" placeholder="admissions.php or https://…"></div></div>
      <div class="d-flex flex-wrap gap-2">
        <button class="btn btn-light border" name="do" value="preview"><i class="bi bi-eye"></i> Preview</button>
        <button class="btn btn-light border" name="do" value="test"><i class="bi bi-envelope-check"></i> Send test to me</button>
        <button class="btn btn-primary ms-auto" name="do" value="send" data-confirm="Send this newsletter to all <?= $subs ?> subscribers now?"><i class="bi bi-send"></i> Send to <?= $subs ?> subscriber<?= $subs == 1 ? '' : 's' ?></button>
      </div>
    </div></form>
  </div>
  <div class="col-xl-5">
    <?php if ($preview): ?><div class="card-x mb-3"><div class="card-h"><h2>Preview</h2></div><iframe title="Preview" style="width:100%;height:520px;border:0;border-radius:0 0 16px 16px" srcdoc="<?= e($preview) ?>"></iframe></div><?php endif; ?>
    <div class="card-x"><div class="card-h"><h2>Sent newsletters</h2></div>
      <div class="list-group list-group-flush"><?php foreach ($history as $h): ?><div class="list-group-item py-3"><div class="d-flex justify-content-between"><strong><?= e($h['subject']) ?></strong><small class="text-muted"><?= fmt_date($h['created_at'], 'd M, H:i') ?></small></div><small class="text-muted">by <?= e($h['name'] ?: '—') ?> · <span class="text-success"><?= (int)$h['sent'] ?> sent</span><?= $h['failed'] ? ' · <span class="text-danger">' . (int)$h['failed'] . ' failed</span>' : '' ?></small></div><?php endforeach; ?></div>
      <?php if (!$history): ?><div class="empty"><i class="bi bi-send"></i>No newsletters sent yet.</div><?php endif; ?>
    </div>
  </div>
</div>
<?php admin_footer();
