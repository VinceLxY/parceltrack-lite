<?php
/**
 * MODULE 3 - Dashboard
 *  - Admin : summary of ALL parcels by status (Registered, Assigned, Out for Delivery, Delivered, Failed)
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
?>
<p class="text-muted">Welcome, <?= e($_SESSION['fullname']) ?>. <?= e($scope) ?>: <b><?= $total ?></b></p>
<div class="row">
  <?php foreach ($boxes as $status => [$bg, $icon]): ?>
    <div class="col-12 col-sm-6 col-lg">
      <div class="small-box <?= $bg ?>">
        <div class="inner"><h3><?= $counts[$status] ?></h3><p><?= e($status) ?></p></div>
        <div class="icon"><i class="fas <?= $icon ?>"></i></div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<?php if (current_role() === 'admin'):
    $logs = db()->query('SELECT l.created_at, l.event, l.detail, l.ip_address, u.email
                         FROM audit_log l LEFT JOIN users u ON u.id = l.user_id
                         ORDER BY l.id DESC LIMIT 10')->fetchAll();
?>
<div class="card">
  <div class="card-header"><h3 class="card-title">Recent security log (P5)</h3></div>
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
