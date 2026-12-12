<?php
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/d_helpers.php';

$errors = [];
$form = ['id' => 0, 'day' => '', 'start_time' => '', 'end_time' => '', 'title' => '', 'intervenant_id' => '', 'room' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    d_csrf_check();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'delete') {
        $pdo->beginTransaction();
        $pdo->prepare('DELETE FROM inscription_sessions WHERE programme_id = ?')->execute([$id]); // avoid FK errors
        $pdo->prepare('DELETE FROM programme WHERE id = ?')->execute([$id]);
        $pdo->commit();
        d_flash('Session deleted.');
        d_redirect('program.php');
    }

    if ($action === 'save') {
        $form = ['id' => $id, 'day' => trim($_POST['day'] ?? ''), 'start_time' => trim($_POST['start_time'] ?? ''),
                 'end_time' => trim($_POST['end_time'] ?? ''), 'title' => trim($_POST['title'] ?? ''),
                 'intervenant_id' => trim($_POST['intervenant_id'] ?? ''), 'room' => trim($_POST['room'] ?? '')];

        // NOTE: if A made the `day` column text ("Day 1"), replace this date check with a length check.
        $d = DateTime::createFromFormat('Y-m-d', $form['day']);
        if (!$d || $d->format('Y-m-d') !== $form['day']) $errors[] = 'Please enter a valid date.';
        foreach (['start_time' => 'Start time', 'end_time' => 'End time'] as $k => $label) {
            $t = DateTime::createFromFormat('H:i', $form[$k]);
            if (!$t || $t->format('H:i') !== $form[$k]) $errors[] = "$label is not valid (HH:MM).";
        }
        if (!$errors && $form['end_time'] <= $form['start_time']) $errors[] = 'End time must be after start time.';
        if ($form['title'] === '' || mb_strlen($form['title']) > 200) $errors[] = 'Title is required (max 200 characters).';
        if (mb_strlen($form['room']) > 50) $errors[] = 'Room name is too long (max 50 characters).';

        $speakerId = null;
        if ($form['intervenant_id'] !== '') {
            $st = $pdo->prepare('SELECT COUNT(*) FROM intervenants WHERE id = ?');
            $st->execute([(int)$form['intervenant_id']]);
            if ($st->fetchColumn()) $speakerId = (int)$form['intervenant_id'];
            else $errors[] = 'Unknown speaker.';
        }

        if (!$errors) {
            if ($id) {
                $pdo->prepare('UPDATE programme SET day=?, start_time=?, end_time=?, title=?, intervenant_id=?, room=? WHERE id=?')
                    ->execute([$form['day'], $form['start_time'], $form['end_time'], $form['title'], $speakerId, $form['room'], $id]);
            } else {
                $pdo->prepare('INSERT INTO programme (day, start_time, end_time, title, intervenant_id, room) VALUES (?,?,?,?,?,?)')
                    ->execute([$form['day'], $form['start_time'], $form['end_time'], $form['title'], $speakerId, $form['room']]);
            }
            d_flash('Session saved.');
            d_redirect('program.php');
        }
    }
} elseif (isset($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM programme WHERE id = ?');
    $st->execute([(int)$_GET['edit']]);
    if ($row = $st->fetch(PDO::FETCH_ASSOC)) {
        $row['start_time'] = substr($row['start_time'], 0, 5);
        $row['end_time'] = substr($row['end_time'], 0, 5);
        $form = $row;
    }
}

$speakers = $pdo->query('SELECT id, name FROM intervenants ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);
$sessions = $pdo->query('SELECT p.*, s.name AS speaker FROM programme p
                         LEFT JOIN intervenants s ON s.id = p.intervenant_id
                         ORDER BY p.day, p.start_time')->fetchAll(PDO::FETCH_ASSOC);

d_header('Program');
foreach ($errors as $e) echo '<div class="alert error">' . h($e) . '</div>';
?>
<div class="card">
  <h2><?= $form['id'] ? 'Edit session' : 'Add a session' ?></h2>
  <form method="post">
    <?= d_csrf_field() ?>
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?= (int)$form['id'] ?>">
    <label>Day *<input type="date" name="day" required value="<?= h($form['day']) ?>"></label>
    <label>Start time *<input type="time" name="start_time" required value="<?= h($form['start_time']) ?>"></label>
    <label>End time *<input type="time" name="end_time" required value="<?= h($form['end_time']) ?>"></label>
    <label>Title *<input name="title" maxlength="200" required value="<?= h($form['title']) ?>"></label>
    <label>Speaker
      <select name="intervenant_id">
        <option value="">(none)</option>
        <?php foreach ($speakers as $s): ?>
          <option value="<?= (int)$s['id'] ?>" <?= (string)$form['intervenant_id'] === (string)$s['id'] ? 'selected' : '' ?>><?= h($s['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Room<input name="room" maxlength="50" value="<?= h($form['room']) ?>"></label>
    <button>Save</button>
    <?php if ($form['id']): ?><a class="btn" href="program.php">Cancel</a><?php endif; ?>
  </form>
</div>

<table>
  <tr><th>Day</th><th>Time</th><th>Title</th><th>Speaker</th><th>Room</th><th>Actions</th></tr>
  <?php foreach ($sessions as $p): ?>
  <tr>
    <td><?= h($p['day']) ?></td>
    <td><?= h(substr($p['start_time'], 0, 5)) ?> - <?= h(substr($p['end_time'], 0, 5)) ?></td>
    <td><?= h($p['title']) ?></td>
    <td><?= h($p['speaker'] ?? '-') ?></td>
    <td><?= h($p['room']) ?></td>
    <td class="inline">
      <a class="btn" href="program.php?edit=<?= (int)$p['id'] ?>">Edit</a>
      <form method="post" style="display:inline" onsubmit="return confirm('Delete this session? Registrations to it will be unlinked.')">
        <?= d_csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
        <button class="danger">Delete</button>
      </form>
    </td>
  </tr>
  <?php endforeach; ?>
  <?php if (!$sessions): ?><tr><td colspan="6" class="muted">No sessions yet.</td></tr><?php endif; ?>
</table>
<?php d_footer();
