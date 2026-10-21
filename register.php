<?php
/**
 * MODULE 1 - Seller self-registration
 *
 * Security controls:
 *  - Role is FIXED to 'seller' on the server. The starter kit let users pick
 *    their own role (even Administrator); that field no longer exists.
 *  - Server-side validation of every field
 *  - P2: password at least 10 characters, stored with bcrypt
 *  - Parameterised queries; duplicate e-mail handled with a generic message
 */
require __DIR__ . '/lib/bootstrap.php';

const MIN_PASSWORD_LENGTH = 10;

$errors = [];
$old = ['fullname' => '', 'email' => '', 'phone' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $old['fullname'] = trim((string)($_POST['fullname'] ?? ''));
    $old['email']    = trim((string)($_POST['email'] ?? ''));
    $old['phone']    = preg_replace('/[\s-]/', '', (string)($_POST['phone'] ?? ''));
    $password        = (string)($_POST['password'] ?? '');
    $confirm         = (string)($_POST['confirm'] ?? '');

    if (!preg_match("/^[\p{L} .'\/@-]{2,100}$/u", $old['fullname'])) {
        $errors[] = 'Name must be 2-100 letters.';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || strlen($old['email']) > 150) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (!preg_match('/^(\+?60|0)1[0-9]{8,9}$/', $old['phone'])) {
        $errors[] = 'Please enter a valid Malaysian mobile number (e.g. 0123456789).';
    }
    if (strlen($password) < MIN_PASSWORD_LENGTH) {
        $errors[] = 'Password must be at least ' . MIN_PASSWORD_LENGTH . ' characters (policy P2).';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }

    if (!$errors) {
        $check = db()->prepare('SELECT 1 FROM users WHERE email = ?');
        $check->execute([$old['email']]);
        if ($check->fetch()) {
            $errors[] = 'This email cannot be used. Please use another email or log in.';
        } else {
            db()->prepare('INSERT INTO users (fullname, email, phone, password_hash, role, created_at)
                           VALUES (?, ?, ?, ?, ?, ?)')
                ->execute([$old['fullname'], $old['email'], $old['phone'],
                           password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]), 'seller', now()]);
            audit('SELLER_REGISTER', (int)db()->lastInsertId());
            header('Location: login.php?registered=1');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<?php $title = 'Seller Registration'; include __DIR__ . '/header.php'; ?>
<body class="hold-transition register-page">
<div class="register-box" style="width:420px">
  <div class="register-logo"><b>ParcelTrack</b> Lite</div>
  <div class="card card-outline card-primary">
    <div class="card-body">
      <p class="login-box-msg">Register as a Seller</p>
      <?php foreach ($errors as $err): ?>
        <div class="alert alert-danger py-2"><?= e($err) ?></div>
      <?php endforeach; ?>
      <form method="post" action="register.php" novalidate>
        <?= csrf_field() ?>
        <div class="form-group"><label>Full name</label>
          <input name="fullname" class="form-control" value="<?= e($old['fullname']) ?>" maxlength="100" required></div>
        <div class="form-group"><label>Email</label>
          <input name="email" type="email" class="form-control" value="<?= e($old['email']) ?>" maxlength="150" required></div>
        <div class="form-group"><label>Mobile number</label>
          <input name="phone" class="form-control" value="<?= e($old['phone']) ?>" maxlength="15" required></div>
        <div class="form-group"><label>Password <small class="text-muted">(min. 10 characters)</small></label>
          <input name="password" type="password" class="form-control" required></div>
        <div class="form-group"><label>Confirm password</label>
          <input name="confirm" type="password" class="form-control" required></div>
        <button class="btn btn-primary btn-block">Create seller account</button>
      </form>
      <p class="mt-3 mb-0"><a href="login.php">Already have an account? Log in</a></p>
    </div>
  </div>
</div>
</body>
</html>
