<?php
defined('APP_LOADED') or exit;
// The menu is for convenience only. Real access control is enforced in index.php (P1).
$menu = [
    'admin'  => [['home', 'fa-tachometer-alt', 'Dashboard'], ['assign_parcels', 'fa-user-tag', 'Assign Parcels'],
                 ['manage_users', 'fa-users-cog', 'Manage Users'], ['audit_log', 'fa-clipboard-list', 'Security Log']],
    'seller' => [['home', 'fa-tachometer-alt', 'Dashboard'], ['register_parcel', 'fa-plus-square', 'Register Parcel'],
                 ['my_parcels', 'fa-box', 'My Parcels']],
    'rider'  => [['home', 'fa-tachometer-alt', 'Dashboard'], ['rider_parcels', 'fa-motorcycle', 'My Deliveries']],
];
$active = $_GET['page'] ?? 'home';
?>
<aside class="main-sidebar sidebar-dark-primary elevation-4">
  <a href="index.php" class="brand-link"><span class="brand-text font-weight-light ml-3"><b>RapidExpress</b></span></a>
  <div class="sidebar">
    <nav class="mt-2">
      <ul class="nav nav-pills nav-sidebar flex-column">
        <?php foreach ($menu[current_role()] ?? [] as [$p, $icon, $label]): ?>
          <li class="nav-item">
            <a href="index.php?page=<?= e($p) ?>" class="nav-link <?= $active === $p ? 'active' : '' ?>">
              <i class="nav-icon fas <?= e($icon) ?>"></i><p><?= e($label) ?></p>
            </a>
          </li>
        <?php endforeach; ?>
        <li class="nav-item">
          <a href="track.php" class="nav-link" target="_blank"><i class="nav-icon fas fa-search-location"></i><p>Public Tracking</p></a>
        </li>
      </ul>
    </nav>
  </div>
</aside>
