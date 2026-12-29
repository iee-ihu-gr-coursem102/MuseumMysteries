<?php
/**
 * Μικρή εισαγωγή για τον παίκτη της συνεδρίας (#87 · ΧΡ-55 · mockup 03).
 * «Καλώς ήρθες, <ψευδώνυμο>!», η υπόθεση σε μία κάρτα και «Ξεκίνα την έρευνα».
 * Όσο ο Συγγραφέας δεν έχει ξεκινήσει τη συνεδρία, το κουμπί περιμένει και η σελίδα ανανεώνεται μόνη της.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once APP_ROOT . '/backend/includes/sessions.php';
require_once APP_ROOT . '/backend/includes/game.php';

$guest = current_guest();
if (!$guest) {
    redirect('backend/pages/guest.php');        // δεν μπήκε με κωδικό ή τον αφαίρεσε ο Συγγραφέας
}

$case = load_case((int) $guest['scenario_id']);
if (!$case) {
    require APP_ROOT . '/backend/pages/404.php';
    exit;
}

$waiting = $guest['status'] === 'waiting';
$closed  = in_array($guest['status'], ['locked', 'finished'], true) && empty($_SESSION['attempts'][$case['id']]);
$difficultyLabels = [1 => 'Εύκολη', 2 => 'Μέτρια', 3 => 'Δύσκολη'];

$pageTitle = $case['title'];
$layout    = 'bare';
require APP_ROOT . '/backend/includes/header.php';
?>
<section class="guest">
  <article class="guest__card paper paper--white">
    <figure class="guest__cover">
      <img src="<?= e(url($case['cover'])) ?>" alt="">
      <span class="stamp guest__stamp"><?= $case['escape'] ? 'Escape room' : 'Φόνος' ?></span>
    </figure>

    <p class="guest__welcome">Καλώς ήρθες, <?= e($guest['nickname']) ?>!</p>
    <h1 class="guest__case-title"><?= e($case['title']) ?></h1>
    <?php if ($case['summary']): ?>
      <p class="guest__summary"><?= e($case['summary']) ?></p>
    <?php endif; ?>

    <ul class="guest__facts">
      <li><span aria-hidden="true">🕓</span> <?= (int) $case['duration'] ?> λεπτά</li>
      <li><?= e($difficultyLabels[$case['difficulty']] ?? '') ?></li>
      <li><?= count($case['evidence']) ?> <?= $case['escape'] ? 'λουκέτα' : 'στοιχεία' ?></li>
    </ul>

    <?php if ($closed): ?>
      <p class="guest__notice">Η υπόθεση έκλεισε από τον Συγγραφέα.</p>
    <?php elseif ($waiting): ?>
      <button class="btn btn--primary btn--block" type="button" disabled>Περίμενε να ξεκινήσει…</button>
      <p class="guest__notice" data-waiting>Ο Συγγραφέας θα ξεκινήσει την υπόθεση σε λίγο. Η σελίδα ανανεώνεται μόνη της.</p>
    <?php else: ?>
      <form method="post" action="<?= url('backend/actions/guest-start.php') ?>">
        <input type="hidden" name="csrf_token" value="<?= e(session_csrf_token()) ?>">
        <button class="btn btn--primary btn--block" type="submit">Ξεκίνα την έρευνα</button>
      </form>
    <?php endif; ?>

    <p class="guest__team">
      <?= $guest['session_name'] !== '' ? e($guest['session_name']) . ' · ' : '' ?><?= (int) $guest['participants'] ?> παίκτες ήδη μέσα
    </p>
  </article>
</section>

<?php if ($waiting): ?>
<script>
// Όσο η συνεδρία περιμένει: ανανέωση κάθε 5", για να ανοίξει το κουμπί μόλις ξεκινήσει
setTimeout(() => location.reload(), 5000);
</script>
<?php endif; ?>
<?php require APP_ROOT . '/backend/includes/footer.php'; ?>
