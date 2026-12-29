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
    <!-- «Ήξερες ότι;»: χαρτάκι κολλημένο με ταινία στη γωνία της κεφαλίδας (πριν ήταν στο τέλος και δεν το έβλεπε κανείς) -->
    <?php if (trim((string) $case['did_you_know']) !== ''): ?>
      <aside class="hint-note learned__fact">
        <p class="hint-note__label">Ήξερες ότι;</p>
        <p class="hint-note__text"><?= e($case['did_you_know']) ?></p>
      </aside>
    <?php endif; ?>

    <h1 class="learned__title"><?= $escape ? 'Το δωμάτιο ήταν φανταστικό. Ό,τι κρυβόταν πίσω από τα λουκέτα είναι αληθινό.' : 'Η ιστορία ήταν φανταστική. Τα αντικείμενα είναι αληθινά.' ?></h1>
    <p class="learned__lead">Αυτά τα <?= count($case['evidence']) ?> εκθέματα βρίσκονται σε ευρωπαϊκά μουσεία και αρχεία, μέσω Europeana.</p>

    <!-- Τι είναι πραγματικό και τι φανταστικό (feedback ενδιάμεσης παράδοσης) -->
    <ul class="learned__legend" aria-label="Υπόμνημα">
      <li><span class="learned__tag learned__tag--real">Europeana</span> πραγματικά στοιχεία του εκθέματος</li>
      <li><span class="learned__tag learned__tag--fixed">✎ Διόρθωση</span> διορθώθηκε από την κοινότητα και εγκρίθηκε</li>
      <li><span class="learned__tag learned__tag--story">Φανταστικό</span> ο ρόλος του στην ιστορία του σεναρίου</li>
    </ul>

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
          <!-- Μεγέθυνση μέσα στην εφαρμογή (#zoom-modal), όπως στο παιχνίδι -->
          <button class="play__zoom learned__zoom" type="button" data-zoom
                  data-src="<?= e(url($evidence['image'])) ?>" data-title="<?= e($evidence['object']) ?>"
                  data-href="<?= e((string) ($evidence['europeana'] ?? '')) ?>">μεγέθυνση</button>
          <figcaption><?= $escape ? 'Έκθεμα' : 'Στοιχείο' ?> <?= $i + 1 ?> · Πηγή: Europeana</figcaption>
        </figure>

        <article class="learned__card">
          <h2 class="learned__name"><?= e($evidence['object']) ?></h2>

          <!-- Πραγματικά στοιχεία από τη Europeana -->
          <div class="learned__real">
            <p class="learned__section"><span class="learned__tag learned__tag--real">Europeana</span> Το πραγματικό έκθεμα</p>
            <?php if ($evidence['facts'] !== []): ?>
              <dl class="learned__facts">
                <?php foreach ($evidence['facts'] as $fact): ?>
                  <div>
                    <dt><?= e($fact['label']) ?></dt>
                    <dd>
                      <?= e($fact['value']) ?>
                      <?php if ($fact['fixed']): ?><span class="learned__tag learned__tag--fixed" title="Διόρθωση της κοινότητας, εγκεκριμένη">✎ Διόρθωση</span><?php endif; ?>
                    </dd>
                  </div>
                <?php endforeach; ?>
              </dl>
            <?php endif; ?>
            <?php if ($evidence['about'] !== ''): ?>
              <?php $short = mb_strlen($evidence['about']) > 220; ?>
              <details class="learned__about"<?= $short ? '' : ' open' ?>>
                <summary><?= e($short ? mb_substr($evidence['about'], 0, 220) . '…' : 'Περιγραφή') ?></summary>
                <p>
                  <?= e($evidence['about']) ?>
                  <?php if ($evidence['about_fixed']): ?><span class="learned__tag learned__tag--fixed">✎ Διόρθωση</span><?php endif; ?>
                </p>
              </details>
            <?php elseif ($evidence['facts'] === []): ?>
              <p class="learned__none">Η Europeana δεν δίνει περισσότερα στοιχεία για αυτό το έκθεμα.</p>
            <?php endif; ?>
            <?php if ($evidence['rights'] !== ''): ?>
              <p class="learned__rights">Δικαιώματα: <?= str_starts_with($evidence['rights'], 'http') ? '<a href="' . e($evidence['rights']) . '" target="_blank" rel="noopener">άδεια χρήσης ↗</a>' : e($evidence['rights']) ?></p>
            <?php endif; ?>
          </div>

          <!-- Φανταστικό: ο ρόλος του στο σενάριο -->
          <div class="learned__meaning">
            <p class="learned__section"><span class="learned__tag learned__tag--story">Φανταστικό</span> <?= $escape ? 'Στο δωμάτιο' : 'Στο μυστήριο' ?> · «<?= e($evidence['title']) ?>»</p>
            <p><?= e($evidence['meaning']) ?></p>
          </div>
          <p class="learned__links">
            <a href="<?= e($evidence['europeana']) ?>" target="_blank" rel="noopener">Δες το στο Europeana ↗</a>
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

<!-- Μεγέθυνση εκθέματος: το ίδιο παράθυρο με το παιχνίδι (play.css), με τίτλο και σύνδεσμο στην Europeana -->
<dialog class="zoom-modal" id="zoom-modal" aria-labelledby="zoom-title">
  <figure class="zoom-modal__figure paper paper--white">
    <img class="zoom-modal__img" src="" alt="">
    <figcaption class="zoom-modal__caption">
      <span class="zoom-modal__title" id="zoom-title"></span>
      <a class="zoom-modal__link" href="" target="_blank" rel="noopener">Δες το στην Europeana ↗</a>
    </figcaption>
  </figure>
  <form method="dialog"><button class="zoom-modal__close" aria-label="Κλείσιμο">✕</button></form>
</dialog>
<script src="<?= url('frontend/js/zoom.js?v=' . filemtime(APP_ROOT . '/frontend/js/zoom.js')) ?>" defer></script>
<?php require APP_ROOT . '/backend/includes/footer.php'; ?>