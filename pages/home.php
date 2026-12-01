<?php
/**
 * MODULE 3 - Dashboard
 *  - Admin : summary of ALL parcels by status; click a box to list the parcels with that status
 *  - Seller: counts of own parcels only
 *  - Rider : counts of assigned parcels only
 * Each query is filtered on the server by the logged-in user's role and ID (P1).
 */
defined('APP_LOADED') or exit;
require_login();

$sql = 'SELECT current_status, COUNT(*) AS n FROM parcels';
$params = [];
if (current_role() === 'seller') {
    $sql .= ' WHERE seller_id = ?';
    $params[] = current_user_id();
} elseif (current_role() === 'rider') {
    $sql .= ' WHERE rider_id = ?';
    $params[] = current_user_id();
}
$sql .= ' GROUP BY current_status';
$stmt = db()->prepare($sql);
$stmt->execute($params);

$counts = array_fill_keys(PARCEL_STATUSES, 0);
foreach ($stmt->fetchAll() as $r) {
    $counts[$r['current_status']] = (int)$r['n'];
}
$total = array_sum($counts);

$boxes = [
    'Registered'       => ['bg-secondary', 'fa-box'],
    'Assigned'         => ['bg-info',      'fa-user-tag'],
    'Out for Delivery' => ['bg-warning',   'fa-shipping-fast'],
    'Delivered'        => ['bg-success',   'fa-check-circle'],
    'Failed'           => ['bg-danger',    'fa-times-circle'],
];
$scope = ['admin' => 'All parcels', 'seller' => 'Your parcels', 'rider' => 'Parcels assigned to you'][current_role()];
$isAdmin = current_role() === 'admin';

// Admin only: list of parcels for one status. The value must be one of the 5 known statuses.
$filter = $_GET['status'] ?? null;
if (!$isAdmin || !in_array($filter, PARCEL_STATUSES, true)) {
    $filter = null;
}
?>
<p class="text-muted">Welcome, <?= e($_SESSION['fullname']) ?>. <?= e($scope) ?>: <b><?= $total ?></b></p>
<div class="row">
  <?php foreach ($boxes as $status => [$bg, $icon]): ?>
    <div class="col-12 col-sm-6 col-lg">
      <div class="small-box <?= $bg ?>">
        <div class="inner"><h3><?= $counts[$status] ?></h3><p><?= e($status) ?></p></div>
        <div class="icon"><i class="fas <?= $icon ?>"></i></div>
        <?php if ($isAdmin): ?>
          <a href="index.php?page=home&amp;status=<?= urlencode($status) ?>" class="small-box-footer">View list <i class="fas fa-arrow-circle-right"></i></a>
        <?php endif; ?>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<?php if ($filter):
    $list = db()->prepare('SELECT p.id, p.tracking_no, p.created_at, s.fullname AS seller, r.fullname AS rider
                           FROM parcels p JOIN users s ON s.id = p.seller_id LEFT JOIN users r ON r.id = p.rider_id
                           WHERE p.current_status = ? ORDER BY p.created_at DESC');
    $list->execute([$filter]);
    $rows = $list->fetchAll();
?>
<div class="card">
  <div class="card-header"><h3 class="card-title">Parcels: <?= status_badge($filter) ?></h3>
    <div class="card-tools"><a href="index.php?page=home" class="btn btn-tool"><i class="fas fa-times"></i></a></div></div>
  <div class="card-body p-0">
    <table class="table table-sm mb-0">
      <thead><tr><th>Tracking no.</th><th>Seller</th><th>Rider</th><th>Registered</th></tr></thead>
      <tbody>
      <?php if (!$rows): ?><tr><td colspan="4" class="text-center text-muted">None.</td></tr><?php endif; ?>
      <?php foreach ($rows as $r): ?>
        <tr><td><a class="tracking-no" href="index.php?page=view_parcel&amp;id=<?= (int)$r['id'] ?>"><?= e($r['tracking_no']) ?></a></td>
            <td><?= e($r['seller']) ?></td><td><?= e($r['rider'] ?? '-') ?></td><td><?= e($r['created_at']) ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<?php if ($isAdmin):
    $logs = db()->query('SELECT l.created_at, l.event, l.detail, l.ip_address, u.email
                         FROM audit_log l LEFT JOIN users u ON u.id = l.user_id
                         ORDER BY l.id DESC LIMIT 10')->fetchAll();
?>
<div class="card">
  <div class="card-header"><h3 class="card-title">Recent security log (P5)</h3>
    <div class="card-tools"><a href="index.php?page=audit_log" class="btn btn-sm btn-outline-primary">Full log</a></div></div>
  <div class="card-body p-0">
    <table class="table table-sm mb-0">
      <thead><tr><th>Time</th><th>Event</th><th>User</th><th>Detail</th><th>IP</th></tr></thead>
      <tbody>
      <?php foreach ($logs as $l): ?>
        <tr><td><?= e($l['created_at']) ?></td><td><code><?= e($l['event']) ?></code></td><td><?= e($l['email'] ?? '-') ?></td>
            <td><?= e($l['detail'] ?? '') ?></td><td><?= e($l['ip_address']) ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>
