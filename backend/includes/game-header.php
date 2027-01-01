<?php
/**
 * Μπάρα μέσα στο παιχνίδι (mockup Navbar/Game).
 * Τη φορτώνει το header.php όταν η σελίδα έχει $layout = 'game'.
 * Η σελίδα δίνει τον πίνακα $game:
 *   title, found, total, hints_left, hints_max, seconds, points, practice, limit, page
 */

/** @var array{title: string, found: int, total: int, hints_left: int, hints_max: int, seconds: int, limit: int, points: int, practice: bool, page: string} $game */

// Πρόοδος: πόσα στοιχεία βρέθηκαν, σε ποσοστό για τη μπάρα (προσοχή στο total = 0)
$found   = $game['found'];
$total   = $game['total'];
$percent = $total > 0 ? round($found / $total * 100) : 0;

// Βοήθειες
$hintsLeft = $game['hints_left'];
$hintsMax  = $game['hints_max'];

// Χρόνος σε λεπτά:δευτερόλεπτα (%02d = πάντα δύο ψηφία, π.χ. 05:07)
$seconds = $game['seconds'];
$time    = sprintf('%02d:%02d', intdiv($seconds, 60), $seconds % 60);
?>
<header class="navbar navbar--game">
  <h1 class="game__title">
    <span class="game__title-text"><?= e($game['title']) ?></span>
    <span class="drip drip--1" aria-hidden="true"></span>
    <span class="drip drip--2" aria-hidden="true"></span>
    <span class="drip drip--3" aria-hidden="true"></span>
  </h1>

  <!-- Πρόοδος -->
  <div class="game__progress">
    <span class="game__progress-label" id="progress-label">Στοιχεία <?= $found ?>/<?= $total ?></span>
    <div class="progress" role="progressbar" aria-labelledby="progress-label"
         aria-valuemin="0" aria-valuemax="<?= $total ?>" aria-valuenow="<?= $found ?>"
         style="--value: <?= $percent ?>%">
      <span class="progress__fill"></span>
    </div>
  </div>

  <!-- Βοήθειες: αναμμένα λαμπάκια = όσες έμειναν. Χωρίς ενεργό γρίφο (π.χ. στην κατηγορία) κρύβεται,
       αλλά μένει στη σελίδα (hidden), γιατί το play.js αλλάζει το .game__hints μετά από κάθε γρίφο -->
  <div class="game__hints" role="img" aria-label="Βοήθειες: <?= $hintsLeft ?> από <?= $hintsMax ?>"<?= $hintsMax > 0 ? '' : ' hidden' ?>>
    <?php for ($i = 1; $i <= $hintsMax; $i++): ?>
      <svg class="bulb<?= $i > $hintsLeft ? ' bulb--used' : '' ?>" aria-hidden="true"
           width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor"
           stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M15 14c.2-1 .7-1.7 1.5-2.5 1-.9 1.5-2.2 1.5-3.5A6 6 0 0 0 6 8c0 1 .2 2.2 1.5 3.5.7.7 1.3 1.5 1.5 2.5"/>
        <path d="M9 18h6"/>
        <path d="M10 22h4"/>
      </svg>
    <?php endfor; ?>
    <span class="game__hints-label" aria-hidden="true">βοήθειες</span>
  </div>

  <!-- Πόντοι μέχρι στιγμής (ο δημιουργός βλέπει «Δοκιμή»: ΚΟ-05) -->
  <div class="game__points" data-points="<?= $game['points'] ?>">
    <?php if ($game['practice']): ?>
      <span class="game__practice"><?= e($game['practice_label'] ?? 'Δοκιμή') ?></span>
    <?php else: ?>
      <span aria-hidden="true">★</span>
      <span class="game__points-value"><?= $game['points'] < 0 ? '−' . abs($game['points']) : $game['points'] ?></span>   <!-- «−20» με κανονικό σύμβολο πλην -->
      <span class="visually-hidden">πόντοι</span>
    <?php endif; ?>
  </div>

  <!-- Χρόνος -->
  <div class="game__time">
    <svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none"
         stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
      <circle cx="12" cy="12" r="10"/>
      <polyline points="12 6 12 12 16 14"/>
    </svg>
    <time id="game-timer" data-seconds="<?= $game['seconds'] ?>" data-limit="<?= $game['limit'] ?>" data-exit="<?= url('backend/pages/catalog.php') ?>" data-page="<?= e($game['page']) ?>"<?php if (!empty($game['session'])): ?> data-session="<?= url('backend/api/session-status.php') ?>"<?php endif; ?>><?= $time ?></time>
  </div>

  <!-- Η Παύση ανοίγει το #pause-modal (Συνέχεια / Έξοδος): game-timer.js -->
  <?php if (current_guide()): ?>
    <!-- ΕΜ-25: ο οδηγός της οθόνης ξανά (guide.js) -->
    <button class="help-btn help-btn--game" type="button" data-guide-open aria-label="Οδηγός αυτής της οθόνης" title="Οδηγός αυτής της οθόνης"><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 4 3 6v14l6-2 6 2 6-2V4l-6 2-6-2z"/><path d="M9 4v14M15 6v14"/></svg></button>
  <?php endif; ?>
  <button class="btn btn--on-dark game__pause" type="button">
    <span aria-hidden="true">❚❚</span>
    <span class="game__pause-label">Παύση</span>
  </button>
</header>

<!-- Παύση (ΠΑ-05): ο χρόνος σταματά. Έξοδος → κατάλογος· η υπόθεση συνεχίζεται από εκεί που έμεινε -->
<dialog class="modal paper paper--aged" id="pause-modal" aria-labelledby="pause-title">
  <h2 id="pause-title">Παύση</h2>
  <p>Ο χρόνος σταμάτησε. Η υπόθεση σε περιμένει: μπορείς να συνεχίσεις τώρα ή αργότερα από τον κατάλογο.</p>
  <form method="dialog" class="modal__actions">
    <button class="btn btn--secondary" value="exit">Έξοδος</button>
    <button class="btn btn--primary" value="continue" autofocus>Συνέχεια</button>
  </form>
</dialog>
<!-- Χρονόμετρο και παύση, σε κάθε οθόνη του παιχνιδιού. defer: τρέχει αφού φορτώσει όλο το HTML -->
<script src="<?= url('frontend/js/game-timer.js?v=' . filemtime(APP_ROOT . '/frontend/js/game-timer.js')) ?>" defer></script>

<!-- Κινητό σε κάθετη θέση: «γύρισε τη συσκευή». Φεύγει μόνο του όταν γυρίσει (CSS),
     ή με το κουμπί, για όποιον δεν μπορεί να το γυρίσει (WCAG 1.3.4) -->
<div class="rotate-hint" role="dialog" aria-labelledby="rotate-title" aria-describedby="rotate-text">
  <div class="rotate-hint__card">
    <svg class="rotate-hint__icon" aria-hidden="true" width="72" height="72" viewBox="0 0 24 24" fill="none"
         stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
      <rect width="10" height="16" x="7" y="4" rx="1.5"/>
      <path d="M12 17h.01"/>
    </svg>
    <h2 class="rotate-hint__title" id="rotate-title">Γύρισε τη συσκευή σου, ντετέκτιβ</h2>
    <p class="rotate-hint__text" id="rotate-text">Η υπόθεση φαίνεται καλύτερα οριζόντια.</p>
    <button class="rotate-hint__skip" type="button">Συνέχεια έτσι κι αλλιώς</button>
  </div>
</div>
