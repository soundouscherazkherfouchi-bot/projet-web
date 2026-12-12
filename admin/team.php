<?php
// Organizing team: list members, edit name / role / institution / photo.
require_once __DIR__ . '/../includes/auth.php';

const PHOTO_DIR      = __DIR__ . '/../uploads/photos/';
const PHOTO_URL_PATH = 'uploads/photos/';
const ALLOWED_PHOTO_TYPES = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
];

/**
 * Validates and stores an uploaded photo.
 * Returns the relative path to save in the database, or null when there is no new photo
 * or when something is wrong ($error is then filled in).
 */
function savePhoto(array $file, string &$error): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null; // no new photo chosen: not an error
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error = 'The photo could not be uploaded. Please try again.';
        return null;
    }
    if ($file['size'] > UPLOAD_MAX_SIZE) {
        $error = 'The photo is too large (maximum ' . (UPLOAD_MAX_SIZE / 1024 / 1024) . ' MB).';
        return null;
    }

    // Real content check (the extension and the browser-provided type can be faked)
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset(ALLOWED_PHOTO_TYPES[$mime]) || @getimagesize($file['tmp_name']) === false) {
        $error = 'The photo must be a JPG, PNG or WebP image.';
        return null;
    }

    if (!is_dir(PHOTO_DIR)) {
        mkdir(PHOTO_DIR, 0755, true);
    }
    $name = bin2hex(random_bytes(16)) . '.' . ALLOWED_PHOTO_TYPES[$mime]; // random name, never the original one
    if (!move_uploaded_file($file['tmp_name'], PHOTO_DIR . $name)) {
        $error = 'The photo could not be saved on the server.';
        return null;
    }
    return PHOTO_URL_PATH . $name;
}

function deletePhoto(?string $path): void
{
    if ($path && str_starts_with($path, PHOTO_URL_PATH)) {
        $full = PHOTO_DIR . basename($path);
        if (is_file($full)) {
            unlink($full);
        }
    }
}

$id     = (int) ($_GET['id'] ?? 0);
$errors = [];
$member = null;

if ($id > 0) {
    $stmt = $pdo->prepare('SELECT id, name, role, institution, photo FROM organisateurs WHERE id = ?');
    $stmt->execute([$id]);
    $member = $stmt->fetch();
    if (!$member) {
        setFlash('error', 'Team member not found.');
        redirect(BASE_URL . '/admin/team.php');
    }
}

if ($member && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $errors[] = 'Your session expired. Please try again.';
    } else {
        $name        = sanitize($_POST['name'] ?? '');
        $role        = sanitize($_POST['role'] ?? '');
        $institution = sanitize($_POST['institution'] ?? '');

        if ($name === '' || mb_strlen($name) > 150) {
            $errors[] = 'Name is required (150 characters max).';
        }
        if (mb_strlen($role) > 100) {
            $errors[] = 'Role must be 100 characters or fewer.';
        }
        if (mb_strlen($institution) > 150) {
            $errors[] = 'Institution must be 150 characters or fewer.';
        }

        $photoError = '';
        $newPhoto   = savePhoto($_FILES['photo'] ?? [], $photoError);
        if ($photoError !== '') {
            $errors[] = $photoError;
        }

        if (!$errors) {
            $photo = $member['photo'];
            if ($newPhoto !== null) {
                deletePhoto($member['photo']); // remove the old file
                $photo = $newPhoto;
            }
            $pdo->prepare('UPDATE organisateurs SET name = ?, role = ?, institution = ?, photo = ? WHERE id = ?')
                ->execute([$name, $role, $institution, $photo, $member['id']]);

            setFlash('success', 'Team member updated.');
            redirect(BASE_URL . '/admin/team.php');
        }

        // Keep what the user typed if there was an error
        $member['name']        = $name;
        $member['role']        = $role;
        $member['institution'] = $institution;
    }
}

$team = [];
if (!$member) {
    $team = $pdo->query('SELECT id, name, role, institution, photo FROM organisateurs ORDER BY id')->fetchAll();
}

$pageTitle = $member ? 'Edit team member' : 'Organizing team';
include __DIR__ . '/../includes/admin_header.php';
?>

<?php if ($errors): ?>
  <div class="flash flash-error">
    <?php foreach ($errors as $msg): ?>
      <div><?= e($msg) ?></div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php if ($member): ?>

  <form method="post" action="" enctype="multipart/form-data" class="card" novalidate>
    <?= csrfField() ?>

    <label for="name">Name *</label>
    <input type="text" id="name" name="name" value="<?= e($member['name']) ?>" maxlength="150" required>

    <label for="role">Role</label>
    <input type="text" id="role" name="role" value="<?= e($member['role']) ?>" maxlength="100">

    <label for="institution">Institution</label>
    <input type="text" id="institution" name="institution" value="<?= e($member['institution']) ?>" maxlength="150">

    <label for="photo">Photo (JPG, PNG or WebP, 2 MB max)</label>
    <?php if ($member['photo']): ?>
      <p><img class="avatar" src="<?= e(BASE_URL . '/' . $member['photo']) ?>" alt="Current photo of <?= e($member['name']) ?>"></p>
    <?php endif; ?>
    <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp">

    <button type="submit" class="btn">Save</button>
    <a href="<?= e(BASE_URL) ?>/admin/team.php">Cancel</a>
  </form>

<?php else: ?>

  <table>
    <thead>
      <tr><th>Photo</th><th>Name</th><th>Role</th><th>Institution</th><th></th></tr>
    </thead>
    <tbody>
      <?php foreach ($team as $m): ?>
        <tr>
          <td>
            <?php
              $photoPath = ltrim((string)($m['photo'] ?? ''), '/');
              $photoExists = $photoPath !== '' && is_file(__DIR__ . '/../' . $photoPath);
            ?>
            <?php if ($photoExists): ?>
              <img class="avatar" src="<?= e(BASE_URL . '/' . $photoPath) ?>" alt="">
            <?php else: ?>
              <span
                class="avatar avatar-empty avatar-initial"
                style="display:inline-flex;width:56px;height:56px;align-items:center;justify-content:center;flex-shrink:0;border:0;border-radius:50%;background:linear-gradient(135deg,#526da8,#806397);color:#fff;font-family:system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;font-size:22px;font-weight:800;line-height:1;text-align:center;vertical-align:middle;"
              ><?= e(mb_strtoupper(mb_substr(trim((string)$m['name']), 0, 1, 'UTF-8'), 'UTF-8')) ?></span>
            <?php endif; ?>
          </td>
          <td><?= e($m['name']) ?></td>
          <td><?= e($m['role']) ?></td>
          <td><?= e($m['institution']) ?></td>
          <td><a href="<?= e(BASE_URL) ?>/admin/team.php?id=<?= (int) $m['id'] ?>">Edit</a></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

<?php endif; ?>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
