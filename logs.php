<?php
require_once __DIR__ . '/includes/auth.php';
$user = require_login($db);

$client_id = isset($_GET['client_id']) && $_GET['client_id'] !== '' ? (int)$_GET['client_id'] : null;
$from      = $_GET['from'] ?? '';
$to        = $_GET['to']   ?? '';

$sql = 'SELECT wl.id, wl.logged_at, wl.notes, wl.field_values,
               c.name AS client_name, s.name AS service_name, u.full_name AS user_name
          FROM work_logs wl
          JOIN clients  c ON c.id = wl.client_id
          JOIN services s ON s.id = wl.service_id
          JOIN users    u ON u.id = wl.user_id
         WHERE 1=1';
$params = [];

if ($user['role'] !== 'admin') {
  $sql .= ' AND wl.user_id = :uid';
  $params[':uid'] = $user['id'];
}
if ($client_id) { $sql .= ' AND wl.client_id = :cid'; $params[':cid'] = $client_id; }
if ($from)      { $sql .= ' AND wl.logged_at >= :from'; $params[':from'] = $from . ' 00:00:00'; }
if ($to)        { $sql .= ' AND wl.logged_at <= :to';   $params[':to']   = $to   . ' 23:59:59'; }

$sql .= ' ORDER BY wl.logged_at DESC LIMIT 200';
$stmt = $db->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$clients = $db->query('SELECT id, name FROM clients WHERE is_active = 1 ORDER BY name')->fetchAll();

$page_title = 'Logs';
$current_nav = 'logs';
$user_for_nav = $user;
include __DIR__ . '/includes/layout_header.php';
?>

<h1>Recent logs</h1>

<form method="get" action="<?= e(url('logs.php')) ?>" class="card row">
  <div style="flex:1; min-width:160px;">
    <label for="client_id">Client</label>
    <select id="client_id" name="client_id">
      <option value="">All</option>
      <?php foreach ($clients as $c): ?>
        <option value="<?= (int)$c['id'] ?>" <?= $client_id===(int)$c['id']?'selected':'' ?>><?= e($c['name']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div>
    <label for="from">From</label>
    <input id="from" name="from" type="date" value="<?= e($from) ?>">
  </div>
  <div>
    <label for="to">To</label>
    <input id="to" name="to" type="date" value="<?= e($to) ?>">
  </div>
  <div style="align-self:flex-end;">
    <button type="submit" class="btn btn--secondary">Filter</button>
    <a href="<?= e(url('logs.php')) ?>" class="small muted" style="margin-left:8px;">Clear</a>
  </div>
</form>

<?php if (!$rows): ?>
  <p class="muted">No logs match. <a href="<?= e(url('log.php')) ?>">Log your first one →</a></p>
<?php else: ?>
  <table class="table">
    <thead>
      <tr>
        <th>When</th>
        <th>Client</th>
        <th>Service</th>
        <?php if ($user['role'] === 'admin'): ?><th>Logged by</th><?php endif; ?>
        <th>Details</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td class="small muted" style="white-space:nowrap;">
            <?= e(date('Y-m-d H:i', strtotime($r['logged_at']))) ?>
          </td>
          <td><strong><?= e($r['client_name']) ?></strong></td>
          <td><?= e($r['service_name']) ?></td>
          <?php if ($user['role'] === 'admin'): ?>
            <td class="small muted"><?= e($r['user_name']) ?></td>
          <?php endif; ?>
          <td class="small">
            <?php
              $fv = $r['field_values'] ? json_decode($r['field_values'], true) : null;
              if (is_array($fv)) {
                foreach ($fv as $k => $v) {
                  if ($v === null || $v === '') continue;
                  echo '<div><span class="muted">' . e($k) . ':</span> ' . e($v) . '</div>';
                }
              }
              if (!empty($r['notes'])) {
                echo '<div style="margin-top:4px;">' . nl2br(e($r['notes'])) . '</div>';
              }
            ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>

<?php include __DIR__ . '/includes/layout_footer.php'; ?>
