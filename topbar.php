<?php defined('APP_LOADED') or exit; ?>
<nav class="main-header navbar navbar-expand navbar-dark navbar-primary">
  <ul class="navbar-nav">
    <li class="nav-item"><a class="nav-link" data-widget="pushmenu" href="#" role="button"><i class="fas fa-bars"></i></a></li>
    <li class="nav-item"><a class="nav-link" href="index.php"><b>ParcelTrack Lite</b></a></li>
  </ul>
  <ul class="navbar-nav ml-auto">
    <li class="nav-item d-none d-sm-block">
      <span class="nav-link"><i class="fas fa-user"></i> <?= e($_SESSION['fullname']) ?> (<?= e(ucfirst(current_role())) ?>)</span>
    </li>
    <li class="nav-item">
      <a class="nav-link" href="index.php?page=change_password"><i class="fas fa-key"></i> <span class="d-none d-md-inline">Change password</span></a>
    </li>
    <li class="nav-item">
      <form method="post" action="logout.php" class="m-0">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-link nav-link"><i class="fas fa-sign-out-alt"></i> Logout</button>
      </form>
    </li>
  </ul>
</nav>
