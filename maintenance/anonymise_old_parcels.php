<?php
/**
 * P3 Personal Data Protection - data retention
 *
 * Recipient data is deleted 12 months after delivery: name, phone and address are replaced,
 * and the proof-of-delivery photos are deleted. Tracking number and status history are kept
 * (they contain no personal data) so the statistics on the dashboard stay correct.
 *
 * Command line only (blocked from the web):
 *   php maintenance/anonymise_old_parcels.php
 * On the cloud server run it daily with cron:
 *   15 2 * * * php /var/www/html/parceltrack-lite/maintenance/anonymise_old_parcels.php
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/../lib/bootstrap.php';

const RETENTION_MONTHS = 12;
$cutoff = date('Y-m-d H:i:s', strtotime('-' . RETENTION_MONTHS . ' months'));

$pdo = db();
$ids = $pdo->prepare("SELECT id FROM parcels
                      WHERE current_status = 'Delivered' AND delivered_at < ? AND recipient_name <> 'ANONYMISED'");
$ids->execute([$cutoff]);
$ids = $ids->fetchAll(PDO::FETCH_COLUMN);

$photos = 0;
foreach ($ids as $id) {
    $pdo->beginTransaction();
    $h = $pdo->prepare('SELECT photo_path FROM status_history WHERE parcel_id = ? AND photo_path IS NOT NULL');
    $h->execute([$id]);
    foreach ($h->fetchAll(PDO::FETCH_COLUMN) as $name) {
        if (preg_match('/^[a-f0-9]{32}\.(jpg|png)$/', $name) && @unlink(upload_dir() . DIRECTORY_SEPARATOR . $name)) {
            $photos++;
        }
    }
    $pdo->prepare('UPDATE status_history SET photo_path = NULL WHERE parcel_id = ?')->execute([$id]);
    $pdo->prepare("UPDATE parcels SET recipient_name = 'ANONYMISED', recipient_phone = '-', recipient_address = '-'
                   WHERE id = ?")->execute([$id]);
    $pdo->commit();
}
audit('ANONYMISE', null, count($ids) . ' parcels, ' . $photos . ' photos (delivered before ' . $cutoff . ')');
echo 'Anonymised ' . count($ids) . ' parcel(s), deleted ' . $photos . " photo(s).\n";
