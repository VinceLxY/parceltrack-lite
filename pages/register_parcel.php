<?php
/**
 * MODULE 2 - Seller registers a parcel
 *
 * Security controls:
 *  - Only role 'seller' (checked in index.php and again here)
 *  - seller_id taken from the SESSION, never from the form
 *  - Server-side validation: name, Malaysian phone, address, weight > 0
 *  - Tracking number from random_bytes() (cryptographically secure, not sequential)
 *  - Parameterised queries; output encoded with e()
 */
defined('APP_LOADED') or exit;
require_role('seller');

/** e.g. PT7KQ2M9XH4RTA - 12 random chars from a 32-char alphabet = 60 bits of randomness */
function generate_tracking_no(): string
{
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // no 0/O/1/I to avoid confusion
    $out = 'PT';
    foreach (str_split(random_bytes(12)) as $byte) {
        $out .= $alphabet[ord($byte) % 32];       // 256 is a multiple of 32, so no bias
    }
    return $out;
}

$errors = [];
$old = ['recipient_name' => '', 'recipient_phone' => '', 'recipient_address' => '', 'weight_kg' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($old as $k => $_) {
        $old[$k] = trim((string)($_POST[$k] ?? ''));
    }
    $old['recipient_phone'] = preg_replace('/[\s-]/', '', $old['recipient_phone']);

    if (!preg_match("/^[\p{L} .'\/@-]{2,100}$/u", $old['recipient_name'])) {
        $errors[] = 'Recipient name must be 2-100 letters.';
    }
    if (!preg_match('/^(\+?60|0)1[0-9]{8,9}$/', $old['recipient_phone'])) {
        $errors[] = 'Recipient phone must be a valid Malaysian mobile number (e.g. 0123456789).';
    }
    if (mb_strlen($old['recipient_address']) < 10 || mb_strlen($old['recipient_address']) > 255) {
        $errors[] = 'Address must be 10-255 characters.';
    }
    $weight = filter_var($old['weight_kg'], FILTER_VALIDATE_FLOAT);
    if ($weight === false || $weight <= 0 || $weight > 30) {
        $errors[] = 'Weight must be a number greater than 0 and at most 30 kg.';
    }

    if (!$errors) {
        $pdo = db();
        $pdo->beginTransaction();
        // Retry in the (very unlikely) event of a collision with an existing number
        for ($i = 0; $i < 5; $i++) {
            $tracking = generate_tracking_no();
            $exists = $pdo->prepare('SELECT 1 FROM parcels WHERE tracking_no = ?');
            $exists->execute([$tracking]);
            if (!$exists->fetch()) {
                break;
            }
        }
        $pdo->prepare('INSERT INTO parcels (tracking_no, seller_id, recipient_name, recipient_phone,
                       recipient_address, weight_kg, current_status, created_at)
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([$tracking, current_user_id(), $old['recipient_name'], $old['recipient_phone'],
                       $old['recipient_address'], round($weight, 2), 'Registered', now()]);
        $parcelId = (int)$pdo->lastInsertId();
        $pdo->prepare('INSERT INTO status_history (parcel_id, status, changed_by, changed_at) VALUES (?, ?, ?, ?)')
            ->execute([$parcelId, 'Registered', current_user_id(), now()]);
        $pdo->commit();
        audit('PARCEL_CREATE', current_user_id(), 'tracking=' . $tracking); // no address in log (P5)

        flash('Parcel registered. Tracking number: ' . $tracking);
        header('Location: index.php?page=my_parcels');
        exit;
    }
}
?>
<div class="row"><div class="col-lg-7">
<div class="card card-primary card-outline">
  <div class="card-body">
    <?php foreach ($errors as $err): ?>
      <div class="alert alert-danger py-2"><?= e($err) ?></div>
    <?php endforeach; ?>
    <form method="post" action="index.php?page=register_parcel" novalidate>
      <?= csrf_field() ?>
      <div class="form-group"><label>Recipient name</label>
        <input name="recipient_name" class="form-control" value="<?= e($old['recipient_name']) ?>" maxlength="100" required></div>
      <div class="form-group"><label>Recipient phone</label>
        <input name="recipient_phone" class="form-control" value="<?= e($old['recipient_phone']) ?>" maxlength="15" placeholder="0123456789" required></div>
      <div class="form-group"><label>Recipient address</label>
        <textarea name="recipient_address" class="form-control" rows="3" maxlength="255" required><?= e($old['recipient_address']) ?></textarea></div>
      <div class="form-group"><label>Weight (kg)</label>
        <input name="weight_kg" type="number" step="0.01" min="0.01" max="30" class="form-control" value="<?= e($old['weight_kg']) ?>" required></div>
      <button class="btn btn-primary"><i class="fas fa-save"></i> Register parcel</button>
    </form>
  </div>
</div>
</div></div>
