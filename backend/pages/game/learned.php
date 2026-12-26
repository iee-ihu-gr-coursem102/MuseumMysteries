<?php

/**
 * Τι έμαθες (mockup 12): τα πραγματικά εκθέματα πίσω από τα στοιχεία της υπόθεσης, με τον ρόλο τους στο μυστήριο.
 * Issue #68 · ΠΑ-15 · styleguide ενότητα 14 (κορνίζα έργου)
 *
 * Εδώ καταλήγουν και το «Τι έμαθες» της solved.php και το «Δες τη λύση» της unsolved.php (#solution).
 */

require_once __DIR__ . '/../../includes/bootstrap.php';
require_once APP_ROOT . '/backend/includes/rating.php';
require_once APP_ROOT . '/backend/includes/game.php';
$case = require_case();

$escape = $case['escape'];   // escape room: ίδια σελίδα, άλλο σκηνικό (σκοτεινό ξύλο, ορείχαλκος)

$pageTitle = 'Τι έμαθες · ' . $case['title'];
require APP_ROOT . '/backend/includes/header.php';
?>

<section class="learned <?= $escape ? 'learned--escape' : 'paper paper--aged' ?>">
  <header class="learned__head">
    <h1 class="learned__title"><?= $escape ? 'Το δωμάτιο ήταν φανταστικό. Ό,τι κρυβόταν πίσω από τα λουκέτα είναι αληθινό.' : 'Η ιστορία ήταν φανταστική. Τα αντικείμενα είναι αληθινά.' ?></h1>
    <p class="learned__lead">Αυτά τα <?= count($case['evidence']) ?> εκθέματα βρίσκονται σε ευρωπαϊκά μουσεία και αρχεία, μέσω Europeana.</p>

    <!-- Η λύση: κλειστή (spoiler). Η unsolved.php στέλνει εδώ με #solution και ο browser την ανοίγει μόνος του -->
    <details class="learned__solution" id="solution">
      <summary><?= $escape ? 'Οι κωδικοί των λουκέτων' : 'Η λύση της υπόθεσης' ?></summary>
      <p><?= e($case['solution']) ?></p>
    </details>
  </header>

  <ol class="learned__list">
    <?php foreach ($case['evidence'] as $i => $evidence): ?>
      <li class="learned__item">
        <figure class="object-frame learned__frame">
          <img src="<?= url($evidence['image']) ?>" alt="<?= e($evidence['object']) ?>">
          <figcaption><?= $escape ? 'Έκθεμα' : 'Στοιχείο' ?> <?= $i + 1 ?> · Πηγή: Europeana</figcaption>
        </figure>

        <article class="learned__card">
          <h2 class="learned__name"><?= e($evidence['title']) ?></h2>
          <p class="learned__object"><?= e($evidence['object']) ?></p>
          <p class="learned__meaning"><span><?= $escape ? 'Στο δωμάτιο:' : 'Στο μυστήριο:' ?></span> <?= e($evidence['meaning']) ?></p>
          <p class="learned__links">
            <a href="<?= e($evidence['europeana']) ?>" target="_blank" rel="noopener">Δες το στο Europeana ↗</a>
            <!-- Η «Συλλογή μου» έρχεται με δικό της issue -->
            <button class="learned__save" type="button" disabled title="Σύντομα">♡ Αποθήκευση</button>
          </p>
        </article>
      </li>
    <?php endforeach; ?>
  </ol>
  <?= render_rating($case, 'learned') ?>

  <!-- Σύνδεσμος αναφοράς προβλήματος κάτω από τα αστέρια (ανοίγει το modal χωρίς διπλή φόρμα) -->
  <p class="learned__report-trigger">
    <button type="button"
            class="link-button report-modal-trigger"
            data-open="report-modal"
            data-scenario-id="<?= (int) $case['id'] ?>">
      ⚑ Ανέφερε πρόβλημα
    </button>
  </p>
  
  <footer class="learned__foot">
    <aside class="hint-note learned__fact">
      <p class="hint-note__label">Ήξερες ότι;</p>
      <p class="hint-note__text"><?= e($case['did_you_know']) ?></p>
    </aside>
    <nav class="learned__actions" aria-label="Μετά την υπόθεση">
      <?php if (!current_user() && !empty($_SESSION['guest'])): ?>
        <!-- Παίκτης συνεδρίας χωρίς λογαριασμό (#87): η κατάταξη της ομάδας του, και σύνδεση για άλλες υποθέσεις -->
        <a class="btn btn--secondary" href="<?= url('backend/pages/session-ranking.php') ?>">Κατάταξη συνεδρίας</a>
        <a class="btn btn--secondary" href="<?= url('backend/pages/login.php') ?>">Σύνδεση για άλλες υποθέσεις →</a>
      <?php else: ?>
        <a class="btn btn--secondary" href="<?= url('backend/pages/leaderboard.php?id=' . $case['id']) ?>">Leaderboard</a>
        <a class="btn btn--secondary" href="<?= url('backend/pages/catalog.php') ?>"><?= $escape ? 'Άλλο δωμάτιο' : 'Άλλη υπόθεση' ?></a>
      <?php endif; ?>
    </nav>
  </footer>
</section>
<?php require APP_ROOT . '/backend/includes/footer.php'; ?>