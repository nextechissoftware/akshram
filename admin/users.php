<?php
require_once __DIR__ . '/_init.php';
require_login();
require_super();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_csrf_or_die();
    if (post('do') === 'add') {
        $u = post('username'); $pw = post('password');
        if (!preg_match('/^[a-zA-Z0-9_.]{3,40}$/', $u)) flash('error', 'Username: 3-40 letters, numbers, _ or .');
        elseif (strlen($pw) < 8) flash('error', 'Password must be at least 8 characters.');
        elseif (db_val('SELECT id FROM admins WHERE username=?', [$u])) flash('error', 'Username already exists.');
        else {
            db_insert('admins', ['name' => post('name') ?: $u, 'username' => $u, 'email' => post('email') ?: null, 'password_hash' => password_hash($pw, PASSWORD_DEFAULT), 'role' => post('role') === 'superadmin' ? 'superadmin' : 'editor']);
            log_action("Created admin user $u");
            flash('success', 'User created.');
        }
    } elseif (post('do') === 'toggle' && (int)post('id') !== (int)admin()['id']) {
        db_exec('UPDATE admins SET is_active=1-is_active WHERE id=?', [(int)post('id')]);
        flash('success', 'User updated.');
    } elseif (post('do') === 'delete' && (int)post('id') !== (int)admin()['id']) {
        db_exec('DELETE FROM admins WHERE id=?', [(int)post('id')]);
        flash('success', 'User deleted.');
    }
    redirect('users.php');
}
$rows = db_all('SELECT * FROM admins ORDER BY id');
admin_header('Admin Users', 'users');
?>
<div class="row g-3">
  <div class="col-lg-8"><div class="card-x"><table class="table table-x mb-0"><thead><tr><th>User</th><th>Role</th><th>Last login</th><th>Status</th><th></th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?><tr>
    <td><strong><?= e($r['name']) ?></strong><div class="small text-muted">@<?= e($r['username']) ?> <?= e($r['email']) ?></div></td>
    <td><span class="badge text-bg-<?= $r['role'] === 'superadmin' ? 'dark' : 'light' ?>"><?= e($r['role']) ?></span></td>
    <td class="small"><?= $r['last_login'] ? fmt_date($r['last_login'], 'd M Y, H:i') : 'Never' ?></td>
    <td><?= $r['is_active'] ? '<span class="badge text-bg-success">Active</span>' : '<span class="badge text-bg-secondary">Disabled</span>' ?></td>
    <td class="text-end text-nowrap"><?php if ((int)$r['id'] !== (int)admin()['id']): ?>
      <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="do" value="toggle"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-sm btn-light border"><?= $r['is_active'] ? 'Disable' : 'Enable' ?></button></form>
      <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-sm btn-light border text-danger" data-confirm="Delete this user?"><i class="bi bi-trash"></i></button></form>
    <?php else: ?><span class="small text-muted">You</span><?php endif; ?></td>
  </tr><?php endforeach; ?></tbody></table></div></div>
  <div class="col-lg-4"><form method="post" class="card-x"><div class="card-h"><h2>Add user</h2></div><div class="card-b">
    <?= csrf_field() ?><input type="hidden" name="do" value="add">
    <div class="mb-2"><label class="form-label">Full name</label><input class="form-control" name="name"></div>
    <div class="mb-2"><label class="form-label">Username *</label><input class="form-control" name="username" required></div>
    <div class="mb-2"><label class="form-label">Email</label><input type="email" class="form-control" name="email"></div>
    <div class="mb-2"><label class="form-label">Password * (min 8)</label><input type="password" class="form-control" name="password" required minlength="8"></div>
    <div class="mb-3"><label class="form-label">Role</label><select class="form-select" name="role"><option value="editor">Editor (content only)</option><option value="superadmin">Super admin</option></select></div>
    <button class="btn btn-primary w-100">Create user</button>
  </div></form></div>
</div>
<?php admin_footer();
