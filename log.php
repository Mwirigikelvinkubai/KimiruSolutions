<?php
/**
 * log.php — the main work-log entry form.
 *  Pick client → pick service → fields render dynamically → save.
 */
require_once __DIR__ . '/includes/auth.php';
$user = require_login($db);

$clients  = $db->query('SELECT id, name FROM clients  WHERE is_active = 1 ORDER BY name')->fetchAll();
$services = $db->query('SELECT id, name FROM services WHERE is_active = 1 ORDER BY name')->fetchAll();

$selected_client_id  = post_int('client_id')  ?? (int)($_GET['client_id']  ?? 0);
$selected_service_id = post_int('service_id') ?? (int)($_GET['service_id'] ?? 0);

$service_fields = [];
if ($selected_service_id) {
  $stmt = $db->prepare(
    'SELECT field_key, label, field_type, options, is_required, display_order
       FROM service_fields WHERE service_id = :sid ORDER BY display_order, id'
  );
  $stmt->execute([':sid' => $selected_service_id]);
  $service_fields = $stmt->fetchAll();
}

$errors = [];
$logged_at = post_str('logged_at') ?? date('Y-m-d\TH:i');
$notes     = post_str('notes') ?? '';
$values    = $_POST['fields'] ?? [];

if (is_post()) {
  csrf_verify();
  $action = post_str('form_mode') ?? 'save';

  if ($action === 'save') {
    if (!$selected_client_id)  $errors[] = 'Please pick a client.';
    if (!$selected_service_id) $errors[] = 'Please pick a service.';
    if (!$logged_at)           $errors[] = 'Please choose a date and time.';

    foreach ($service_fields as $f) {
      if ($f['is_required']) {
        $v = $values[$f['field_key']] ?? '';
        if (trim((string)$v) === '') {
          $errors[] = $f['label'] . ' is required.';
        }
      }
    }

    if (!$errors) {
      $clean = [];
      foreach ($service_fields as $f) {
        $raw = $values[$f['field_key']] ?? null;
        if ($raw === null || $raw === '') { $clean[$f['field_key']] = null; continue; }
        if ($f['field_type'] === 'number') {
          $clean[$f['field_key']] = is_numeric($raw) ? (float)$raw : null;
        } else {
          $clean[$f['field_key']] = (string)$raw;
        }
      }

      $stmt = $db->prepare(
        'INSERT INTO work_logs (client_id, service_id, user_id, logged_at, notes, field_values)
         VALUES (:c, :s, :u, :t, :n, :f)'
      );
      $stmt->execute([
        ':c' => $selected_client_id,
        ':s' => $selected_service_id,
        ':u' => $user['id'],
        ':t' => str_replace('T', ' ', $logged_at) . ':00',
        ':n' => $notes,
        ':f' => json_encode($clean, JSON_UNESCAPED_UNICODE),
      ]);
      flash_set('success', 'Work log saved.');
      redirect('logs.php');
    }
  }
  // action === 'pick' falls through to re-render with the new service fields.
}

$page_title = 'Log work';
$current_nav = 'log';
$user_for_nav = $user;
include __DIR__ . '/includes/layout_header.php';
?>

<h1>Log work</h1>

<?php foreach ($errors as $err): ?>
  <div class="flash flash--error"><?= e($err) ?></div>
<?php endforeach; ?>

<form method="post" action="<?= e(url('log.php')) ?>" class="card stack">
  <?= csrf_field() ?>

  <div>
    <label for="client_id">Client</label>
    <select id="client_id" name="client_id" required>
      <option value="">— pick a client —</option>
      <?php foreach ($clients as $c): ?>
        <option value="<?= (int)$c['id'] ?>" <?= $selected_client_id===(int)$c['id']?'selected':'' ?>>
          <?= e($c['name']) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </div>

  <div>
    <label for="service_id">Service</label>
    <select id="service_id" name="service_id" required
            onchange="document.getElementById('form_mode').value='pick'; this.form.submit();">
      <option value="">— pick a service —</option>
      <?php foreach ($services as $s): ?>
        <option value="<?= (int)$s['id'] ?>" <?= $selected_service_id===(int)$s['id']?'selected':'' ?>>
          <?= e($s['name']) ?>
        </option>
      <?php endforeach; ?>
    </select>
    <noscript class="small muted">If the form doesn't update after picking a service, click the "Update form" button below.</noscript>
  </div>

  <input type="hidden" id="form_mode" name="form_mode" value="save">
  <button type="submit" class="btn btn--secondary"
          onclick="document.getElementById('form_mode').value='pick'">
    Update form for selected service
  </button>

  <?php if ($selected_service_id && $service_fields): ?>
    <hr>
    <h2>Details</h2>
    <?php foreach ($service_fields as $f): ?>
      <?php $name = 'fields[' . $f['field_key'] . ']';
            $val  = $values[$f['field_key']] ?? ''; ?>
      <div>
        <label for="f_<?= e($f['field_key']) ?>">
          <?= e($f['label']) ?><?= $f['is_required'] ? ' *' : '' ?>
        </label>
        <?php if ($f['field_type'] === 'textarea'): ?>
          <textarea id="f_<?= e($f['field_key']) ?>" name="<?= e($name) ?>"<?= $f['is_required']?' required':'' ?>><?= e($val) ?></textarea>
        <?php elseif ($f['field_type'] === 'number'): ?>
          <input id="f_<?= e($f['field_key']) ?>" name="<?= e($name) ?>" type="number" step="any" value="<?= e($val) ?>"<?= $f['is_required']?' required':'' ?>>
        <?php elseif ($f['field_type'] === 'date'): ?>
          <input id="f_<?= e($f['field_key']) ?>" name="<?= e($name) ?>" type="date" value="<?= e($val) ?>"<?= $f['is_required']?' required':'' ?>>
        <?php elseif ($f['field_type'] === 'select'): ?>
          <select id="f_<?= e($f['field_key']) ?>" name="<?= e($name) ?>"<?= $f['is_required']?' required':'' ?>>
            <option value="">— pick one —</option>
            <?php foreach (array_filter(array_map('trim', explode(',', (string)$f['options']))) as $opt): ?>
              <option value="<?= e($opt) ?>" <?= $val===$opt?'selected':'' ?>><?= e($opt) ?></option>
            <?php endforeach; ?>
          </select>
        <?php else: ?>
          <input id="f_<?= e($f['field_key']) ?>" name="<?= e($name) ?>" type="text" value="<?= e($val) ?>"<?= $f['is_required']?' required':'' ?>>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>

    <div>
      <label for="logged_at">When did this happen?</label>
      <input id="logged_at" name="logged_at" type="datetime-local" value="<?= e($logged_at) ?>" required>
    </div>

    <div>
      <label for="notes">Notes (optional)</label>
      <textarea id="notes" name="notes"><?= e($notes) ?></textarea>
    </div>

    <button type="submit" class="btn">Save log</button>
  <?php elseif ($selected_service_id): ?>
    <p class="muted small">This service has no fields configured yet. Ask the admin to add fields under Services.</p>
  <?php endif; ?>
</form>

<?php include __DIR__ . '/includes/layout_footer.php'; ?>
