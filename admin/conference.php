<?php
// Edit the conference information (title, theme, dates, venue, map coordinates, capacity).
require_once __DIR__ . '/../includes/auth.php';

/** "2027-03-15T09:00" (browser input) -> DateTime, or null if invalid. */
function parseInputDate(string $value): ?DateTime
{
    $date = DateTime::createFromFormat('Y-m-d\TH:i', $value);
    $err  = DateTime::getLastErrors();
    if (!$date || ($err && ($err['warning_count'] > 0 || $err['error_count'] > 0))) {
        return null;
    }
    return $date;
}

/** "2027-03-15 09:00:00" (database) -> "2027-03-15T09:00" (browser input). */
function toInputDate(?string $value): string
{
    return $value ? date('Y-m-d\TH:i', strtotime($value)) : '';
}

$conf   = getConference($pdo);
$errors = [];

// Values shown in the form (database values first, submitted values after a failed save)
$data = [];
foreach (['title', 'theme', 'description', 'objectives', 'target_audience', 'topics', 'venue_name', 'address'] as $f) {
    $data[$f] = $conf[$f] ?? '';
}
$data['start_date'] = toInputDate($conf['start_date'] ?? null);
$data['end_date']   = toInputDate($conf['end_date'] ?? null);
$data['latitude']   = $conf['latitude'] ?? '';
$data['longitude']  = $conf['longitude'] ?? '';
$data['capacity']   = $conf['capacity'] ?? 300;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $errors[] = 'Your session expired. Please try again.';
    } else {
        foreach (['title', 'theme', 'description', 'objectives', 'target_audience', 'topics', 'venue_name', 'address'] as $f) {
            $data[$f] = sanitize($_POST[$f] ?? '');
        }
        $data['start_date'] = trim((string) ($_POST['start_date'] ?? ''));
        $data['end_date']   = trim((string) ($_POST['end_date'] ?? ''));
        $data['latitude']   = trim((string) ($_POST['latitude'] ?? ''));
        $data['longitude']  = trim((string) ($_POST['longitude'] ?? ''));
        $data['capacity']   = trim((string) ($_POST['capacity'] ?? ''));

        // --- Validation (server side) ---
        if ($data['title'] === '' || mb_strlen($data['title']) > 255) {
            $errors[] = 'Title is required (255 characters max).';
        }
        if ($data['theme'] === '' || mb_strlen($data['theme']) > 255) {
            $errors[] = 'Theme is required (255 characters max).';
        }
        if (mb_strlen($data['venue_name']) > 255 || mb_strlen($data['address']) > 255) {
            $errors[] = 'Venue name and address must be 255 characters or fewer.';
        }

        $start = parseInputDate($data['start_date']);
        $end   = parseInputDate($data['end_date']);
        if (!$start || !$end) {
            $errors[] = 'Please enter valid start and end dates.';
        } elseif ($end < $start) {
            $errors[] = 'The end date must be after the start date.';
        }

        $lat = $data['latitude'];
        $lng = $data['longitude'];
        if ($lat !== '' && (!is_numeric($lat) || $lat < -90 || $lat > 90)) {
            $errors[] = 'Latitude must be a number between -90 and 90.';
        }
        if ($lng !== '' && (!is_numeric($lng) || $lng < -180 || $lng > 180)) {
            $errors[] = 'Longitude must be a number between -180 and 180.';
        }

        $capacity = filter_var($data['capacity'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100000]]);
        if ($capacity === false) {
            $errors[] = 'Capacity must be a whole number between 1 and 100000.';
        } else {
            // Do not allow a capacity smaller than the places already taken
            $taken = (int) $pdo->query("SELECT COUNT(*) FROM inscriptions WHERE statut IN ('confirmed','pending')")->fetchColumn();
            if ($capacity < $taken) {
                $errors[] = "Capacity cannot be lower than the $taken places already taken (confirmed + pending).";
            }
        }

        // --- Save ---
        if (!$errors) {
            $params = [
                ':title'           => $data['title'],
                ':theme'           => $data['theme'],
                ':description'     => $data['description'],
                ':objectives'      => $data['objectives'],
                ':target_audience' => $data['target_audience'],
                ':topics'          => $data['topics'],
                ':start_date'      => $start->format('Y-m-d H:i:s'),
                ':end_date'        => $end->format('Y-m-d H:i:s'),
                ':venue_name'      => $data['venue_name'],
                ':address'         => $data['address'],
                ':latitude'        => $lat === '' ? null : round((float) $lat, 6),
                ':longitude'       => $lng === '' ? null : round((float) $lng, 6),
                ':capacity'        => $capacity,
            ];

            if ($conf) {
                $params[':id'] = $conf['id'];
                $sql = 'UPDATE conference_info SET title = :title, theme = :theme, description = :description,
                        objectives = :objectives, target_audience = :target_audience, topics = :topics,
                        start_date = :start_date, end_date = :end_date, venue_name = :venue_name,
                        address = :address, latitude = :latitude, longitude = :longitude, capacity = :capacity
                        WHERE id = :id';
            } else {
                $sql = 'INSERT INTO conference_info
                        (title, theme, description, objectives, target_audience, topics, start_date, end_date,
                         venue_name, address, latitude, longitude, capacity)
                        VALUES (:title, :theme, :description, :objectives, :target_audience, :topics, :start_date,
                                :end_date, :venue_name, :address, :latitude, :longitude, :capacity)';
            }
            $pdo->prepare($sql)->execute($params);

            setFlash('success', 'Conference information saved.');
            redirect(BASE_URL . '/admin/conference.php'); // avoids re-submitting the form on refresh
        }
    }
}

$pageTitle = 'Conference info';
include __DIR__ . '/../includes/admin_header.php';
?>

<?php if ($errors): ?>
  <div class="flash flash-error">
    <?php foreach ($errors as $msg): ?>
      <div><?= e($msg) ?></div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<form method="post" action="" class="card" novalidate>
  <?= csrfField() ?>

  <label for="title">Title *</label>
  <input type="text" id="title" name="title" value="<?= e($data['title']) ?>" maxlength="255" required>

  <label for="theme">Theme *</label>
  <input type="text" id="theme" name="theme" value="<?= e($data['theme']) ?>" maxlength="255" required>

  <label for="description">Description</label>
  <textarea id="description" name="description" rows="4"><?= e($data['description']) ?></textarea>

  <label for="objectives">Objectives</label>
  <textarea id="objectives" name="objectives" rows="3"><?= e($data['objectives']) ?></textarea>

  <label for="target_audience">Target audience</label>
  <textarea id="target_audience" name="target_audience" rows="2"><?= e($data['target_audience']) ?></textarea>

  <label for="topics">Topics (separated by commas)</label>
  <textarea id="topics" name="topics" rows="2"><?= e($data['topics']) ?></textarea>

  <div class="form-row">
    <div>
      <label for="start_date">Start date and time *</label>
      <input type="datetime-local" id="start_date" name="start_date" value="<?= e($data['start_date']) ?>" required>
    </div>
    <div>
      <label for="end_date">End date and time *</label>
      <input type="datetime-local" id="end_date" name="end_date" value="<?= e($data['end_date']) ?>" required>
    </div>
  </div>

  <label for="venue_name">Venue name</label>
  <input type="text" id="venue_name" name="venue_name" value="<?= e($data['venue_name']) ?>" maxlength="255">

  <label for="address">Address</label>
  <input type="text" id="address" name="address" value="<?= e($data['address']) ?>" maxlength="255">

  <div class="form-row">
    <div>
      <label for="latitude">Map latitude</label>
      <input type="number" id="latitude" name="latitude" value="<?= e((string) $data['latitude']) ?>" step="any" min="-90" max="90">
    </div>
    <div>
      <label for="longitude">Map longitude</label>
      <input type="number" id="longitude" name="longitude" value="<?= e((string) $data['longitude']) ?>" step="any" min="-180" max="180">
    </div>
    <div>
      <label for="capacity">Capacity (places) *</label>
      <input type="number" id="capacity" name="capacity" value="<?= e((string) $data['capacity']) ?>" min="1" max="100000" required>
    </div>
  </div>

  <button type="submit" class="btn">Save</button>
</form>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
