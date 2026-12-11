<?php
/**
 * Email helpers (PHPMailer over SMTP). Configure in Admin → Email / SMTP.
 */
require_once __DIR__ . '/PHPMailer/Exception.php';
require_once __DIR__ . '/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;

function mailer_configured()
{
    return setting('smtp_host') !== '' && setting('mail_from') !== '';
}

function make_mailer()
{
    $m = new PHPMailer(true);
    $m->isSMTP();
    $m->Host = setting('smtp_host');
    $m->Port = (int)setting('smtp_port', '587');
    $sec = setting('smtp_secure', 'tls');
    if ($sec === 'ssl') $m->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
    elseif ($sec === 'tls') $m->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    else { $m->SMTPSecure = ''; $m->SMTPAutoTLS = false; }
    $user = setting('smtp_user');
    if ($user !== '') {
        $m->SMTPAuth = true;
        $m->Username = $user;
        $m->Password = setting('smtp_pass');
    }
    $m->CharSet = 'UTF-8';
    $m->Timeout = 20;
    $m->setFrom(setting('mail_from'), setting('mail_from_name', setting('name')));
    if (setting('mail_reply_to') !== '') $m->addReplyTo(setting('mail_reply_to'));
    return $m;
}

/** Sends one email. Returns true or an error string. */
function send_mail($to, $subject, $html, $mailer = null)
{
    if (!mailer_configured()) return 'Email is not configured yet (Admin → Email / SMTP).';
    try {
        $m = $mailer ?: make_mailer();
        $m->clearAddresses();
        $m->clearCustomHeaders();
        $m->addAddress($to);
        $m->Subject = $subject;
        $m->isHTML(true);
        $m->Body = $html;
        $m->AltBody = trim(html_entity_decode(strip_tags(preg_replace('/<br\s*\/?>|<\/p>/i', "\n", $html)), ENT_QUOTES, 'UTF-8'));
        return $m->send() ? true : 'Unknown error';
    } catch (Throwable $e) {
        return $e->getMessage();
    }
}

function app_secret()
{
    $s = setting('app_secret');
    if ($s === '') {
        $s = bin2hex(random_bytes(24));
        db_exec('INSERT INTO settings (skey, svalue) VALUES ("app_secret", ?) ON DUPLICATE KEY UPDATE svalue=svalue', [$s]);
        $s = (string)db_val('SELECT svalue FROM settings WHERE skey="app_secret"');
    }
    return $s;
}

function unsubscribe_url($email)
{
    $t = substr(hash_hmac('sha256', strtolower($email), app_secret()), 0, 32);
    return site_absolute_url('unsubscribe.php?e=' . rawurlencode($email) . '&t=' . $t);
}

function unsubscribe_valid($email, $token)
{
    return is_string($token) && hash_equals(substr(hash_hmac('sha256', strtolower($email), app_secret()), 0, 32), $token);
}

function site_absolute_url($path = '')
{
    $base = setting('site_url');
    if ($base === '') {
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443);
        $base = ($https ? 'https://' : 'http://') . (isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost') . rtrim(base_url(''), '/');
    }
    return rtrim($base, '/') . '/' . ltrim($path, '/');
}

/** Branded HTML email layout (inline styles for email clients) */
function email_layout($title, $bodyHtml, $footerHtml = '')
{
    $c = setting('color_primary', function_exists('theme') ? theme('primary', '#0f766e') : '#0f766e');
    if (!preg_match('/^#[0-9a-fA-F]{6}$/', $c)) $c = '#0f766e';
    $name = e(setting('name'));
    return '<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . e($title) . '</title></head>'
        . '<body style="margin:0;padding:0;background:#f4f4f1;font-family:Arial,Helvetica,sans-serif;color:#2b2b2b">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f4f1;padding:28px 12px"><tr><td align="center">'
        . '<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:14px;overflow:hidden">'
        . '<tr><td style="background:' . $c . ';padding:22px 28px;color:#ffffff;font-size:18px;font-weight:bold">' . $name . '</td></tr>'
        . '<tr><td style="padding:30px 28px;font-size:15px;line-height:1.65">' . $bodyHtml . '</td></tr>'
        . '<tr><td style="padding:18px 28px;background:#fafaf7;border-top:1px solid #eeeeea;font-size:12px;color:#888;line-height:1.6">'
        . $name . ' · ' . e(setting('address')) . ', ' . e(setting('city')) . '<br>' . e(setting('phone')) . ' · ' . e(setting('email'))
        . ($footerHtml ? '<br>' . $footerHtml : '') . '</td></tr>'
        . '</table></td></tr></table></body></html>';
}

/** Turns plain text typed by admin into safe HTML paragraphs with clickable links */
function text_to_email_html($text)
{
    $out = '';
    foreach (preg_split('/\n\s*\n/', trim((string)$text)) as $para) {
        $p = nl2br(e(trim($para)));
        $p = preg_replace('~(https?://[^\s<]+)~', '<a href="$1" style="color:#0f766e">$1</a>', $p);
        $out .= '<p style="margin:0 0 14px">' . $p . '</p>';
    }
    return $out;
}

/** Notify the school/office about a new form submission (never breaks the page) */
function notify_admin($subject, array $fields)
{
    $to = setting('notify_email');
    if ($to === '' || !mailer_configured()) return;
    $rows = '';
    foreach ($fields as $k => $v) {
        if ($v === null || $v === '') continue;
        $rows .= '<tr><td style="padding:7px 10px;border-bottom:1px solid #eee;color:#777;width:38%">' . e($k) . '</td><td style="padding:7px 10px;border-bottom:1px solid #eee"><b>' . nl2br(e($v)) . '</b></td></tr>';
    }
    $html = email_layout($subject, '<h2 style="margin:0 0 14px;font-size:19px">' . e($subject) . '</h2><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px">' . $rows . '</table>'
        . '<p style="margin-top:20px"><a href="' . e(site_absolute_url('admin/')) . '" style="display:inline-block;background:#222;color:#fff;padding:10px 18px;border-radius:8px;text-decoration:none">Open admin panel</a></p>');
    foreach (array_filter(array_map('trim', explode(',', $to))) as $addr) {
        if (filter_var($addr, FILTER_VALIDATE_EMAIL)) @send_mail($addr, $subject, $html);
    }
}
