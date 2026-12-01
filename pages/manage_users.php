<?php
/**
 * MODULE 1 - Admin manages user accounts
 *
 *  - Admin creates RIDER accounts (role fixed to 'rider' on the server; the form cannot choose it)
 *    with a temporary password; the rider must change it at first login (P2)
 *  - Admin disables / enables accounts (P1: rider leaves -> account disabled; P5: compromised
 *    account locked). A disabled user is logged out on their very next request.
 *  - Admin unlocks accounts locked after 5 failed logins
 *  - Admin cannot disable their own account (prevents locking everyone out)
 *  - Every action logged (P5); passwords never logged
 *  - Only Admin (index.php + require_role); CSRF token; parameterised queries
 */
defined('APP_LOADED') or exit;
require_role('admin');

$errors = [];
$old = ['fullname' => '', 'email' => '', 'phone' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'create_rider') {
        $old['fullname'] = trim((string)($_POST['fullname'] ?? ''));
        $old['email']    = trim((string)($_POST['email'] ?? ''));
        $old['phone']    = preg_replace('/[\s-]/', '', (string)($_POST['phone'] ?? ''));
        $password        = (string)($_POST['password'] ?? '');

        if (!preg_match("/^[\p{L} .'\/@-]{2,100}$/u", $old['fullname'])) {
            $errors[] = 'Name must be 2-100 letters.';
        }
        if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || strlen($old['email']) > 150) {
            $errors[] = 'Please enter a valid email address.';
        }
        if (!preg_match('/^(\+?60|0)1[0-9]{8,9}$/', $old['phone'])) {
            $errors[] = 'Please enter a valid Malaysian mobile number (e.g. 0123456789).';
        }
        if ($p = password_problem($password, $old['email'])) {
            $errors[] = $p;
        }
        if (!$errors) {
            $check = db()->prepare('SELECT 1 FROM users WHERE email = ?');
            $check->execute([$old['email']]);
            if ($check->fetch()) {
                $errors[] = 'This email is already registered.';
            } else {
                db()->prepare("INSERT INTO users (fullname, email, phone, password_hash, role, must_change_password, created_at)
                               VALUES (?, ?, ?, ?, 'rider', 1, ?)")
                    ->execute([$old['fullname'], $old['email'], $old['phone'], hash_password($password), now()]);
                audit('USER_CREATE', current_user_id(), 'rider id=' . db()->lastInsertId());
                flash('Rider account created. The rider must change the temporary password at first login.');
                header('Location: index.php?page=manage_users');
                exit;
            }
        }
    } elseif (in_array($action, ['disable', 'enable', 'unlock'], true)) {
        $uid = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$uid || $uid === current_user_id()) {
            flash('You cannot change your own account here.', 'danger');
        } else {
            $sql = [
                'disable' => "UPDATE users SET status = 'disabled' WHERE id = ?",
                'enable'  => "UPDATE users SET status = 'active', failed_attempts = 0, locked_until = NULL WHERE id = ?",
                'unlock'  => 'UPDATE users SET failed_attempts = 0, locked_until = NULL WHERE id = ?',
            ][$action];
            $st = db()->prepare($sql);
            $st->execute([$uid]);
            if ($st->rowCount() === 1 || $action === 'unlock') {
                audit('USER_' . strtoupper($action), current_user_id(), 'user id=' . $uid);
                flash('Account ' . ($action === 'disable' ? 'disabled' : ($action === 'enable' ? 'enabled' : 'unlocked')) . '.');
            }
        }
        header('Location: index.php?page=manage_users');
        exit;
    }
}

$role = $_GET['role'] ?? '';
$sql = 'SELECT id, fullname, email, phone, role, status, locked_until, must_change_password, created_at FROM users';
$params = [];
if (in_array($role, ['admin', 'seller', 'rider'], true)) {
    $sql .= ' WHERE role = ?';
    $params[] = $role;
}
$sql .= ' ORDER BY role, fullname';
$st = db()->prepare($sql);
$st->execute($params);
$users = $st->fetchAll();
?>
<div class="row">
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header">
        <h3 class="card-title">All accounts</h3>
        <div class="card-tools">
          <?php foreach (['' => 'All', 'admin' => 'Admins', 'seller' => 'Sellers', 'rider' => 'Riders'] as $k => $label): ?>
            <a href="index.php?page=manage_users<?= $k ? '&amp;role=' . $k : '' ?>" class="btn btn-sm <?= $role === $k ? 'btn-primary' : 'btn-outline-secondary' ?>"><?= $label ?></a>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="card-body p-0">
        <table class="table table-sm table-striped mb-0">
          <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th style="width:200px"></th></tr></thead>
          <tbody>
          <?php foreach ($users as $u):
              $locked = $u['locked_until'] !== null && strtotime($u['locked_until']) > time(); ?>
            <tr>
              <td><?= e($u['fullname']) ?></td>
              <td><?= e($u['email']) ?></td>
              <td><?= e(ucfirst($u['role'])) ?></td>
              <td>
                <?= $u['status'] === 'active' ? '<span class="badge badge-success">Active</span>' : '<span class="badge badge-dark">Disabled</span>' ?>
                <?= $locked ? '<span class="badge badge-danger">Locked</span>' : '' ?>
                <?= (int)$u['must_change_password'] ? '<span class="badge badge-warning">Temp password</span>' : '' ?>
              </td>
              <td>
                <?php if ((int)$u['id'] !== current_user_id()): ?>
                  <form method="post" action="index.php?page=manage_users" class="d-inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                    <?php if ($u['status'] === 'active'): ?>
                      <button name="action" value="disable" class="btn btn-xs btn-outline-danger">Disable</button>
                    <?php else: ?>
                      <button name="action" value="enable" class="btn btn-xs btn-outline-success">Enable</button>
                    <?php endif; ?>
                    <?php if ($locked): ?>
                      <button name="action" value="unlock" class="btn btn-xs btn-outline-primary">Unlock</button>
                    <?php endif; ?>
                  </form>
                <?php else: ?>
                  <span class="text-muted small">(you)</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="card card-primary card-outline">
      <div class="card-header"><h3 class="card-title">Create rider account</h3></div>
      <div class="card-body">
        <?php foreach ($errors as $err): ?>
          <div class="alert alert-danger py-2"><?= e($err) ?></div>
        <?php endforeach; ?>
        <form method="post" action="index.php?page=manage_users" novalidate>
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="create_rider">
          <div class="form-group"><label>Full name</label>
            <input name="fullname" class="form-control" value="<?= e($old['fullname']) ?>" maxlength="100" required></div>
          <div class="form-group"><label>Email</label>
            <input name="email" type="email" class="form-control" value="<?= e($old['email']) ?>" maxlength="150" required></div>
          <div class="form-group"><label>Mobile number</label>
            <input name="phone" class="form-control" value="<?= e($old['phone']) ?>" maxlength="15" required></div>
          <div class="form-group"><label>Temporary password <small class="text-muted">(min. 10)</small></label>
            <input name="password" type="password" class="form-control" autocomplete="new-password" required></div>
          <button class="btn btn-primary btn-block"><i class="fas fa-user-plus"></i> Create rider</button>
        </form>
      </div>
    </div>
  </div>
</div>
