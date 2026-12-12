<?php
/**
 * Οθόνη παιχνιδιού (mockup 09): τα στοιχεία της υπόθεσης, ο ενεργός γρίφος με τα hints, οι ύποπτοι.
 * Issue #68 · ΠΑ-01, ΠΑ-04, ΠΑ-08, ΠΑ-09, ΠΑ-10 · styleguide ενότητες 3 (polaroid), 14 (κλειδωμένη, λουκέτο), 19 (γρίφος)
 *
 * Τα δεδομένα έρχονται από τη βάση (load_case, με το ?id= της υπόθεσης).
 * Η κατάσταση (τι λύθηκε, ποιος γρίφος είναι ενεργός) από το $case['play']· τον έλεγχο της
 * απάντησης και τα hints τα κάνει η μηχανή του παιχνιδιού (#65, #66).
 */
require_once __DIR__ . '/../../includes/bootstrap.php';
require_once APP_ROOT . '/backend/includes/game.php';
// Τα 'wrong', 'result' έρχονται ακόμα από το demo, μέχρι το #67
$case = require_case() + require APP_ROOT . '/backend/includes/demo-case.php';

// Προσπάθεια, παύση/συνέχεια, κατάσταση, τέλος χρόνου: κοινά με την κατηγορία (game.php)
$attemptId = enter_game($case);

// Λύθηκαν όλοι οι γρίφοι: η σελίδα μένει εδώ, ανοίγουν οι καταθέσεις και το «Κατηγόρησε»
$allSolved = $case['play']['current'] === null;

// Χωρίς ενεργό γρίφο δεν υπάρχει hint ή απάντηση να σταλεί (π.χ. μια παλιά καρτέλα)
if ($allSolved && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    redirect('backend/pages/game/play.php?id=' . $case['id']);
}

// Ο παίκτης ζήτησε hint
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['hint'])) {
    use_hint($attemptId, $case['evidence'][$case['play']['current']], $case['play']['hints_open']);

    if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch') {
        json_response(['ok' => true]);                   // το play.js θα ανανεώσει τον πίνακα
    }
    redirect('backend/pages/game/play.php?id=' . $case['id']);
}

// Ο παίκτης έστειλε απάντηση (όχι το κουμπί hint, που είναι στην ίδια φόρμα)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && !isset($_POST['hint'])) {
    $given = trim((string) ($_POST['answer'] ?? ''));

    if ($given === '') {
        $ok      = false;
        $message = 'Γράψε πρώτα μια απάντηση.';
    } else {
        $ok      = save_answer($attemptId, $case['evidence'][$case['play']['current']], $given);
        $message = $ok ? 'ΛΥΘΗΚΕ! Το στοιχείο μπήκε στον φάκελο.' : 'Λάθος απάντηση. Δοκίμασε ξανά ή ζήτα ένα hint.';
    }

    // Από το play.js (fetch): μόνο JSON, η σελίδα δεν ξαναφορτώνει
    if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch') {
        json_response(['ok' => $ok, 'message' => $message]);
    }

    // Χωρίς JavaScript: όπως πριν, μήνυμα και POST → redirect → GET
    flash($ok ? 'success' : 'error', $message);
    redirect('backend/pages/game/play.php?id=' . $case['id']);
}

$play = $case['play'];

$current      = $allSolved ? null : $case['evidence'][$play['current']];
$hintsMax     = $current ? count($current['hints']) : 0;
$hintsOpen    = $play['hints_open'];
$nextHintCost = $current['hint_costs'][$hintsOpen] ?? 0;   // πόσο κοστίζει το επόμενο hint
$game = game_bar($case);                                   // η μπάρα (game.php)

$pageTitle = $case['title'];
$layout = 'game';
require APP_ROOT . '/backend/includes/header.php';
?>
<div class="play">
      <!-- Κινητό οριζόντια: μία ενότητα κάθε φορά, αντί για κύλιση.
       Τα radio (κρυφά) κρατούν ποια είναι ανοιχτή, χωρίς JavaScript. Το πρώτο επιλεγμένο (checked) -->
  <input class="play__tab-input visually-hidden" type="radio" name="play-tab" id="tab-puzzle" checked>
  <input class="play__tab-input visually-hidden" type="radio" name="play-tab" id="tab-evidence">
  <input class="play__tab-input visually-hidden" type="radio" name="play-tab" id="tab-suspects">

  <!-- Τα chips: κάθε <label for="…"> επιλέγει το radio με αυτό το id -->
  <nav class="play__tabs" aria-label="Ενότητες παιχνιδιού">
    <label class="chip" for="tab-puzzle"><?= $allSolved ? 'Τέλος' : 'Γρίφος ' . ($play['current'] + 1) ?></label>
    <label class="chip" for="tab-evidence">Στοιχεία <span><?= $game['found'] ?>/<?= $game['total'] ?></span></label>
    <label class="chip" for="tab-suspects">Ύποπτοι <span><?= count($case['suspects']) ?></span></label>
  </nav>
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
                <span class="pin pin--grey"></span>
                <div class="polaroid__photo"> 
                  <img src="<?= url($evidence['image']) ?>" alt="Κλειδωμένο στοιχείο">
                  <?= padlock() ?>
                </div>
                <figcaption>Κλειδωμένο</figcaption>
              </figure>
            <?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ul>
      
      <!-- Ύποπτοι: κάτω από τα στοιχεία, στην ίδια στήλη -->
      <section class="play__suspects" aria-labelledby="suspects-title">
        <h2 class="play__heading" id="suspects-title">Ύποπτοι</h2>
        <ul class="suspect-cards">
          <?php foreach ($case['suspects'] as $suspect): ?>
            <li class="suspect-card paper paper--kraft">
              <!-- Το πορτρέτο: frontend/img/suspects/ + το όνομα του αρχείου ('portrait') + .svg
                   alt="" γιατί το όνομα γράφεται ακριβώς δίπλα -->
              <img class="suspect-card__photo" src="<?= url('frontend/img/suspects/' . $suspect['portrait'] . '.svg') ?>" alt="">
              <div>
                <p class="suspect-card__name"><?= e($suspect['name']) ?></p>
                <p class="suspect-card__role"><?= e($suspect['role']) ?></p>
                <?php if ($allSolved): ?>
                  <!-- Όλοι οι γρίφοι λύθηκαν: η κατάθεση ανοίγει με ένα πάτημα (όπως τα hints).
                       Τα άλλοθι ΔΕΝ φαίνονται εδώ: άλλοθι έχουν όλοι εκτός από τον δράστη (spoiler).
                       Φαίνονται μόνο μετά από λάθος κατηγορία (accuse.php, ΠΑ-14) -->
                  <details class="suspect-card__statement">
                    <summary>κατάθεση</summary>
                    <p><?= e($suspect['statement']) ?></p>
                  </details>
                <?php else: ?>
                  <p class="suspect-card__locked">🔒 κατάθεση μετά τους γρίφους</p>
                <?php endif; ?>
              </div>
            </li>
          <?php endforeach; ?>
        </ul>

        <!-- Η κατηγορία ανοίγει μόνο όταν λυθούν όλοι οι γρίφοι (και το accuse.php το ελέγχει) -->
        <?php if ($allSolved): ?>
          <a class="btn btn--primary play__accuse" href="<?= url('backend/pages/game/accuse.php?id=' . $case['id']) ?>">Κατηγόρησε ύποπτο →</a>
        <?php else: ?>
          <!-- Ανενεργό: <button disabled> και όχι <a>, γιατί ένας σύνδεσμος δεν «απενεργοποιείται» -->
          <button class="btn btn--primary play__accuse" type="button" disabled>Κατηγόρησε ύποπτο →</button>
          <p class="play__accuse-note">Λύσε πρώτα όλους τους γρίφους.</p>
        <?php endif; ?>
      </section>
    </div>

    <!-- Δεξιά στήλη: το ενεργό στοιχείο και ο γρίφος του -->
    <div class="play__active">
      <?php if (!$allSolved): ?>
      <!-- Το ενεργό στοιχείο σε μεγάλη φωτογραφία, πιασμένη με συνδετήρα -->
      <figure class="paper paper--white polaroid play__photo">
        <?= paperclip() ?>
        <img src="<?= url($current['image']) ?>" alt="<?= e($current['object']) ?>">
        <a class="play__zoom" href="<?= e($current['europeana']) ?>" target="_blank" rel="noopener">μεγέθυνση ↗</a>
        <figcaption><?= e($current['object']) ?></figcaption>
      </figure>

      <!-- Ο γρίφος (styleguide 19). method="post": η απάντηση στέλνεται στη σελίδα -->
      <section class="puzzle paper paper--white" aria-labelledby="puzzle-title">
        <!-- Ο αριθμός του γρίφου: οι θέσεις ξεκινούν από 0, οι άνθρωποι μετράνε από 1 -->
        <h2 class="puzzle__title" id="puzzle-title">Γρίφος <?= $play['current'] + 1 ?></h2>
        <p class="puzzle__question"><?= e($current['puzzle']) ?></p>

        <form class="puzzle__form" method="post">
          <div class="field puzzle__field">
            <label class="visually-hidden" for="answer">Η απάντησή σου</label>
            <div class="puzzle__answer">
              <!-- autocomplete="off": να μη θυμάται ο browser παλιές απαντήσεις -->
              <input class="input" id="answer" name="answer" placeholder="Η απάντησή σου…" autocomplete="off">
              <button class="btn btn--primary">Έλεγχος</button>
            </div>
          </div>

          <?php if ($game['hints_left']): ?>
            <!-- Υπάρχουν ακόμα hints: λάμπα + πόσα μένουν -->
            <button class="puzzle__hint-btn" type="submit" name="hint" value="1">
              <svg class="bulb" aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                   stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M15 14c.2-1 .7-1.7 1.5-2.5 1-.9 1.5-2.2 1.5-3.5A6 6 0 0 0 6 8c0 1 .2 2.2 1.5 3.5.7.7 1.3 1.5 1.5 2.5"/><path d="M9 18h6"/><path d="M10 22h4"/>
              </svg>
              <span class="puzzle__hints-left"><?= $game['hints_left'] ?></span>
              Ζήτα hint <?php if (!$play['practice']): ?><span class="puzzle__hint-cost">· −<?= $nextHintCost ?></span><?php endif; ?>
            </button>
          <?php else: ?>
            <button class="puzzle__hint-btn" type="button" disabled>Τέλος τα hints</button>
          <?php endif; ?>
        </form>
        <!-- Το μήνυμα του ελέγχου (το γράφει το play.js). aria-live: το διαβάζουν και οι αναγνώστες οθόνης -->
        <p class="puzzle__feedback" aria-live="polite"></p>

        <?php if ($hintsOpen): ?>
          <!-- Τα hints που έχουν ανοίξει: όλα διπλωμένα, εκτός από το τελευταίο (open) -->
          <div class="hints" aria-live="polite">
            <?php for ($h = 0; $h < $hintsOpen; $h++): ?>
              <details class="hint-note" <?= $h === $hintsOpen - 1 ? 'open' : '' ?>>
                <summary class="hint-note__label">Hint <?= $h + 1 ?> από <?= $hintsMax ?></summary>
                <p class="hint-note__text"><?= e($current['hints'][$h]) ?></p>
              </details>
            <?php endfor; ?>
          </div>
        <?php endif; ?>
      </section>

      <?php else: ?>
        <!-- Όλοι οι γρίφοι λύθηκαν (το play.js το φέρνει χωρίς ανανέωση μετά τον τελευταίο) -->
        <section class="puzzle puzzle--solved paper paper--white play__done" aria-labelledby="done-title">
          <h2 class="puzzle__title" id="done-title">Βρήκες όλα τα στοιχεία!</h2>
          <!-- Χωρίς δικό του κουμπί: το «Κατηγόρησε ύποπτο» είναι κάτω από τους υπόπτους, εκεί που διαβάζει τις καταθέσεις -->
          <p>Οι καταθέσεις των υπόπτων άνοιξαν. Διάβασέ τες και σύγκρινέ τες με όσα αποκάλυψαν τα στοιχεία. Όταν είσαι σίγουρος, πάτα «Κατηγόρησε ύποπτο» κάτω από τους υπόπτους.</p>

          <!-- Η ιστορία της εισαγωγής, για να τη συγκρίνει με τις καταθέσεις (π.χ. ποιος λέει ότι ήταν κάπου
               που η ιστορία λέει ότι ήταν κλειστό). Διπλωμένη, ανοίγει με ένα πάτημα -->
          <details class="play__story">
            <summary>Ξαναδιάβασε την ιστορία</summary>
            <?php foreach ($case['story'] as $paragraph): ?>
              <p><?= e($paragraph) ?></p>
            <?php endforeach; ?>
          </details>
          <span class="stamp stamp--green stamp--double puzzle__stamp">Λύθηκε</span>
        </section>
      <?php endif; ?>
    </div>
  </section>
</div>
<script src="<?= url('frontend/js/play.js?v=' . filemtime(APP_ROOT . '/frontend/js/play.js')) ?>" defer></script>
<?php require APP_ROOT . '/backend/includes/footer.php'; ?>