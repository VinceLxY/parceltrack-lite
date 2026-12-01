<?php
/**
 * MODULE 2 - Parcel details (contains personal data: name, phone, address)
 *
 * Security control: OWNERSHIP CHECK ON THE SERVER for every parcel ID (prevents IDOR).
 *  - Seller: only parcels where seller_id = me
 *  - Rider : only parcels where rider_id  = me
 *  - Admin : all parcels
 * Changing ?id= in the URL to someone else's parcel gives "not found" and is logged.
 */
defined('APP_LOADED') or exit;
require_role('seller', 'rider', 'admin');

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

$sql = 'SELECT p.*, s.fullname AS seller_name, r.fullname AS rider_name
        FROM parcels p
        JOIN users s ON s.id = p.seller_id
        LEFT JOIN users r ON r.id = p.rider_id
        WHERE p.id = ?';
$params = [$id ?: 0];
if (current_role() === 'seller') {
    $sql .= ' AND p.seller_id = ?';
    $params[] = current_user_id();
} elseif (current_role() === 'rider') {
    $sql .= ' AND p.rider_id = ?';
    $params[] = current_user_id();
}
$stmt = db()->prepare($sql);
$stmt->execute($params);
$p = $stmt->fetch();

if (!$p) {
    audit('ACCESS_DENIED', current_user_id(), 'view_parcel id=' . ($id ?: 'invalid'));
    http_response_code(404);
    echo '<div class="alert alert-warning">Parcel not found.</div>';
    return;
}

$h = db()->prepare('SELECT h.id, h.status, h.changed_at, h.photo_path, u.fullname
                    FROM status_history h JOIN users u ON u.id = h.changed_by
                    WHERE h.parcel_id = ? ORDER BY h.changed_at, h.id');
$h->execute([$p['id']]);
$history = $h->fetchAll();
?>
<div class="row">
  <div class="col-md-6">
    <div class="card card-primary card-outline">
      <div class="card-header"><h3 class="card-title">Tracking no. <span class="tracking-no"><?= e($p['tracking_no']) ?></span></h3></div>
      <div class="card-body">
        <dl class="row mb-0">
          <dt class="col-sm-4">Status</dt><dd class="col-sm-8"><?= status_badge($p['current_status']) ?></dd>
          <dt class="col-sm-4">Recipient</dt><dd class="col-sm-8"><?= e($p['recipient_name']) ?></dd>
          <dt class="col-sm-4">Phone</dt><dd class="col-sm-8"><?= e($p['recipient_phone']) ?></dd>
          <dt class="col-sm-4">Address</dt><dd class="col-sm-8"><?= nl2br(e($p['recipient_address'])) ?></dd>
          <dt class="col-sm-4">Weight</dt><dd class="col-sm-8"><?= e($p['weight_kg']) ?> kg</dd>
          <dt class="col-sm-4">Seller</dt><dd class="col-sm-8"><?= e($p['seller_name']) ?></dd>
          <dt class="col-sm-4">Rider</dt><dd class="col-sm-8"><?= e($p['rider_name'] ?? '-') ?></dd>
        </dl>
        <?php if (current_role() === 'rider' && in_array($p['current_status'], ['Assigned', 'Out for Delivery', 'Failed'], true)): ?>
          <a class="btn btn-primary mt-3" href="index.php?page=update_status&amp;id=<?= (int)$p['id'] ?>"><i class="fas fa-edit"></i> Update status</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <div class="col-md-6">
    <div class="card">
      <div class="card-header"><h3 class="card-title">Status history</h3></div>
      <div class="card-body p-0">
        <table class="table mb-0">
          <thead><tr><th>Status</th><th>Date &amp; time</th><th>By</th><th>Photo</th></tr></thead>
          <tbody>
          <?php foreach ($history as $row): ?>
            <tr><td><?= status_badge($row['status']) ?></td><td><?= e($row['changed_at']) ?></td><td><?= e($row['fullname']) ?></td>
                <td><?php if ($row['photo_path']): ?><a href="photo.php?h=<?= (int)$row['id'] ?>" target="_blank"><i class="fas fa-image"></i> View</a><?php endif; ?></td></tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
