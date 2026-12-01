<?php
/**
 * Security log viewer (Admin only) - P5 Logging and Incident Response
 * Shows the last 200 events, optionally filtered by event type. Never contains passwords or addresses.
 */
defined('APP_LOADED') or exit;
require_role('admin');

$events = db()->query('SELECT DISTINCT event FROM audit_log ORDER BY event')->fetchAll(PDO::FETCH_COLUMN);
$event = $_GET['event'] ?? '';
$sql = 'SELECT l.created_at, l.event, l.detail, l.ip_address, u.email
        FROM audit_log l LEFT JOIN users u ON u.id = l.user_id';
$params = [];
if (in_array($event, $events, true)) {
    $sql .= ' WHERE l.event = ?';
    $params[] = $event;
}
$sql .= ' ORDER BY l.id DESC LIMIT 200';
$st = db()->prepare($sql);
$st->execute($params);
$rows = $st->fetchAll();
?>
<div class="card">
  <div class="card-header">
    <form method="get" action="index.php" class="form-inline">
      <input type="hidden" name="page" value="audit_log">
      <select name="event" class="form-control form-control-sm mr-2">
        <option value="">All events</option>
        <?php foreach ($events as $ev): ?>
          <option value="<?= e($ev) ?>" <?= $ev === $event ? 'selected' : '' ?>><?= e($ev) ?></option>
        <?php endforeach; ?>
      </select>
      <button class="btn btn-sm btn-primary">Filter</button>
    </form>
  </div>
  <div class="card-body p-0">
    <table class="table table-sm table-striped mb-0">
      <thead><tr><th>Time</th><th>Event</th><th>User</th><th>Detail</th><th>IP</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $l): ?>
        <tr><td><?= e($l['created_at']) ?></td><td><code><?= e($l['event']) ?></code></td><td><?= e($l['email'] ?? '-') ?></td>
            <td><?= e($l['detail'] ?? '') ?></td><td><?= e($l['ip_address']) ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
