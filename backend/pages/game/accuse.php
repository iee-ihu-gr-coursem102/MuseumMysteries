<?php
/**
 * Κατηγορία (mockups 10 και 13): η παράταξη των υπόπτων, η επιλογή των στοιχείων που αποδεικνύουν
 * την ενοχή, η σύνοψη με το κουμπί και το παράθυρο «Λάθος ύποπτος».
 * Issue #68 · ΠΑ-02, ΠΑ-11, ΠΑ-14 · styleguide ενότητα 20
 *
 * Ο έλεγχος και η καταγραφή της κατηγορίας: game.php (save_accusation, #67).
 */
require_once __DIR__ . '/../../includes/bootstrap.php';
require_once APP_ROOT . '/backend/includes/game.php';
$case = require_case();

// Προσπάθεια, παύση/συνέχεια, κατάσταση, τέλος χρόνου: κοινά με το play.php (game.php)
$attemptId = enter_game($case);
$play      = $case['play'];

// Η κατηγορία ανοίγει μόνο όταν λυθούν όλοι οι γρίφοι (αλλιώς πίσω στο παιχνίδι)
if ($play['current'] !== null) {
    flash('info', 'Λύσε πρώτα όλους τους γρίφους, για να έχεις όλα τα στοιχεία.');
    redirect('backend/pages/game/play.php?id=' . $case['id']);
}

// Πόσα στοιχεία πρέπει να διαλέξει: όσα είναι στη λίστα 'proof' του σεναρίου (αυτά που αποδεικνύουν την ενοχή)
$proofCount = count($case['proof']);

// Η μπάρα: ίδια με την play.php, ο χρόνος συνεχίζει
$game = game_bar($case);

$pageTitle = 'Κατηγορία · ' . $case['title'];      // «Κατηγορία · Θάνατος στο ατελιέ»
$layout    = 'game';

// Πατήθηκε το «Κατηγόρησε»: η φόρμα έρχεται με POST στην ίδια σελίδα
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['suspect'])) {
    $index  = (int) $_POST['suspect'];                                  // η θέση του υπόπτου
    $picked = array_map('intval', $_POST['evidence'] ?? []);            // οι θέσεις των στοιχείων

    if (isset($case['suspects'][$index])) {
        if (save_accusation($attemptId, $case, $index, $picked)) {
            // Σωστή: η προσπάθεια κλείνει με το τελικό σκορ (ο δημιουργός του σεναρίου: 0, ΚΟ-05)
            $seconds = attempt_seconds($attemptId);
            $score   = $case['play']['practice'] ? 0 : final_score($case, $seconds);
            finish_attempt($attemptId, $score, $seconds);

            unset($_SESSION['attempts'][$case['id']]);                 // δεν είναι πια ανοιχτή
            $_SESSION['last_attempt'][$case['id']] = $attemptId;       // για την οθόνη «Λύθηκε» (βήμα 4)
            redirect('backend/pages/game/solved.php?id=' . $case['id']);
        }

        // Τελείωσαν οι προσπάθειες → η υπόθεση μένει ανεξιχνίαστη (ΠΑ-17)
        $used = accusations_used($attemptId);
        if ($used >= $case['attempts']) {
            fail_attempt($attemptId, attempt_seconds($attemptId));
            unset($_SESSION['attempts'][$case['id']]);
            $_SESSION['last_attempt'][$case['id']] = $attemptId;   // για την οθόνη «Ανεξιχνίαστη»
            redirect('backend/pages/game/unsolved.php?id=' . $case['id']);
        }

        // Λάθος: σωστός ύποπτος αλλά λάθος στοιχεία, ή λάθος ύποπτος;
        $reason = $case['suspects'][$index]['guilty'] ? 'evidence' : 'suspect';

        // Λάθος στοιχεία: ο συνήγορος «γκρεμίζει» ΕΝΑ από αυτά (το πρώτο λάθος που διάλεξε).
        // Μόνο ένα: αν τα δείχναμε όλα, ο παίκτης θα έβρισκε τα σωστά με αποκλεισμό
        $rebutted = null;
        foreach ($picked as $j) {
            if (!in_array($j, $case['proof'], true) && !empty($case['evidence'][$j]['rebuttal'])) {
                $rebutted = $j;
                break;
            }
        }

        // Για το παράθυρο «Λάθος ύποπτος» μετά το redirect (με F5 δεν ξαναστέλνεται η κατηγορία)
        $_SESSION['wrong'][$case['id']] = [
            'suspect'       => $index,
            'reason'        => $reason,
            'rebutted'      => $rebutted,
            'points_lost'   => 100,
            'attempts_left' => $case['attempts'] - $used,
        ];
    }
    redirect('backend/pages/game/accuse.php?id=' . $case['id']);
}

// Λάθος κατηγορία μόλις τώρα; Τα στοιχεία της, μία φορά (μετά σβήνονται, όπως τα flash)
$wrong = $_SESSION['wrong'][$case['id']] ?? null;
unset($_SESSION['wrong'][$case['id']]);

$showWrong    = $wrong !== null;
$wrong      ??= ['suspect' => 0, 'reason' => 'suspect', 'rebutted' => null, 'points_lost' => 100,
                 'attempts_left' => $case['attempts'] - accusations_used($attemptId)];
$wrongSuspect = $case['suspects'][$wrong['suspect']];
$wrongReason  = $wrong['reason'];
$rebutted     = $wrong['rebutted'] !== null ? $case['evidence'][$wrong['rebutted']] : null;
$attemptsUsed = $case['attempts'] - $wrong['attempts_left'];

require APP_ROOT . '/backend/includes/header.php';
?>
<!-- Μία φόρμα για όλα: ποιον κατηγορείς (radio) και με ποια στοιχεία (checkbox).
     method="post": στέλνεται στην ίδια σελίδα (έλεγχος πιο πάνω, #67) -->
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
            <!-- Τι βρήκε σε αυτό το στοιχείο (γρίφος + απάντηση): ανοίγει το #evidence-info-N (main.js, data-open).
                 Έξω από το <label>, αλλιώς το πάτημα θα τσέκαρε και το στοιχείο -->
            <button class="evidence-pick__info" type="button" data-open="evidence-info-<?= $j ?>">τι βρήκες</button>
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
      <!-- ΠΑ-21: οι σημειώσεις του, πριν αποφασίσει -->
      <button class="btn btn--secondary btn--block accuse__notebook" type="button" data-notebook>Σημειωματάριο</button>
    </div>
  </div>
</form>

<!-- «Τι βρήκες»: ένα παράθυρο για κάθε στοιχείο, με όσα ανακάλυψε ο παίκτης στο παιχνίδι.
     Έξω από τη φόρμα της κατηγορίας (μια φόρμα δεν μπαίνει μέσα σε άλλη).
     Μόνο ο γρίφος και η απάντηση: το «Στο μυστήριο» λέει ποιο είναι απόδειξη, άρα φαίνεται μετά (learned.php) -->
<?php foreach ($case['evidence'] as $j => $evidence): ?>
  <dialog class="modal paper paper--white evidence-info" id="evidence-info-<?= $j ?>" aria-labelledby="evidence-info-title-<?= $j ?>">
    <figure class="polaroid evidence-info__photo">
      <img src="<?= url($evidence['image']) ?>" alt="<?= e($evidence['object']) ?>">
      <figcaption><?= e($evidence['object']) ?></figcaption>
    </figure>
    <h2 id="evidence-info-title-<?= $j ?>">Στοιχείο <?= $j + 1 ?>: <?= e($evidence['title']) ?></h2>
    <p class="evidence-info__question"><?= e($evidence['puzzle']) ?></p>
    <p class="evidence-info__answer"><strong>Βρήκες:</strong> <?= e($evidence['answer']) ?></p>
    <p class="evidence-info__link"><a href="<?= e($evidence['europeana']) ?>" target="_blank" rel="noopener">Δες το στο Europeana ↗</a></p>
    <form method="dialog" class="modal__actions">
      <button class="btn btn--primary" autofocus>Κλείσιμο</button>
    </form>
  </dialog>
<?php endforeach; ?>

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
<?php require APP_ROOT . '/backend/includes/notebook.php'; ?>
<?php require APP_ROOT . '/backend/includes/footer.php'; ?>