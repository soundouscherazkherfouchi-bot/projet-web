<?php
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/d_helpers.php';

$certDir = __DIR__ . '/../uploads/certificates/';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    d_csrf_check();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'set_status') {
        $new = $_POST['statut'] ?? '';
        $st = $pdo->prepare('SELECT statut FROM inscriptions WHERE id = ?');
        $st->execute([$id]);
        $old = $st->fetchColumn();

        if (!in_array($new, [D_ST['pending'], D_ST['confirmed'], D_ST['rejected']], true) || $old === false) {
            d_flash('Invalid request.', 'error');
        } elseif (in_array($old, [D_ST['rejected'], D_ST['waiting']], true) && in_array($new, [D_ST['pending'], D_ST['confirmed']], true) && d_places_left($pdo) <= 0) {
            d_flash('No places left: this registration cannot be accepted.', 'error');
        } else {
            $pdo->prepare('UPDATE inscriptions SET statut = ? WHERE id = ?')->execute([$new, $id]);
            if ($new === D_ST['rejected']) d_promote_waiting($pdo);      // free place -> oldest waiting person moves up
            d_flash('Status updated.');
        }
    }

    if ($action === 'delete') {
        $st = $pdo->prepare('SELECT certificat_path FROM inscriptions WHERE id = ?');
        $st->execute([$id]);
        $cert = $st->fetchColumn();
        $pdo->beginTransaction();
        $pdo->prepare('DELETE FROM inscription_sessions WHERE inscription_id = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM inscriptions WHERE id = ?')->execute([$id]);
        $pdo->commit();
        if ($cert) @unlink($certDir . basename($cert));
        d_promote_waiting($pdo);
        d_flash('Registration deleted.');
    }
    d_redirect($_SERVER['REQUEST_URI']);   // back to the same filtered list
}

[$where, $params] = d_reg_filter($_GET);
$st = $pdo->prepare("SELECT i.*, (SELECT COUNT(*) FROM inscription_sessions x WHERE x.inscription_id = i.id) AS nb_sessions
                     FROM inscriptions i $where ORDER BY i.created_at DESC LIMIT 500");
$st->execute($params);
$rows = $st->fetchAll(PDO::FETCH_ASSOC);
$keep = array_intersect_key($_GET, ['q' => 1, 'statut' => 1, 'categorie' => 1]);
$qs = http_build_query($keep);

d_header('Registrations');
?>
<div class="card">
  <form method="get" class="inline">
    <input name="q" placeholder="Search name, email, organization" value="<?= h($_GET['q'] ?? '') ?>" style="width:280px">
    <select name="statut"><option value="">All statuses</option>
      <?php foreach (D_STATUSES as $s): ?><option value="<?= $s ?>" <?= ($_GET['statut'] ?? '') === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?>
    </select>
    <select name="categorie"><option value="">All categories</option>
      <?php foreach (D_CATEGORIES as $c): ?><option value="<?= h($c) ?>" <?= ($_GET['categorie'] ?? '') === $c ? 'selected' : '' ?>><?= h($c) ?></option><?php endforeach; ?>
    </select>
    <button>Filter</button>
    <a class="btn" href="registrations.php">Reset</a>
    <a class="btn" href="export_csv.php?<?= h($qs) ?>">Export CSV</a>
  </form>
  <p class="muted"><?= count($rows) ?> result(s) &middot; places left: <?= d_places_left($pdo) ?></p>
</div>

<table>
  <tr><th>#</th><th>Name</th><th>Email / Phone</th><th>Organization</th><th>Category</th><th>Sessions</th><th>Status</th><th>Actions</th></tr>
  <?php foreach ($rows as $r): ?>
  <tr>
    <td><?= (int)$r['id'] ?></td>
    <td><?= h($r['prenom'] . ' ' . $r['nom']) ?></td>
    <td><?= h($r['email']) ?><br><span class="muted"><?= h($r['phone']) ?></span></td>
    <td><?= h($r['organisation']) ?></td>
    <td><?= h($r['categorie']) ?>
      <?php if (!empty($r['certificat_path'])): ?><br><a href="view_certificate.php?id=<?= (int)$r['id'] ?>" target="_blank">Certificate</a><?php endif; ?></td>
    <td><?= (int)$r['nb_sessions'] ?></td>
    <td><span class="badge <?= h(d_badge_class($r['statut'])) ?>"><?= h($r['statut']) ?></span></td>
    <td class="inline">
      <form method="post" action="registrations.php?<?= h($qs) ?>" style="display:inline">
        <?= d_csrf_field() ?><input type="hidden" name="action" value="set_status"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
        <select name="statut" onchange="this.form.submit()">
          <?php foreach ([D_ST['pending'], D_ST['confirmed'], D_ST['rejected']] as $s): ?>
            <option value="<?= h($s) ?>" <?= $r['statut'] === $s ? 'selected' : '' ?>><?= h(ucfirst($s)) ?></option>
          <?php endforeach; ?>
          <?php if ($r['statut'] === D_ST['waiting']): ?><option value="<?= h(D_ST['waiting']) ?>" selected disabled><?= h(ucfirst(D_ST['waiting'])) ?></option><?php endif; ?>
        </select>
      </form>
      <a class="btn" href="registration_edit.php?id=<?= (int)$r['id'] ?>">Edit</a>
      <form method="post" action="registrations.php?<?= h($qs) ?>" style="display:inline" onsubmit="return confirm('Delete this registration permanently?')">
        <?= d_csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
        <button class="danger">Delete</button>
      </form>
    </td>
  </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="8" class="muted">No registrations found.</td></tr><?php endif; ?>
</table>
<?php d_footer();
