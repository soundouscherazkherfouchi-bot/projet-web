<?php
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/d_helpers.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    d_csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if ($action === 'delete') {
        $pdo->prepare('DELETE FROM messages_contact WHERE id = ?')->execute([$id]);
        d_flash('Message deleted.');
    } elseif ($action === 'toggle') {
        $pdo->prepare('UPDATE messages_contact SET is_read = 1 - is_read WHERE id = ?')->execute([$id]);
    }
    d_redirect('messages.php');
}

$view = null;
if (isset($_GET['id'])) {
    $st = $pdo->prepare('SELECT * FROM messages_contact WHERE id = ?');
    $st->execute([(int)$_GET['id']]);
    $view = $st->fetch(PDO::FETCH_ASSOC);
    if ($view && !$view['is_read']) {
        $pdo->prepare('UPDATE messages_contact SET is_read = 1 WHERE id = ?')->execute([$view['id']]);
    }
}
$messages = $pdo->query('SELECT id, name, email, subject, created_at, is_read FROM messages_contact ORDER BY created_at DESC LIMIT 500')->fetchAll(PDO::FETCH_ASSOC);

d_header('Contact messages');
if ($view): ?>
<div class="card">
  <h2><?= h($view['subject']) ?></h2>
  <p class="muted">From <?= h($view['name']) ?> &lt;<?= h($view['email']) ?>&gt; &middot; <?= h($view['created_at']) ?></p>
  <p><?= nl2br(h($view['message'])) ?></p>
  <a class="btn" href="mailto:<?= h($view['email']) ?>">Reply by email</a> <a class="btn" href="messages.php">Back</a>
</div>
<?php endif; ?>
<table>
  <tr><th></th><th>From</th><th>Subject</th><th>Date</th><th>Actions</th></tr>
  <?php foreach ($messages as $m): ?>
  <tr style="<?= $m['is_read'] ? '' : 'font-weight:bold' ?>">
    <td><?= $m['is_read'] ? '' : '&#9679;' ?></td>
    <td><?= h($m['name']) ?><br><span class="muted"><?= h($m['email']) ?></span></td>
    <td><a href="messages.php?id=<?= (int)$m['id'] ?>"><?= h($m['subject']) ?></a></td>
    <td><?= h($m['created_at']) ?></td>
    <td class="inline">
      <form method="post" style="display:inline"><?= d_csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
        <button><?= $m['is_read'] ? 'Mark unread' : 'Mark read' ?></button></form>
      <form method="post" style="display:inline" onsubmit="return confirm('Delete this message?')"><?= d_csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
        <button class="danger">Delete</button></form>
    </td>
  </tr>
  <?php endforeach; ?>
  <?php if (!$messages): ?><tr><td colspan="5" class="muted">No messages yet.</td></tr><?php endif; ?>
</table>
<?php d_footer();
