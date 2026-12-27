<?php
/**
 * Η κατάταξη της συνεδρίας για τον παίκτη (#96 · ΠΑ-20 · mockup 15, «Αυτή η συνεδρία»).
 * Ανοίγει από την οθόνη αποτελέσματος («Κατάταξη συνεδρίας»). Η γραμμή του παίκτη είναι κόκκινη («Εσύ»).
 * Όσο η συνεδρία τρέχει, ανανεώνεται κάθε 10" (άλλοι ακόμα παίζουν).
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once APP_ROOT . '/backend/includes/sessions.php';
require_once APP_ROOT . '/backend/includes/session-live.php';

// Μόνο ο παίκτης της συνεδρίας (ο Συγγραφέας βλέπει την κατάταξη στη σελίδα της συνεδρίας)
$guest = current_guest();
if (!$guest) {
    redirect('index.php');
}

$session  = load_session_for_ranking((int) $guest['session_id']);
$ranking  = session_ranking((int) $session['id']);
$finished = $session['status'] === 'finished';
$scenario = (int) $session['scenario_id'];

$pageTitle = 'Κατάταξη · ' . $session['scenario_title'];
$layout    = 'bare';            // όπως η οθόνη της συνεδρίας: δική της μπάρα
require APP_ROOT . '/backend/includes/header.php';
?>
<header class="navbar navbar--game session-bar">
  <h1 class="game__title session-bar__title"><?= e($session['scenario_title']) ?></h1>
  <p class="session-bar__meta">
    <span>Συνεδρία <strong class="session-ranking__code"><?= e(format_join_code($session['join_code'])) ?></strong></span>
    <?php if ($session['name'] !== ''): ?><span><?= e($session['name']) ?></span><?php endif; ?>
  </p>
  <p class="session-bar__status session-bar__status--<?= $finished ? 'finished' : 'active' ?>">
    <span class="session-bar__dot" aria-hidden="true"></span><?= $finished ? 'ΤΕΛΟΣ' : 'ΖΩΝΤΑΝΑ' ?>
  </p>
</header>

<main class="session-ranking-page">
  <section class="session__progress session__progress--ranking paper paper--kraft" aria-labelledby="ranking-title">
    <h2 id="ranking-title" class="session-ranking__heading">Πίνακας τιμής ντετέκτιβ</h2>
    <?= render_session_ranking($ranking, (int) $guest['participant_id']) ?>

    <div class="session__actions">
      <p class="leaderboard-rule">Κατάταξη: πόντοι ↓, μετά χρόνος ↑ · ψευδώνυμα μόνο από αυτή τη συνεδρία</p>
      <div class="leaderboard-actions">
        <a class="btn btn--primary" href="<?= url('backend/pages/game/learned.php?id=' . $scenario) ?>">Τι έμαθες →</a>
        <?php if (current_user()): ?>
          <a class="btn btn--secondary" href="<?= url('backend/pages/catalog.php') ?>">Άλλη υπόθεση</a>
        <?php else: ?>
          <!-- Χωρίς λογαριασμό: οι άλλες υποθέσεις θέλουν σύνδεση -->
          <a class="btn btn--secondary" href="<?= url('backend/pages/login.php') ?>">Σύνδεση για άλλες υποθέσεις →</a>
        <?php endif; ?>
      </div>
    </div>
  </section>
</main>

<?php if (!$finished): ?>
<script>
// Άλλοι παίζουν ακόμα: ανανέωση κάθε 10", μέχρι να τελειώσει η συνεδρία
setTimeout(() => location.reload(), 10000);
</script>
<?php endif; ?>
<?php require APP_ROOT . '/backend/includes/footer.php'; ?>
