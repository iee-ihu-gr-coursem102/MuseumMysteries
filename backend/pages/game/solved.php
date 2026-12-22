<?php
/**
 * Λύθηκε (mockup 11): το πρωτοσέλιδο με τον δράστη, τα στοιχεία που τον πρόδωσαν και τα αποτελέσματα του παίκτη.
 * Issue #68 · styleguide ενότητα 18
 *
 * Τα αποτελέσματα: game.php (load_result, #67). Η αξιολόγηση: #89.
 */
require_once __DIR__ . '/../../includes/bootstrap.php';
require_once APP_ROOT . '/backend/includes/game.php';

$case   = require_case();
$result = require_result($case, 'completed');                    // χρόνος, πόντοι, hints, θέση (game.php)

// Ο δράστης: ο ύποπτος που έχει 'guilty' => true
$guilty = null;
foreach ($case['suspects'] as $i => $suspect) {
    if ($suspect['guilty']) {
        $guilty = $suspect;
        $guiltyNumber = $i + 1;                        // ο αριθμός του στην παράταξη (1, 2, 3…)
        break;                                         // βρέθηκε: σταμάτα να ψάχνεις
    }
}

$formatTime = fn(int $seconds): string => sprintf('%02d:%02d', intdiv($seconds, 60), $seconds % 60);
$city       = explode(',', $case['place'])[0];          // «Παρίσι, Γαλλία» → «Παρίσι»
$detective  = current_user()['name'] ?? ($_SESSION['guest']['nickname'] ?? 'Επισκέπτης');   // #87: το ψευδώνυμο του παίκτη συνεδρίας

$pageTitle = 'Λύθηκε · ' . $case['title'];
require APP_ROOT . '/backend/includes/header.php';
?>
<article class="newspaper" aria-labelledby="news-title">

  <header class="newspaper__top">
    <p class="newspaper__dateline"><?= e($city) ?> · <?= e($case['era']) ?></p>                       <!-- η εποχή -->
    <p class="newspaper__dateline">Αριθ. <?= sprintf('%04d', $case['id']) ?> · Τιμή 5 centimes</p>
  </header>

  <p class="newspaper__masthead">Η Ημερησία Ανάκρισις</p>

  <!-- h1: είναι ο κύριος τίτλος αυτής της σελίδας (στο styleguide ήταν h2) -->
  <h1 class="newspaper__headline" id="news-title">
    <?= e($case['title']) ?>:
    <span class="newspaper__headline-accent">ο δράστης συνελήφθη!</span>
  </h1>

  <div class="newspaper__body">
    <figure class="newspaper__photo">
      <span class="newspaper__print">
        <img src="<?= url('frontend/img/suspects/' . $guilty['portrait'] . '-full.svg') ?>" alt="<?= e($guilty['name']) ?>">
        <span class="newspaper__number"><?= $guiltyNumber ?></span>
        <span class="stamp newspaper__stamp">Ένοχος</span>
      </span>
      <figcaption><?= e($guilty['name']) ?>, ο δράστης</figcaption>
    </figure>

    <div class="newspaper__article">
      <h2 class="newspaper__subhead">Η λύση της υπόθεσης</h2>
      <p><?= e($case['solution']) ?></p>

      <h3 class="newspaper__clues-title">Τα στοιχεία που τον πρόδωσαν:</h3>
      <ul class="newspaper__clues">
        <?php foreach ($case['proof'] as $j): ?>
          <?php $evidence = $case['evidence'][$j]; ?>
          <li><img src="<?= url($evidence['image']) ?>" alt=""><?= e($evidence['title']) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>

    <aside class="newspaper__box">
      <p class="newspaper__box-title">Ο ντετέκτιβ <span class="newspaper__detective"><?= e($detective) ?></span></p>
      <dl class="newspaper__stats">
        <div><dt>Χρόνος</dt><dd><?= $formatTime($result['seconds']) ?></dd></div>
        <div><dt>Πόντοι</dt><dd class="newspaper__points"><?= $result['practice'] ? 'Δοκιμή' : $result['points'] ?></dd></div>
        <div><dt>Hints</dt><dd><?= $result['hints'] ?></dd></div>
        <div><dt>Θέση</dt><dd><?= $result['rank'] !== null ? $result['rank'] . 'η <small>από ' . $result['players'] . '</small>' : '—' ?></dd></div>
      </dl>
            <!-- 5 radio = 5 αστέρια. Γράφονται ΑΝΑΠΟΔΑ (5→1) και το CSS τα γυρίζει (row-reverse):
           έτσι το «~» του CSS βρίσκει όσα είναι ΑΡΙΣΤΕΡΑ από αυτό που πάτησες. Την αποθήκευση την κάνει το #89 -->
      <fieldset class="rating">
        <legend class="newspaper__rate">Αξιολόγησε την υπόθεση</legend>
        <div class="rating__stars">
          <?php for ($s = 5; $s >= 1; $s--): ?>
            <input class="visually-hidden" type="radio" name="rating" id="star-<?= $s ?>" value="<?= $s ?>">
            <label for="star-<?= $s ?>" title="<?= $s ?> από 5" style="--i: <?= 5 - $s ?>">★</label>
          <?php endfor; ?>
        </div>
      </fieldset>
    </aside>
  </div>

  <footer class="newspaper__actions">
    <a class="btn btn--primary" href="<?= url('backend/pages/game/learned.php?id=' . $case['id']) ?>">Τι έμαθες →</a>
    <!-- #96: ο παίκτης συνεδρίας βλέπει την κατάταξη της ομάδας του -->
    <a class="btn btn--secondary" href="<?= url($result['session'] ? 'backend/pages/session-ranking.php' : 'backend/pages/leaderboard.php?id=' . $case['id']) ?>"><?= $result['session'] ? 'Κατάταξη συνεδρίας' : 'Leaderboard' ?></a>
    <?php if (!$result['session']): ?>
      <!-- ΠΑ-18: ξανά από τον φάκελο (στην κατάταξη μετράει η καλύτερη προσπάθεια) -->
      <a class="btn btn--secondary" href="<?= url('backend/pages/game/intro.php?id=' . $case['id']) ?>">Ξαναπαίξε</a>
    <?php endif; ?>
    <?php if ($result['session'] && !current_user()): ?>
      <!-- Παίκτης συνεδρίας χωρίς λογαριασμό: για άλλες υποθέσεις χρειάζεται σύνδεση (αλλιώς ο κατάλογος βγάζει 403 στο «Άνοιξε») -->
      <a class="btn btn--secondary" href="<?= url('backend/pages/login.php') ?>">Σύνδεση για άλλες υποθέσεις →</a>
    <?php else: ?>
      <a class="btn btn--secondary" href="<?= url('backend/pages/catalog.php') ?>">Άλλη υπόθεση</a>
    <?php endif; ?>
  </footer>
</article>
<?php require APP_ROOT . '/backend/includes/footer.php'; ?>