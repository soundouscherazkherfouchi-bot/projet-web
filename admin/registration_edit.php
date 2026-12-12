<?php
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/d_helpers.php';

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$st = $pdo->prepare('SELECT * FROM inscriptions WHERE id = ?');
$st->execute([$id]);
$reg = $st->fetch(PDO::FETCH_ASSOC);
if (!$reg) { d_flash('Registration not found.', 'error'); d_redirect('registrations.php'); }

$allSessions = $pdo->query('SELECT id, day, start_time, title FROM programme ORDER BY day, start_time')->fetchAll(PDO::FETCH_ASSOC);
$st = $pdo->prepare('SELECT programme_id FROM inscription_sessions WHERE inscription_id = ?');
$st->execute([$id]);
$selected = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    d_csrf_check();
    $f = ['nom' => trim($_POST['nom'] ?? ''), 'prenom' => trim($_POST['prenom'] ?? ''), 'email' => trim($_POST['email'] ?? ''),
          'phone' => trim($_POST['phone'] ?? ''), 'organisation' => trim($_POST['organisation'] ?? ''),
          'categorie' => $_POST['categorie'] ?? ''];
    $reg = array_merge($reg, $f);

    if ($f['nom'] === '' || mb_strlen($f['nom']) > 100) $errors[] = 'Last name is required.';
    if ($f['prenom'] === '' || mb_strlen($f['prenom']) > 100) $errors[] = 'First name is required.';
    if (!filter_var($f['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email address.';
    if (!preg_match('/^[0-9+\s().-]{6,20}$/', $f['phone'])) $errors[] = 'Invalid phone number.';
    if (mb_strlen($f['organisation']) > 150) $errors[] = 'Organization is too long.';
    if (!in_array($f['categorie'], D_CATEGORIES, true)) $errors[] = 'Invalid category.';

    $chosen = array_values(array_unique(array_map('intval', (array)($_POST['sessions'] ?? []))));
    $validIds = array_map(fn($s) => (int)$s['id'], $allSessions);
    if (array_diff($chosen, $validIds)) $errors[] = 'Unknown session selected.';

    if (!$errors) {                                    // email must stay unique
        $st = $pdo->prepare('SELECT COUNT(*) FROM inscriptions WHERE email = ? AND id <> ?');
        $st->execute([$f['email'], $id]);
        if ($st->fetchColumn()) $errors[] = 'Another registration already uses this email.';
    }

    if (!$errors) {
        $pdo->beginTransaction();
        $pdo->prepare('UPDATE inscriptions SET nom=?, prenom=?, email=?, phone=?, organisation=?, categorie=? WHERE id=?')
            ->execute([$f['nom'], $f['prenom'], $f['email'], $f['phone'], $f['organisation'], $f['categorie'], $id]);
        $pdo->prepare('DELETE FROM inscription_sessions WHERE inscription_id = ?')->execute([$id]);
        $ins = $pdo->prepare('INSERT INTO inscription_sessions (inscription_id, programme_id) VALUES (?, ?)');
        foreach ($chosen as $pid) $ins->execute([$id, $pid]);
        $pdo->commit();
        d_flash('Registration updated.');
        d_redirect('registrations.php');
    }
    $selected = $chosen;
}

d_header('Edit registration #' . $id);
foreach ($errors as $e) echo '<div class="alert error">' . h($e) . '</div>';
?>
<div class="card">
<form method="post">
  <?= d_csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
  <label>Last name *<input name="nom" required maxlength="100" value="<?= h($reg['nom']) ?>"></label>
  <label>First name *<input name="prenom" required maxlength="100" value="<?= h($reg['prenom']) ?>"></label>
  <label>Email *<input type="email" name="email" required value="<?= h($reg['email']) ?>"></label>
  <label>Phone *<input name="phone" required value="<?= h($reg['phone']) ?>"></label>
  <label>Organization<input name="organisation" maxlength="150" value="<?= h($reg['organisation']) ?>"></label>
  <label>Category *
    <select name="categorie">
      <?php foreach (D_CATEGORIES as $c): ?><option value="<?= h($c) ?>" <?= $reg['categorie'] === $c ? 'selected' : '' ?>><?= h($c) ?></option><?php endforeach; ?>
    </select>
  </label>
  <fieldset><legend>Sessions</legend>
    <?php foreach ($allSessions as $s): ?>
      <label style="display:block"><input type="checkbox" name="sessions[]" value="<?= (int)$s['id'] ?>" style="width:auto"
        <?= in_array((int)$s['id'], $selected, true) ? 'checked' : '' ?>>
        <?= h($s['day']) ?> <?= h(substr($s['start_time'], 0, 5)) ?> - <?= h($s['title']) ?></label>
    <?php endforeach; ?>
  </fieldset>
  <p class="muted">Status is changed from the list page.</p>
  <button>Save</button> <a class="btn" href="registrations.php">Cancel</a>
</form>
</div>
<?php d_footer();
