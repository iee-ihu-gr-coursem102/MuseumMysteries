<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

// #43: Απαιτείται συνδεδεμένος χρήστης
$user = current_user();
if (!$user) {
    flash('error', 'Πρέπει να συνδεθείτε για να διαχειριστείτε τις ρυθμίσεις λογαριασμού.');
    redirect('backend/pages/login.php');
}

$userId = (int) $user['id'];
$pdo = db();

// Φρέσκα δεδομένα χρήστη από τη βάση
$stmt = $pdo->prepare(
    'SELECT id, full_name, nickname, email, password_hash, avatar_path, roles
     FROM users WHERE id = :id LIMIT 1'
);
$stmt->execute([':id' => $userId]);
$dbUser = $stmt->fetch();

if (!$dbUser) {
    unset($_SESSION['user']);
    redirect('backend/pages/login.php');
}

$roles = is_array($user['roles'] ?? null)
    ? $user['roles']
    : (json_decode((string) ($dbUser['roles'] ?? '[]'), true) ?: ['player']);

// Χειρισμός POST ενεργειών (PRG pattern με flash + redirect)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        flash('error', 'Μη έγκυρο αίτημα ασφαλείας (CSRF).');
        redirect('backend/pages/account-settings.php');
    }

    $action = (string) ($_POST['action'] ?? '');

    // ΧΡ-19: Ψευδώνυμο που φαίνεται αντί για το ονοματεπώνυμο
    if ($action === 'update_nickname') {
        $nickname = trim((string) ($_POST['nickname'] ?? ''));
        if (mb_strlen($nickname) > 60) {
            flash('error', 'Το ψευδώνυμο δεν μπορεί να υπερβαίνει τους 60 χαρακτήρες.');
            redirect('backend/pages/account-settings.php');
        }

        $nicknameOrNull = $nickname === '' ? null : $nickname;
        $upd = $pdo->prepare('UPDATE users SET nickname = :nickname WHERE id = :id');
        $upd->execute([':nickname' => $nicknameOrNull, ':id' => $userId]);

        $_SESSION['user']['nickname'] = $nicknameOrNull;
        flash('success', 'Το όνομα εμφάνισης ενημερώθηκε.');
        redirect('backend/pages/account-settings.php');
    }

    // ΧΡ-20: Αλλαγή εικόνας προφίλ
    if ($action === 'update_avatar') {
        if (empty($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
            flash('error', 'Επιλέξτε έγκυρη εικόνα προφίλ.');
            redirect('backend/pages/account-settings.php');
        }

        $file = $_FILES['avatar'];
        $maxBytes = 2 * 1024 * 1024; // 2 MB

        if ($file['size'] > $maxBytes) {
            flash('error', 'Η εικόνα πρέπει να είναι έως 2 MB.');
            redirect('backend/pages/account-settings.php');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        $allowed = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
        ];

        if (!isset($allowed[$mime])) {
            flash('error', 'Επιτρέπονται μόνο αρχεία JPG, PNG ή WEBP.');
            redirect('backend/pages/account-settings.php');
        }

        $uploadDir = APP_ROOT . '/frontend/uploads/avatars';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $filename = sprintf('u_%d_%s.%s', $userId, bin2hex(random_bytes(8)), $allowed[$mime]);
        $destPath = $uploadDir . '/' . $filename;
        $relPath  = 'frontend/uploads/avatars/' . $filename;

        if (!move_uploaded_file($file['tmp_name'], $destPath)) {
            flash('error', 'Αποτυχία αποθήκευσης της εικόνας.');
            redirect('backend/pages/account-settings.php');
        }

        // Διαγραφή παλιού avatar με έλεγχο ορίου φακέλου
        $oldRel = trim((string) ($dbUser['avatar_path'] ?? ''));
        if ($oldRel !== '') {
            $oldFull = realpath(APP_ROOT . '/' . ltrim($oldRel, '/'));
            $baseReal = realpath($uploadDir);
            if ($oldFull && $baseReal && str_starts_with($oldFull, $baseReal) && is_file($oldFull)) {
                @unlink($oldFull);
            }
        }

        $upd = $pdo->prepare('UPDATE users SET avatar_path = :avatar WHERE id = :id');
        $upd->execute([':avatar' => $relPath, ':id' => $userId]);

        $_SESSION['user']['avatar_path'] = $relPath;
        flash('success', 'Η εικόνα προφίλ ενημερώθηκε.');
        redirect('backend/pages/account-settings.php');
    }

    // ΧΡ-21: Αλλαγή κωδικού πρόσβασης
    if ($action === 'change_password') {
        $currentPassword = (string) ($_POST['current_password'] ?? '');
        $newPassword     = (string) ($_POST['new_password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

        if (!password_verify($currentPassword, (string) $dbUser['password_hash'])) {
            flash('error', 'Ο τρέχων κωδικός πρόσβασης δεν είναι σωστός.');
            redirect('backend/pages/account-settings.php');
        }
        if (mb_strlen($newPassword) < 8) {
            flash('error', 'Ο νέος κωδικός πρέπει να έχει τουλάχιστον 8 χαρακτήρες.');
            redirect('backend/pages/account-settings.php');
        }
        if ($newPassword !== $confirmPassword) {
            flash('error', 'Η επιβεβαίωση του νέου κωδικού δεν ταιριάζει.');
            redirect('backend/pages/account-settings.php');
        }

        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $upd = $pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
        $upd->execute([':hash' => $newHash, ':id' => $userId]);

        session_regenerate_id(true);
        flash('success', 'Ο κωδικός πρόσβασης άλλαξε με επιτυχία.');
        redirect('backend/pages/account-settings.php');
    }
}

$activeUser = [
    'full_name'   => $dbUser['full_name'],
    'nickname'    => $dbUser['nickname'],
    'avatar_path' => $dbUser['avatar_path'],
    'roles'       => $roles,
];
$shownName = display_name($activeUser);
$avatarSrc = avatar_url($activeUser);
$flashes   = flash_messages();
$csrf      = csrf_token();
?>
<!DOCTYPE html>
<html lang="el">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ρυθμίσεις λογαριασμού</title>
    <?= css_links() ?>
</head>
<body>
    <main class="acct-settings">
        <div class="acct-settings__head">
            <div>
                <h1>Ρυθμίσεις λογαριασμού</h1>
                <p class="acct-settings__intro">
                    Διαχείριση ονόματος εμφάνισης, εικόνας προφίλ και ασφάλειας σύνδεσης.
                </p>
            </div>
            <a class="btn" href="<?= e(url('backend/pages/profile.php')) ?>">Προβολή προφίλ</a>
        </div>

        <?php foreach ($flashes as $item): ?>
            <div class="flash flash--<?= e($item['type']) ?>"><?= e($item['msg']) ?></div>
        <?php endforeach; ?>

        <div class="acct-settings__grid">
            <!-- ΧΡ-19: Ψευδώνυμο αντί ονοματεπωνύμου -->
            <section class="acct-panel" aria-labelledby="sec-nickname">
                <h2 id="sec-nickname">Όνομα εμφάνισης <code>ΧΡ-19</code></h2>
                <p class="acct-panel__desc">
                    Αφήστε το κενό για να εμφανίζεται το ονοματεπώνυμο (<?= e((string) $dbUser['full_name']) ?>).
                </p>
                <form method="post" action="<?= e(url('backend/pages/account-settings.php')) ?>">
                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                    <input type="hidden" name="action" value="update_nickname">

                    <div class="acct-field">
                        <label for="nickname">Ψευδώνυμο</label>
                        <input id="nickname" name="nickname" type="text" maxlength="60"
                               value="<?= e($dbUser['nickname'] ?? '') ?>">
                    </div>

                    <button type="submit" class="btn">Αποθήκευση ψευδώνυμου</button>
                </form>
            </section>

            <!-- ΧΡ-20: Εικόνα προφίλ -->
            <section class="acct-panel" aria-labelledby="sec-avatar">
                <h2 id="sec-avatar">Εικόνα προφίλ <code>ΧΡ-20</code></h2>
                <div class="acct-avatar-row">
                    <?php if ($avatarSrc): ?>
                        <img class="acct-avatar-preview" src="<?= e($avatarSrc) ?>" alt="<?= e($shownName) ?>">
                    <?php else: ?>
                        <div class="acct-avatar-preview acct-avatar-preview--initials" aria-hidden="true">
                            <?= e(initials($shownName)) ?>
                        </div>
                    <?php endif; ?>
                    <span class="acct-avatar-note">JPG, PNG ή WEBP, έως 2 MB.</span>
                </div>

                <form method="post" action="<?= e(url('backend/pages/account-settings.php')) ?>" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                    <input type="hidden" name="action" value="update_avatar">

                    <div class="acct-field">
                        <label for="avatar">Νέα εικόνα</label>
                        <input id="avatar" name="avatar" type="file" accept="image/jpeg,image/png,image/webp" required>
                    </div>

                    <button type="submit" class="btn">Ενημέρωση εικόνας</button>
                </form>
            </section>
        </div>

        <!-- ΧΡ-21: Αλλαγή κωδικού πρόσβασης -->
        <section class="acct-panel acct-panel--wide" aria-labelledby="sec-password">
            <h2 id="sec-password">Αλλαγή κωδικού πρόσβασης <code>ΧΡ-21</code></h2>
            <p class="acct-panel__desc">
                Επιλέξτε νέο κωδικό τουλάχιστον 8 χαρακτήρων. Μετά την αλλαγή ανανεώνεται η συνεδρία.
            </p>
            <form method="post" action="<?= e(url('backend/pages/account-settings.php')) ?>">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="action" value="change_password">

                <div class="acct-password-grid">
                    <div class="acct-field">
                        <label for="current_password">Τρέχων κωδικός</label>
                        <input id="current_password" name="current_password" type="password" autocomplete="current-password" required>
                    </div>

                    <div class="acct-field">
                        <label for="new_password">Νέος κωδικός</label>
                        <input id="new_password" name="new_password" type="password" minlength="8" autocomplete="new-password" required>
                    </div>

                    <div class="acct-field">
                        <label for="confirm_password">Επιβεβαίωση νέου κωδικού</label>
                        <input id="confirm_password" name="confirm_password" type="password" minlength="8" autocomplete="new-password" required>
                    </div>
                </div>

                <button type="submit" class="btn">Αλλαγή κωδικού</button>
            </form>
        </section>
    </main>
</body>
</html>
