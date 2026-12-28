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
// Τα στοιχεία Συγγραφέα από τη βάση (στο session δεν υπάρχουν μετά από νέα σύνδεση)
$stmt = db()->prepare('SELECT profession, organization, bio FROM creator_profiles WHERE user_id = ?');
$stmt->execute([(int) $user['id']]);
$creatorProfile = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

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

<section class="creator-upgrade">
  <!-- Αίτηση σε χαρτί πάνω στο γραφείο: τίτλος, στοιχεία λογαριασμού και φόρμα στο ίδιο φύλλο -->
  <div class="creator-upgrade__sheet paper paper--white">
    <span class="tape creator-upgrade__tape" aria-hidden="true"></span>
    <span class="stamp creator-upgrade__stamp" aria-hidden="true">Αίτηση</span>

    <header class="creator-upgrade__header">
      <h1 class="creator-upgrade__title"><?= e($pageTitle) ?></h1>
      <p class="creator-upgrade__subtitle">
        Γράψε τα δικά σου μυστήρια για άλλους, από τον ίδιο λογαριασμό. Μπορείς να γυρνάς σε Ντετέκτιβ όποτε θέλεις, από το avatar.
      </p>
    </header>

    <?php foreach (flash_messages() as $message): ?>
      <div class="flash flash--<?= e((string) ($message['type'] ?? 'info')) ?>" role="status">
        <?= e((string) ($message['msg'] ?? '')) ?>
      </div>
    <?php endforeach; ?>

    <dl class="creator-upgrade__meta">
      <div><dt>Λογαριασμός</dt><dd><?= e((string) ($user['name'] ?? $user['username'] ?? '')) ?></dd></div>
      <div><dt>Ρόλος</dt><dd><?= $isCreator ? 'Ντετέκτιβ & Συγγραφέας' : 'Ντετέκτιβ' ?></dd></div>
    </dl>

    <?php if ($isCreator): ?>
      <p class="creator-upgrade__status">✓ Είσαι ήδη Συγγραφέας. Εδώ μπορείς να αλλάξεις τα στοιχεία σου.</p>
    <?php endif; ?>

    <form class="creator-upgrade__form" action="<?= e(url('backend/actions/become-creator.php')) ?>" method="post" novalidate>
      <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

      <div class="field">
        <label for="profession">Ιδιότητα <span class="creator-upgrade__req" aria-hidden="true">*</span></label>
        <input class="input" id="profession" name="profession" type="text" maxlength="100" required
               value="<?= e($professionValue) ?>" placeholder="π.χ. Επιμελήτρια, Εκπαιδευτικός, Ιστορικός">
        <?php if (!empty($errors['profession'])): ?>
          <span class="creator-upgrade__error"><?= e($errors['profession']) ?></span>
        <?php endif; ?>
      </div>

      <div class="field">
        <label for="organization">Φορέας <span class="creator-upgrade__req" aria-hidden="true">*</span></label>
        <input class="input" id="organization" name="organization" type="text" maxlength="150" required
               value="<?= e($organizationValue) ?>" placeholder="π.χ. Αρχαιολογικό Μουσείο Θεσσαλονίκης">
        <?php if (!empty($errors['organization'])): ?>
          <span class="creator-upgrade__error"><?= e($errors['organization']) ?></span>
        <?php endif; ?>
      </div>

      <div class="field creator-upgrade__wide">
        <label for="bio">Σύντομο βιογραφικό <small>(προαιρετικό)</small></label>
        <textarea class="input" id="bio" name="bio" rows="4" maxlength="2000"
                  placeholder="Λίγα λόγια για το έργο ή τα ενδιαφέροντά σου…"><?= e($bioValue) ?></textarea>
        <?php if (!empty($errors['bio'])): ?>
          <span class="creator-upgrade__error"><?= e($errors['bio']) ?></span>
        <?php endif; ?>
      </div>

      <div class="creator-upgrade__actions creator-upgrade__wide">
        <a class="btn btn--secondary" href="<?= e(url('backend/pages/catalog.php')) ?>">Ακύρωση</a>
        <button type="submit" class="btn btn--primary">
          <?= $isCreator ? 'Αποθήκευση' : 'Γίνε Συγγραφέας' ?>
        </button>
      </div>
    </form>
  </div>
</section>

<?php require APP_ROOT . '/backend/includes/footer.php'; ?>