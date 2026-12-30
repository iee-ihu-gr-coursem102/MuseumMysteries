<?php
/**
 * Οι συνεδρίες μου (#85 · ΧΡ-24 – ΧΡ-27, ΧΡ-31 · mockup 23).
 * Ο Συγγραφέας βλέπει τις συνεδρίες του με τον κωδικό τους και ανοίγει νέα:
 * σενάριο (δικό του ή δημόσιο του καταλόγου) + όνομα (π.χ. «Β2 Γυμνασίου»).
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once APP_ROOT . '/backend/includes/sessions.php';

require_role('creator');
$_SESSION['mode'] = 'creator';     // σελίδα του Συγγραφέα: η μπάρα δείχνει το δικό του μενού

$creatorId = (int) current_user()['id'];

// Διαγραφή συνεδρίας (POST → redirect)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (!session_csrf_ok()) {
        flash('error', 'Η φόρμα έληξε. Ανανέωσε τη σελίδα και δοκίμασε ξανά.');
    } elseif (delete_session((int) ($_POST['session_id'] ?? 0), $creatorId)) {
        flash('success', 'Η συνεδρία διαγράφηκε.');
    } else {
        flash('error', 'Η συνεδρία δεν διαγράφηκε. Αν παίζεται τώρα, τερμάτισέ την πρώτα.');
    }
    redirect('backend/pages/sessions.php');
}

// Νέα συνεδρία (POST → redirect, για να μη ξαναστέλνεται με ανανέωση)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $scenarioId = (int) ($_POST['scenario_id'] ?? 0);
    $name       = trim((string) ($_POST['name'] ?? ''));

    if (!session_csrf_ok()) {
        flash('error', 'Η φόρμα έληξε. Ανανέωσε τη σελίδα και δοκίμασε ξανά.');
        redirect('backend/pages/sessions.php');
    }
    if ($name === '' || mb_strlen($name) > 100) {
        flash('error', 'Δώσε όνομα στη συνεδρία (έως 100 χαρακτήρες), π.χ. «Β2 Γυμνασίου».');
        redirect('backend/pages/sessions.php?scenario=' . $scenarioId);
    }

    try {
        $sessionId = create_session($creatorId, $scenarioId, $name);
    } catch (InvalidArgumentException $e) {
        flash('error', 'Διάλεξε ένα από τα διαθέσιμα σενάρια.');
        redirect('backend/pages/sessions.php');
    }

    flash('success', 'Η συνεδρία δημιουργήθηκε. Μοίρασε τον κωδικό στους ντετέκτιβ.');
    redirect('backend/pages/session.php?id=' . $sessionId);
}

$scenarios = session_scenarios($creatorId);
$sessions  = creator_sessions($creatorId);
$mine      = array_filter($scenarios, fn($s) => $s['mine']);
$public    = array_filter($scenarios, fn($s) => !$s['mine']);
$preselect = (int) ($_GET['scenario'] ?? 0);         // από το κουμπί «Νέα συνεδρία» του φακέλου υπόθεσης

$statusLabels = [
    'waiting'  => 'Αναμονή',
    'active'   => 'Σε εξέλιξη',
    'locked'   => 'Κλειδωμένη',
    'finished' => 'Ολοκληρώθηκε',
];

$pageTitle = 'Οι συνεδρίες μου';
$activeNav = 'sessions';
require APP_ROOT . '/backend/includes/header.php';
?>
<section class="sessions">
  <header class="sessions__head">
    <h1><?= e($pageTitle) ?></h1>
    <p class="sessions__intro">Άνοιξε μια συνεδρία για την ομάδα ή την τάξη σου και μοίρασε τον κωδικό. Οι ντετέκτιβ μπαίνουν από την αρχική, χωρίς λογαριασμό.</p>
  </header>

  <div class="sessions__layout">
    <!-- Νέα συνεδρία -->
    <form class="sessions__new paper paper--white" method="post" action="<?= url('backend/pages/sessions.php') ?>">
      <h2>Νέα συνεδρία</h2>
      <input type="hidden" name="csrf_token" value="<?= e(session_csrf_token()) ?>">

      <?php if (!$scenarios): ?>
        <p class="sessions__empty">Δεν υπάρχει ακόμα δημοσιευμένο σενάριο για συνεδρία.</p>
      <?php else: ?>
        <div class="field">
          <label for="session-scenario">Σενάριο</label>
          <select class="input input--select" id="session-scenario" name="scenario_id" required>
            <?php foreach (['Τα σενάριά μου' => $mine, 'Από τον κατάλογο' => $public] as $group => $list): ?>
              <?php if ($list): ?>
                <optgroup label="<?= e($group) ?>">
                  <?php foreach ($list as $s): ?>
                    <option value="<?= $s['id'] ?>" <?= $s['id'] === $preselect ? 'selected' : '' ?>>
                      <?= e($s['title']) ?><?= $s['type'] === 'escape_room' ? ' · escape room' : '' ?><?= $s['in_review'] ? ' · σε έλεγχο' : '' ?>
                    </option>
                  <?php endforeach; ?>
                </optgroup>
              <?php endif; ?>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="field">
          <label for="session-name">Όνομα συνεδρίας</label>
          <input class="input" id="session-name" name="name" type="text" maxlength="100" required
                 placeholder="π.χ. Β2 Γυμνασίου">
        </div>

        <p class="sessions__hint">Ο κωδικός της συνεδρίας φτιάχνεται αυτόματα.</p>
        <button class="btn btn--primary btn--block" type="submit">Δημιουργία συνεδρίας</button>
      <?php endif; ?>
    </form>

    <!-- Λίστα συνεδριών -->
    <div class="sessions__list paper paper--kraft">
      <h2>Συνεδρίες</h2>
      <?php if (!$sessions): ?>
        <p class="sessions__empty">Δεν έχεις ανοίξει ακόμα συνεδρία.</p>
      <?php else: ?>
        <div class="table-wrap">
          <table class="table sessions__table">
            <thead>
              <tr>
                <th>Όνομα</th>
                <th>Σενάριο</th>
                <th>Κωδικός</th>
                <th class="table__num">Ντετέκτιβ</th>
                <th>Κατάσταση</th>
                <th><span class="visually-hidden">Ενέργειες</span></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($sessions as $gs): ?>
                <tr>
                  <td data-label="Όνομα"><strong><?= e($gs['name'] !== '' ? $gs['name'] : '—') ?></strong></td>
                  <td data-label="Σενάριο"><?= e($gs['scenario_title']) ?></td>
                  <td data-label="Κωδικός"><code class="sessions__code"><?= e(format_join_code($gs['join_code'])) ?></code></td>
                  <td data-label="Ντετέκτιβ" class="table__num"><?= (int) $gs['participants'] ?></td>
                  <td data-label="Κατάσταση"><?= e($statusLabels[$gs['status']] ?? $gs['status']) ?></td>
                  <td class="sessions__actions">
                    <a class="btn btn--secondary btn--sm" href="<?= url('backend/pages/session.php?id=' . (int) $gs['id']) ?>">Άνοιγμα</a>
                    <?php if (in_array($gs['status'], ['waiting', 'finished'], true)): ?>
                      <!-- Μόνο όταν δεν παίζεται: μια ζωντανή συνεδρία τερματίζεται πρώτα -->
                      <button class="btn btn--outline-red btn--sm js-delete-session" type="button"
                              data-session-id="<?= (int) $gs['id'] ?>"
                              data-session-name="<?= e($gs['name'] !== '' ? $gs['name'] : format_join_code($gs['join_code'])) ?>"
                              data-participants="<?= (int) $gs['participants'] ?>">Διαγραφή</button>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Επιβεβαίωση διαγραφής (styleguide 11: <dialog> .modal), κοινό για όλες τις γραμμές -->
  <dialog class="modal paper paper--aged" id="delete-session-modal" aria-labelledby="delete-session-title">
    <h2 id="delete-session-title">Διαγραφή συνεδρίας</h2>
    <p id="delete-session-desc">Να διαγραφεί οριστικά η συνεδρία;</p>
    <form method="post" action="<?= url('backend/pages/sessions.php') ?>" class="modal__actions">
      <input type="hidden" name="csrf_token" value="<?= e(session_csrf_token()) ?>">
      <input type="hidden" name="action" value="delete">
      <input type="hidden" name="session_id" id="delete-session-id" value="">
      <button class="btn btn--secondary" type="button" id="delete-session-cancel" autofocus>Ακύρωση</button>
      <button class="btn btn--primary" type="submit">Οριστική διαγραφή</button>
    </form>
  </dialog>
</section>

<script>
// Γεμίζει το modal με τη συνεδρία της γραμμής και το ανοίγει
(() => {
  const modal = document.getElementById('delete-session-modal');
  if (!modal || typeof modal.showModal !== 'function') return;
  const idInput = document.getElementById('delete-session-id');
  const desc    = document.getElementById('delete-session-desc');

  document.querySelectorAll('.js-delete-session').forEach((btn) => {
    btn.addEventListener('click', () => {
      const players = Number(btn.dataset.participants || 0);
      idInput.value = btn.dataset.sessionId;
      desc.textContent = `Να διαγραφεί οριστικά η συνεδρία «${btn.dataset.sessionName}»;`
        + (players > 0 ? ` Θα σβηστούν και τα αποτελέσματα των ${players} ντετέκτιβ της.` : '');
      modal.showModal();
    });
  });
  document.getElementById('delete-session-cancel').addEventListener('click', () => modal.close());
})();
</script>
<?php require APP_ROOT . '/backend/includes/footer.php'; ?>
