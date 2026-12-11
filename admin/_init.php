<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once __DIR__ . '/_modules.php';

function admin()
{
    static $a = false;
    if ($a === false) {
        $a = !empty($_SESSION['admin_id']) ? db_one('SELECT * FROM admins WHERE id=? AND is_active=1', [$_SESSION['admin_id']]) : null;
    }
    return $a;
}

function require_login()
{
    if (!admin()) redirect(base_url('admin/login.php'));
    // idle timeout 2h
    if (!empty($_SESSION['admin_seen']) && time() - $_SESSION['admin_seen'] > 7200) {
        session_destroy();
        redirect(base_url('admin/login.php?timeout=1'));
    }
    $_SESSION['admin_seen'] = time();
}

function require_super()
{
    if (admin()['role'] !== 'superadmin') {
        flash('error', 'Only a super admin can access that page.');
        redirect(base_url('admin/index.php'));
    }
}

function log_action($msg)
{
    try { db_insert('activity_log', ['admin_id' => admin() ? admin()['id'] : null, 'action' => mb_substr($msg, 0, 255), 'ip' => client_ip()]); } catch (Throwable $e) {}
}

function admin_header($title, $active = '')
{
    global $ADMIN_TITLE, $ADMIN_ACTIVE;
    $ADMIN_TITLE = $title;
    $ADMIN_ACTIVE = $active;
    include __DIR__ . '/_header.php';
}

function admin_footer()
{
    include __DIR__ . '/_footer.php';
}

function admin_csrf_or_die()
{
    if (!csrf_ok()) {
        flash('error', 'Security token expired. Please try again.');
        redirect($_SERVER['REQUEST_URI']);
    }
}

function enquiry_statuses()
{
    return ['new' => ['New', 'primary'], 'contacted' => ['Contacted', 'info'], 'proposal_sent' => ['Proposal sent', 'warning'], 'in_progress' => ['In progress', 'secondary'], 'completed' => ['Completed', 'success'], 'closed' => ['Closed', 'dark']];
}
function status_pill($s)
{
    $m = enquiry_statuses();
    $x = isset($m[$s]) ? $m[$s] : [$s, 'light'];
    return '<span class="badge text-bg-' . $x[1] . '">' . e($x[0]) . '</span>';
}
