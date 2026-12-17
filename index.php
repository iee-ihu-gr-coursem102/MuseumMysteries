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

  <?php if (!empty($featuredScenarios)): ?>
    <section class="landing__featured" aria-label="Προτεινόμενα σενάρια">
      <h2>Προτεινόμενα σενάρια</h2>
      <div class="catalog__grid">
        <?php foreach ($featuredScenarios as $item): ?>
          <?php
          $itemTitle = (string) ($item['title'] ?? 'Χωρίς τίτλο');
          $itemCover = !empty($item['cover_image']) ? (string) $item['cover_image'] : url('frontend/img/sample.jpg');
          $itemType  = (($item['type'] ?? '') === 'escape_room') ? 'Escape room' : 'Φόνος';
          $itemDur   = isset($item['duration']) && $item['duration'] !== null ? (int) $item['duration'] . "'" : '';
          ?>
          <article class="case-card paper paper--kraft folder">
            <figure class="case-card__photo polaroid paper paper--white">
              <img src="<?= e($itemCover) ?>" alt="<?= e($itemTitle) ?>">
              <figcaption><h3 class="case-card__title"><?= e($itemTitle) ?></h3></figcaption>
            </figure>
            <div class="case-card__meta">
              <?php if ($itemDur !== ''): ?>
                <span class="case-card__time"><?= e($itemDur) ?></span>
              <?php endif; ?>
              <span class="stamp case-card__stamp"><?= e($itemType) ?></span>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>
</section>

<?php require APP_ROOT . '/backend/includes/footer.php'; ?>