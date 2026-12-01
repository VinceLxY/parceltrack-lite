<?php
/**
 * MODULE 3 - Rider updates delivery status and uploads a proof-of-delivery photo
 *
 * Security controls:
 *  - Only role 'rider'; the parcel must be ASSIGNED TO THIS RIDER (server-side check on every request)
 *  - Status must be one of the allowed values AND a valid next step from the current status
 *      Assigned         -> Out for Delivery
 *      Out for Delivery -> Delivered | Failed
 *      Failed           -> Out for Delivery   (re-attempt)
 *  - Photo upload (one JPG or PNG, required for Delivered, optional for Failed):
 *      * size limit 2 MB
 *      * extension must be .jpg/.jpeg/.png
 *      * REAL CONTENT checked: MIME type from the file bytes (finfo) + getimagesize()
 *        -> "shell.php.jpg" or a renamed PHP file is rejected
 *      * image is re-encoded with GD when available (removes hidden code / metadata)
 *      * saved under a NEW RANDOM NAME, OUTSIDE the web root (cannot be executed or browsed)
 *  - Status change stored in status_history with user and time + audit log (P5)
 *  - CSRF token, parameterised queries, transaction
 */
defined('APP_LOADED') or exit;
require_role('rider');

const MAX_PHOTO_BYTES = 2 * 1024 * 1024; // 2 MB
const NEXT_STATUS = [
    'Assigned'         => ['Out for Delivery'],
    'Out for Delivery' => ['Delivered', 'Failed'],
    'Failed'           => ['Out for Delivery'],
];

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$stmt = db()->prepare('SELECT id, tracking_no, recipient_name, recipient_address, current_status
                       FROM parcels WHERE id = ? AND rider_id = ?');
$stmt->execute([$id ?: 0, current_user_id()]);
$parcel = $stmt->fetch();

if (!$parcel) {
    audit('ACCESS_DENIED', current_user_id(), 'update_status id=' . ($id ?: 'invalid') . ' (not assigned to rider)');
    http_response_code(404);
    echo '<div class="alert alert-warning">Parcel not found or not assigned to you.</div>';
    return;
}

$allowed = NEXT_STATUS[$parcel['current_status']] ?? [];
$errors = [];

/**
 * Validates an uploaded photo and stores it safely. Returns the stored file name.
 * Throws RuntimeException with a user-friendly message on any problem.
 */
function store_delivery_photo(array $f, int $riderId): string
{
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_INI_SIZE || ($f['error'] ?? 0) === UPLOAD_ERR_FORM_SIZE
        || (int)($f['size'] ?? 0) > MAX_PHOTO_BYTES) {
        throw new RuntimeException('Photo is too large. Maximum size is 2 MB.');
    }
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
        throw new RuntimeException('Photo upload failed. Please try again.');
    }
    $ext = strtolower(pathinfo((string)$f['name'], PATHINFO_EXTENSION));   // last extension only
    if (!in_array($ext, ['jpg', 'jpeg', 'png'], true)) {
        throw new RuntimeException('Only JPG or PNG photos are allowed.');
    }
    // Real content check - never trust the file name or the browser's Content-Type
    $mime = class_exists('finfo') ? (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']) : null;
    $info = @getimagesize($f['tmp_name']);
    $realType = $info[2] ?? null;
    $map = [IMAGETYPE_JPEG => ['image/jpeg', 'jpg'], IMAGETYPE_PNG => ['image/png', 'png']];
    if (!isset($map[$realType]) || ($mime !== null && $mime !== $map[$realType][0])) {
        throw new RuntimeException('The file is not a valid JPG or PNG image.');
    }
    if ($info[0] < 1 || $info[1] < 1 || $info[0] * $info[1] > 40000000) {
        throw new RuntimeException('Image dimensions are not allowed.');
    }

    $newName = bin2hex(random_bytes(16)) . '.' . $map[$realType][1];      // random, not user-controlled
    $target  = upload_dir() . DIRECTORY_SEPARATOR . $newName;

    // Re-encode the picture so only pixel data is kept (drops any appended script / EXIF data)
    if ($realType === IMAGETYPE_JPEG && function_exists('imagecreatefromjpeg')) {
        $img = @imagecreatefromjpeg($f['tmp_name']);
        if (!$img || !imagejpeg($img, $target, 85)) {
            throw new RuntimeException('The file is not a valid JPG or PNG image.');
        }
        imagedestroy($img);
    } elseif ($realType === IMAGETYPE_PNG && function_exists('imagecreatefrompng')) {
        $img = @imagecreatefrompng($f['tmp_name']);
        if (!$img || !imagepng($img, $target, 6)) {
            throw new RuntimeException('The file is not a valid JPG or PNG image.');
        }
        imagedestroy($img);
    } elseif (!move_uploaded_file($f['tmp_name'], $target)) {
        throw new RuntimeException('Photo upload failed. Please try again.');
    }
    @chmod($target, 0640);
    return $newName;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // A request bigger than PHP's post_max_size arrives with an empty $_POST
    if (empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        audit('UPLOAD_REJECTED', current_user_id(), 'tracking=' . $parcel['tracking_no'] . ' reason=request too large');
        $errors[] = 'Photo is too large. Maximum size is 2 MB.';
    } else {
        csrf_check();
        $newStatus = (string)($_POST['status'] ?? '');
        $hasFile = isset($_FILES['photo']) && ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

        if (!in_array($newStatus, PARCEL_STATUSES, true) || !in_array($newStatus, $allowed, true)) {
            audit('ACCESS_DENIED', current_user_id(), 'invalid status value for ' . $parcel['tracking_no']);
            $errors[] = 'Invalid status for this parcel.';
        } elseif ($newStatus === 'Delivered' && !$hasFile) {
            $errors[] = 'A proof-of-delivery photo (JPG or PNG) is required for Delivered.';
        }

        $photo = null;
        if (!$errors && $hasFile) {
            if ($newStatus === 'Out for Delivery') {
                $errors[] = 'A photo is only accepted for Delivered or Failed.';
            } else {
                try {
                    $photo = store_delivery_photo($_FILES['photo'], current_user_id());
                } catch (RuntimeException $ex) {
                    audit('UPLOAD_REJECTED', current_user_id(), 'tracking=' . $parcel['tracking_no'] . ' reason=' . $ex->getMessage());
                    $errors[] = $ex->getMessage();
                }
            }
        }

        if (!$errors) {
            $pdo = db();
            $pdo->beginTransaction();
            // rider_id and current_status in the WHERE again: protects against two updates at the same time
            $upd = $pdo->prepare('UPDATE parcels SET current_status = ?, delivered_at = ?
                                  WHERE id = ? AND rider_id = ? AND current_status = ?');
            $upd->execute([$newStatus, $newStatus === 'Delivered' ? now() : null,
                           $parcel['id'], current_user_id(), $parcel['current_status']]);
            if ($upd->rowCount() !== 1) {
                $pdo->rollBack();
                $errors[] = 'The parcel changed in the meantime. Please reload.';
            } else {
                $pdo->prepare('INSERT INTO status_history (parcel_id, status, changed_by, photo_path, changed_at)
                               VALUES (?, ?, ?, ?, ?)')
                    ->execute([$parcel['id'], $newStatus, current_user_id(), $photo, now()]);
                $pdo->commit();
                audit('STATUS_CHANGE', current_user_id(),
                      'tracking=' . $parcel['tracking_no'] . ' ' . $parcel['current_status'] . ' -> ' . $newStatus
                      . ($photo ? ' (photo)' : ''));
                flash('Status of ' . $parcel['tracking_no'] . ' changed to ' . $newStatus . '.');
                header('Location: index.php?page=rider_parcels');
                exit;
            }
        }
    }
}
?>
<div class="row"><div class="col-lg-7">
<div class="card card-primary card-outline">
  <div class="card-header"><h3 class="card-title">Tracking no. <span class="tracking-no"><?= e($parcel['tracking_no']) ?></span>
    &nbsp; <?= status_badge($parcel['current_status']) ?></h3></div>
  <div class="card-body">
    <p class="mb-1"><b>Recipient:</b> <?= e($parcel['recipient_name']) ?></p>
    <p><b>Address:</b> <?= e($parcel['recipient_address']) ?></p>
    <?php foreach ($errors as $err): ?>
      <div class="alert alert-danger py-2"><?= e($err) ?></div>
    <?php endforeach; ?>

    <?php if (!$allowed): ?>
      <div class="alert alert-info">This parcel is <?= e($parcel['current_status']) ?>. No further update is possible.</div>
    <?php else: ?>
    <form method="post" action="index.php?page=update_status&amp;id=<?= (int)$parcel['id'] ?>" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <input type="hidden" name="MAX_FILE_SIZE" value="<?= MAX_PHOTO_BYTES ?>">
      <div class="form-group"><label>New status</label>
        <select name="status" class="form-control" required>
          <?php foreach ($allowed as $s): ?>
            <option value="<?= e($s) ?>"><?= e($s) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label>Proof-of-delivery photo <small class="text-muted">(JPG or PNG, max 2 MB; required for Delivered)</small></label>
        <input type="file" name="photo" class="form-control-file" accept=".jpg,.jpeg,.png,image/jpeg,image/png">
      </div>
      <button class="btn btn-primary"><i class="fas fa-save"></i> Update status</button>
      <a href="index.php?page=rider_parcels" class="btn btn-default">Cancel</a>
    </form>
    <?php endif; ?>
  </div>
</div>
</div></div>
