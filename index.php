<?php
declare(strict_types=1);

/**
 * Αρχική σελίδα (Mockup 01) — ό,τι βλέπει ο επισκέπτης πριν συνδεθεί
 */
require_once __DIR__ . '/backend/includes/bootstrap.php';

$featuredScenarios = [];
if (function_exists('fetch_public_scenarios')) {
    $allPublic = fetch_public_scenarios();
    if (is_array($allPublic)) {
        $featuredScenarios = array_slice($allPublic, 0, 3);
    }
}

$pageTitle = 'Museum Mysteries';
$activeNav = 'home';

require APP_ROOT . '/backend/includes/header.php';
?>

<section class="landing">
  <header class="landing__hero paper paper--kraft folder">
    <h1 class="landing__title">Museum Mysteries</h1>
    <p class="landing__lead">
      Εξιχνίασε ιστορικά μυστήρια ή σχεδίασε τη δική σου υπόθεση με αυθεντικά τεκμήρια και γρίφους.
    </p>

    <div class="landing__actions">
      <a class="btn btn--primary" href="<?= e(url('backend/pages/login.php?role=detective')) ?>">Παίξε ως Ντετέκτιβ</a>
      <a class="btn btn--secondary" href="<?= e(url('backend/pages/login.php?role=creator')) ?>">Γράψε ως Συγγραφέας</a>
      <a class="btn btn--secondary" href="<?= e(url('backend/pages/register.php')) ?>">Εγγραφή</a>
    </div>

    <form class="landing__session" method="get" action="<?= e(url('backend/pages/guest.php')) ?>">
      <label for="session-code" class="landing__session-label">Case No: (κωδικός συνεδρίας)</label>
      <input id="session-code" name="code" type="text" class="input" maxlength="32"
             placeholder="π.χ. K7M 42Q" required>
      <button type="submit" class="btn btn--primary">Άνοιξε τον φάκελο →</button>
    </form>
  </header>

  <section class="landing__how" aria-label="Πώς λειτουργεί">
    <h2>Πώς λειτουργεί</h2>
    <ol class="landing__steps">
      <li><strong>1. Διάλεξε υπόθεση ή κωδικό:</strong> Μπες σε δημόσιο σενάριο ή άνοιξε έναν φάκελο συνεδρίας.</li>
      <li><strong>2. Εξέτασε στοιχεία &amp; γρίφους:</strong> Ανακάλυψε τεκμήρια, ζήτησε hints αν χρειαστεί και δες τι έμαθες.</li>
      <li><strong>3. Λύσε το μυστήριο:</strong> Οδήγησε την έρευνα στο τέλος ή δημιούργησε το δικό σου σενάριο.</li>
    </ol>
  </section>

  
</section>

<?php require APP_ROOT . '/backend/includes/footer.php'; ?>