<?php
/**
 * Τέλος escape room (mockup 17), σε δύο εκδοχές με το ίδιο σκηνικό:
 * - «Απέδρασες!»: άνοιξαν όλα τα λουκέτα (προσπάθεια completed). Ανοιχτή πόρτα, φως, ο θησαυρός.
 * - «Έμεινες κλειδωμένος»: τελείωσε ο χρόνος (failed). Κλειστή, σκοτεινή πόρτα, μόνο όσα λουκέτα άνοιξαν πεσμένα κάτω.
 *   Τη φορτώνει το unsolved.php όταν η υπόθεση είναι escape room.
 * Τα αποτελέσματα: game.php (require_result / load_result, #67, #115).
 */
require_once __DIR__ . '/../../includes/bootstrap.php';
require_once APP_ROOT . '/backend/includes/game.php';

$case = require_case();
if (!$case['escape']) {
    redirect('backend/pages/game/solved.php?id=' . $case['id']);   // ο φόνος έχει το δικό του πρωτοσέλιδο
}

// Από το unsolved.php (τέλος χρόνου) ή κατευθείαν (απέδρασε)
$locked = basename($_SERVER['SCRIPT_NAME']) === 'unsolved.php';
$result = require_result($case, $locked ? 'failed' : 'completed');
$broken = $locked && !empty($_SESSION['escape_broken'][$case['id']]);   // έσπασε λουκέτο (όχι τέλος χρόνου)
unset($_SESSION['escape_broken'][$case['id']]);

$total      = count($case['evidence']);
$maxSeconds = $case['duration'] * 60;
$formatTime = fn(int $seconds): string => sprintf('%02d:%02d', intdiv($seconds, 60), $seconds % 60);

// Ο «θησαυρός» πίσω από την πόρτα: το τελευταίο έκθεμα
$treasure = $case['evidence'][$total - 1];

$pageTitle = ($locked ? 'Κλειδωμένοι · ' : 'Απέδρασες · ') . $case['title'];
require APP_ROOT . '/backend/includes/header.php';
?>
<link rel="stylesheet" href="<?= url('frontend/css/screens/escape.css?v=' . filemtime(APP_ROOT . '/frontend/css/screens/escape.css')) ?>">

<div class="escaped-room<?= $locked ? ' escaped-room--locked' : '' ?>" aria-labelledby="escaped-title">
  <div class="escaped-room__wall">

    <!-- Αριστερή κάρτα: τα αποτελέσματα -->
    <section class="escaped-card escaped-card--stats">
      <h1 class="escaped-card__headline" id="escaped-title"><?= $locked ? 'ΕΜΕΙΝΕΣ ΚΛΕΙΔΩΜΕΝΟΣ' : 'ΑΠΕΔΡΑΣΕΣ!' ?></h1>

      <div class="escaped-stat">
        <span class="escaped-stat__label">Χρόνος</span>
        <p class="escaped-stat__value">
          <strong><?= $formatTime($result['seconds']) ?></strong>
          <span class="escaped-stat__sub"><?= $broken ? 'έσπασε ένα λουκέτο' : ($locked ? 'τελείωσε ο χρόνος' : 'από ' . $formatTime($maxSeconds)) ?></span>
        </p>
      </div>

      <?php if ($locked): ?>
        <div class="escaped-stat">
          <span class="escaped-stat__label">Λουκέτα</span>
          <p class="escaped-stat__value">
            <strong><?= $result['solved'] ?>/<?= $total ?></strong>
            <span class="escaped-stat__sub">άνοιξαν · <?= $result['hints'] ?> <?= $result['hints'] === 1 ? 'hint' : 'hints' ?></span>
          </p>
        </div>
        <p class="escaped-card__rank">Η πόρτα του αρχείου έμεινε κλειστή. Οι κωδικοί που έλειπαν σε περιμένουν στη λύση.</p>
        <a class="btn btn--primary escaped-card__cta" href="<?= url('backend/pages/game/learned.php?id=' . $case['id'] . '#solution') ?>">Δες τους κωδικούς →</a>
        <?php if ($result['session']): ?>
          <!-- #96: σε συνεδρία ο παίκτης παίζει μία φορά -->
          <a class="btn btn--secondary escaped-card__cta" href="<?= url('backend/pages/session-ranking.php') ?>">Κατάταξη συνεδρίας</a>
        <?php else: ?>
          <a class="btn btn--secondary escaped-card__cta" href="<?= url('backend/pages/game/intro.php?id=' . $case['id']) ?>">Ξαναπροσπάθησε</a>
        <?php endif; ?>
      <?php else: ?>
        <div class="escaped-stat">
          <span class="escaped-stat__label">Πόντοι</span>
          <p class="escaped-stat__value escaped-stat__value--points">
            <strong><?= $result['practice'] ? e($result['practice_label']) : '+' . $result['points'] ?></strong>
            <span class="escaped-stat__sub">
              <?= $result['hints'] ?> <?= $result['hints'] === 1 ? 'hint' : 'hints' ?> · <?= $result['mistakes'] ?> <?= $result['mistakes'] === 1 ? 'λάθος' : 'λάθη' ?>
            </span>
          </p>
        </div>
        <p class="escaped-card__rank">
          Θέση: <strong><?= $result['rank'] !== null ? $result['rank'] . 'η' : '—' ?></strong>
          <?php if ($result['rank'] !== null): ?>από <?= $result['players'] ?><?php endif; ?>
        </p>
        <a class="btn btn--primary escaped-card__cta" href="<?= url('backend/pages/game/learned.php?id=' . $case['id']) ?>">Τι έμαθες →</a>
        <a class="btn btn--ghost escaped-card__cta escaped-card__cta--ghost" href="<?= url($result['session'] ? 'backend/pages/session-ranking.php' : 'backend/pages/leaderboard.php?id=' . $case['id']) ?>"><?= $result['session'] ? 'Κατάταξη συνεδρίας' : 'Leaderboard' ?></a>
        <?php if (!$result['session']): ?>
          <!-- ΠΑ-18: ξανά από την αρχή -->
          <a class="btn btn--ghost escaped-card__cta escaped-card__cta--ghost" href="<?= url('backend/pages/game/intro.php?id=' . $case['id']) ?>">Ξαναπαίξε</a>
        <?php endif; ?>
      <?php endif; ?>
    </section>

    <!-- Κέντρο: η πόρτα. Ανοιχτή με φως και τον θησαυρό · ή κλειστή, σκοτεινή, με λουκέτο -->
    <div class="escaped-portal" aria-label="<?= $locked ? 'Η κλειστή πόρτα του αρχείου' : 'Ο θησαυρός του αρχείου' ?>">
      <div class="escaped-portal__light">
        <div class="escaped-treasure">
          <span class="escaped-treasure__label"><?= $locked ? 'Πίσω από την πόρτα…' : 'Ο θησαυρός του αρχείου' ?></span>
          <figure class="object-frame escaped-treasure__frame">
            <div class="escaped-treasure__mat">
              <img src="<?= url($treasure['image']) ?>" alt="<?= $locked ? '' : e($treasure['object']) ?>">
              <?php if (!$locked && !empty($treasure['europeana'])): ?>
                <a class="escaped-treasure__credit" href="<?= e($treasure['europeana']) ?>" target="_blank" rel="noopener">αντικείμενο Europeana ↗</a>
              <?php endif; ?>
            </div>
          </figure>
          <div class="escaped-treasure__pedestal" aria-hidden="true"></div>
        </div>
      </div>

      <?php
        // Η ίδια πόρτα με την οθόνη του παιχνιδιού: κλειστή (έμεινε κλειδωμένος) ή, στην απόδραση,
        // κλειστή στην αρχή και ανοίγει (animation) αφήνοντας να φανεί το φως
        $openLocks = $locked ? $result['solved'] : $total;
      ?>
      <!-- Η πόρτα σε 3D: μπροστινή όψη (ΕΞΟΔΟΣ, κλειστά λουκέτα) και πίσω όψη (φύλλο).
           Στην απόδραση γυρίζει ομαλά στους μεντεσέδες προς τα έξω· στο «κλειδωμένος» μένει κλειστή -->
      <div class="escaped-door3d<?= $locked ? '' : ' escaped-door3d--swing' ?>" aria-hidden="true">
        <div class="escape-door escaped-door3d__front">
          <div class="escape-door__panel escape-door__panel--top">
            <span class="escape-door__sign">ΕΞΟΔΟΣ</span>
          </div>
          <div class="escape-door__panel escape-door__panel--bottom">
            <ul class="escape-door__locks">
              <?php for ($i = $openLocks; $i < $total; $i++): ?>   <!-- όσα άνοιξαν είναι ήδη στο πάτωμα -->
                <li class="door-lock">
                  <span class="door-lock__shackle"></span>
                  <span class="door-lock__body">
                    <span class="door-lock__keyhole"></span>
                    <span class="door-lock__num"><?= $i + 1 ?></span>
                  </span>
                </li>
              <?php endfor; ?>
            </ul>
            <span class="escape-door__knob"></span>
          </div>
        </div>
        <div class="escaped-door3d__back">
          <div class="escaped-portal__leaf-panel"></div>
          <div class="escaped-portal__leaf-panel"></div>
        </div>
      </div>
    </div>

    <!-- Δεξιά κάρτα: πώς σου φάνηκε (η αξιολόγηση θα αποθηκεύεται με το #89) -->
    <aside class="escaped-card escaped-card--board" aria-labelledby="rating-title">
      <?php if (!$locked && ($leaders = load_scenario_leaders($case['id'], 3))): ?>
        <h2 class="escaped-board__title">Κορυφαίοι δραπέτες</h2>
        <ol class="escaped-leaders">
          <?php foreach ($leaders as $leader): ?>
            <li>
              <span class="escaped-leaders__name"><?= e($leader['name']) ?></span>
              <span class="escaped-leaders__score"><?= (int) $leader['score'] ?> · <?= sprintf('%02d:%02d', intdiv($leader['seconds'], 60), $leader['seconds'] % 60) ?></span>
            </li>
          <?php endforeach; ?>
        </ol>
      <?php endif; ?>
      <h2 class="escaped-board__title" id="rating-title"><?= $locked ? 'Την επόμενη φορά' : 'Πώς σου φάνηκε;' ?></h2>
      <?php if ($locked): ?>
        <p class="escaped-rating__label">Ζήτα hint όταν κολλάς: κοστίζει λίγους πόντους, αλλά κερδίζει χρόνο.</p>
      <?php endif; ?>
      <div class="escaped-rating">
        <p class="escaped-rating__label">Βαθμολόγησε το δωμάτιο</p>
        <div class="escaped-stars" role="radiogroup" aria-label="Βαθμολογία δωματίου">
          <?php for ($s = 1; $s <= 5; $s++): ?>
            <button type="button" class="escaped-star" data-star="<?= $s ?>" aria-label="<?= $s ?> αστέρια">★</button>
          <?php endfor; ?>
        </div>
      </div>
    </aside>
  </div>

  <!-- Δάπεδο: τα λουκέτα που άνοιξαν, πεσμένα κάτω (όλα, αν απέδρασε) -->
  <div class="escaped-room__floor" aria-hidden="true">
    <div class="escaped-light-beam">
      <?php for ($i = 0; $i < ($locked ? $result['solved'] : $total); $i++): ?>
        <span class="dropped-lock dropped-lock--<?= ($i % 3) + 1 ?>">
          <span class="dropped-lock__shackle"></span>
          <span class="dropped-lock__body"></span>
        </span>
      <?php endfor; ?>
    </div>
  </div>
</div>

<script>
  // Τα αστέρια ανάβουν ως εκεί που πάτησες (η αποθήκευση: #89)
  document.querySelectorAll('.escaped-star').forEach((btn, idx, all) => {
    btn.addEventListener('click', () => {
      all.forEach((b, i) => b.classList.toggle('is-active', i <= idx));
    });
  });
</script>
<?php require APP_ROOT . '/backend/includes/footer.php'; ?>
