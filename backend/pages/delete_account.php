<?php
declare(strict_types=1);

/**
 * Σελίδα Διαγραφής / Απενεργοποίησης Λογαριασμού (ΧΡ-22, ΧΡ-23):
 * Επιβεβαίωση μέσω <dialog class="modal paper paper--aged"> (styleguide ενότητα 11)
 * και αποστολή στο backend/delete_account.php. Τα αποτελέσματα στις κατατάξεις
 * (leaderboard.php) παραμένουν ανώνυμα.
 */

require_once __DIR__ . '/../includes/bootstrap.php';

$user = current_user();
if ($user === null || empty($user['id'])) {
    redirect('backend/pages/login.php');
}

$_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
$csrfToken = $_SESSION['csrf_token'];
$messages  = flash_messages();

$pageTitle = 'Διαγραφή λογαριασμού';
$activeNav = 'settings';
require APP_ROOT . '/backend/includes/header.php';
?>

<section class="delete-account">
  <header class="delete-account__header">
    <h1 class="delete-account__title"><?= e($pageTitle) ?></h1>
    <p class="delete-account__subtitle">
      Διαχείριση κατάστασης λογαριασμού για τον χρήστη <strong><?= e((string) ($user['name'] ?? '')) ?></strong>.
    </p>
  </header>

  <?php foreach ($messages as $msg): ?>
    <p class="flash flash--<?= e((string) ($msg['type'] ?? 'info')) ?>" role="status">
      <?= e((string) ($msg['msg'] ?? '')) ?>
    </p>
  <?php endforeach; ?>

  <section class="paper paper--white folder folder--labeled settings-danger" aria-labelledby="account-lifecycle-heading">
    <p class="folder__tab">Λογαριασμός</p>
    <h2 id="account-lifecycle-heading">Απενεργοποίηση ή οριστική διαγραφή</h2>
    <p class="settings-danger__note">
      Πριν από κάθε ενέργεια ζητείται επιβεβαίωση. Οι ενεργές συνδέσεις ακυρώνονται και τα
      αποτελέσματά σας στις κατατάξεις (ανά σενάριο και γενική) παραμένουν ανώνυμα.
    </p>

    <div class="settings-danger__actions">
      <button
        type="button"
        class="btn btn--secondary"
        data-open="delete-account-modal"
        data-lifecycle-action="deactivate"
      >
        Απενεργοποίηση λογαριασμού
      </button>

      <button
        type="button"
        class="btn btn--danger"
        data-open="delete-account-modal"
        data-lifecycle-action="delete"
      >
        Διαγραφή λογαριασμού
      </button>
    </div>

    <footer class="delete-account__footer">
      <a href="<?= e(url('backend/pages/leaderboard.php')) ?>" class="btn btn--secondary">
        Προβολή Leaderboard
      </a>
    </footer>
  </section>

  <!-- Modal επιβεβαίωσης (styleguide ενότητα 11) -->
  <dialog
    class="modal paper paper--aged"
    id="delete-account-modal"
    aria-labelledby="delete-account-modal-title"
  >
    <h2 id="delete-account-modal-title">Επιβεβαίωση ενέργειας λογαριασμού</h2>
    <p id="delete-account-modal-desc">
      Η ενέργεια θα κλείσει τις ενεργές συνδέσεις σας. Τα αποτελέσματα στις κατατάξεις μένουν ανώνυμα.
    </p>

    <form
      id="delete-account-form"
      action="<?= e(url('backend/actions/delete-account.php')) ?>"
      method="post"
      class="modal__form"
    >
      <?php if ($csrfToken !== ''): ?>
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
      <?php endif; ?>

      <input type="hidden" name="action" id="delete-account-action" value="deactivate">

      <label class="checkbox-field">
        <input type="checkbox" name="confirm_anonymized_scores" value="1" required>
        <span>Κατανοώ ότι τα αποτελέσματα στις κατατάξεις παραμένουν ανώνυμα.</span>
      </label>

      <div class="field">
        <label for="delete-account-password">Τρέχων κωδικός πρόσβασης</label>
        <input
          type="password"
          id="delete-account-password"
          name="current_password"
          autocomplete="current-password"
          required
        >
      </div>

      <div class="modal__actions">
        <button type="button" class="btn btn--secondary" data-close="delete-account-modal">
          Ακύρωση
        </button>
        <button type="submit" class="btn btn--primary" id="delete-account-submit" autofocus>
          Επιβεβαίωση
        </button>
      </div>
    </form>
  </dialog>
</section>

<script>
document.addEventListener('click', (event) => {
  const openBtn = event.target.closest('[data-open="delete-account-modal"][data-lifecycle-action]');
  if (openBtn) {
    const isDelete = openBtn.dataset.lifecycleAction === 'delete';
    const actionInput = document.getElementById('delete-account-action');
    const titleEl = document.getElementById('delete-account-modal-title');
    const descEl = document.getElementById('delete-account-modal-desc');
    const submitBtn = document.getElementById('delete-account-submit');

    if (actionInput) actionInput.value = isDelete ? 'delete' : 'deactivate';
    if (titleEl) {
      titleEl.textContent = isDelete
        ? 'Επιβεβαίωση διαγραφής λογαριασμού'
        : 'Επιβεβαίωση απενεργοποίησης λογαριασμού';
    }
    if (descEl) {
      descEl.textContent = isDelete
        ? 'Ο λογαριασμός θα σημειωθεί ως διαγραμμένος. Τα αποτελέσματα στις κατατάξεις μένουν ανώνυμα.'
        : 'Ο λογαριασμός θα απενεργοποιηθεί προσωρινά. Τα αποτελέσματα στις κατατάξεις μένουν ανώνυμα.';
    }
    if (submitBtn) {
      submitBtn.textContent = isDelete ? 'Οριστική διαγραφή' : 'Απενεργοποίηση';
      submitBtn.className = isDelete ? 'btn btn--danger' : 'btn btn--primary';
    }
    return;
  }

  const closeBtn = event.target.closest('[data-close="delete-account-modal"]');
  if (closeBtn) {
    const dialog = document.getElementById('delete-account-modal');
    if (dialog && typeof dialog.close === 'function') {
      dialog.close();
    }
  }
});
</script>

<?php require APP_ROOT . '/backend/includes/footer.php'; ?>