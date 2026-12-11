<?php
/**
 * Κατηγορία (mockups 10 και 13): η παράταξη των υπόπτων, η επιλογή των στοιχείων που αποδεικνύουν
 * την ενοχή, η σύνοψη με το κουμπί και το παράθυρο «Λάθος ύποπτος».
 * Issue #68 · ΠΑ-02, ΠΑ-11, ΠΑ-14 · styleguide ενότητα 20
 *
 * Μόνο εμφάνιση: τον έλεγχο της κατηγορίας και το αποτέλεσμα τα κάνει η μηχανή του παιχνιδιού (#67).
 */
require_once __DIR__ . '/../../includes/bootstrap.php';
require_once APP_ROOT . '/backend/includes/game.php';
// Τα 'play', 'wrong', 'result' (κατάσταση παιχνιδιού) έρχονται ακόμα από το demo,
// μέχρι να γίνουν τα επόμενα βήματα του #65 (game_attempts, απαντήσεις).
$case = require_case() + require APP_ROOT . '/backend/includes/demo-case.php';
$play = $case['play'];

// Πόσα στοιχεία πρέπει να διαλέξει: όσα είναι στη λίστα 'proof' του σεναρίου (αυτά που αποδεικνύουν την ενοχή)
$proofCount = count($case['proof']);
$current = $case['evidence'][$play['current']];

// Η μπάρα: ίδια με την play.php, ο χρόνος συνεχίζει
$game = [
    'title'      => $case['title'],
    'found'      => count($play['solved']),   // πόσα στοιχεία λύθηκαν
    'total'      => count($case['evidence']),   // πόσα στοιχεία έχει η υπόθεση
    'hints_left' => count($current['hints']) - $play['hints_open'],   // πόσα hints μένουν
    'hints_max'  => count($current['hints']),
    'seconds'    => $play['seconds'],
];

$pageTitle = 'Κατηγορία · ' . $case['title'];      // «Κατηγορία · Θάνατος στο ατελιέ»
$layout    = 'game';

// Λάθος ύποπτος (mockup 13): ποιον κατηγόρησε και πόσες προσπάθειες έχει ήδη χάσει
$wrong        = $case['wrong'];
$wrongSuspect = $case['suspects'][$wrong['suspect']]; 
$attemptsUsed = $case['attempts'] - $wrong['attempts_left'];      

// Πατήθηκε το «Κατηγόρησε»; (η φόρμα έρχεται με POST στην ίδια σελίδα)
// Προσωρινό μέχρι τη μηχανή (#67): σωστή κατηγορία = σωστός ύποπτος ΚΑΙ ακριβώς τα σωστά στοιχεία
$showWrong   = false;
$wrongReason = 'suspect';
$rebutted    = null;                          // το στοιχείο που «γκρεμίζει» ο συνήγορος (μόνο για 'evidence')                     // 'suspect': λάθος ύποπτος · 'evidence': τα στοιχεία δεν αρκούν
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $index  = (int) ($_POST['suspect'] ?? -1);                      // η θέση του υπόπτου
    $picked = array_map('intval', $_POST['evidence'] ?? []);              // οι θέσεις των στοιχείων που τσέκαρε
    $proof  = $case['proof'];                                          // οι θέσεις των σωστών στοιχείων
    sort($picked);                                                 // ίδια σειρά, για να συγκρίνονται
    sort($proof);

    if (isset($case['suspects'][$index])) {
        $accused = $case['suspects'][$index];
        if ($accused['guilty'] && $picked === $proof) {
            redirect('backend/pages/game/solved.php?id=' . $case['id']);   // σωστά και τα δύο → «Λύθηκε»
        }
        $wrongSuspect = $accused;
        $wrongReason  = $accused['guilty'] ? 'evidence' : 'suspect';      // σωστός ύποπτος αλλά λάθος στοιχεία;

        // Λάθος στοιχεία: ο συνήγορος «γκρεμίζει» ΕΝΑ από αυτά (το πρώτο λάθος που διάλεξε).
        // Μόνο ένα: αν τα δείχναμε όλα, ο παίκτης θα έβρισκε τα σωστά με αποκλεισμό
        foreach ($picked as $j) {
            if (!in_array($j, $proof, true) && isset($case['evidence'][$j]['rebuttal'])) {
                $rebutted = $case['evidence'][$j];
                break;
            }
        }
        $showWrong    = true;
    }
}

require APP_ROOT . '/backend/includes/header.php';
?>
<!-- Μία φόρμα για όλα: ποιον κατηγορείς (radio) και με ποια στοιχεία (checkbox).
     method="post": στέλνεται στην ίδια σελίδα. Τον έλεγχο θα τον κάνει το #67 -->
<form class="accuse" method="post" data-max-evidence="<?= $proofCount ?>">
  <!-- Κινητό οριζόντια: δύο «καρτέλες», μία ενότητα τη φορά (accuse.css). Ο server αγνοεί το accuse-tab -->
  <input class="accuse__tab-input visually-hidden" type="radio" name="accuse-tab" id="tab-lineup" checked>
  <input class="accuse__tab-input visually-hidden" type="radio" name="accuse-tab" id="tab-pick">
  <nav class="accuse__tabs" aria-label="Βήματα κατηγορίας">
    <label class="chip" for="tab-lineup">① Ύποπτος</label>
    <label class="chip" for="tab-pick">② Στοιχεία</label>
  </nav>
  <!-- #region --><!-- <fieldset> + <legend>: μια ομάδα από radio με τίτλο. Ο τίτλος είναι η μαύρη πινακίδα «Παράταξη υπόπτων» -->
  <fieldset class="lineup">
    <legend class="lineup__plate">Παράταξη υπόπτων</legend>

    <!-- Οι γραμμές ύψους: 200, 180 … 100 εκατοστά, αριστερά και δεξιά.
         Το --cm λέει στο CSS σε ποιο ύψος μπαίνει η καθεμία. aria-hidden: διακοσμητικό -->
    <ol class="lineup__ruler" aria-hidden="true">
      <?php foreach ([200, 180, 160, 140, 120, 100] as $cm): ?>
        <li style="--cm: <?= $cm ?>"><span><?= $cm ?></span><span><?= $cm ?></span></li>
      <?php endforeach; ?>
    </ol>

    <ul class="lineup__list">
      <?php foreach ($case['suspects'] as $i => $suspect): ?>
        <li>
          <!-- Όλη η φιγούρα είναι <label>: πατάς οπουδήποτε πάνω της και επιλέγεται το radio -->
          <label class="lineup__suspect">
            <!-- value: ΠΟΙΟΝ κατηγορείς (η θέση του στη λίστα). Όλα έχουν το ίδιο name, άρα επιλέγεται μόνο ένας -->
            <input class="visually-hidden" type="radio" name="suspect" value="<?= $i ?>" required>
            <span class="lineup__figure">
              <!-- Η ολόσωμη φιγούρα: το ίδιο όνομα αρχείου με το πορτρέτο, με -full στο τέλος -->
              <img src="<?= url('frontend/img/suspects/' . $suspect['portrait'] . '-full.svg') ?>" alt="">
              <span class="lineup__number"><?= $i + 1 ?></span>              <!-- στην πινακίδα: 1, 2, 3 -->
              <span class="stamp lineup__stamp">Ένοχος</span>      <!-- φαίνεται μόνο στον επιλεγμένο -->
            </span>
            <span class="lineup__name"><?= e($suspect['name']) ?></span>
          </label>
        </li>
      <?php endforeach; ?>
    </ul>
  </fieldset>
    <div class="accuse__panel paper paper--kraft">
    <fieldset class="evidence-pick">
      <!-- Ο τίτλος, και σε παρένθεση πόσα να διαλέξει -->
      <legend class="evidence-pick__title">Με ποια στοιχεία το αποδεικνύεις; <span>(διάλεξε <?= $proofCount ?>)</span></legend>

      <ul class="evidence-pick__list">
        <?php foreach ($case['evidence'] as $j => $evidence): ?>
          <li>
            <!-- checkbox: μπορείς να τσεκάρεις πολλά. name="evidence[]": τα [] λένε στην PHP «φτιάξε λίστα» -->
            <label class="evidence-pick__item">
              <input class="visually-hidden" type="checkbox" name="evidence[]" value="<?= $j ?>">
              <span class="evidence-pick__photo"><img src="<?= url($evidence['image']) ?>" alt=""></span>
              <span class="evidence-pick__name"><?= e($evidence['title']) ?></span>
            </label>
          </li>
        <?php endforeach; ?>
      </ul>
    </fieldset>

    <!-- Η σύνοψη. Στο βήμα 4 η JS θα αλλάζει το όνομα και το «Στοιχεία 0/2» μόλις διαλέγεις.
         aria-live: ο αναγνώστης οθόνης διαβάζει την αλλαγή -->
    <div class="accuse__summary" aria-live="polite">
      <p class="accuse__label">Κατηγορείς:</p>
      <p class="accuse__name">Διάλεξε ύποπτο</p>
      <p class="accuse__meta">Στοιχεία <span class="accuse__count">0</span>/<?= $proofCount ?> · Προσπάθειες: <?= $case['attempts'] ?></p>
      <button class="btn btn--primary btn--block" type="submit">Κατηγόρησε →</button>
    </div>
  </div>
</form>

<!-- Λάθος ύποπτος (mockup 13). <dialog>: ο browser το ανοίγει από πάνω, σκουραίνει το φόντο, κλείνει με Escape -->
<dialog class="modal paper paper--kraft wrong" id="wrong-suspect" aria-labelledby="wrong-title" <?= $showWrong ? ' data-open-on-load' : '' ?>>
  <figure class="polaroid wrong__photo">
    <div class="polaroid__photo">
      <img src="<?= url('frontend/img/suspects/' . $wrongSuspect['portrait'] . '.svg') ?>" alt="">
      <span class="stamp <?= $wrongReason === 'suspect' ? 'stamp--green' : 'stamp--grey' ?> wrong__stamp"><?= $wrongReason === 'suspect' ? 'Άλλοθι' : 'Απορρίφθηκε' ?></span>
    </div>
    <figcaption><?= e($wrongSuspect['name']) ?></figcaption>
  </figure>

  <!-- Το άλλοθι σε «συννεφάκι». Αν ο ύποπτος ήταν σωστός αλλά τα στοιχεία λάθος, δεν έχει άλλοθι (null):
       τότε μια φράση του, χωρίς να μαρτυράμε ότι είναι ο ένοχος (θα ήταν spoiler) -->
  <?php if ($wrongReason === 'suspect'): ?>
    <blockquote class="wrong__alibi"><?= e($wrongSuspect['alibi']) ?></blockquote>
  <?php elseif ($rebutted): ?>
    <!-- Ο συνήγορος του υπόπτου απαντά για ένα στοιχείο που δεν αποδεικνύει τίποτα -->
    <blockquote class="wrong__alibi wrong__alibi--lawyer">
      <img class="wrong__evidence" src="<?= url($rebutted['image']) ?>" alt="<?= e($rebutted['title']) ?>">
      <p><strong>Ο συνήγορος:</strong> «<?= e($rebutted['rebuttal']) ?>»</p>
    </blockquote>
  <?php else: ?>
    <blockquote class="wrong__alibi">«Δεν έχετε καμία απόδειξη εναντίον μου!»</blockquote>
  <?php endif; ?>

  <?php if ($wrongReason === 'suspect'): ?>
    <h2 class="wrong__title" id="wrong-title">Λάθος ύποπτος!</h2>
    <p class="wrong__text"><?= e($wrongSuspect['name']) ?> έχει άλλοθι. Ξανακοίτα τα στοιχεία: κάτι δεν ταιριάζει.</p>
  <?php else: ?>
    <h2 class="wrong__title" id="wrong-title">Η κατηγορία δεν στέκει!</h2>
    <p class="wrong__text"><?= e($wrongSuspect['name']) ?> αρνείται τα πάντα, και τα στοιχεία που διάλεξες δεν αρκούν για καταδίκη. Ξανασκέψου τι αποδεικνύει το καθένα.</p>
  <?php endif; ?>

  <p class="wrong__points"><strong>−<?= $wrong['points_lost'] ?></strong> πόντοι</p>

  <!-- Μία κουκκίδα για κάθε προσπάθεια: όσες χάθηκαν παίρνουν το ✕ -->
  <p class="wrong__attempts">
    Προσπάθειες:
    <?php for ($a = 0; $a < $case['attempts']; $a++): ?>
      <span class="wrong__dot<?= $a < $attemptsUsed ? ' wrong__dot--used' : '' ?>" aria-hidden="true"></span>
    <?php endfor; ?>
    <strong>Απομένει <?= $wrong['attempts_left'] ?></strong>
  </p>

  <!-- method="dialog": το κουμπί κλείνει το παράθυρο χωρίς JS -->
  <form method="dialog" class="modal__actions">
    <button class="btn btn--primary" autofocus>← Ξανά στα στοιχεία</button>
  </form>
</dialog>
<!-- Η JS μόνο αυτής της σελίδας. defer: τρέχει αφού φορτώσει όλο το HTML -->
<script src="<?= url('frontend/js/accuse.js?v=' . filemtime(APP_ROOT . '/frontend/js/accuse.js')) ?>" defer></script>
<?php require APP_ROOT . '/backend/includes/footer.php'; ?>