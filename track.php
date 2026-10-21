<?php
/**
 * MODULE 2 - Public parcel tracking (no login)
 *
 * Security controls:
 *  - Shows ONLY status, date and time. Never recipient name, phone or address (P3).
 *    The SQL query does not even select those columns.
 *  - Input validated against the tracking-number format before any query
 *  - Parameterised query
 *  - Rate limit: max 10 lookups per IP per minute (stops enumeration of numbers)
 *  - Same "not found" message for wrong format and unknown numbers
 */
require __DIR__ . '/lib/bootstrap.php';

const TRACK_LIMIT_PER_MINUTE = 10;

$tn = strtoupper(trim((string)($_GET['tn'] ?? '')));
$history = null;
$message = null;

if ($tn !== '') {
    $since = date('Y-m-d H:i:s', time() - 60);
    $rl = db()->prepare("SELECT COUNT(*) FROM audit_log WHERE event = 'TRACK_LOOKUP' AND ip_address = ? AND created_at >= ?");
    $rl->execute([client_ip(), $since]);

    if ((int)$rl->fetchColumn() >= TRACK_LIMIT_PER_MINUTE) {
        http_response_code(429);
        audit('TRACK_BLOCKED', null, 'rate limit');
        $message = ['warning', 'Too many lookups. Please wait a minute and try again.'];
    } else {
        audit('TRACK_LOOKUP', null, 'valid_format=' . (preg_match('/^PT[A-Z2-9]{12}$/', $tn) ? 'yes' : 'no'));
        if (preg_match('/^PT[A-Z2-9]{12}$/', $tn)) {
            $stmt = db()->prepare('SELECT h.status, h.changed_at
                                   FROM status_history h JOIN parcels p ON p.id = h.parcel_id
                                   WHERE p.tracking_no = ? ORDER BY h.changed_at, h.id');
            $stmt->execute([$tn]);
            $history = $stmt->fetchAll();
        }
        if (!$history) {
            $history = null;
            $message = ['secondary', 'No parcel found with that tracking number.'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<?php $title = 'Track Parcel'; include __DIR__ . '/header.php'; ?>
<body class="hold-transition layout-top-nav">
<div class="wrapper">
  <nav class="main-header navbar navbar-expand navbar-dark navbar-primary">
    <div class="container">
      <a href="track.php" class="navbar-brand"><b>RapidExpress</b> &middot; ParcelTrack Lite</a>
      <ul class="navbar-nav ml-auto"><li class="nav-item"><a class="nav-link" href="login.php"><i class="fas fa-sign-in-alt"></i> Staff / Seller login</a></li></ul>
    </div>
  </nav>
  <div class="content-wrapper">
    <div class="content pt-5">
      <div class="container" style="max-width:720px">
        <h2 class="mb-3">Track your parcel</h2>
        <form method="get" action="track.php" class="input-group input-group-lg mb-4">
          <input name="tn" class="form-control tracking-no" placeholder="e.g. PTK5T8DVQ742YU" maxlength="20" value="<?= e($tn) ?>" required>
          <div class="input-group-append"><button class="btn btn-primary"><i class="fas fa-search"></i> Track</button></div>
        </form>

        <?php if ($message): ?>
          <div class="alert alert-<?= e($message[0]) ?>"><?= e($message[1]) ?></div>
        <?php endif; ?>

        <?php if ($history): ?>
          <div class="card">
            <div class="card-header">
              <h3 class="card-title">Tracking no. <b class="tracking-no"><?= e($tn) ?></b></h3>
              <div class="card-tools"><?= status_badge(end($history)['status']) ?></div>
            </div>
            <div class="card-body p-0">
              <table class="table mb-0">
                <thead><tr><th>Status</th><th>Date</th><th>Time</th></tr></thead>
                <tbody>
                <?php foreach (array_reverse($history) as $row): $ts = strtotime($row['changed_at']); ?>
                  <tr><td><?= status_badge($row['status']) ?></td><td><?= e(date('d M Y', $ts)) ?></td><td><?= e(date('h:i A', $ts)) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
          <p class="text-muted small">For privacy, recipient details are not shown on this page.</p>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
</body>
</html>
