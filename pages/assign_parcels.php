<?php
/**
 * MODULE 3 - Admin assigns parcels to riders
 *
 * Security controls:
 *  - Only Admin (checked in index.php and here)
 *  - Server re-checks that the parcel is still 'Registered' and the chosen user
 *    really is an ACTIVE rider (the dropdown alone is not trusted)
 *  - Status change written to status_history with user and time + audit log (P5)
 *  - CSRF token, parameterised queries, transaction
 */
defined('APP_LOADED') or exit;
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $parcelId = filter_var($_POST['parcel_id'] ?? null, FILTER_VALIDATE_INT);
    $riderId  = filter_var($_POST['rider_id'] ?? null, FILTER_VALIDATE_INT);

    $r = db()->prepare("SELECT id FROM users WHERE id = ? AND role = 'rider' AND status = 'active'");
    $r->execute([$riderId ?: 0]);
    $p = db()->prepare("SELECT id, tracking_no FROM parcels WHERE id = ? AND current_status = 'Registered'");
    $p->execute([$parcelId ?: 0]);
    $parcel = $p->fetch();

    if (!$r->fetch() || !$parcel) {
        flash('Assignment failed: invalid parcel or rider.', 'danger');
    } else {
        $pdo = db();
        $pdo->beginTransaction();
        $pdo->prepare("UPDATE parcels SET rider_id = ?, current_status = 'Assigned' WHERE id = ?")
            ->execute([$riderId, $parcelId]);
        $pdo->prepare("INSERT INTO status_history (parcel_id, status, changed_by, changed_at) VALUES (?, 'Assigned', ?, ?)")
            ->execute([$parcelId, current_user_id(), now()]);
        $pdo->commit();
        audit('PARCEL_ASSIGN', current_user_id(), 'tracking=' . $parcel['tracking_no'] . ' rider_id=' . $riderId);
        flash('Parcel ' . $parcel['tracking_no'] . ' assigned.');
    }
    header('Location: index.php?page=assign_parcels');
    exit;
}

$parcels = db()->query("SELECT p.id, p.tracking_no, p.weight_kg, p.created_at, u.fullname AS seller
                        FROM parcels p JOIN users u ON u.id = p.seller_id
                        WHERE p.current_status = 'Registered' ORDER BY p.created_at")->fetchAll();
$riders  = db()->query("SELECT id, fullname FROM users WHERE role = 'rider' AND status = 'active' ORDER BY fullname")->fetchAll();
?>
<div class="card">
  <div class="card-header"><h3 class="card-title">Parcels waiting for a rider</h3></div>
  <div class="card-body p-0">
    <table class="table table-striped mb-0">
      <thead><tr><th>Tracking no.</th><th>Seller</th><th>Weight (kg)</th><th>Registered</th><th style="width:320px">Assign to rider</th></tr></thead>
      <tbody>
      <?php if (!$parcels): ?>
        <tr><td colspan="5" class="text-center text-muted">No parcels waiting.</td></tr>
      <?php endif; ?>
      <?php foreach ($parcels as $p): ?>
        <tr>
          <td><a class="tracking-no" href="index.php?page=view_parcel&amp;id=<?= (int)$p['id'] ?>"><?= e($p['tracking_no']) ?></a></td>
          <td><?= e($p['seller']) ?></td>
          <td><?= e($p['weight_kg']) ?></td>
          <td><?= e($p['created_at']) ?></td>
          <td>
            <form method="post" action="index.php?page=assign_parcels" class="form-inline">
              <?= csrf_field() ?>
              <input type="hidden" name="parcel_id" value="<?= (int)$p['id'] ?>">
              <select name="rider_id" class="form-control form-control-sm mr-2" required>
                <?php foreach ($riders as $r): ?>
                  <option value="<?= (int)$r['id'] ?>"><?= e($r['fullname']) ?></option>
                <?php endforeach; ?>
              </select>
              <button class="btn btn-sm btn-primary">Assign</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
