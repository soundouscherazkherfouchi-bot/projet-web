<?php
session_start();
require_once __DIR__ . '/../config/db.php';
// require_once __DIR__ . '/../includes/functions.php'; // uncomment if the file exists

// Flash message from register_process.php
$flash = $_SESSION['flash'] ?? null;
$old = $_SESSION['old'] ?? [];
unset($_SESSION['flash'], $_SESSION['old']);

// 1. Sessions grouped by day (with speaker + room for display only)
try {
    $rows = $pdo->query("SELECT p.id, p.day, p.start_time, p.end_time, p.title, p.room, i.name AS speaker
                         FROM programme p
                         LEFT JOIN intervenants i ON i.id = p.intervenant_id
                         ORDER BY p.day, p.start_time")->fetchAll();
} catch (Throwable $e) {
    // Fallback if a column name differs: same list without speaker / room
    $rows = $pdo->query("SELECT id, day, start_time, end_time, title
                         FROM programme ORDER BY day, start_time")->fetchAll();
}
$byDay = [];
foreach ($rows as $r) { $byDay[$r['day']][] = $r; }

// 2. Remaining places
$capacity = (int)$pdo->query("SELECT capacity FROM conference_info LIMIT 1")->fetchColumn();
$taken = (int)$pdo->query("SELECT COUNT(*) FROM inscriptions
                           WHERE statut IN ('pending','confirmed')")->fetchColumn();
$remaining = max(0, $capacity - $taken);
$isFull = ($remaining === 0);

// Display helper only (does not touch the submitted values)
function formatDay(string $day): string {
    $t = strtotime($day);
    return $t ? date('l, j F Y', $t) : $day;
}
?>
<?php
// Load the shared page layout once, then load registration-specific CSS
// after style.css so its scoped rules take priority on this page.
$extraStylesheets = ['register.css'];
include __DIR__ . '/../includes/header.php';
?>

<main class="container reg-page">

  <!-- Title -->
  <div class="reg-hero">
    <h1>Conference Registration</h1>
    <p class="reg-lead">Reserve your seat and choose the sessions you want to attend.</p>

    <p class="places <?= $isFull ? 'full' : '' ?>">
      <span class="places-dot" aria-hidden="true"></span>
      <?php if ($isFull): ?>
        The conference is full: you will be added to the waiting list.
      <?php else: ?>
        Remaining places: <strong><?= $remaining ?></strong>
      <?php endif; ?>
    </p>
  </div>

  <!-- Form card -->
  <div class="reg-card">
    <div class="reg-card-head">
      <h2>Register now</h2>
      <p>Enter your details and choose your sessions.</p>
    </div>

    <?php if ($flash): ?>
      <div class="flash-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>" role="status">
        <?= htmlspecialchars($flash['msg']) ?>
      </div>
    <?php endif; ?>

    <form id="register-form" action="register_process.php" method="post"
          enctype="multipart/form-data" novalidate>

      <div class="reg-grid">
        <div class="form-group">
          <label for="nom">Last name *</label>
          <input type="text" id="nom" name="nom" value="<?= htmlspecialchars($old['nom'] ?? '') ?>" required>
        </div>

        <div class="form-group">
          <label for="prenom">First name *</label>
          <input type="text" id="prenom" name="prenom" value="<?= htmlspecialchars($old['prenom'] ?? '') ?>" required>
        </div>

        <div class="form-group">
          <label for="email">Email *</label>
          <input type="email" id="email" name="email" value="<?= htmlspecialchars($old['email'] ?? '') ?>" required>
        </div>

        <div class="form-group">
          <label for="phone">Phone *</label>
          <input type="tel" id="phone" name="phone" value="<?= htmlspecialchars($old['phone'] ?? '') ?>" required>
        </div>

        <div class="form-group">
          <label for="organisation">Organization *</label>
          <input type="text" id="organisation" name="organisation" value="<?= htmlspecialchars($old['organisation'] ?? '') ?>" required>
        </div>

        <div class="form-group">
          <label for="categorie">Category *</label>
          <select id="categorie" name="categorie" required>
            <option value="">-- Select --</option>
            <option value="Student" <?= ($old['categorie'] ?? '') === 'Student' ? 'selected' : '' ?>>Student</option>
            <option value="Professional" <?= ($old['categorie'] ?? '') === 'Professional' ? 'selected' : '' ?>>Professional</option>
            <option value="Academic" <?= ($old['categorie'] ?? '') === 'Academic' ? 'selected' : '' ?>>Academic</option>
          </select>
        </div>
      </div>

      <!-- Shown by register.js only when "Student" is selected -->
      <div id="certificat-group" class="form-group reg-upload" style="display:none">
        <label for="certificat">Student certificate * (PDF/JPG/PNG, max 2 MB)</label>
        <input type="file" id="certificat" name="certificat" accept=".pdf,.jpg,.jpeg,.png">
      </div>

      <!-- Sessions -->
      <section class="reg-section">
        <h3 class="reg-title">Sessions</h3>
        <p class="reg-hint">Select every session you plan to attend.</p>

        <div id="sessions-group">
          <?php foreach ($byDay as $day => $list): ?>
            <div class="day">
              <h4><?= htmlspecialchars(formatDay((string)$day)) ?></h4>
              <?php foreach ($list as $s): ?>
                <label class="session">
                  <input type="checkbox" name="sessions[]" value="<?= (int)$s['id'] ?>">
                  <span class="session-body">
                    <span class="session-time"><?= htmlspecialchars(substr($s['start_time'], 0, 5) . ' - ' . substr($s['end_time'], 0, 5)) ?></span>
                    <span class="session-title"><?= htmlspecialchars($s['title']) ?></span>
                    <?php if (!empty($s['speaker']) || !empty($s['room'])): ?>
                      <span class="session-meta">
                        <?php if (!empty($s['speaker'])): ?>
                          <span>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                            <?= htmlspecialchars($s['speaker']) ?>
                          </span>
                        <?php endif; ?>
                        <?php if (!empty($s['room'])): ?>
                          <span>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s7-5.6 7-11a7 7 0 1 0-14 0c0 5.4 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>
                            <?= htmlspecialchars($s['room']) ?>
                          </span>
                        <?php endif; ?>
                      </span>
                    <?php endif; ?>
                  </span>
                </label>
              <?php endforeach; ?>
            </div>
          <?php endforeach; ?>
        </div>
      </section>

      <!-- Terms + submit -->
      <section class="reg-final">
        <label class="terms">
          <input type="checkbox" id="terms" name="terms" value="1" required>
          I accept the terms and conditions *
        </label>

        <div id="form-errors" class="errors"></div>
        <button type="submit">Submit registration</button>
      </section>

    </form>
  </div>
</main>

<script src="../assets/js/jquery.min.js"></script>
<script src="../assets/js/register.js"></script>

<?php
include __DIR__ . '/../includes/footer.php';
?>
