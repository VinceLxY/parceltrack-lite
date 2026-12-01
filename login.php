<?php
/**
 * MODULE 1 - Login (Seller, Rider, Admin)
 *
 * Security controls:
 *  - Parameterised query (no SQL injection, e.g. ' OR '1'='1' -- )
 *  - bcrypt password verification (password_verify), replacing MD5
 *  - Account lockout: 5 failed attempts -> locked 15 minutes (brute force)
 *  - Session ID regenerated on login (session fixation)
 *  - Disabled accounts cannot log in (P1: rider leaves -> account disabled)
 *  - Generic error message; logins / failed logins logged without passwords (P5)
 *  - CSRF token on the form
 */
require __DIR__ . '/lib/bootstrap.php';

const MAX_FAILED_ATTEMPTS = 5;
const LOCKOUT_MINUTES     = 15;

if (current_user_id() !== null) {
    header('Location: index.php');
    exit;
}

$error = null;
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email    = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    $stmt = db()->prepare('SELECT id, fullname, password_hash, role, status, failed_attempts, locked_until
                           FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && $user['locked_until'] !== null && strtotime($user['locked_until']) > time()) {
        audit('LOGIN_LOCKED', (int)$user['id'], 'login attempt while locked');
        $error = 'Too many failed attempts. This account is locked for ' . LOCKOUT_MINUTES . ' minutes.';
    } elseif ($user && $user['status'] === 'active' && password_verify($password, $user['password_hash'])) {
        // Success
        db()->prepare('UPDATE users SET failed_attempts = 0, locked_until = NULL WHERE id = ?')
            ->execute([$user['id']]);
        session_regenerate_id(true);                       // prevent session fixation
        $_SESSION['user_id']   = (int)$user['id'];
        $_SESSION['fullname']  = $user['fullname'];
        $_SESSION['role']      = $user['role'];
        $_SESSION['last_seen'] = time();
        unset($_SESSION['csrf']);
        audit('LOGIN_OK', (int)$user['id'], 'role=' . $user['role']);
        header('Location: index.php');
        exit;
    } else {
        if (!$user) {
            // Same work as a real check so response time does not reveal valid emails
            password_verify($password, '$2y$12$ijGVvIiRDPZJZxRmwG9UfO8x.atVobCue6T6vjFhYVG4SSrOdlSku');
            audit('LOGIN_FAIL', null, 'unknown account');
        } else {
            $fails  = (int)$user['failed_attempts'] + 1;
            $locked = $fails >= MAX_FAILED_ATTEMPTS ? date('Y-m-d H:i:s', time() + LOCKOUT_MINUTES * 60) : null;
            db()->prepare('UPDATE users SET failed_attempts = ?, locked_until = ? WHERE id = ?')
                ->execute([$locked ? 0 : $fails, $locked, $user['id']]);
            audit('LOGIN_FAIL', (int)$user['id'], 'attempt ' . $fails . ($locked ? ' -> account locked' : ''));
        }
        $error = 'Invalid email or password.';             // generic message
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<?php $title = 'Login'; include __DIR__ . '/header.php'; ?>
<body class="hold-transition login-page">
<div class="login-box">
  <div class="login-logo"><b>ParcelTrack</b> Lite</div>
  <div class="card card-outline card-primary">
    <div class="card-body login-card-body">
      <p class="login-box-msg">Sign in as Seller, Rider or Admin</p>
      <?php if (isset($_GET['timeout'])): ?>
        <div class="alert alert-warning">Your session expired. Please log in again.</div>
      <?php endif; ?>
      <?php if (isset($_GET['disabled'])): ?>
        <div class="alert alert-warning">Your account is not active. Please contact the administrator.</div>
      <?php endif; ?>
      <?php if (isset($_GET['registered'])): ?>
        <div class="alert alert-success">Seller account created. You can now log in.</div>
      <?php endif; ?>
      <?php if ($error): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
      <?php endif; ?>
      <form method="post" action="login.php" autocomplete="off">
        <?= csrf_field() ?>
        <div class="form-group">
          <label for="email">Email</label>
          <input type="text" id="email" name="email" class="form-control" value="<?= e($email) ?>" required maxlength="150">
        </div>
        <div class="form-group">
          <label for="password">Password</label>
          <input type="password" id="password" name="password" class="form-control" required>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Login</button>
      </form>
      <hr>
      <p class="mb-1"><a href="register.php">New seller? Create an account</a></p>
      <p class="mb-0"><a href="track.php">Track a parcel (no login needed)</a></p>
    </div>
  </div>
</div>
<?php include __DIR__ . '/footer.php'; ?>
</body>
</html>
