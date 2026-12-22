<?php
declare(strict_types=1);

/**
 * backend/pages/become-creator.php
 *
 * Σελίδα αναβάθμισης σε Συγγραφέα (Δημιουργό) & εναλλαγής ρόλων (ΧΡ-60 έως ΧΡ-63).
 */

require_once __DIR__ . '/../includes/bootstrap.php';

$user = current_user();
if ($user === null || empty($user['id'])) {
    redirect('backend/pages/login.php');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = (string) $_SESSION['csrf_token'];

$isCreator      = has_role('creator');
$activeMode     = current_mode();
$creatorProfile = $user['creator_profile'] ?? [];

$oldForm = $_SESSION['old_creator_form'] ?? [];
$errors  = $_SESSION['creator_form_errors'] ?? [];
unset($_SESSION['old_creator_form'], $_SESSION['creator_form_errors']);

$professionValue   = (string) ($oldForm['profession'] ?? $creatorProfile['profession'] ?? '');
$organizationValue = (string) ($oldForm['organization'] ?? $creatorProfile['organization'] ?? '');
$bioValue          = (string) ($oldForm['bio'] ?? $creatorProfile['bio'] ?? '');

$pageTitle = 'Γίνε Συγγραφέας';
$activeNav = 'profile';
require APP_ROOT . '/backend/includes/header.php';
?>
<link rel="stylesheet" href="<?= e(url('frontend/css/screens/become-a-creator.css')) ?>">

<section class="creator-upgrade">
  <header class="creator-upgrade__header">
    <div>
      <h1 class="creator-upgrade__title"><?= e($pageTitle) ?></h1>
      <p class="creator-upgrade__subtitle">
        Απόκτησε πρόσβαση στη δημιουργία και διαχείριση σεναρίων ή συνεδριών από τον ίδιο λογαριασμό, χωρίς νέο λογαριασμό.
      </p>
    </div>

    <?php if ($isCreator): ?>
      <form class="mode-switcher" action="<?= e(url('backend/switch_mode.php')) ?>" method="post" aria-label="Εναλλαγή ρόλου">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <button
          type="submit"
          name="mode"
          value="player"
          class="btn mode-switcher__btn"
          aria-pressed="<?= $activeMode === 'player' ? 'true' : 'false' ?>"
        >
          Ντετέκτιβ
        </button>
        <button
          type="submit"
          name="mode"
          value="creator"
          class="btn mode-switcher__btn"
          aria-pressed="<?= $activeMode === 'creator' ? 'true' : 'false' ?>"
        >
          Συγγραφέας
        </button>
      </form>
    <?php endif; ?>
  </header>

  <?php foreach (flash_messages() as $message): ?>
    <div class="flash flash--<?= e((string) ($message['type'] ?? 'info')) ?>" role="status">
      <?= e((string) ($message['msg'] ?? '')) ?>
    </div>
  <?php endforeach; ?>

  <section class="folder creator-upgrade__card" aria-label="Στοιχεία δημιουργού">
    <div class="creator-upgrade__meta">
      <span><strong>Λογαριασμός:</strong> <?= e((string) ($user['name'] ?? $user['username'] ?? '')) ?></span>
      <span><strong>Ενεργή λειτουργία:</strong> <?= e($activeMode === 'creator' ? 'Συγγραφέας' : 'Ντετέκτιβ') ?></span>
      <span><strong>Κατάσταση ρόλου:</strong> <?= $isCreator ? 'Ενεργός δημιουργός' : 'Μόνο παίκτης' ?></span>
    </div>

    <?php if ($isCreator && ($professionValue !== '' || $organizationValue !== '' || $bioValue !== '')): ?>
      <div class="creator-upgrade__status-box">
        <p>Ο λογαριασμός σου διαθέτει ήδη τον ρόλο του <strong>Συγγραφέα</strong>.</p>
        <?php if ($professionValue !== ''): ?>
          <p><strong>Ιδιότητα:</strong> <?= e($professionValue) ?></p>
        <?php endif; ?>
        <?php if ($organizationValue !== ''): ?>
          <p><strong>Φορέας:</strong> <?= e($organizationValue) ?></p>
        <?php endif; ?>
        <?php if ($bioValue !== ''): ?>
          <p><strong>Σύντομο βιογραφικό:</strong> <?= e($bioValue) ?></p>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <form
      class="creator-upgrade__form"
      action="<?= e(url('backend/actions/become-creator.php')) ?>"
      method="post"
      novalidate
    >
      <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

      <div class="creator-upgrade__field">
        <label for="profession">Ιδιότητα <span aria-hidden="true">*</span></label>
        <input
          id="profession"
          name="profession"
          type="text"
          maxlength="100"
          required
          value="<?= e($professionValue) ?>"
          placeholder="π.χ. Επιμελήτρια, Εκπαιδευτικός, Ιστορικός"
        >
        <span class="creator-upgrade__hint">Έως 100 χαρακτήρες.</span>
        <?php if (!empty($errors['profession'])): ?>
          <span class="creator-upgrade__error"><?= e($errors['profession']) ?></span>
        <?php endif; ?>
      </div>

      <div class="creator-upgrade__field">
        <label for="organization">Φορέας <span aria-hidden="true">*</span></label>
        <input
          id="organization"
          name="organization"
          type="text"
          maxlength="150"
          required
          value="<?= e($organizationValue) ?>"
          placeholder="π.χ. Αρχαιολογικό Μουσείο Θεσσαλονίκης"
        >
        <span class="creator-upgrade__hint">Έως 150 χαρακτήρες.</span>
        <?php if (!empty($errors['organization'])): ?>
          <span class="creator-upgrade__error"><?= e($errors['organization']) ?></span>
        <?php endif; ?>
      </div>

      <div class="creator-upgrade__field">
        <label for="bio">Σύντομο βιογραφικό</label>
        <textarea
          id="bio"
          name="bio"
          rows="4"
          maxlength="2000"
          placeholder="Λίγα λόγια για το έργο ή τα ενδιαφέροντά σου..."
        ><?= e($bioValue) ?></textarea>
        <span class="creator-upgrade__hint">Προαιρετικό, έως 2000 χαρακτήρες.</span>
        <?php if (!empty($errors['bio'])): ?>
          <span class="creator-upgrade__error"><?= e($errors['bio']) ?></span>
        <?php endif; ?>
      </div>

      <div class="creator-upgrade__actions">
        <a class="btn" href="<?= e(url('backend/pages/catalog.php')) ?>">Ακύρωση</a>
        <button type="submit" class="btn btn--primary">
          <?= $isCreator ? 'Αποθήκευση στοιχείων Συγγραφέα' : 'Γίνε Συγγραφέας' ?>
        </button>
      </div>
    </form>
  </section>
</section>

<?php require APP_ROOT . '/backend/includes/footer.php'; ?>