<?php
/**
 * Κατηγορία (mockups 10 και 13): η παράταξη των υπόπτων, η επιλογή των στοιχείων που αποδεικνύουν
 * την ενοχή, η σύνοψη με το κουμπί και το παράθυρο «Λάθος ύποπτος».
 * Issue #68 · ΠΑ-02, ΠΑ-11, ΠΑ-14 · styleguide ενότητα 20
 *
 * Μόνο εμφάνιση: τον έλεγχο της κατηγορίας και το αποτέλεσμα τα κάνει η μηχανή του παιχνιδιού (#67).
 */
require_once __DIR__ . '/../../includes/bootstrap.php';

$case = require APP_ROOT . '/backend/includes/demo-case.php';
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
require APP_ROOT . '/backend/includes/header.php';
?>
<!-- Μία φόρμα για όλα: ποιον κατηγορείς (radio) και με ποια στοιχεία (checkbox).
     method="post": στέλνεται στην ίδια σελίδα. Τον έλεγχο θα τον κάνει το #67 -->
<form class="accuse" method="post" data-max-evidence="<?= $proofCount ?>">
    <!-- <fieldset> + <legend>: μια ομάδα από radio με τίτλο. Ο τίτλος είναι η μαύρη πινακίδα «Παράταξη υπόπτων» -->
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
<!-- Η JS μόνο αυτής της σελίδας. defer: τρέχει αφού φορτώσει όλο το HTML -->
<script src="<?= url('frontend/js/accuse.js') ?>" defer></script>
<?php require APP_ROOT . '/backend/includes/footer.php'; ?>