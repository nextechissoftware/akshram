<?php
/* ------------------------------------------------------------------
 * Shared helpers
 * ------------------------------------------------------------------ */

function e($v)
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

/** Base URL of the site (works in any sub-folder, e.g. http://localhost/my-school) */
function base_url($path = '')
{
    static $base = null;
    if ($base === null) {
        $script = str_replace('\\', '/', (string)realpath($_SERVER['SCRIPT_FILENAME']));
        $root   = str_replace('\\', '/', ROOT);
        $rel    = substr(dirname($script), strlen($root));           // '' or '/admin'
        $base   = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
        if ($rel !== '' && $rel !== false && substr($base, -strlen($rel)) === $rel) {
            $base = substr($base, 0, -strlen($rel));
        }
    }
    $path = preg_replace('~(^|/)index\.php(?=$|[?#])~', '$1', ltrim((string)$path, '/'));
    $path = preg_replace('~\.php(?=$|[?#])~', '', $path);
    return $base . '/' . $path;
}

function asset($path)
{
    return base_url('assets/' . ltrim($path, '/'));
}

/** Resolves an image stored in DB: either uploads/... or assets/... or absolute URL */
function img_url($path, $fallback = 'assets/img/class1.jpg')
{
    if (!$path) $path = $fallback;
    if (preg_match('~^https?://~', $path)) return $path;
    return base_url($path);
}

/** Settings: DB values override config/school.json defaults */
function setting($key, $default = '')
{
    global $SCHOOL;
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        if (db()) {
            try {
                foreach (db_all('SELECT `skey`,`svalue` FROM settings') as $r) $cache[$r['skey']] = $r['svalue'];
            } catch (Throwable $e) {
            }
        }
    }
    if (isset($cache[$key]) && $cache[$key] !== '') return $cache[$key];
    if (isset($SCHOOL[$key]) && !is_array($SCHOOL[$key])) return $SCHOOL[$key];
    return $default;
}

function school($key, $default = '')
{
    global $SCHOOL;
    return isset($SCHOOL[$key]) ? $SCHOOL[$key] : $default;
}

function theme($key, $default = '')
{
    global $THEME;
    return isset($THEME[$key]) ? $THEME[$key] : $default;
}

function theme_file($file)
{
    return ROOT . '/theme/' . $file;
}

function section($name, array $vars = [])
{
    extract($vars);
    $f = ROOT . '/theme/sections/' . $name . '.php';
    if (!is_file($f)) $f = ROOT . '/includes/sections/' . $name . '.php';
    include $f;
}

function redirect($url)
{
    header('Location: ' . $url);
    exit;
}

function flash($type = null, $msg = null)
{
    if ($type !== null) {
        $_SESSION['_flash'][] = [$type, $msg];
        return null;
    }
    $f = isset($_SESSION['_flash']) ? $_SESSION['_flash'] : [];
    unset($_SESSION['_flash']);
    return $f;
}

function csrf_token()
{
    if (empty($_SESSION['_csrf'])) $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['_csrf'];
}

function csrf_field()
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">'
        . '<div class="hp-field" aria-hidden="true" style="position:absolute!important;left:-10000px!important;top:auto;width:1px;height:1px;overflow:hidden"><input type="text" name="website_url" value="" tabindex="-1" autocomplete="off"></div>';
}

/** Validates CSRF + honeypot. Returns true when the POST is legit. */
function csrf_ok()
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') return false;
    if (!empty($_POST['website_url'])) return false; // bot filled the honeypot
    $t = isset($_POST['_csrf']) ? $_POST['_csrf'] : '';
    return is_string($t) && hash_equals(csrf_token(), $t);
}

/** Simple per-session throttle for public forms */
function throttle($key, $seconds = 20)
{
    $k = '_th_' . $key;
    if (!empty($_SESSION[$k]) && time() - $_SESSION[$k] < $seconds) return false;
    $_SESSION[$k] = time();
    return true;
}

function post($k, $default = '')
{
    return isset($_POST[$k]) && is_string($_POST[$k]) ? trim($_POST[$k]) : $default;
}

function get($k, $default = '')
{
    return isset($_GET[$k]) && is_string($_GET[$k]) ? trim($_GET[$k]) : $default;
}

function fmt_date($d, $f = 'd M Y')
{
    if (!$d || $d === '0000-00-00') return '';
    $t = strtotime($d);
    return $t ? date($f, $t) : '';
}

function excerpt($text, $len = 140)
{
    $text = trim(preg_replace('/\s+/', ' ', strip_tags((string)$text)));
    if (function_exists('mb_strlen') && mb_strlen($text) > $len) return rtrim(mb_substr($text, 0, $len)) . '…';
    if (strlen($text) > $len) return rtrim(substr($text, 0, $len)) . '…';
    return $text;
}

function slugify($s)
{
    $s = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $s), '-'));
    return $s ?: 'item';
}

function initials($name)
{
    $p = preg_split('/\s+/', trim(preg_replace('/^(Dr|Mr|Mrs|Ms|Prof)\.?\s+/i', '', $name)));
    $i = strtoupper(substr($p[0], 0, 1) . (count($p) > 1 ? substr(end($p), 0, 1) : ''));
    return $i ?: '?';
}

/**
 * Secure upload helper. Returns relative path (uploads/<dir>/file.ext) or null.
 * Throws RuntimeException with a user-friendly message on invalid files.
 */
function upload_file($field, $dir, $kinds = 'image', $maxMb = 5)
{
    if (empty($_FILES[$field]) || !is_array($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) return null;
    $f = $_FILES[$field];
    if ($f['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Upload failed (code ' . (int)$f['error'] . ').');
    if ($f['size'] > $maxMb * 1024 * 1024) throw new RuntimeException("File is larger than {$maxMb} MB.");
    $allowed = [
        'image' => ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'gif' => 'image/gif'],
        'doc'   => ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
                    'doc' => 'application/msword', 'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
    ];
    $map = $allowed[$kinds];
    $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    if (!isset($map[$ext])) throw new RuntimeException('File type .' . $ext . ' is not allowed.');
    if (function_exists('finfo_open')) {
        $mime = finfo_file(finfo_open(FILEINFO_MIME_TYPE), $f['tmp_name']);
        $okMimes = array_values($map);
        $okMimes[] = 'application/zip'; // docx is a zip
        $okMimes[] = 'application/octet-stream';
        if (!in_array($mime, $okMimes, true)) throw new RuntimeException('File content does not match its type.');
    }
    $target = ROOT . '/uploads/' . $dir;
    if (!is_dir($target)) @mkdir($target, 0775, true);
    $name = date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], $target . '/' . $name)) throw new RuntimeException('Could not save the uploaded file. Check folder permissions for /uploads.');
    return 'uploads/' . $dir . '/' . $name;
}

function nav_items()
{
    return [
        ['index.php', 'Home', 'home'],
        ['about.php', 'About', 'about', [
            ['about.php', 'Our Story'],
            ['about.php#leadership', 'Leadership'],
            ['faculty.php', 'Faculty'],
            ['disclosure.php', 'Mandatory Disclosure'],
        ]],
        ['academics.php', 'Academics', 'academics', [
            ['academics.php', 'Programs'],
            ['achievements.php', 'Achievements'],
            ['downloads.php', 'Downloads'],
        ]],
        ['admissions.php', 'Admissions', 'admissions'],
        ['gallery.php', 'Gallery', 'gallery'],
        ['events.php', 'Events', 'events', [
            ['events.php', 'Events'],
            ['notices.php', 'Notice Board'],
        ]],
        ['careers.php', 'Careers', 'careers'],
        ['contact.php', 'Contact', 'contact'],
    ];
}

function is_active($key)
{
    global $PAGE;
    return isset($PAGE['key']) && $PAGE['key'] === $key;
}

function phone_link($p)
{
    return 'tel:' . preg_replace('/[^0-9+]/', '', $p);
}

function wa_link($p, $text = '')
{
    $n = preg_replace('/[^0-9]/', '', $p);
    if (strlen($n) === 10) $n = '91' . $n;
    return 'https://wa.me/' . $n . ($text ? '?text=' . rawurlencode($text) : '');
}

/** Dynamic CSS variables from theme.json, overridable from admin settings */
function theme_css_vars()
{
    $vars = [
        '--primary'   => setting('color_primary', theme('primary', '#1d4ed8')),
        '--secondary' => setting('color_secondary', theme('secondary', '#0f172a')),
        '--accent'    => setting('color_accent', theme('accent', '#f59e0b')),
        '--font-head' => theme('font_head_css', "'Poppins', sans-serif"),
        '--font-body' => theme('font_body_css', "'Inter', sans-serif"),
    ];
    $out = ':root{';
    foreach ($vars as $k => $v) $out .= $k . ':' . preg_replace('/[^#a-zA-Z0-9\'", .\-()%]/', '', $v) . ';';
    return $out . '}';
}

function star_rating($n)
{
    $n = max(0, min(5, (int)$n));
    return str_repeat('<i class="bi bi-star-fill"></i>', $n) . str_repeat('<i class="bi bi-star"></i>', 5 - $n);
}

/** Next application number like SVA-2026-00042 */
function next_application_no()
{
    $prefix = strtoupper(school('code_prefix', 'SCH')) . '-' . date('Y') . '-';
    $n = (int)db_val('SELECT COUNT(*) FROM admissions WHERE YEAR(created_at)=YEAR(CURDATE())') + 1;
    do {
        $no = $prefix . str_pad((string)$n, 5, '0', STR_PAD_LEFT);
        $n++;
    } while (db_val('SELECT id FROM admissions WHERE application_no=?', [$no]));
    return $no;
}

function client_ip()
{
    return substr(isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '', 0, 45);
}

function render_flash()
{
    foreach (flash() as $f) {
        $cls = $f[0] === 'error' ? 'danger' : ($f[0] === 'success' ? 'success' : 'info');
        echo '<div class="alert alert-' . $cls . ' alert-dismissible fade show" role="alert">' . $f[1]
            . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
    }
}
