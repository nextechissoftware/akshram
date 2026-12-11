<?php
require_once __DIR__ . '/_init.php';
require_login();
$me = admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_csrf_or_die();
    if (post('do') === 'profile') {
        db_exec('UPDATE admins SET name=?, email=? WHERE id=?', [post('name') ?: $me['name'], post('email') ?: null, $me['id']]);
        flash('success', 'Profile updated.');
    } else {
        if (!password_verify(post('current'), $me['password_hash'])) flash('error', 'Current password is incorrect.');
        elseif (strlen(post('new')) < 8) flash('error', 'New password must be at least 8 characters.');
        elseif (post('new') !== post('confirm')) flash('error', 'Passwords do not match.');
        else {
            db_exec('UPDATE admins SET password_hash=? WHERE id=?', [password_hash(post('new'), PASSWORD_DEFAULT), $me['id']]);
            log_action('Changed password');
            flash('success', 'Password changed successfully.');
        }
    }
    redirect('profile.php');
}
admin_header('My Profile', 'profile');
?>
<div class="row g-3" style="max-width:1000px">
  <div class="col-md-6"><form method="post" class="card-x h-100"><div class="card-h"><h2>Profile</h2></div><div class="card-b">
    <?= csrf_field() ?><input type="hidden" name="do" value="profile">
    <div class="mb-3"><label class="form-label">Username</label><input class="form-control" value="<?= e($me['username']) ?>" disabled></div>
    <div class="mb-3"><label class="form-label">Name</label><input class="form-control" name="name" value="<?= e($me['name']) ?>"></div>
    <div class="mb-3"><label class="form-label">Email</label><input class="form-control" type="email" name="email" value="<?= e($me['email']) ?>"></div>
    <button class="btn btn-primary">Save</button></div></form></div>
  <div class="col-md-6"><form method="post" class="card-x h-100"><div class="card-h"><h2>Change password</h2></div><div class="card-b">
    <?= csrf_field() ?><input type="hidden" name="do" value="password">
    <div class="mb-3"><label class="form-label">Current password</label><input class="form-control" type="password" name="current" required></div>
    <div class="mb-3"><label class="form-label">New password</label><input class="form-control" type="password" name="new" required minlength="8"></div>
    <div class="mb-3"><label class="form-label">Confirm new password</label><input class="form-control" type="password" name="confirm" required minlength="8"></div>
    <button class="btn btn-primary">Update password</button></div></form></div>
</div>
<?php admin_footer();
