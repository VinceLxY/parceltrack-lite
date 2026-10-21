<?php
/**
 * MODULE 2 - Seller views and searches OWN parcels only
 *
 * Security controls:
 *  - WHERE seller_id = <session user>  -> a seller can never list other sellers' parcels
 *  - Search uses a parameterised LIKE (no SQL injection)
 *  - All values encoded with e() (XSS in recipient name/address is shown as text)
 */
defined('APP_LOADED') or exit;
require_role('seller');

$q = trim((string)($_GET['q'] ?? ''));
$q = mb_substr($q, 0, 100);

$sql = 'SELECT id, tracking_no, recipient_name, weight_kg, current_status, created_at
        FROM parcels WHERE seller_id = ?';
$params = [current_user_id()];
if ($q !== '') {
    $sql .= ' AND (tracking_no LIKE ? OR recipient_name LIKE ?)';
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $params[] = $like;
    $params[] = $like;
}
$sql .= ' ORDER BY created_at DESC';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();
?>
<div class="card">
  <div class="card-header">
    <form class="form-inline" method="get" action="index.php">
      <input type="hidden" name="page" value="my_parcels">
      <input name="q" class="form-control mr-2" style="width:300px" placeholder="Search tracking no. or recipient" value="<?= e($q) ?>">
      <button class="btn btn-outline-primary"><i class="fas fa-search"></i> Search</button>
      <a href="index.php?page=register_parcel" class="btn btn-primary ml-auto"><i class="fas fa-plus"></i> New parcel</a>
    </form>
  </div>
  <div class="card-body p-0">
    <table class="table table-striped mb-0">
      <thead><tr><th>Tracking no.</th><th>Recipient</th><th>Weight (kg)</th><th>Status</th><th>Registered</th><th></th></tr></thead>
      <tbody>
      <?php if (!$rows): ?>
        <tr><td colspan="6" class="text-center text-muted">No parcels found.</td></tr>
      <?php endif; ?>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td class="tracking-no"><?= e($r['tracking_no']) ?></td>
          <td><?= e($r['recipient_name']) ?></td>
          <td><?= e($r['weight_kg']) ?></td>
          <td><?= status_badge($r['current_status']) ?></td>
          <td><?= e($r['created_at']) ?></td>
          <td><a class="btn btn-sm btn-outline-secondary" href="index.php?page=view_parcel&amp;id=<?= (int)$r['id'] ?>">View</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
