<?php
/**
 * Οθόνη παιχνιδιού:
 * - Κανονική υπόθεση (mockup 09): πίνακας φελλού, στοιχεία, γρίφοι, ύποπτοι.
 * - Escape Room (mockup 16): αίθουσα αρχείου, εκθέματα, βιτρίνα/γρίφος, πόρτα εξόδου & λουκέτα.
 */
require_once __DIR__ . '/../../includes/bootstrap.php';
require_once APP_ROOT . '/backend/includes/game.php';
$case = require_case() + require APP_ROOT . '/backend/includes/demo-case.php';

$attemptId = enter_game($case);
$allSolved = $case['play']['current'] === null;

if ($allSolved && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    redirect('backend/pages/game/play.php?id=' . $case['id']);
}

// Escape room: άνοιξαν όλα τα λουκέτα → απέδρασε
if ($allSolved && $case['escape']) {
    $seconds = attempt_seconds($attemptId);
    finish_attempt($attemptId, $case['play']['practice'] ? 0 : final_score($case, $seconds), $seconds);
    unset($_SESSION['attempts'][$case['id']]);
    $_SESSION['last_attempt'][$case['id']] = $attemptId;
    redirect('backend/pages/game/escaped.php?id=' . $case['id']);
}

// Ο παίκτης ζήτησε hint
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['hint'])) {
    use_hint($attemptId, $case['evidence'][$case['play']['current']], $case['play']['hints_open']);

    if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch') {
        json_response(['ok' => true]);
    }
    redirect('backend/pages/game/play.php?id=' . $case['id']);
}

// Escape room: μετά από 3 λάθος κωδικούς στο ίδιο λουκέτο, μπλοκάρει για 30'' (όχι άπειρες δοκιμές)
const ESCAPE_TRIES = 3;
const ESCAPE_WAIT  = 30;
const ESCAPE_BREAK = 6;     // 6 λάθη στο ίδιο λουκέτο (2 γύροι): το λουκέτο σπάει, το δωμάτιο μένει κλειδωμένο
$lockKey   = $allSolved ? null : $attemptId . ':' . $case['play']['current'];
$waitUntil = $lockKey ? ($_SESSION['escape_wait'][$lockKey] ?? 0) : 0;
$waitLeft  = $case['escape'] ? max(0, $waitUntil - time()) : 0;

// Ο παίκτης έστειλε απάντηση
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && !isset($_POST['hint'])) {
    $given = trim((string) ($_POST['answer'] ?? ''));
    $wait  = 0;

    if ($waitLeft > 0) {
        $ok      = false;
        $wait    = $waitLeft;
        $message = 'Το λουκέτο μπλόκαρε. Περίμενε ' . $waitLeft . "'' πριν ξαναδοκιμάσεις.";
    } elseif ($given === '') {
        $ok      = false;
        $message = 'Γράψε πρώτα μια απάντηση.';
    } else {
        $ok = save_answer($attemptId, $case['evidence'][$case['play']['current']], $given);
        if ($case['escape']) {
            $message = 'ΑΝΟΙΞΕ! Το λουκέτο ξεκλείδωσε.';
            if (!$ok) {
                $wrong = ($_SESSION['escape_wrong'][$lockKey] ?? 0) + 1;      // όλα τα λάθη σε αυτό το λουκέτο
                $_SESSION['escape_wrong'][$lockKey] = $wrong;
                $tries = ($_SESSION['escape_tries'][$lockKey] ?? 0) + 1;
                if ($wrong >= ESCAPE_BREAK) {
                    // Το λουκέτο έσπασε: η προσπάθεια λήγει ως αποτυχία (οθόνη «Έμεινες κλειδωμένος»)
                    fail_attempt($attemptId, attempt_seconds($attemptId));
                    unset($_SESSION['attempts'][$case['id']]);
                    $_SESSION['last_attempt'][$case['id']]  = $attemptId;
                    $_SESSION['escape_broken'][$case['id']] = true;
                    $target = 'backend/pages/game/unsolved.php?id=' . $case['id'];
                    if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch') {
                        json_response(['ok' => false, 'message' => 'Πάρα πολλά λάθη: το λουκέτο έσπασε!', 'redirect' => url($target)]);
                    }
                    redirect($target);
                }
                if ($tries >= ESCAPE_TRIES) {
                    $tries = 0;
                    $wait  = ESCAPE_WAIT;
                    $_SESSION['escape_wait'][$lockKey] = time() + ESCAPE_WAIT;
                    $message = ESCAPE_TRIES . " λάθος κωδικοί: το λουκέτο μπλόκαρε για " . ESCAPE_WAIT . "''. "
                             . 'Άλλα ' . (ESCAPE_BREAK - $wrong) . ' λάθη και σπάει. Ζήτα ένα hint;';
                } else {
                    $left    = ESCAPE_TRIES - $tries;
                    $message = 'Λάθος κωδικός. ' . ($left === 1 ? 'Μία προσπάθεια ακόμα' : "$left προσπάθειες ακόμα")
                             . ($wrong > ESCAPE_TRIES ? ' πριν σπάσει το λουκέτο.' : ' πριν μπλοκάρει.');
                }
                $_SESSION['escape_tries'][$lockKey] = $tries;
            }
        } else {
            $message = $ok ? 'ΛΥΘΗΚΕ! Το στοιχείο μπήκε στον φάκελο.' : 'Λάθος απάντηση. Δοκίμασε ξανά ή ζήτα ένα hint.';
        }
    }

    if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch') {
        json_response(['ok' => $ok, 'message' => $message, 'wait' => $wait]);
    }

    flash($ok ? 'success' : 'error', $message);
    redirect('backend/pages/game/play.php?id=' . $case['id']);
}

$play = $case['play'];

$current      = $allSolved ? null : $case['evidence'][$play['current']];
$hintsMax     = $current ? count($current['hints']) : 0;
$hintsOpen    = $play['hints_open'];
$nextHintCost = $current['hint_costs'][$hintsOpen] ?? 0;
$game         = game_bar($case);

$pageTitle = $case['title'];
$layout    = 'game';
require APP_ROOT . '/backend/includes/header.php';
?>

<?php if ($case['escape']): ?>
  <link rel="stylesheet" href="<?= url('frontend/css/screens/escape.css?v=' . filemtime(APP_ROOT . '/frontend/css/screens/escape.css')) ?>">

  <!-- ==================== ESCAPE ROOM (Mockup 16) ==================== -->
  <div class="play escape-room" aria-label="Αίθουσα Escape Room">
    <div class="escape-room__wall">
      <!-- Αριστερή / Κεντρική περιοχή τοίχου: Ρολόι, γρίφος & εκθέματα -->
      <div class="escape-room__gallery">
        <?php if (!empty($case['story'])): ?>
          <!-- Η ιστορία: ανοίγει το #escape-story (play.js, γιατί ο πίνακας ανανεώνεται χωρίς reload) -->
          <button class="escape-note-btn" type="button" aria-haspopup="dialog">
            <span aria-hidden="true">✉</span> Το σημείωμα
          </button>
        <?php endif; ?>
        <div class="escape-clock" aria-hidden="true">
          <div class="escape-clock__face">
            <span class="escape-clock__hand escape-clock__hand--hour"></span>
            <span class="escape-clock__hand escape-clock__hand--minute"></span>
            <span class="escape-clock__center"></span>
          </div>
        </div>

        <?php if (!$allSolved): ?>
          <details class="escape-clue-pill" open>
            <summary>
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
              </svg>
              Κλικ για γρίφο — Λουκέτο <?= $play['current'] + 1 ?>
            </summary>
            <div class="escape-clue-pill__body paper paper--white">
              <p class="escape-clue-pill__question"><?= e($current['puzzle']) ?></p>
              <?php if (!empty($current['clue'])): ?>
                <p class="escape-clue-pill__sub"><?= padlock() ?> <?= e($current['clue']) ?></p>
              <?php endif; ?>
            </div>
          </details>
        <?php endif; ?>

        <!-- Κάδρα Εκθεμάτων στον τοίχο -->
        <ul class="escape-frames">
          <?php foreach ($case['evidence'] as $i => $evidence): ?>
            <?php
              $isSolved  = in_array($i, $play['solved'], true);
              $isCurrent = ($i === $play['current']);
            ?>
            <li class="escape-frame <?= $isSolved ? 'escape-frame--solved' : ($isCurrent ? 'escape-frame--active' : 'escape-frame--locked') ?>"
                <?= $isCurrent ? 'aria-current="true"' : '' ?>>
              <figure class="object-frame escape-frame__outer">
                <div class="escape-frame__mat">
                  <?php if ($isSolved || $isCurrent): ?>
                    <img src="<?= url($evidence['image']) ?>" alt="<?= e($evidence['object']) ?>">
                    <!-- Μεγέθυνση μέσα στην εφαρμογή (#zoom-modal), με τον σύνδεσμο της Europeana εκεί -->
                    <button class="play__zoom escape-frame__zoom" type="button" data-zoom
                            data-src="<?= e(url($evidence['image'])) ?>" data-title="<?= e($evidence['object']) ?>"
                            data-href="<?= e((string) ($evidence['europeana'] ?? '')) ?>">μεγέθυνση</button>
                  <?php else: ?>
                    <img src="<?= url($evidence['image']) ?>" alt="Κλειδωμένο έκθεμα">
                    <div class="escape-frame__lock-overlay"><?= padlock() ?></div>
                  <?php endif; ?>

                  <?php if ($isSolved): ?>
                    <span class="stamp stamp--green stamp--double escape-frame__stamp">ΛΥΘΗΚΕ</span>
                  <?php endif; ?>
                </div>
              </figure>
              <span class="escape-frame__plaque">
                <?= ($isSolved || $isCurrent) ? e($evidence['title']) : 'Έκθεμα ' . ($i + 1) ?>
              </span>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>

      <!-- Δεξιά περιοχή τοίχου: Η Πόρτα του Αρχείου με τα Λουκέτα -->
      <div class="escape-door-zone">
        <div class="escape-door">
          <div class="escape-door__panel escape-door__panel--top">
            <span class="escape-door__sign">ΕΞΟΔΟΣ</span>
          </div>

          <div class="escape-door__panel escape-door__panel--bottom">
            <ul class="escape-door__locks" aria-label="Κατάσταση λουκέτων">
              <?php foreach ($case['evidence'] as $i => $ev): ?>
                <?php
                  $unlocked = in_array($i, $play['solved'], true);
                  $active   = ($i === $play['current']);
                ?>
                <li class="door-lock <?= $unlocked ? 'door-lock--open' : ($active ? 'door-lock--active' : '') ?>">
                  <span class="door-lock__shackle"></span>
                  <span class="door-lock__body">
                    <span class="door-lock__keyhole"></span>
                    <span class="door-lock__num"><?= $i + 1 ?></span>
                  </span>
                </li>
              <?php endforeach; ?>
            </ul>
            <span class="escape-door__knob" aria-hidden="true"></span>
          </div>
        </div>
      </div>

      <!-- Πάνελ Πληκτρολογίου / Εισαγωγής Κωδικού (Κρατάει τις κλάσεις του play.js) -->
      <!-- .puzzle: εδώ το play.js βρίσκει το μήνυμα, το «κούνημα» και τη σφραγίδα -->
      <aside class="escape-keypad puzzle" aria-labelledby="puzzle-title">
        <?php if (!$allSolved): ?>
          <h2 class="escape-keypad__title" id="puzzle-title">Λουκέτο <?= $play['current'] + 1 ?></h2>

          <form class="puzzle__form escape-keypad__form" method="post">
            <div class="field puzzle__field">
              <label class="visually-hidden" for="answer">Κωδικός λουκέτου</label>
              <div class="puzzle__answer escape-keypad__input-row">
                <?php $cellCount = max(4, mb_strlen($current['answer'])); ?>
                <!-- Πάντα 4 κελιά (όχι όσα ο κωδικός, για να μη μαρτυρά το μήκος). Το play.js στέλνει το κρυφό #answer -->
                <div class="code-cells">
                  <?php for ($k = 0; $k < $cellCount; $k++): ?>
                    <!-- inputmode="none": στο κινητό δεν ανοίγει το πληκτρολόγιο του τηλεφώνου, γράφεις με τα πλήκτρα από κάτω (στον υπολογιστή γράφεις κανονικά) -->
                    <input class="code-cell" maxlength="1" autocomplete="off" inputmode="none"
                          aria-label="Χαρακτήρας <?= $k + 1 ?>" <?= $k === 0 ? 'autofocus' : '' ?>>
                  <?php endfor; ?>
                </div>
                <input type="hidden" id="answer" name="answer">
              </div>
            </div>

            <!-- Πληκτρολόγιο: γράφει στο επόμενο άδειο κελί (play.js) -->
            <div class="escape-numpad" role="group" aria-label="Αριθμητικό πληκτρολόγιο">
              <?php for ($d = 1; $d <= 9; $d++): ?>
                <button type="button" class="escape-numpad__key" data-digit="<?= $d ?>"><?= $d ?></button>
              <?php endfor; ?>
              <button type="button" class="escape-numpad__key escape-numpad__key--fn" data-action="clear">C</button>
              <button type="button" class="escape-numpad__key" data-digit="0">0</button>
              <button type="button" class="escape-numpad__key escape-numpad__key--fn" data-action="back">⌫</button>
            </div>

            <button class="btn btn--primary escape-keypad__submit" type="submit" <?= $waitLeft ? 'data-wait="' . $waitLeft . '"' : '' ?>>Ξεκλείδωσε</button>

            <!-- Το κουμπί hint παραμένει ΜΕΣΑ στη .puzzle__form με name="hint" για το play.js -->
            <div class="escape-keypad__tools">
              <?php if ($game['hints_left']): ?>
                <button class="puzzle__hint-btn escape-tool-btn" type="submit" name="hint" value="1">
                  Θέλω hint (<?= $game['hints_left'] ?>)
                  <?php if (!$play['practice']): ?>
                    <span class="puzzle__hint-cost">· −<?= $nextHintCost ?></span>
                  <?php endif; ?>
                </button>
              <?php else: ?>
                <button class="puzzle__hint-btn escape-tool-btn" type="button" disabled>Τέλος τα hints</button>
              <?php endif; ?>
              <!-- Σημειωματάριο (ΠΑ-21, mockup 16): για τα ψηφία που βρίσκεις στα εκθέματα -->
              <button class="puzzle__hint-btn escape-tool-btn" type="button" data-notebook>Σημειωματάριο</button>
            </div>
          </form>

          <p class="puzzle__feedback escape-keypad__feedback" aria-live="polite"></p>

          <!-- Τα hints που άνοιξαν: εδώ, στο πάνελ, για να μη χρειάζεται κύλιση -->
          <?php if ($hintsOpen): ?>
            <div class="hints escape-keypad__hints" aria-live="polite">
              <?php for ($h = 0; $h < $hintsOpen; $h++): ?>
                <details class="hint-note" <?= $h === $hintsOpen - 1 ? 'open' : '' ?>>
                  <summary class="hint-note__label">Hint <?= $h + 1 ?> από <?= $hintsMax ?></summary>
                  <p class="hint-note__text"><?= e($current['hints'][$h]) ?></p>
                </details>
              <?php endfor; ?>
            </div>
          <?php endif; ?>
        <?php endif; ?>
      </aside>
    </div>

  </div>

  <!-- Η ιστορία: σημείωμα που ανοίγει σε παράθυρο. Έξω από το .play, για να μη χάνεται στο refreshBoard -->
  <?php if (!empty($case['story'])): ?>
    <dialog class="modal paper paper--aged escape-story" id="escape-story" aria-labelledby="escape-story-title">
      <h2 id="escape-story-title">Το σημείωμα που βρήκες</h2>
      <?php foreach ($case['story'] as $p): ?>
        <p><?= e($p) ?></p>
      <?php endforeach; ?>
      <form class="modal__actions" method="dialog">
        <button class="btn btn--primary" type="submit">Πίσω στο δωμάτιο</button>
      </form>
    </dialog>
  <?php endif; ?>


<?php else: ?>
  <!-- ==================== ΚΑΝΟΝΙΚΗ ΥΠΟΘΕΣΗ (Mockup 09) ==================== -->
  <div class="play">
    <input class="play__tab-input visually-hidden" type="radio" name="play-tab" id="tab-puzzle" checked>
    <input class="play__tab-input visually-hidden" type="radio" name="play-tab" id="tab-evidence">
    <input class="play__tab-input visually-hidden" type="radio" name="play-tab" id="tab-suspects">

    <nav class="play__tabs" aria-label="Ενότητες παιχνιδιού">
      <label class="chip" for="tab-puzzle"><?= $allSolved ? 'Τέλος' : 'Γρίφος ' . ($play['current'] + 1) ?></label>
      <label class="chip" for="tab-evidence">Στοιχεία <span><?= $game['found'] ?>/<?= $game['total'] ?></span></label>
      <label class="chip" for="tab-suspects">Ύποπτοι <span><?= count($case['suspects']) ?></span></label>
    </nav>

    <section class="play__board corkboard" aria-label="Η υπόθεση">
      <div class="play__evidence">
        <h2 class="play__heading">Στοιχεία υπόθεσης</h2>
        <ul class="evidence-grid">
          <?php foreach ($case['evidence'] as $i => $evidence): ?>
            <li>
              <?php if (in_array($i, $play['solved'], true)): ?>
                <figure class="paper paper--white polaroid evidence--solved">
                  <span class="pin pin--gold"></span>
                  <div class="polaroid__photo">
                    <img src="<?= url($evidence['image']) ?>" alt="<?= e($evidence['object']) ?>">
                    <span class="stamp stamp--green stamp--double evidence__stamp">Λύθηκε</span>
                  </div>
                  <figcaption><?= e($evidence['title']) ?></figcaption>
                </figure>

              <?php elseif ($i === $play['current']): ?>
                <figure class="paper paper--white polaroid evidence--active" aria-current="true">
                  <span class="pin"></span>
                  <img src="<?= url($evidence['image']) ?>" alt="<?= e($evidence['object']) ?>">
                  <figcaption><?= e($evidence['title']) ?></figcaption>
                </figure>

              <?php else: ?>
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

        <section class="play__suspects" aria-labelledby="suspects-title">
          <h2 class="play__heading" id="suspects-title">Ύποπτοι</h2>
          <ul class="suspect-cards">
            <?php foreach ($case['suspects'] as $suspect): ?>
              <li class="suspect-card paper paper--kraft">
                <img class="suspect-card__photo" src="<?= url('frontend/img/suspects/' . $suspect['portrait'] . '.svg') ?>" alt="">
                <div>
                  <p class="suspect-card__name"><?= e($suspect['name']) ?></p>
                  <p class="suspect-card__role"><?= e($suspect['role']) ?></p>
                  <?php if ($allSolved): ?>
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

          <!-- Σημειωματάριο (ΠΑ-21, mockup 09) δίπλα στην κατηγορία -->
          <div class="play__actions">
            <button class="btn btn--secondary play__notebook" type="button" data-notebook>Σημειωματάριο</button>
            <?php if ($allSolved): ?>
              <a class="btn btn--primary play__accuse" href="<?= url('backend/pages/game/accuse.php?id=' . $case['id']) ?>">Κατηγόρησε ύποπτο →</a>
            <?php else: ?>
              <button class="btn btn--primary play__accuse" type="button" disabled>Κατηγόρησε ύποπτο →</button>
            <?php endif; ?>
          </div>
          <?php if (!$allSolved): ?>
            <p class="play__accuse-note">Λύσε πρώτα όλους τους γρίφους.</p>
          <?php endif; ?>
        </section>
      </div>

      <div class="play__active">
        <?php if (!$allSolved): ?>
          <figure class="paper paper--white polaroid play__photo">
            <?= paperclip() ?>
            <img src="<?= url($current['image']) ?>" alt="<?= e($current['object']) ?>">
            <button class="play__zoom" type="button" data-zoom
                    data-src="<?= e(url($current['image'])) ?>" data-title="<?= e($current['object']) ?>"
                    data-href="<?= e((string) ($current['europeana'] ?? '')) ?>">μεγέθυνση</button>
            <figcaption><?= e($current['object']) ?></figcaption>
          </figure>

          <section class="puzzle paper paper--white" aria-labelledby="puzzle-title">
            <h2 class="puzzle__title" id="puzzle-title">Γρίφος <?= $play['current'] + 1 ?></h2>
            <p class="puzzle__question"><?= e($current['puzzle']) ?></p>

            <form class="puzzle__form" method="post">
              <div class="field puzzle__field">
                <label class="visually-hidden" for="answer">Η απάντησή σου</label>
                <div class="puzzle__answer">
                  <input class="input" id="answer" name="answer" placeholder="Η απάντησή σου…" autocomplete="off">
                  <button class="btn btn--primary">Έλεγχος</button>
                </div>
              </div>

              <?php if ($game['hints_left']): ?>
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

            <p class="puzzle__feedback" aria-live="polite"></p>

            <?php if ($hintsOpen): ?>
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
          <section class="puzzle puzzle--solved paper paper--white play__done" aria-labelledby="done-title">
            <h2 class="puzzle__title" id="done-title">Βρήκες όλα τα στοιχεία!</h2>
            <p>Οι καταθέσεις των υπόπτων άνοιξαν. Διάβασέ τες και σύγκρινέ τες με όσα αποκάλυψαν τα στοιχεία. Όταν είσαι σίγουρος, πάτα «Κατηγόρησε ύποπτο» κάτω από τους υπόπτους.</p>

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
<?php endif; ?>

<!-- Μεγέθυνση εκθέματος (φόνος και escape room): η εικόνα μεγάλη, με τίτλο και σύνδεσμο στην Europeana (play.js) -->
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

<script src="<?= url('frontend/js/play.js?v=' . filemtime(APP_ROOT . '/frontend/js/play.js')) ?>" defer></script>
<?php require APP_ROOT . '/backend/includes/notebook.php'; /* ΠΑ-21: έξω από το .play, για να μη χάνεται στο refreshBoard */ ?>
<?php require APP_ROOT . '/backend/includes/footer.php'; ?>