<?php
declare(strict_types=1);

/**
 * Αλλαγή κωδικού πρόσβασης (ΧΡ-21).
 */
require_once __DIR__ . '/../includes/bootstrap.php';

$user = current_user();
if ($user === null || empty($user['id'])) {
    flash('error', 'Πρέπει να συνδεθείτε για να αλλάξετε τον κωδικό πρόσβασης.');
    redirect('backend/pages/login.php');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = (string) $_SESSION['csrf_token'];

$userId = (int) $user['id'];
$pdo = db();

$stmt = $pdo->prepare('SELECT id, password_hash, status FROM users WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $userId]);
$dbUser = $stmt->fetch();

if (!$dbUser || ($dbUser['status'] ?? '') !== 'active') {
    unset($_SESSION['user'], $_SESSION['mode']);
    redirect('backend/pages/login.php');
}

$error = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $postedToken = $_POST['csrf_token'] ?? '';
    $currentPassword = (string) ($_POST['current_password'] ?? '');
    $newPassword     = (string) ($_POST['new_password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

    if (!is_string($postedToken) || $postedToken === '' || !hash_equals($csrfToken, $postedToken)) {
        $error = 'Η συνεδρία της φόρμας έληξε. Ανανέωσε τη σελίδα και δοκίμασε ξανά.';
    } elseif (!password_verify($currentPassword, (string) $dbUser['password_hash'])) {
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
}

$pageTitle = 'Αλλαγή κωδικού πρόσβασης';
$activeNav = 'profile';
require APP_ROOT . '/backend/includes/header.php';
?>

<section class="acct-settings">
  <header class="acct-settings__head">
    <h1 class="acct-settings__title"><?= e($pageTitle) ?></h1>
    <p class="acct-settings__intro">
      Επιλέξτε νέο κωδικό τουλάχιστον 8 χαρακτήρων. Μετά την αλλαγή ανανεώνεται η συνεδρία.
    </p>
  </header>

  <?php foreach (flash_messages() as $item): ?>
    <div class="flash flash--<?= e((string) ($item['type'] ?? 'info')) ?>" role="status">
      <?= e((string) ($item['msg'] ?? '')) ?>
    </div>
  <?php endforeach; ?>

  <?php if ($error !== ''): ?>
    <div class="flash flash--error" role="alert"><?= e($error) ?></div>
  <?php endif; ?>

  <section class="paper paper--white acct-panel" aria-labelledby="sec-password">
    <h2 id="sec-password">Αλλαγή κωδικού πρόσβασης</h2>

    <form method="post" action="<?= e(url('backend/pages/account-settings.php')) ?>" novalidate>
      <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

      <div class="field">
        <label for="current_password">Τρέχων κωδικός</label>
        <input
          class="input"
          id="current_password"
          name="current_password"
          type="password"
          autocomplete="current-password"
          required
        >
      </div>

      <div class="field">
        <label for="new_password">Νέος κωδικός</label>
        <input
          class="input"
          id="new_password"
          name="new_password"
          type="password"
          minlength="8"
          autocomplete="new-password"
          required
        >
      </div>

      <div class="field">
        <label for="confirm_password">Επιβεβαίωση νέου κωδικού</label>
        <input
          class="input"
          id="confirm_password"
          name="confirm_password"
          type="password"
          minlength="8"
          autocomplete="new-password"
          required
        >
      </div>

      <div class="acct-actions">
        <a href="<?= e(url('backend/pages/catalog.php')) ?>" class="btn btn--secondary">Ακύρωση</a>
        <button type="submit" class="btn btn--primary">Αλλαγή κωδικού</button>
      </div>
    </form>
  </section>
</section>

<?php require APP_ROOT . '/backend/includes/footer.php'; ?>
