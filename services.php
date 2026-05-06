<?php
require_once __DIR__ . '/includes/auth.php';
$user = require_role($db, 'admin');

if (is_post()) {
  csrf_verify();
  $action = post_str('action');

  if ($action === 'create_service') {
    $name = post_str('name');
    if (!$name) {
      flash_set('error', 'Service name is required.');
    } else {
      $stmt = $db->prepare('INSERT INTO services (name, description) VALUES (:n, :d)');
      $stmt->execute([':n'=>$name, ':d'=>post_str('description')]);
      flash_set('success', 'Service added.');
    }
    redirect('services.php');
  }

  if ($action === 'update_service') {
    $id = post_int('id');
    if ($id) {
      $stmt = $db->prepare(
        'UPDATE services SET name=:n, description=:d, is_active=:a WHERE id=:id'
      );
      $stmt->execute([
        ':id'=>$id,
        ':n' =>post_str('name'),
        ':d' =>post_str('description'),
        ':a' =>isset($_POST['is_active']) ? 1 : 0,
      ]);
      flash_set('success', 'Service updated.');
    }
    redirect('services.php');
  }

  if ($action === 'add_field') {
    $sid = post_int('service_id');
    $key = post_str('field_key');
    $label = post_str('label');
    $type  = post_str('field_type') ?? 'text';
    $opts  = post_str('options');
    $req   = isset($_POST['is_required']) ? 1 : 0;
    $order = post_int('display_order') ?? 0;
    if (!$sid || !$key || !$label) {
      flash_set('error', 'Field key and label are required.');
    } elseif (!preg_match('/^[a-z][a-z0-9_]*$/', $key)) {
      flash_set('error', 'Field key must be lowercase letters/numbers/underscore, e.g. "units_sold".');
    } else {
      try {
        $stmt = $db->prepare(
          'INSERT INTO service_fields (service_id, field_key, label, field_type, options, is_required, display_order)
           VALUES (:s, :k, :l, :t, :o, :r, :d)'
        );
        $stmt->execute([
          ':s'=>$sid, ':k'=>$key, ':l'=>$label, ':t'=>$type,
          ':o'=>$opts, ':r'=>$req, ':d'=>$order,
        ]);
        flash_set('success', 'Field added.');
      } catch (PDOException $e) {
        flash_set('error', 'Could not add field. The field key might already exist.');
      }
    }
    redirect('services.php');
  }

  if ($action === 'delete_field') {
    $fid = post_int('field_id');
    if ($fid) {
      $stmt = $db->prepare('DELETE FROM service_fields WHERE id = :id');
      $stmt->execute([':id'=>$fid]);
      flash_set('success', 'Field removed.');
    }
    redirect('services.php');
  }
}

$services = $db->query('SELECT * FROM services ORDER BY is_active DESC, name')->fetchAll();

$fields_by_service = [];
$rows = $db->query('SELECT * FROM service_fields ORDER BY service_id, display_order, id')->fetchAll();
foreach ($rows as $r) {
  $fields_by_service[$r['service_id']][] = $r;
}

$page_title = 'Services';
$current_nav = 'services';
$user_for_nav = $user;
include __DIR__ . '/includes/layout_header.php';
?>

<h1>Services</h1>
<p class="muted small">
  A "service" is something you do for clients (Sales, Property mgmt, Stock audit…).
  Each service has its own form fields that field staff fill in when they log work.
</p>

<details class="card">
  <summary><strong>+ Add a service</strong></summary>
  <form method="post" action="<?= e(url('services.php')) ?>" class="stack" style="margin-top:12px;">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="create_service">
    <div>
      <label>Name *</label>
      <input name="name" type="text" required>
    </div>
    <div>
      <label>Description</label>
      <textarea name="description"></textarea>
    </div>
    <button type="submit" class="btn">Add service</button>
  </form>
</details>

<?php foreach ($services as $s): ?>
  <div class="card">
    <details>
      <summary>
        <strong><?= e($s['name']) ?></strong>
        <?= $s['is_active'] ? '' : ' <span class="muted small">(inactive)</span>' ?>
        <span class="muted small">— <?= count($fields_by_service[$s['id']] ?? []) ?> field(s)</span>
      </summary>

      <form method="post" action="<?= e(url('services.php')) ?>" class="stack" style="margin-top:12px;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update_service">
        <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
        <div>
          <label>Name</label>
          <input name="name" type="text" value="<?= e($s['name']) ?>" required>
        </div>
        <div>
          <label>Description</label>
          <textarea name="description"><?= e($s['description'] ?? '') ?></textarea>
        </div>
        <label class="small">
          <input type="checkbox" name="is_active" value="1" <?= $s['is_active']?'checked':'' ?>>
          Active
        </label>
        <button type="submit" class="btn">Save</button>
      </form>

      <h2>Fields</h2>
      <?php $fs = $fields_by_service[$s['id']] ?? []; ?>
      <?php if (!$fs): ?>
        <p class="muted small">No fields yet. Add one below.</p>
      <?php else: ?>
        <table class="table table--small">
          <thead>
            <tr><th>Order</th><th>Key</th><th>Label</th><th>Type</th><th>Options</th><th>Required</th><th></th></tr>
          </thead>
          <tbody>
            <?php foreach ($fs as $f): ?>
              <tr>
                <td><?= (int)$f['display_order'] ?></td>
                <td><code><?= e($f['field_key']) ?></code></td>
                <td><?= e($f['label']) ?></td>
                <td><?= e($f['field_type']) ?></td>
                <td class="muted small"><?= e($f['options'] ?? '') ?></td>
                <td><?= $f['is_required'] ? 'Yes' : '' ?></td>
                <td>
                  <form method="post" action="<?= e(url('services.php')) ?>" style="display:inline;"
                        onsubmit="return confirm('Remove this field? Existing logs will keep their data.');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete_field">
                    <input type="hidden" name="field_id" value="<?= (int)$f['id'] ?>">
                    <button type="submit" class="btn btn--danger small">Remove</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>

      <h2>Add a field</h2>
      <form method="post" action="<?= e(url('services.php')) ?>" class="stack">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add_field">
        <input type="hidden" name="service_id" value="<?= (int)$s['id'] ?>">
        <div class="row">
          <div style="flex:1; min-width:160px;">
            <label>Field key *</label>
            <input name="field_key" type="text" placeholder="units_sold" required>
            <small class="muted">lowercase letters/numbers/underscore</small>
          </div>
          <div style="flex:1; min-width:160px;">
            <label>Label *</label>
            <input name="label" type="text" placeholder="Units sold" required>
          </div>
          <div style="min-width:140px;">
            <label>Type</label>
            <select name="field_type">
              <option value="text">Text</option>
              <option value="textarea">Textarea</option>
              <option value="number">Number</option>
              <option value="select">Select</option>
              <option value="date">Date</option>
            </select>
          </div>
          <div style="min-width:90px;">
            <label>Order</label>
            <input name="display_order" type="number" value="0">
          </div>
        </div>
        <div>
          <label>Options (only for "select"; comma-separated)</label>
          <input name="options" type="text" placeholder="open, in_progress, resolved">
        </div>
        <label class="small">
          <input type="checkbox" name="is_required" value="1"> Required
        </label>
        <button type="submit" class="btn">Add field</button>
      </form>
    </details>
  </div>
<?php endforeach; ?>

<?php include __DIR__ . '/includes/layout_footer.php'; ?>
