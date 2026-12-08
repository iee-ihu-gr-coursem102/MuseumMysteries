<?php
/**
 * Οθόνη παιχνιδιού (mockup 09): τα στοιχεία της υπόθεσης, ο ενεργός γρίφος με τα hints, οι ύποπτοι.
 * Issue #68 · ΠΑ-01, ΠΑ-04, ΠΑ-08, ΠΑ-09, ΠΑ-10 · styleguide ενότητες 3 (polaroid), 14 (κλειδωμένη, λουκέτο), 19 (γρίφος)
 *
 * Τα δεδομένα έρχονται από το demo-case.php. Αργότερα (#65) από τη βάση, με το ?id= της υπόθεσης.
 * Η κατάσταση (τι λύθηκε, ποιος γρίφος είναι ενεργός) από το $case['play']· τον έλεγχο της
 * απάντησης και τα hints τα κάνει η μηχανή του παιχνιδιού (#65, #66).
 */
require_once __DIR__ . '/../../includes/bootstrap.php';

$case = require APP_ROOT .'/backend/includes/demo-case.php';
$play = $case['play'];

$current = $case['evidence'][$play['current']];
$hintsMax = count($current['hints']);
$hintsOpen = $play['hints_open'];

$game = [
    'title'      => $case['title'],
    'found'      => count($play['solved']),   // πόσα στοιχεία λύθηκαν
    'total'      => count($case['evidence']),   // πόσα στοιχεία έχει η υπόθεση
    'hints_left' => $hintsMax - $hintsOpen,   // πόσα hints μένουν
    'hints_max'  => $hintsMax,
    'seconds'    => $play['seconds'],
];

$pageTitle = $case['title'];
$layout = 'game';
require APP_ROOT . '/backend/includes/header.php';
?>
<div class="play">
  <!-- Ο πίνακας ερευνών: φελλός σε ξύλινη κορνίζα (styleguide 3). aria-label: όνομα για τους αναγνώστες οθόνης, αφού δεν έχει δικό του τίτλο -->
  <section class="play__board corkboard" aria-label="Η υπόθεση">

    <!-- Αριστερή στήλη: τα στοιχεία και, από κάτω, οι ύποπτοι -->
    <div class="play__evidence">
      <h2 class="play__heading">Στοιχεία υπόθεσης</h2>
      <ul class="evidence-grid">
        <?php foreach ($case['evidence'] as $i => $evidence): ?>
          <li>
            <?php if (in_array($i, $play['solved'], true)): ?>
              <!-- Λυμένο. Η σφραγίδα μέσα στο .polaroid__photo, για να «κάθεται» πάνω στη φωτογραφία -->
              <figure class="paper paper--white polaroid evidence--solved">
                <span class="pin pin--gold"></span>   
                <div class="polaroid__photo">
                  <img src="<?= url($evidence['image']) ?>" alt="<?= e($evidence['object']) ?>">
                  <span class="stamp stamp--green stamp--double evidence__stamp">Λύθηκε</span>
                </div>
                <figcaption><?= e($evidence['title']) ?></figcaption>
              </figure>

            <?php elseif ($i === $play['current']): ?>
              <!-- Ενεργό. aria-current: ο αναγνώστης οθόνης λέει «τρέχον» -->
              <figure class="paper paper--white polaroid evidence--active" aria-current="true">
                <span class="pin"></span>   
                <img src="<?= url($evidence['image']) ?>" alt="<?= e($evidence['object']) ?>">
                <figcaption><?= e($evidence['title']) ?></figcaption>
              </figure>

            <?php else: ?>
              <!-- Κλειδωμένο: το alt και η λεζάντα ΔΕΝ λένε τι είναι, αλλιώς προδίδουμε το στοιχείο -->
              <figure class="paper paper--white polaroid polaroid--locked">
                <div class="polaroid__photo">
                  <span class="pin pin--grey"></span> 
                  <img src="<?= url($evidence['image']) ?>" alt="Κλειδωμένο στοιχείο">
                  <?= padlock() ?>
                </div>
                <figcaption>Κλειδωμένο</figcaption>
              </figure>
            <?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>

    <!-- Δεξιά στήλη: το ενεργό στοιχείο και ο γρίφος του -->
    <div class="play__active">
      <p>(βήμα 4: φωτογραφία και γρίφος)</p>
    </div>
  </section>
</div>
<?php require APP_ROOT . '/backend/includes/footer.php'; ?>