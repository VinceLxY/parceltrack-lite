<?php
/**
 * MODULE 1 - Change password (all roles)
 *
 * Security controls:
 *  - Current password must be verified first (a stolen open session cannot silently change it)
 *  - P2: new password at least 10 characters, different from the current one and the email
 *  - Stored as bcrypt; session ID regenerated after the change
 *  - Logged as PASSWORD_CHANGE without any password (P5)
 *  - Riders created by Admin are sent here until they replace the temporary password
 */
defined('APP_LOADED') or exit;
require_login();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $current = (string)($_POST['current'] ?? '');
    $new     = (string)($_POST['new'] ?? '');
    $confirm = (string)($_POST['confirm'] ?? '');

    $st = db()->prepare('SELECT email, password_hash FROM users WHERE id = ?');
    $st->execute([current_user_id()]);
    $u = $st->fetch();

    if (!password_verify($current, $u['password_hash'])) {
        audit('PASSWORD_CHANGE_FAIL', current_user_id(), 'wrong current password');
        $errors[] = 'Current password is incorrect.';
    } elseif ($p = password_problem($new, $u['email'])) {
        $errors[] = $p;
    } elseif ($new !== $confirm) {
        $errors[] = 'New passwords do not match.';
    } elseif (password_verify($new, $u['password_hash'])) {
        $errors[] = 'New password must be different from the current password.';
    } else {
        db()->prepare('UPDATE users SET password_hash = ?, must_change_password = 0 WHERE id = ?')
            ->execute([hash_password($new), current_user_id()]);
        session_regenerate_id(true);
        audit('PASSWORD_CHANGE', current_user_id());
        flash('Password changed.');
        header('Location: index.php');
        exit;
    }
}
?>
<div class="row"><div class="col-lg-5">
<?php if (!empty($_SESSION['must_change_password'])): ?>
  <div class="alert alert-warning">You are using a temporary password. Please choose your own password to continue.</div>
<?php endif; ?>
<div class="card card-primary card-outline">
  <div class="card-body">
    <?php foreach ($errors as $err): ?>
      <div class="alert alert-danger py-2"><?= e($err) ?></div>
    <?php endforeach; ?>
    <form method="post" action="index.php?page=change_password" autocomplete="off">
      <?= csrf_field() ?>
      <div class="form-group"><label>Current password</label>
        <input name="current" type="password" class="form-control" required></div>
      <div class="form-group"><label>New password <small class="text-muted">(min. 10 characters)</small></label>
        <input name="new" type="password" class="form-control" autocomplete="new-password" required></div>
      <div class="form-group"><label>Confirm new password</label>
        <input name="confirm" type="password" class="form-control" autocomplete="new-password" required></div>
      <button class="btn btn-primary"><i class="fas fa-key"></i> Change password</button>
    </form>
  </div>
</div>
</div></div>
