<?php
require_once __DIR__ . '/includes/auth.php';
$user = require_role($db, 'admin');

if (is_post()) {
  csrf_verify();
  $action = post_str('action');

  if ($action === 'create') {
    $name  = post_str('name');
    if (!$name) {
      flash_set('error', 'Client name is required.');
    } else {
      $stmt = $db->prepare(
        'INSERT INTO clients (name, contact_email, contact_phone, notes)
         VALUES (:n, :e, :p, :no)'
      );
      $stmt->execute([
        ':n'  => $name,
        ':e'  => post_str('contact_email'),
        ':p'  => post_str('contact_phone'),
        ':no' => post_str('notes'),
      ]);
      flash_set('success', 'Client added.');
    }
    redirect('clients.php');
  }

  if ($action === 'update') {
    $id = post_int('id');
    if ($id) {
      $stmt = $db->prepare(
        'UPDATE clients SET name=:n, contact_email=:e, contact_phone=:p, notes=:no, is_active=:a
         WHERE id=:id'
      );
      $stmt->execute([
        ':id' => $id,
        ':n'  => post_str('name'),
        ':e'  => post_str('contact_email'),
        ':p'  => post_str('contact_phone'),
        ':no' => post_str('notes'),
        ':a'  => isset($_POST['is_active']) ? 1 : 0,
      ]);
      flash_set('success', 'Client updated.');
    }
    redirect('clients.php');
  }
}

$clients = $db->query('SELECT * FROM clients ORDER BY is_active DESC, name')->fetchAll();

$page_title = 'Clients';
$current_nav = 'clients';
$user_for_nav = $user;
include __DIR__ . '/includes/layout_header.php';
?>

<h1>Clients</h1>

<details class="card">
  <summary><strong>+ Add a client</strong></summary>
  <form method="post" action="<?= e(url('clients.php')) ?>" class="stack" style="margin-top:12px;">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="create">
    <div>
      <label for="name">Name *</label>
      <input id="name" name="name" type="text" required>
    </div>
    <div class="row">
      <div style="flex:1; min-width:200px;">
        <label for="contact_email">Contact email</label>
        <input id="contact_email" name="contact_email" type="email">
      </div>
      <div style="flex:1; min-width:200px;">
        <label for="contact_phone">Contact phone</label>
        <input id="contact_phone" name="contact_phone" type="text">
      </div>
    </div>
    <div>
      <label for="notes">Notes</label>
      <textarea id="notes" name="notes"></textarea>
    </div>
    <button type="submit" class="btn">Add client</button>
  </form>
</details>

<?php foreach ($clients as $c): ?>
  <div class="card">
    <details>
      <summary>
        <strong><?= e($c['name']) ?></strong>
        <?= $c['is_active'] ? '' : ' <span class="muted small">(inactive)</span>' ?>
        <span class="muted small">— <?= e($c['contact_email'] ?? '') ?> <?= e($c['contact_phone'] ?? '') ?></span>
      </summary>
      <form method="post" action="<?= e(url('clients.php')) ?>" class="stack" style="margin-top:12px;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
        <div>
          <label>Name</label>
          <input name="name" type="text" value="<?= e($c['name']) ?>" required>
        </div>
        <div class="row">
          <div style="flex:1; min-width:200px;">
            <label>Contact email</label>
            <input name="contact_email" type="email" value="<?= e($c['contact_email'] ?? '') ?>">
          </div>
          <div style="flex:1; min-width:200px;">
            <label>Contact phone</label>
            <input name="contact_phone" type="text" value="<?= e($c['contact_phone'] ?? '') ?>">
          </div>
        </div>
        <div>
          <label>Notes</label>
          <textarea name="notes"><?= e($c['notes'] ?? '') ?></textarea>
        </div>
        <label class="small">
          <input type="checkbox" name="is_active" value="1" <?= $c['is_active']?'checked':'' ?>>
          Active
        </label>
        <button type="submit" class="btn">Save changes</button>
      </form>
    </details>
  </div>
<?php endforeach; ?>

<?php include __DIR__ . '/includes/layout_footer.php'; ?>
