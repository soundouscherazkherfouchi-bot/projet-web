<?php
require __DIR__ . '/../includes/auth.php';      // A: blocks non-logged-in users
require __DIR__ . '/../config/db.php';          // A: must define $pdo
require __DIR__ . '/../includes/d_helpers.php';

$uploadDir = __DIR__ . '/../uploads/photos/';
$errors = [];
$form = ['id' => 0, 'name' => '', 'bio' => '', 'topic' => '', 'photo' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    d_csrf_check();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'delete') {
        $st = $pdo->prepare('SELECT COUNT(*) FROM programme WHERE intervenant_id = ?');
        $st->execute([$id]);
        if ($st->fetchColumn() > 0) {
            d_flash('Cannot delete: this speaker is used in the program. Change those sessions first.', 'error');
        } else {
            $st = $pdo->prepare('SELECT photo FROM intervenants WHERE id = ?');
            $st->execute([$id]);
            $old = $st->fetchColumn();
            $pdo->prepare('DELETE FROM intervenants WHERE id = ?')->execute([$id]);
            if ($old) @unlink($uploadDir . basename($old));
            d_flash('Speaker deleted.');
        }
        d_redirect('speakers.php');
    }

    if ($action === 'save') {
        $form = ['id' => $id, 'name' => trim($_POST['name'] ?? ''), 'bio' => trim($_POST['bio'] ?? ''),
                 'topic' => trim($_POST['topic'] ?? ''), 'photo' => ''];
        if ($form['name'] === '' || mb_strlen($form['name']) > 100) $errors[] = 'Name is required (max 100 characters).';
        if ($form['topic'] === '' || mb_strlen($form['topic']) > 200) $errors[] = 'Topic is required (max 200 characters).';
        if (mb_strlen($form['bio']) > 2000) $errors[] = 'Biography is too long (max 2000 characters).';

        $newPhoto = null;
        if (!empty($_FILES['photo']['name'])) {
            try { $newPhoto = d_upload_image($_FILES['photo'], $uploadDir); }
            catch (RuntimeException $e) { $errors[] = $e->getMessage(); }
        }

        if (!$errors) {
            if ($id) {
                $st = $pdo->prepare('SELECT photo FROM intervenants WHERE id = ?');
                $st->execute([$id]);
                $old = $st->fetchColumn();
                $pdo->prepare('UPDATE intervenants SET name=?, bio=?, topic=?, photo=? WHERE id=?')
                    ->execute([$form['name'], $form['bio'], $form['topic'], $newPhoto ?? $old, $id]);
                if ($newPhoto && $old) @unlink($uploadDir . basename($old));
            } else {
                $pdo->prepare('INSERT INTO intervenants (name, bio, topic, photo) VALUES (?,?,?,?)')
                    ->execute([$form['name'], $form['bio'], $form['topic'], $newPhoto]);
            }
            d_flash('Speaker saved.');
            d_redirect('speakers.php');
        }
        if ($newPhoto) @unlink($uploadDir . $newPhoto);   // validation failed: do not keep the new file
    }
} elseif (isset($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM intervenants WHERE id = ?');
    $st->execute([(int)$_GET['edit']]);
    if ($row = $st->fetch(PDO::FETCH_ASSOC)) $form = $row;
}

$speakers = $pdo->query('SELECT * FROM intervenants ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);

d_header('Speakers');
foreach ($errors as $e) echo '<div class="alert error">' . h($e) . '</div>';
?>
<div class="card">
  <h2><?= $form['id'] ? 'Edit speaker' : 'Add a speaker' ?></h2>
  <form method="post" enctype="multipart/form-data">
    <?= d_csrf_field() ?>
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?= (int)$form['id'] ?>">
    <label>Name *<input name="name" maxlength="100" required value="<?= h($form['name']) ?>"></label>
    <label>Talk topic *<input name="topic" maxlength="200" required value="<?= h($form['topic']) ?>"></label>
    <label>Biography<textarea name="bio" rows="4" maxlength="2000"><?= h($form['bio']) ?></textarea></label>
    <label>Photo (JPG/PNG/WEBP, max 2 MB)<input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label>
    <button>Save</button>
    <?php if ($form['id']): ?><a class="btn" href="speakers.php">Cancel</a><?php endif; ?>
  </form>
</div>

<table>
  <tr><th>Photo</th><th>Name</th><th>Topic</th><th>Actions</th></tr>
  <?php foreach ($speakers as $s): ?>
  <tr>
    <td><?php if ($s['photo']): ?><img src="../uploads/photos/<?= h(basename($s['photo'])) ?>" alt="" width="48" height="48" style="object-fit:cover;border-radius:50%"><?php endif; ?></td>
    <td><?= h($s['name']) ?></td>
    <td><?= h($s['topic']) ?></td>
    <td class="inline">
      <a class="btn" href="speakers.php?edit=<?= (int)$s['id'] ?>">Edit</a>
      <form method="post" style="display:inline" onsubmit="return confirm('Delete this speaker?')">
        <?= d_csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
        <button class="danger">Delete</button>
      </form>
    </td>
  </tr>
  <?php endforeach; ?>
  <?php if (!$speakers): ?><tr><td colspan="4" class="muted">No speakers yet.</td></tr><?php endif; ?>
</table>
<?php d_footer();
