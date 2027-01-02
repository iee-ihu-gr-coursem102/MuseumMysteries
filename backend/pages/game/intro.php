<?php
/**
 * Εισαγωγή υπόθεσης (mockup 08): ο μεγάλος φάκελος πριν ξεκινήσει το παιχνίδι.
 * Issue #68 · ΠΑ-06 · styleguide ενότητα 17
 */
require_once __DIR__ . '/../../includes/bootstrap.php';
require_once APP_ROOT . '/backend/includes/game.php';
$case = require_case();

// Υπάρχει ανοιχτή προσπάθεια; Τότε το κουμπί γράφει «Συνέχισε» (ΠΑ-05)
$openAttempt = current_user() ? find_open_attempt($case['id'], (int) current_user()['id']) : null;
// ΠΑ-18 (#102): την έχει ξαναπαίξει; Τότε «Ξαναπαίξε» και η καλύτερη προσπάθειά του
$history = current_user() ? case_history($case['id'], (int) current_user()['id']) : ['played' => 0, 'best' => null];

// Δυσκολία: από αριθμό (1–3) σε λέξη
$difficultyLabels = [1 => 'Εύκολη', 2 => 'Μέτρια', 3 => 'Δύσκολη'];

// Χρόνος σε λεπτά:δευτερόλεπτα, για τους κορυφαίους 
$formatTime = fn(int $seconds): string => sprintf('%02d:%02d', intdiv($seconds, 60), $seconds % 60);

$pageTitle = $case['title'];                  // ο τίτλος της υπόθεσης
$activeNav = 'catalog';          // η εισαγωγή ανοίγει από τον κατάλογο
require APP_ROOT . '/backend/includes/header.php';
?>
<section class="case-file paper paper--kraft folder folder--labeled" aria-labelledby="case-title">
  <!-- Ο αριθμός πάντα με 3 ψηφία: 1 → #001 (sprintf, όπως ο χρόνος) -->
  <p class="folder__tab">Φάκελος υπόθεσης <?= sprintf('#%03d', $case['id']) ?></p>

  <a class="case-file__close" href="<?= url('backend/pages/catalog.php') ?>" aria-label="Κλείσιμο φακέλου">✕</a>

  <!-- Στήλη 1: φωτογραφία + βασικά στοιχεία -->
  <div class="case-file__col">
    <figure class="case-file__photo polaroid paper paper--white paper--tilt-left" style="width: auto;">
      <img src="<?= url($case['cover']) ?>" alt="">
      <figcaption><?= e($case['place']) ?>, <?= e($case['era']) ?></figcaption>
    </figure>

    <dl class="case-facts paper paper--white">
      <div>
        <dt>Δυσκολία</dt>
        <dd>
          <span class="case-card__difficulty">
            <?php for ($i = 1; $i <= 3; $i++): ?>
              <!-- αχνός (--off) όταν ο φακός είναι πάνω από τη δυσκολία της υπόθεσης -->
              <svg class="case-card__lens<?= $i > $case['difficulty'] ? ' case-card__lens--off' : '' ?>" aria-hidden="true"
                   width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
                <circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>
              </svg>
            <?php endfor; ?>
            <?= e($difficultyLabels[$case['difficulty']]) ?>
          </span>
        </dd>
      </div>
      <div><dt>Διάρκεια</dt><dd><?= (int) $case['duration'] ?> λεπτά</dd></div>
      <div><dt>Εποχή</dt><dd><?= e($case['era']) ?></dd></div>
      <div><dt>Ηλικίες</dt><dd><?= e($case['ages']) ?></dd></div>
      <!-- πόσα στοιχεία και πόσοι ύποπτοι -->
      <div><dt>Στοιχεία</dt><dd><?= count($case['evidence']) ?> εκθέματα</dd></div>
      <div><dt>Ύποπτοι</dt><dd><?= count($case['suspects']) ?></dd></div>
    </dl>
  </div>

  <!-- Στήλη 2: τίτλος, αναφορά, πώς παίζεται -->
  <div class="case-file__col">
    <header class="case-file__head">
      <h1 class="case-file__title" id="case-title"><?= e($case['title']) ?></h1>
      <!-- 4.6 → «4,6» (number_format με κόμμα, όπως στον κατάλογο) -->
      <!-- Χωρίς αξιολογήσεις ακόμα (rating = null μέχρι το #89): «Χωρίς βαθμολογία», όπως στον κατάλογο -->
      <p class="case-file__meta">
        <?php if ($case['rating'] !== null): ?>
          ★ <?= number_format((float) $case['rating'], 1, ',', '.') ?> (<?= (int) $case['ratings'] ?> αξιολογήσεις) ·
        <?php else: ?>
          Χωρίς βαθμολογία ·
        <?php endif; ?>
        <?= (int) $case['plays'] ?> παιχνίδια
      </p>
    </header>

    <article class="report paper paper--white">
      <h2 class="report__title">Αναφορά αστυνομίας</h2>
      <!-- μία <p> για κάθε παράγραφο της ιστορίας -->
      <?php foreach ($case['story'] as $p): ?>
        <p><?= e($p) ?></p>
      <?php endforeach; ?>
      <p class="report__question"><?= e($case['question']) ?></p>
    </article>

    <details class="case-file__more case-file__how" open data-mobile-closed>
      <summary class="case-file__heading">Πώς παίζεται</summary>
      <ol class="steps">
        <?php if ($case['escape']): ?>
          <li>Η πόρτα έχει <?= count($case['evidence']) ?> λουκέτα· κάθε κωδικός κρύβεται σε ένα έκθεμα.</li>
          <li>Λύσε τον γρίφο και γράψε τον κωδικό στο πληκτρολόγιο. Μετά από 3 λάθη το λουκέτο μπλοκάρει για λίγο.</li>
          <li>Άνοιξε όλα τα λουκέτα και απόδρασε πριν τελειώσει ο χρόνος.</li>
        <?php else: ?>
          <li>Εξέτασε τα <?= count($case['evidence']) ?> εκθέματα και λύσε τους γρίφους.</li>
          <li>Κάθε σωστή απάντηση ξεκλειδώνει ένα στοιχείο.</li>
          <li>Κατηγόρησε τον δράστη πριν τελειώσει ο χρόνος.</li>
        <?php endif; ?>
      </ol>
    </details>
  </div>

  <!-- Στήλη 3: ύποπτοι, κορυφαίοι, κουμπί -->
  <div class="case-file__col">
    <?php if ($case['escape']): ?>
      <!-- Escape room: δεν έχει υπόπτους· ένα κλειστό λουκέτο για κάθε έκθεμα -->
      <div class="case-file__suspects">
        <h2 class="case-file__heading">Τα λουκέτα</h2>
        <ul class="lock-row">
          <?php foreach ($case['evidence'] as $evidence): ?>
            <li class="lock-row__lock" aria-label="Κλειστό λουκέτο"><?= padlock() ?></li>
          <?php endforeach; ?>
        </ul>
        <p class="case-file__meta">οι κωδικοί κρύβονται στα εκθέματα</p>
      </div>
    <?php else: ?>
      <div class="case-file__suspects">
        <h2 class="case-file__heading">Οι ύποπτοι</h2>
        <!-- ένα «?» για κάθε ύποπτο: τα ονόματα δεν φαίνονται πριν το παιχνίδι -->
        <ul class="suspect-row">
          <?php foreach ($case['suspects'] as $suspect): ?>
            <li class="suspect-unknown" aria-label="Άγνωστος ύποπτος"><span aria-hidden="true">?</span></li>
          <?php endforeach; ?>
        </ul>
        <p class="case-file__meta">τα ονόματα αποκαλύπτονται στο παιχνίδι</p>
      </div>
    <?php endif; ?>

    <details class="leaderboard paper paper--white case-file__more case-file__leaders" open data-mobile-closed>
      <summary class="leaderboard__title">Κορυφαίοι ντετέκτιβ</summary>
      <ol class="leaderboard__list">
        <?php foreach ($case['leaders'] as $leader): ?>
          <li>
            <span class="leaderboard__name" title="<?= e($leader['name']) ?>"><?= e($leader['name']) ?></span>
            <?php /* Η σειρά είναι με τους πόντους (και μετά τον χρόνο), γι' αυτό φαίνονται και οι πόντοι */ ?>
            <span class="leaderboard__time"><span class="leaderboard__score"><?= (int) $leader['score'] ?> π.</span> · <?= $formatTime($leader['seconds']) ?></span>
          </li>
        <?php endforeach; ?>
      </ol>
      <p class="leaderboard__me">
        <?php if ($history['best']): ?>
          Εσύ: <?= $history['best']['score'] ?> πόντοι · <?= $formatTime($history['best']['seconds']) ?>
        <?php elseif ($history['played']): ?>
          Εσύ: δεν το έχεις λύσει ακόμα
        <?php else: ?>
          Εσύ: δεν το έχεις παίξει ακόμα
        <?php endif; ?>
      </p>
    </details>

    <div class="case-file__start">
      <!-- στην οθόνη παιχνιδιού, με το id της υπόθεσης στο URL -->
      <?php if (!current_user()): ?>
        <!-- Επισκέπτης: για να παίξει χρειάζεται λογαριασμό (το game-start θέλει ρόλο Ντετέκτιβ, αλλιώς 403) -->
        <a class="btn btn--primary btn--block" href="<?= url('backend/pages/login.php') ?>">Σύνδεση για να παίξεις</a>
      <?php else: ?>
        <form method="post" action="<?= url('backend/actions/game-start.php') ?>">
          <input type="hidden" name="id" value="<?= (int) $case['id'] ?>">
          <button class="btn btn--primary btn--block" type="submit">
            <?= $openAttempt ? 'Συνέχισε την υπόθεση' : ($history['played'] ? 'Ξαναπαίξε την υπόθεση' : 'Άνοιξε την υπόθεση') ?>
          </button>
        </form>
      <?php endif; ?>
      <p class="case-file__note">
        <?php if (!current_user()): ?>
          ή μπες με τον κωδικό που σου έδωσε ο εκπαιδευτικός στην αρχική
        <?php elseif ($openAttempt): ?>
          ο χρόνος συνεχίζει από εκεί που έμεινε ·
          <!-- ΠΑ-18: νέα προσπάθεια από την αρχή (το #restart-case ρωτά πρώτα) -->
          <button class="case-file__restart" type="button" data-open="restart-case">ξεκίνα από την αρχή</button>
        <?php elseif ($history['played']): ?>
          <!-- #196: μετράει μόνο η πρώτη φορά· η επανάληψη παίζεται χωρίς πόντους -->
          <strong>Επανάληψη:</strong> την έχεις ήδη παίξει, οπότε αυτή τη φορά δεν παίρνεις πόντους
          και δεν αλλάζει η θέση σου στην κατάταξη<?= $history['best'] ? ' (μετράνε οι ' . $history['best']['score'] . ' π. της πρώτης φοράς)' : '' ?>
        <?php else: ?>
          ο χρόνος ξεκινά μόλις πατήσεις
        <?php endif; ?>
      </p>

      <?php if (has_role('creator') && current_mode() === 'creator'): ?>
        <!-- Μόνο στη λειτουργία Συγγραφέα: ως Ντετέκτιβ ο ίδιος χρήστης απλώς παίζει -->
        <!-- #85: ο Συγγραφέας ανοίγει συνεδρία με αυτό το σενάριο για την ομάδα του (η σελίδα ελέγχει αν επιτρέπεται) -->
        <a class="btn btn--secondary btn--block case-file__session" href="<?= url('backend/pages/sessions.php?scenario=' . (int) $case['id']) ?>">Νέα συνεδρία με αυτή την υπόθεση</a>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php if ($openAttempt): ?>
  <!-- ΠΑ-18: «Ξεκίνα από την αρχή» · το modal του styleguide αντί για το confirm() του browser -->
  <dialog class="modal paper paper--aged" id="restart-case" aria-labelledby="restart-title">
    <h2 id="restart-title">Από την αρχή;</h2>
    <p>Η προσπάθεια που έχεις ανοιχτή θα κλείσει: τα στοιχεία που βρήκες, τα hints και οι σημειώσεις της δεν θα μεταφερθούν. Ο χρόνος ξεκινά ξανά από το μηδέν.</p>
    <form method="post" action="<?= url('backend/actions/game-start.php') ?>" class="modal__actions">
      <input type="hidden" name="id" value="<?= (int) $case['id'] ?>">
      <input type="hidden" name="restart" value="1">
      <button class="btn btn--secondary" type="submit" formmethod="dialog" formnovalidate autofocus>Ακύρωση</button>
      <button class="btn btn--primary" type="submit">Ξεκίνα από την αρχή</button>
    </form>
  </dialog>
<?php endif; ?>
<?php require APP_ROOT . '/backend/includes/footer.php'; ?>
