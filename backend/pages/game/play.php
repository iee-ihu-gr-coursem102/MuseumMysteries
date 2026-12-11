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
require_once APP_ROOT . '/backend/includes/game.php';
// Τα 'play', 'wrong', 'result' (κατάσταση παιχνιδιού) έρχονται ακόμα από το demo,
// μέχρι να γίνουν τα επόμενα βήματα του #65 (game_attempts, απαντήσεις).
$case = require_case() + require APP_ROOT . '/backend/includes/demo-case.php';

// Από το session, αλλιώς από τη βάση (ΠΑ-05: γύρισε άλλη μέρα, με νέο session)
$attemptId = $_SESSION['attempts'][$case['id']]
    ?? (current_user() ? find_open_attempt($case['id'], (int) current_user()['id']) : null);

// Χωρίς ενεργή προσπάθεια (π.χ. άνοιξε το play.php κατευθείαν) → πίσω στον φάκελο
if ($attemptId !== null) {
    $_SESSION['attempts'][$case['id']] = $attemptId;
}

if ($attemptId === null) {
    redirect('backend/pages/game/intro.php?id=' . $case['id']);
}

// Παύση / Συνέχεια από το κουμπί ❚❚ (play.js), ή παύση όταν ο παίκτης φεύγει από τη σελίδα
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && (isset($_POST['pause']) || isset($_POST['resume']))) {
    isset($_POST['pause']) ? pause_attempt((int) $attemptId) : resume_attempt((int) $attemptId);

    if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch') {
        json_response(['seconds' => attempt_seconds((int) $attemptId)]);
    }
    redirect('backend/pages/catalog.php');
}

// Ο παίκτης είναι στη σελίδα: ο χρόνος τρέχει (αν ήταν σε παύση, συνεχίζει από εκεί)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') {
    resume_attempt((int) $attemptId);
}

// Η κατάσταση από τη βάση (αντί για το demo)
$case['play'] = load_play($case, (int) $attemptId);

// Τελείωσε ο χρόνος (ΠΑ-03) → η υπόθεση μένει ανεξιχνίαστη
if ($case['play']['seconds'] >= $case['play']['limit']) {
    fail_attempt((int) $attemptId, $case['play']['limit']);
    unset($_SESSION['attempts'][$case['id']]);          // η προσπάθεια έκλεισε
    redirect('backend/pages/game/unsolved.php?id=' . $case['id']);
}

// Λύθηκαν όλοι οι γρίφοι → ώρα για κατηγορία
if ($case['play']['current'] === null) {
    redirect('backend/pages/game/accuse.php?id=' . $case['id']);
}

// Ο παίκτης ζήτησε hint
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['hint'])) {
    use_hint((int) $attemptId, $case['evidence'][$case['play']['current']], $case['play']['hints_open']);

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
        $ok      = save_answer((int) $attemptId, $case['evidence'][$case['play']['current']], $given);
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

$current = $case['evidence'][$play['current']];
$hintsMax = count($current['hints']);
$hintsOpen = $play['hints_open'];

$nextHintCost = $current['hint_costs'][$hintsOpen] ?? 0;   // πόσο κοστίζει το επόμενο hint
$game = [
    'title'      => $case['title'],
    'found'      => count($play['solved']),   // πόσα στοιχεία λύθηκαν
    'total'      => count($case['evidence']),   // πόσα στοιχεία έχει η υπόθεση
    'hints_left' => $hintsMax - $hintsOpen,   // πόσα hints μένουν
    'hints_max'  => $hintsMax,
    'seconds'    => $play['seconds'],
    'points'     => $play['points'],
    'practice'   => $play['practice'],
    'limit'      => $play['limit'],
];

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
    <label class="chip" for="tab-puzzle">Γρίφος <?= $play['current'] + 1 ?></label>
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
                <!-- Η κατάθεση κρυμμένη, ανοίγει με ένα πάτημα (όπως τα hints) -->
                <details class="suspect-card__statement">
                  <summary>κατάθεση</summary>
                  <p><?= e($suspect['statement']) ?></p>
                </details>
              </div>
            </li>
          <?php endforeach; ?>
        </ul>

        <!-- Στην οθόνη κατηγορίας, με το id της υπόθεσης (όπως το κουμπί της intro.php) -->
        <a class="btn btn--primary play__accuse" href="<?= url('backend/pages/game/accuse.php?id=' . $case['id']) ?>">Κατηγόρησε ύποπτο →</a>
      </section>
    </div>

    <!-- Δεξιά στήλη: το ενεργό στοιχείο και ο γρίφος του -->
    <div class="play__active">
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
    </div>
  </section>
</div>
<!-- Παύση (ΠΑ-05): ο χρόνος σταματά. Έξοδος → κατάλογος· η υπόθεση συνεχίζεται από εκεί που έμεινε -->
<dialog class="modal paper paper--aged" id="pause-modal" aria-labelledby="pause-title">
  <h2 id="pause-title">Παύση</h2>
  <p>Ο χρόνος σταμάτησε. Η υπόθεση σε περιμένει: μπορείς να συνεχίσεις τώρα ή αργότερα από τον κατάλογο.</p>
  <form method="dialog" class="modal__actions">
    <button class="btn btn--secondary" value="exit">Έξοδος</button>
    <button class="btn btn--primary" value="continue" autofocus>Συνέχεια</button>
  </form>
</dialog>
<script src="<?= url('frontend/js/play.js?v=' . filemtime(APP_ROOT . '/frontend/js/play.js')) ?>" defer></script>
<?php require APP_ROOT . '/backend/includes/footer.php'; ?>