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
                      <?= e($s['title']) ?><?= $s['type'] === 'escape_room' ? ' · escape room' : '' ?>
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
                  <td><a class="btn btn--secondary btn--sm" href="<?= url('backend/pages/session.php?id=' . (int) $gs['id']) ?>">Άνοιγμα</a></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php require APP_ROOT . '/backend/includes/footer.php'; ?>
