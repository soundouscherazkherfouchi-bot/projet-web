<?php
// Member A - Days 4-5: organizer dashboard and registration statistics.
require_once __DIR__ . '/../includes/auth.php';

$pageTitle = 'Dashboard';
$conference = getConference($pdo);

// Initialize every status so the dashboard and chart also work with an empty table.
$counts = [
    'pending' => 0,
    'confirmed' => 0,
    'rejected' => 0,
    'waiting' => 0,
];

$statusStmt = $pdo->query(
    "SELECT statut, COUNT(*) AS total
     FROM inscriptions
     GROUP BY statut"
);
foreach ($statusStmt->fetchAll() as $row) {
    if (array_key_exists($row['statut'], $counts)) {
        $counts[$row['statut']] = (int) $row['total'];
    }
}

$totalRegistrations = array_sum($counts);
$capacity = (int) ($conference['capacity'] ?? 0);
// The project plan defines remaining places as capacity - confirmed - pending.
$remainingPlaces = max(0, $capacity - $counts['confirmed'] - $counts['pending']);

$latestStmt = $pdo->query(
    'SELECT id, nom, prenom, email, organisation, statut, created_at
     FROM inscriptions
     ORDER BY created_at DESC, id DESC
     LIMIT 8'
);
$latestRegistrations = $latestStmt->fetchAll();

$chartData = [
    'labels' => ['Confirmed', 'Pending', 'Rejected', 'Waiting'],
    'values' => [
        $counts['confirmed'],
        $counts['pending'],
        $counts['rejected'],
        $counts['waiting'],
    ],
];

include __DIR__ . '/../includes/admin_header.php';
?>


<section class="dashboard-welcome">
  <div>
    <p class="dashboard-eyebrow">Organizer overview</p>
    <h2>Welcome back, <?= e(currentAdmin()['name']) ?>!</h2>
    <p>Here is the latest overview of your conference registrations.</p>
  </div>
  <?php if ($conference): ?>
    <div class="dashboard-conference">
      <span>Current conference</span>
      <strong><?= e($conference['title']) ?></strong>
      <small><?= e($conference['theme']) ?></small>
    </div>
  <?php endif; ?>
</section>

<?php if (!$conference): ?>
  <div class="flash flash-error">
    No conference information has been configured yet. Please complete the
    <a href="<?= e(BASE_URL) ?>/admin/conference.php">conference settings</a> first.
  </div>
<?php endif; ?>

<section class="stats-grid" aria-label="Registration statistics">
  <article class="stat-card stat-total">
    <div class="stat-card-top"><span>Total registrations</span><span class="stat-icon">◎</span></div>
    <strong><?= $totalRegistrations ?></strong>
    <small>All registration statuses</small>
  </article>
  <article class="stat-card stat-confirmed">
    <div class="stat-card-top"><span>Confirmed</span><span class="stat-icon">✓</span></div>
    <strong><?= $counts['confirmed'] ?></strong>
    <small>Accepted registrations</small>
  </article>
  <article class="stat-card stat-pending">
    <div class="stat-card-top"><span>Pending</span><span class="stat-icon">◷</span></div>
    <strong><?= $counts['pending'] ?></strong>
    <small>Awaiting review</small>
  </article>
  <article class="stat-card stat-rejected">
    <div class="stat-card-top"><span>Rejected</span><span class="stat-icon">×</span></div>
    <strong><?= $counts['rejected'] ?></strong>
    <small>Not accepted</small>
  </article>
  <article class="stat-card stat-remaining">
    <div class="stat-card-top"><span>Remaining places</span><span class="stat-icon">▣</span></div>
    <strong><?= $remainingPlaces ?></strong>
    <small><?= $capacity ?> total capacity · confirmed + pending deducted</small>
  </article>
</section>

<section class="dashboard-panels">
  <article class="dashboard-panel chart-panel">
    <div class="panel-heading">
      <div><h2>Registration status</h2><p>Distribution by current status</p></div>
    </div>
    <div class="chart-wrap">
      <canvas id="registrationChart" aria-label="Doughnut chart showing registration statuses" role="img"></canvas>
      <p id="chartFallback" class="chart-fallback" hidden>Chart could not be loaded. The statistics above are still available.</p>
    </div>
  </article>

  <article class="dashboard-panel capacity-panel">
    <div class="panel-heading"><div><h2>Capacity overview</h2><p>Places currently occupied</p></div></div>
    <?php
      $occupiedPlaces = $counts['confirmed'] + $counts['pending'];
      $capacityPercent = $capacity > 0 ? min(100, (int) round(($occupiedPlaces / $capacity) * 100)) : 0;
    ?>
    <div class="capacity-number"><strong><?= $occupiedPlaces ?></strong><span>/ <?= $capacity ?> places</span></div>
    <div class="capacity-track" role="progressbar" aria-valuenow="<?= $capacityPercent ?>" aria-valuemin="0" aria-valuemax="100" aria-label="Capacity used">
      <span style="width: <?= $capacityPercent ?>%"></span>
    </div>
    <p class="capacity-caption"><?= $capacityPercent ?>% of the conference capacity is currently reserved.</p>
    <a class="dashboard-link" href="<?= e(BASE_URL) ?>/admin/registrations.php">Manage registrations →</a>
  </article>
</section>

<section class="dashboard-panel latest-panel">
  <div class="panel-heading latest-heading">
    <div><h2>Latest registrations</h2><p>The 8 most recently submitted registrations</p></div>
    <a class="dashboard-link" href="<?= e(BASE_URL) ?>/admin/registrations.php">View all →</a>
  </div>
  <?php if ($latestRegistrations): ?>
    <div class="table-scroll">
      <table class="latest-table">
        <thead><tr><th>Name</th><th>Email</th><th>Organization</th><th>Date</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($latestRegistrations as $registration): ?>
          <tr>
            <td><strong><?= e(trim($registration['prenom'] . ' ' . $registration['nom'])) ?></strong></td>
            <td><?= e($registration['email']) ?></td>
            <td><?= e($registration['organisation'] ?: '—') ?></td>
            <td><?= e(date('d M Y, H:i', strtotime($registration['created_at']))) ?></td>
            <td><span class="status-badge status-<?= e($registration['statut']) ?>"><?= e(ucfirst($registration['statut'])) ?></span></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <div class="empty-state"><strong>No registrations yet</strong><span>New registrations will appear here.</span></div>
  <?php endif; ?>
</section>

<script>
  window.registrationChartData = <?= json_encode($chartData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
</script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js" defer></script>
<script src="<?= e(BASE_URL) ?>/assets/js/dashboard.js" defer></script>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
