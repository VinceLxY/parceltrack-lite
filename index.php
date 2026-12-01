<?php
/**
 * Front controller (group responsibility)
 *
 * FIXES the critical starter-kit flaw:  include $_GET['page'].'.php'
 * Now only pages in the whitelist below can be loaded, and the user's role
 * is checked on the server BEFORE the page runs (P1 - least privilege).
 */
require __DIR__ . '/lib/bootstrap.php';
require_login();

// page name => [file, title, roles allowed]
const PAGES = [
    'home'            => ['home.php',            'Dashboard',          ['admin', 'seller', 'rider']],
    // Module 1 - Users (Admin) and own password (everyone)
    'manage_users'    => ['manage_users.php',    'Manage Users',       ['admin']],
    'change_password' => ['change_password.php', 'Change Password',    ['admin', 'seller', 'rider']],
    'audit_log'       => ['audit_log.php',       'Security Log',       ['admin']],
    // Module 2 - Parcel registration (Seller)
    'register_parcel' => ['register_parcel.php', 'Register Parcel',    ['seller']],
    'my_parcels'      => ['my_parcels.php',      'My Parcels',         ['seller']],
    'view_parcel'     => ['view_parcel.php',     'Parcel Details',     ['seller', 'rider', 'admin']],
    // Module 3 - Delivery (Admin / Rider)
    'assign_parcels'  => ['assign_parcels.php',  'Assign Parcels',     ['admin']],
    'rider_parcels'   => ['rider_parcels.php',   'My Deliveries',      ['rider']],
    'update_status'   => ['update_status.php',   'Update Delivery Status', ['rider']],
];

$page = $_GET['page'] ?? 'home';
if (!is_string($page) || !array_key_exists($page, PAGES)) {
    $page = 'home';
}
// M1: a rider created by the Admin must replace the temporary password before using the system
if (!empty($_SESSION['must_change_password']) && $page !== 'change_password') {
    header('Location: index.php?page=change_password');
    exit;
}
[$file, $title, $roles] = PAGES[$page];

$denied = !in_array(current_role(), $roles, true);
if ($denied) {
    audit('ACCESS_DENIED', current_user_id(), 'page=' . $page);
    http_response_code(403);
    $content = '<div class="alert alert-danger"><b>403 Forbidden.</b> Your role is not allowed to open this page.</div>';
} else {
    // Run the page first (so it can redirect after a POST), then place its output in the layout
    ob_start();
    require __DIR__ . '/pages/' . $file;
    $content = ob_get_clean();
}
$flash = flash();
?>
<!DOCTYPE html>
<html lang="en">
<?php include __DIR__ . '/header.php'; ?>
<body class="hold-transition sidebar-mini layout-fixed layout-navbar-fixed">
<div class="wrapper">
  <?php include __DIR__ . '/topbar.php'; ?>
  <?php include __DIR__ . '/sidebar.php'; ?>
  <div class="content-wrapper">
    <div class="content-header">
      <div class="container-fluid"><h1 class="m-0"><?= e($title) ?></h1></div>
    </div>
    <section class="content">
      <div class="container-fluid">
        <?php if ($flash): ?>
          <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['msg']) ?></div>
        <?php endif; ?>
        <?= $content ?>
      </div>
    </section>
  </div>
  <footer class="main-footer"><small>&copy; <?= date('Y') ?> RapidExpress Sdn. Bhd. &middot; ParcelTrack Lite</small></footer>
</div>
<?php include __DIR__ . '/footer.php'; ?>
</body>
</html>
