<?php
/**
 * Ανεξιχνίαστη (mockup 14): το πρωτοσέλιδο όταν τελείωσαν οι προσπάθειες χωρίς να βρεθεί ο δράστης.
 * Issue #68 · styleguide ενότητα 18
 *
 * Τα αποτελέσματα: game.php (load_result, #67). Η αξιολόγηση: #89.
 */
require_once __DIR__ . '/../../includes/bootstrap.php';
require_once APP_ROOT . '/backend/includes/game.php';

$case   = require_case();

// Escape room: δεν υπάρχει δράστης ούτε πρωτοσέλιδο· το ίδιο σκηνικό με το «Απέδρασες», κλειδωμένο
if ($case['escape']) {
    require __DIR__ . '/escaped.php';
    exit;
}
$result = require_result($case, 'failed');

$formatTime = fn(int $seconds): string => sprintf('%02d:%02d', intdiv($seconds, 60), $seconds % 60);
$city       = explode(',', $case['place'])[0];          // «Παρίσι, Γαλλία» → «Παρίσι»
$detective  = current_user()['name'] ?? ($_SESSION['guest']['nickname'] ?? 'Επισκέπτης');   // #87: το ψευδώνυμο του παίκτη συνεδρίας

$pageTitle = 'Ανεξιχνίαστη · ' . $case['title'];
require APP_ROOT . '/backend/includes/header.php';
?>
<article class="newspaper newspaper--unsolved" aria-labelledby="news-title">

  <header class="newspaper__top">
    <p class="newspaper__dateline"><?= e($city) ?> · <?= e($case['era']) ?></p>                       <!-- η εποχή -->
    <p class="newspaper__dateline">Αριθ. <?= sprintf('%04d', $case['id']) ?> · Τιμή 5 centimes</p>
  </header>

  <p class="newspaper__masthead">Η Ημερησία Ανάκρισις</p>

  <!-- h1: είναι ο κύριος τίτλος αυτής της σελίδας (στο styleguide ήταν h2) -->
  <h1 class="newspaper__headline" id="news-title">
    Η υπόθεση «<?= e($case['title']) ?>»
    <span class="newspaper__headline-accent">παραμένει ανεξιχνίαστη</span>
  </h1>

  <div class="newspaper__body">
    <!-- Ο δράστης δεν βρέθηκε: στη θέση της φωτογραφίας, σκοτεινό κουτί με ερωτηματικό -->
    <figure class="newspaper__photo">
      <span class="newspaper__print">
        <span class="newspaper__unknown" aria-hidden="true">?</span>
        <span class="stamp newspaper__stamp">Ανεξιχνίαστη</span>
      </span>
      <figcaption>Άγνωστος</figcaption>
    </figure>

    <!-- Το άρθρο δεν λέει τη λύση (θα ήταν spoiler): τη βλέπει μόνο με το «Δες τη λύση» -->
    <div class="newspaper__article">
      <h2 class="newspaper__subhead">Η αστυνομία αναζητά ακόμα τον δράστη</h2>
        <p>Παρά τις έρευνες, ο δράστης δεν βρέθηκε.
<?php if ($result['accusations'] >= $case['attempts']): ?>
           Ο ντετέκτιβ της υπόθεσης κατηγόρησε <?= $case['attempts'] ?> φορές λάθος πρόσωπο και οι αρχές έκλεισαν προσωρινά τον φάκελο.
<?php else: ?>
           Ο χρόνος του ντετέκτιβ τελείωσε πριν καταλήξει, και οι αρχές έκλεισαν προσωρινά τον φάκελο.
<?php endif; ?>
           Μήπως τα στοιχεία κρύβουν κάτι που δεν πρόσεξε κανείς;</p>

      <!-- ΟΛΑ τα στοιχεία, όχι μόνο όσα αποδεικνύουν την ενοχή (κι αυτό θα ήταν spoiler) -->
      <h3 class="newspaper__clues-title">Τα στοιχεία της υπόθεσης:</h3>
      <ul class="newspaper__clues">
        <?php foreach ($case['evidence'] as $evidence): ?>
          <li><img src="<?= url($evidence['image']) ?>" alt=""><?= e($evidence['title']) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>

    <aside class="newspaper__box">
      <p class="newspaper__box-title">Ο ντετέκτιβ <span class="newspaper__detective"><?= e($detective) ?></span></p>
      <dl class="newspaper__stats">
        <div><dt>Χρόνος</dt><dd><?= $formatTime($result['seconds']) ?></dd></div>
        <div><dt>Πόντοι</dt><dd class="newspaper__points">0</dd></div>
        <div><dt>Προσπάθειες</dt><dd><?= $result['accusations'] ?>/<?= $case['attempts'] ?></dd></div>
        <div><dt>Hints</dt><dd><?= $result['hints'] ?></dd></div>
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
    <a class="btn btn--primary" href="<?= url('backend/pages/game/learned.php?id=' . $case['id'] . '#solution') ?>">Δες τη λύση →</a>
    <?php if ($result['session']): ?>
      <!-- #96: σε συνεδρία ο παίκτης παίζει μία φορά· βλέπει την κατάταξη της ομάδας του -->
      <a class="btn btn--secondary" href="<?= url('backend/pages/session-ranking.php') ?>">Κατάταξη συνεδρίας</a>
    <?php else: ?>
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