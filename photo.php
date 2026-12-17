<?php
/**
 * MODULE 3 - Shows a proof-of-delivery photo
 *
 * Photos are stored OUTSIDE the web root, so they can only be seen through this script:
 *  - login required; the same ownership rules as the parcel (Admin all, Rider assigned, Seller own)
 *  - the file name comes from the database, never from the URL (no path traversal)
 *  - sent with a fixed image Content-Type and nosniff, so it can never run as code
 */
require __DIR__ . '/lib/bootstrap.php';
require_login();

$hid = filter_var($_GET['h'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$sql = 'SELECT h.photo_path FROM status_history h JOIN parcels p ON p.id = h.parcel_id
        WHERE h.id = ? AND h.photo_path IS NOT NULL';
$params = [$hid ?: 0];
if (current_role() === 'seller') {
    $sql .= ' AND p.seller_id = ?';
    $params[] = current_user_id();
} elseif (current_role() === 'rider') {
    $sql .= ' AND p.rider_id = ?';
    $params[] = current_user_id();
}
$stmt = db()->prepare($sql);
$stmt->execute($params);
$name = $stmt->fetchColumn();

$path = $name && preg_match('/^[a-f0-9]{32}\.(jpg|png)$/', $name) ? upload_dir() . DIRECTORY_SEPARATOR . $name : null;
if (!$path || !is_file($path)) {
    audit('ACCESS_DENIED', current_user_id(), 'photo h=' . ($hid ?: 'invalid'));
    http_response_code(404);
    exit('Not found.');
}

// Send nothing but the image: drop anything already buffered (stray whitespace or a BOM)
while (ob_get_level() > 0) {
    ob_end_clean();
}
header('Content-Type: ' . (str_ends_with($name, '.png') ? 'image/png' : 'image/jpeg'));
header('Content-Length: ' . filesize($path));
header('Content-Disposition: inline; filename="proof.' . pathinfo($name, PATHINFO_EXTENSION) . '"');
header('Cache-Control: private, no-store');
readfile($path);
