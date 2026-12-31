<?php
declare(strict_types=1);

/**
 * Ρυθμίσεις λογαριασμού: αλλαγή κωδικού πρόσβασης (ΧΡ-21).
 */
require_once __DIR__ . '/../includes/bootstrap.php';

$user = current_user();
if ($user === null || empty($user['id'])) {
    flash('error', 'Πρέπει να συνδεθείτε για να διαχειριστείτε τις ρυθμίσεις λογαριασμού.');
    redirect('backend/pages/login.php');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = (string) $_SESSION['csrf_token'];

$userId = (int) $user['id'];
$pdo = db();

$stmt = $pdo->prepare(
    'SELECT id, username, email, password_hash, status
     FROM users WHERE id = :id LIMIT 1'
);
$stmt->execute([':id' => $userId]);
$dbUser = $stmt->fetch();

if (!$dbUser || ($dbUser['status'] ?? '') !== 'active') {
    unset($_SESSION['user'], $_SESSION['mode']);
    redirect('backend/pages/login.php');
}

$error = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $postedToken = $_POST['csrf_token'] ?? '';
    $action = (string) ($_POST['action'] ?? 'change_password');

    if (!is_string($postedToken) || $postedToken === '' || !hash_equals($csrfToken, $postedToken)) {
        $error = 'Η συνεδρία της φόρμας έληξε. Ανανέωσε τη σελίδα και δοκίμασε ξανά.';
    } elseif ($action === 'update_nickname') {
        // ΧΡ-19: Αν προσθέσεις στήλη nickname στο users, κάνε UPDATE εκεί (όχι στο username αν το θες για login)
        $nickname = trim((string) ($_POST['nickname'] ?? ''));
        if ($nickname !== '' && !preg_match('/^[\p{L}\p{N} _.-]{3,50}$/u', $nickname)) {
            $error = 'Το ψευδώνυμο θέλει 3–50 χαρακτήρες (γράμματα, αριθμούς, _ . -).';
        } else {
            $_SESSION['user']['display_name'] = $nickname !== '' ? $nickname : (string) $dbUser['username'];
            unset($_SESSION['csrf_token']);
            flash('success', 'Το όνομα εμφάνισης ενημερώθηκε.');
            redirect('backend/pages/account-settings.php');
        }
    } elseif ($action === 'update_avatar') {
        // ΧΡ-20: Αλλαγή εικόνας προφίλ (απαιτεί στήλη avatar_path στο users αν θέλεις persistence στη DB)
        if (empty($_FILES['avatar']) || ($_FILES['avatar']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $error = 'Επιλέξτε έγκυρη εικόνα προφίλ.';
        } else {
            $file = $_FILES['avatar'];
            $maxBytes = 2 * 1024 * 1024;

            if ((int) $file['size'] > $maxBytes) {
                $error = 'Η εικόνα πρέπει να είναι έως 2 MB.';
            } else {
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($file['tmp_name']);
                $allowed = [
                    'image/jpeg' => 'jpg',
                    'image/png'  => 'png',
                    'image/webp' => 'webp',
                ];

                if (!isset($allowed[$mime])) {
                    $error = 'Επιτρέπονται μόνο αρχεία JPG, PNG ή WEBP.';
                } else {
                    $uploadDir = APP_ROOT . '/frontend/uploads/avatars';
                    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
                        $error = 'Αποτυχία δημιουργίας φακέλου μεταφόρτωσης.';
                    } else {
                        $filename = sprintf('u_%d_%s.%s', $userId, bin2hex(random_bytes(8)), $allowed[$mime]);
                        $destPath = $uploadDir . '/' . $filename;
                        $relPath  = 'frontend/uploads/avatars/' . $filename;

                        if (!move_uploaded_file($file['tmp_name'], $destPath)) {
                            $error = 'Αποτυχία αποθήκευσης της εικόνας.';
                        } else {
                            $_SESSION['user']['avatar_path'] = $relPath;
                            unset($_SESSION['csrf_token']);
                            flash('success', 'Η εικόνα προφίλ ενημερώθηκε.');
                            redirect('backend/pages/account-settings.php');
                        }
                    }
                }
            }
        }
    } elseif ($action === 'change_password') {
        // ΧΡ-21: Αλλαγή κωδικού πρόσβασης
        $currentPassword = (string) ($_POST['current_password'] ?? '');
        $newPassword     = (string) ($_POST['new_password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

        if (!password_verify($currentPassword, (string) $dbUser['password_hash'])) {
            $error = 'Ο τρέχων κωδικός πρόσβασης δεν είναι σωστός.';
        } elseif (mb_strlen($newPassword, 'UTF-8') < 8) {
            $error = 'Ο νέος κωδικός πρέπει να έχει τουλάχιστον 8 χαρακτήρες.';
        } elseif ($newPassword !== $confirmPassword) {
            $error = 'Η επιβεβαίωση του νέου κωδικού δεν ταιριάζει.';
        } else {
            $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $upd = $pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
            $upd->execute([':hash' => $newHash, ':id' => $userId]);

            session_regenerate_id(true);
            unset($_SESSION['csrf_token']);

            flash('success', 'Ο κωδικός πρόσβασης άλλαξε με επιτυχία.');
            redirect('backend/pages/account-settings.php');
        }
    } else {
        $error = 'Μη έγκυρη ενέργεια.';
    }
}

$shownName = (string) ($_SESSION['user']['display_name'] ?? $dbUser['username']);
$avatarRel = (string) ($_SESSION['user']['avatar_path'] ?? '');

$pageTitle = 'Ρυθμίσεις λογαριασμού';
$activeNav = 'profile';
require APP_ROOT . '/backend/includes/header.php';
?>

<section class="acct-settings">
  <header class="acct-settings__head">
    <div>
      <h1 class="acct-settings__title"><?= e($pageTitle) ?></h1>
      <p class="acct-settings__intro">
        Διαχείριση ονόματος εμφάνισης, εικόνας προφίλ και ασφάλειας σύνδεσης.
      </p>
    </div>
    <a class="btn btn--secondary" href="<?= e(url('backend/pages/profile.php')) ?>">Προβολή προφίλ</a>
  </header>

  <?php if ($error !== ''): ?>
    <div class="flash flash--error" role="alert"><?= e($error) ?></div>
  <?php endif; ?>

  <div class="acct-settings__grid">
    <section class="paper paper--white acct-panel" aria-labelledby="sec-nickname">
      <h2 id="sec-nickname">Όνομα εμφάνισης</h2>
      <p class="acct-panel__desc">
        Αφήστε το κενό για να εμφανίζεται το όνομα χρήστη (<?= e((string) $dbUser['username']) ?>).
      </p>
      <form method="post" action="" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <input type="hidden" name="action" value="update_nickname">

        <div class="field">
          <label for="nickname">Ψευδώνυμο</label>
          <input
            class="input"
            id="nickname"
            name="nickname"
            type="text"
            minlength="3"
            maxlength="50"
            value="<?= e($shownName !== (string) $dbUser['username'] ? $shownName : '') ?>"
          >
        </div>

        <div class="acct-actions">
          <button type="submit" class="btn btn--primary">Αποθήκευση ψευδώνυμου</button>
        </div>
      </form>
    </section>

    <section class="paper paper--white acct-panel" aria-labelledby="sec-avatar">
      <h2 id="sec-avatar">Εικόνα προφίλ</h2>
      <div class="acct-avatar-row">
        <?php if ($avatarRel !== ''): ?>
          <img class="acct-avatar-preview" src="<?= e(url($avatarRel)) ?>" alt="<?= e($shownName) ?>">
        <?php else: ?>
          <div class="acct-avatar-preview acct-avatar-preview--initials" aria-hidden="true">
            <?= e(initials($shownName)) ?>
          </div>
        <?php endif; ?>
        <span class="acct-avatar-note">JPG, PNG ή WEBP, έως 2 MB.</span>
      </div>

      <form method="post" action="" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <input type="hidden" name="action" value="update_avatar">

        <div class="field">
          <label for="avatar">Νέα εικόνα</label>
          <input class="input" id="avatar" name="avatar" type="file" accept="image/jpeg,image/png,image/webp" required>
        </div>

        <div class="acct-actions">
          <button type="submit" class="btn btn--primary">Ενημέρωση εικόνας</button>
        </div>
      </form>
    </section>
  </div>

  <section class="paper paper--white acct-panel acct-panel--wide" aria-labelledby="sec-password">
    <h2 id="sec-password">Αλλαγή κωδικού πρόσβασης</h2>
    <p class="acct-panel__desc">
      Επιλέξτε νέο κωδικό τουλάχιστον 8 χαρακτήρων. Μετά την αλλαγή ανανεώνεται η συνεδρία.
    </p>

    <form method="post" action="" novalidate>
      <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
      <input type="hidden" name="action" value="change_password">

      <div class="acct-password-grid">
        <div class="field">
          <label for="current_password">Τρέχων κωδικός</label>
          <input class="input" id="current_password" name="current_password" type="password" autocomplete="current-password" required>
        </div>

        <div class="field">
          <label for="new_password">Νέος κωδικός</label>
          <input class="input" id="new_password" name="new_password" type="password" minlength="8" autocomplete="new-password" required>
        </div>

        <div class="field">
          <label for="confirm_password">Επιβεβαίωση νέου κωδικού</label>
          <input class="input" id="confirm_password" name="confirm_password" type="password" minlength="8" autocomplete="new-password" required>
        </div>
      </div>

      <div class="acct-actions">
        <a href="<?= e(url('backend/pages/catalog.php')) ?>" class="btn btn--secondary">Ακύρωση</a>
        <button type="submit" class="btn btn--primary">Αλλαγή κωδικού</button>
      </div>
    </form>
  </section>
</section>

<?php require APP_ROOT . '/backend/includes/footer.php'; ?>