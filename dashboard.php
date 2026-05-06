<?php
require_once __DIR__ . '/includes/auth.php';
$user = require_login($db);

$today      = date('Y-m-d');
$month_start = date('Y-m-01');
$is_admin = $user['role'] === 'admin';

$where_user = $is_admin ? '' : ' AND user_id = :uid';
$params_user = $is_admin ? [] : [':uid' => $user['id']];

$stmt = $db->prepare("SELECT COUNT(*) FROM work_logs WHERE DATE(logged_at) = :d $where_user");
$stmt->execute([':d'=>$today] + $params_user);
$logs_today = (int)$stmt->fetchColumn();

$stmt = $db->prepare("SELECT COUNT(*) FROM work_logs WHERE DATE(logged_at) >= :m $where_user");
$stmt->execute([':m'=>$month_start] + $params_user);
$logs_month = (int)$stmt->fetchColumn();

$active_clients = (int)$db->query('SELECT COUNT(*) FROM clients WHERE is_active = 1')->fetchColumn();

$stmt = $db->prepare(
  "SELECT COUNT(DISTINCT client_id) FROM work_logs WHERE DATE(logged_at) >= :m $where_user"
);
$stmt->execute([':m'=>$month_start] + $params_user);
$clients_touched = (int)$stmt->fetchColumn();

$sql = "SELECT c.id, c.name, COUNT(wl.id) AS log_count
          FROM clients c
          LEFT JOIN work_logs wl ON wl.client_id = c.id AND DATE(wl.logged_at) >= :m
                                $where_user
         WHERE c.is_active = 1
         GROUP BY c.id, c.name
         ORDER BY log_count DESC, c.name
         LIMIT 10";
$stmt = $db->prepare($sql);
$stmt->execute([':m'=>$month_start] + $params_user);
$per_client = $stmt->fetchAll();

$sql = "SELECT wl.logged_at, wl.notes, c.name AS client_name, s.name AS service_name, u.full_name AS user_name
          FROM work_logs wl
          JOIN clients  c ON c.id = wl.client_id
          JOIN services s ON s.id = wl.service_id
          JOIN users    u ON u.id = wl.user_id
         WHERE 1=1";
if (!$is_admin) $sql .= " AND wl.user_id = :uid";
$sql .= " ORDER BY wl.logged_at DESC LIMIT 10";
$stmt = $db->prepare($sql);
$stmt->execute($is_admin ? [] : [':uid'=>$user['id']]);
$recent = $stmt->fetchAll();

$page_title = 'Dashboard';
$current_nav = 'dashboard';
$user_for_nav = $user;
include __DIR__ . '/includes/layout_header.php';
?>

<h1>Hi <?= e(explode(' ', $user['full_name'])[0]) ?> 👋</h1>

<div class="kpis">
  <div class="kpi"><div class="kpi__label">Logs today</div><div class="kpi__value"><?= $logs_today ?></div></div>
  <div class="kpi"><div class="kpi__label">Logs this month</div><div class="kpi__value"><?= $logs_month ?></div></div>
  <div class="kpi"><div class="kpi__label">Active clients</div><div class="kpi__value"><?= $active_clients ?></div></div>
  <div class="kpi">
    <div class="kpi__label"><?= $is_admin ? 'Clients touched (MTD)' : 'My clients (MTD)' ?></div>
    <div class="kpi__value"><?= $clients_touched ?></div>
  </div>
</div>

<a class="btn btn--block" href="<?= e(url('log.php')) ?>">+ Log work</a>

<h2>This month by client</h2>
<?php if (!$per_client): ?>
  <p class="muted small">No data yet.</p>
<?php else: ?>
  <table class="table table--small">
    <thead><tr><th>Client</th><th class="right">Logs (MTD)</th></tr></thead>
    <tbody>
      <?php foreach ($per_client as $r): ?>
        <tr>
          <td><a href="<?= e(url('logs.php?client_id=' . (int)$r['id'])) ?>"><?= e($r['name']) ?></a></td>
          <td class="right"><?= (int)$r['log_count'] ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>

<h2>Recent activity</h2>
<?php if (!$recent): ?>
  <p class="muted small">Nothing yet. <a href="<?= e(url('log.php')) ?>">Log your first one →</a></p>
<?php else: ?>
  <div class="card">
    <?php foreach ($recent as $r): ?>
      <div style="padding:8px 0; border-bottom:1px solid #e5e7eb;">
        <div class="small muted"><?= e(date('Y-m-d H:i', strtotime($r['logged_at']))) ?></div>
        <div><strong><?= e($r['client_name']) ?></strong> · <?= e($r['service_name']) ?>
          <?php if ($is_admin): ?> <span class="muted small">— by <?= e($r['user_name']) ?></span><?php endif; ?>
        </div>
        <?php if (!empty($r['notes'])): ?>
          <div class="small"><?= nl2br(e($r['notes'])) ?></div>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php include __DIR__ . '/includes/layout_footer.php'; ?>
