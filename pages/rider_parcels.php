<?php
/**
 * MODULE 3 - Rider views ASSIGNED parcels only
 *  - WHERE rider_id = <session user>: a rider never sees other riders' parcels (P1)
 */
defined('APP_LOADED') or exit;
require_role('rider');

$stmt = db()->prepare("SELECT id, tracking_no, recipient_name, recipient_address, current_status
                       FROM parcels WHERE rider_id = ?
                       ORDER BY CASE current_status WHEN 'Assigned' THEN 1 WHEN 'Out for Delivery' THEN 2
                                                     WHEN 'Failed' THEN 3 ELSE 4 END, created_at");
$stmt->execute([current_user_id()]);
$rows = $stmt->fetchAll();
?>
<div class="card">
  <div class="card-body p-0">
    <table class="table table-striped mb-0">
      <thead><tr><th>Tracking no.</th><th>Recipient</th><th>Address</th><th>Status</th><th style="width:220px"></th></tr></thead>
      <tbody>
      <?php if (!$rows): ?>
        <tr><td colspan="5" class="text-center text-muted">No parcels assigned to you.</td></tr>
      <?php endif; ?>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td class="tracking-no"><?= e($r['tracking_no']) ?></td>
          <td><?= e($r['recipient_name']) ?></td>
          <td><?= e($r['recipient_address']) ?></td>
          <td><?= status_badge($r['current_status']) ?></td>
          <td>
            <a class="btn btn-sm btn-outline-secondary" href="index.php?page=view_parcel&amp;id=<?= (int)$r['id'] ?>">View</a>
            <?php if ($r['current_status'] !== 'Delivered'): ?>
              <a class="btn btn-sm btn-primary" href="index.php?page=update_status&amp;id=<?= (int)$r['id'] ?>">Update status</a>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
