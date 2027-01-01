<?php
/**
 * Κοινό header. Πριν το include, η σελίδα ορίζει:
 *   $pageTitle  – τίτλος της σελίδας
 *   $activeNav  – κλειδί του ενεργού στοιχείου μενού
 *   $layout     – 'bare' για σελίδες χωρίς μπάρα (σύνδεση, εγγραφή, είσοδος επισκέπτη), 'game' για τα παιχνίδια
 *   $game       - μόνο για $layout = 'game': τα στοιχεία της μπάρας του παιχνιδιού
 *                 (title, found, total, hints_left, hints_max, seconds· δες το game-header.php)
**/
$pageTitle = $pageTitle ?? 'Museum Mysteries';
$activeNav = $activeNav ?? '';
$layout = $layout ?? 'default';
$game = $game ?? [ // ψεύτικα, για το styleguide και το layout-test
  'title'       => 'Θάνατος στο ατελιέ',
  'found'       => 2,   'total'      => 5,     // στοιχεία
  'hints_left'  => 2,   'hints_max'  => 3,     // βοήθειες
  'seconds'     => 750,                        // 12:30
];
?>
<!DOCTYPE html>
<html lang="el">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?> · Museum Mysteries</title>
  <link rel="icon" href="<?= url('frontend/img/logo/favicon.ico') ?>" sizes="32x32">
  <link rel="icon" href="<?= url('frontend/img/logo/favicon.svg') ?>" type="image/svg+xml">
  <link rel="apple-touch-icon" href="<?= url('frontend/img/logo/apple-touch-icon.png') ?>">
  <!-- Όλα τα αρχεία CSS, με τη σειρά τους (λίστα: CSS_FILES στο helpers.php) -->
<?= css_links() ?>  <script src="<?= url('frontend/js/main.js?v=' . filemtime(APP_ROOT . '/frontend/js/main.js')) ?>" defer></script>
</head>
<body>
<?= svg_defs() ?>
<?php if ($layout === 'game'): ?>
<?php require APP_ROOT . '/backend/includes/game-header.php'; ?>
<?php elseif ($layout !== 'bare'): ?>
<?php
  $menu  = (require APP_ROOT . '/backend/includes/nav.php')[current_mode()] ?? [];

  // Εναλλαγή λειτουργίας στη μπάρα: Ντετέκτιβ / Συγγραφέας, όσες έχει ο χρήστης ως ρόλο.
  // Η Διαχείριση δεν μπαίνει στη μπάρα: μπαίνεις και βγαίνεις από το μενού του avatar.
  $modes = ['player' => 'Ντετέκτιβ', 'creator' => 'Συγγραφέας'];
  $modes = array_filter($modes, fn($mode) => has_role($mode), ARRAY_FILTER_USE_KEY);
  $inAdmin = current_mode() === 'admin';
?>
<header class="navbar">
  <svg width="0" height="0" style="position:absolute" aria-hidden="true">
    <filter id="ink">                                   <!-- «πιωμένες» άκρες, σαν μελάνι σε χαρτί -->
      <feTurbulence type="fractalNoise" baseFrequency=".9" numOctaves="2" result="noise"/>
      <feDisplacementMap in="SourceGraphic" in2="noise" scale="2"/>
    </filter>
  </svg>

  <a class="navbar__logo logo" href="<?= url('index.php') ?>">
    Museum Mysteries
    <span class="drip drip--1" aria-hidden="true"></span>
    <span class="drip drip--2" aria-hidden="true"></span>
    <span class="drip drip--3" aria-hidden="true"></span>
  </a>

  <?php if (current_user()): ?>
    <!-- ☰ για κινητά: ανοίγει/κλείνει το #nav-panel (frontend/js/main.js) -->
    <button class="navbar__toggle" type="button" aria-expanded="false" aria-controls="nav-panel">
      <span class="visually-hidden">Μενού</span>
      <span class="navbar__bar" aria-hidden="true"></span>
      <span class="navbar__bar" aria-hidden="true"></span>
      <span class="navbar__bar" aria-hidden="true"></span>
    </button>
  <?php endif; ?>

  <!-- Στον υπολογιστή «αόρατο» (display: contents)· στο κινητό το πάνελ του ☰ -->
  <div class="navbar__panel" id="nav-panel">
    <?php if (current_mode() === 'player'): ?>
      <form class="navbar__search" action="<?= url('backend/pages/catalog.php') ?>" method="get" role="search">
        <label class="visually-hidden" for="nav-q">Αναζήτηση υπόθεσης</label>
        <input class="input" id="nav-q" type="search" name="q" placeholder="Αναζήτηση υπόθεσης…">
      </form>
    <?php endif; ?>

    <?php if ($menu): ?>
      <nav class="navbar__menu" aria-label="Κύριο μενού">
        <ul>
          <?php foreach ($menu as $key => [$label, $href]): ?>
            <li>
              <a href="<?= url($href) ?>" <?= $key === $activeNav ? 'aria-current="page"' : '' ?>>
                <?= e($label) ?>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      </nav>
    <?php endif; ?>

    <?php if (!$inAdmin && count($modes) > 1): ?>   <!-- στη Διαχείριση η μπάρα δείχνει μόνο το μενού του admin -->
      <form class="mode-switch" action="<?= url('backend/actions/switch-mode.php') ?>" method="post">
        <?php foreach ($modes as $mode => $label): ?>
          <button class="chip" name="mode" value="<?= e($mode) ?>"
                  aria-pressed="<?= $mode === current_mode() ? 'true' : 'false' ?>">
            <?= e($label) ?>
          </button>
        <?php endforeach; ?>
      </form>
    <?php endif; ?>
  </div>

  <div class="navbar__actions">
    <?php if (current_guide()): ?>
      <!-- ΕΜ-25: ξανανοίγει τον οδηγό αυτής της οθόνης (guide.js). Χάρτης, γιατί το «?» είναι η σελίδα Βοήθεια (#105) -->
      <button class="help-btn" type="button" data-guide-open aria-label="Οδηγός αυτής της οθόνης" title="Οδηγός αυτής της οθόνης"><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 4 3 6v14l6-2 6 2 6-2V4l-6 2-6-2z"/><path d="M9 4v14M15 6v14"/></svg></button>
    <?php endif; ?>
    <?php /* Βοήθεια σε κάθε σελίδα, όχι μόνο στο footer (#105) */ ?>
    <a class="navbar__help" href="<?= url('backend/pages/help.php') ?>" aria-label="Βοήθεια" title="Βοήθεια"
       <?= str_ends_with(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '', '/help.php') ? 'aria-current="page"' : '' ?>>?</a>
    <?php if (current_mode() === 'visitor'): ?>
      <a class="link-flicker" href="<?= url('backend/pages/login.php') ?>">Σύνδεση</a>
      <a class="btn btn--candle" href="<?= url('backend/pages/register.php') ?>">Γίνε ντετέκτιβ</a>
    <?php endif; ?>

    <?php if ($user = current_user()): ?>
      <details class="account">
        <summary class="avatar" aria-label="Λογαριασμός: <?= e($user['name']) ?>">
          <?= e(initials($user['name'])) ?>
        </summary>
        <div class="account__menu paper">
          <p class="account__name"><?= e($user['name']) ?></p>
          <a class="account__item" href="<?= url('backend/pages/profile.php') ?>">Προφίλ</a>
          <a class="account__item" href="<?= url('backend/pages/account-settings.php') ?>">Ρυθμίσεις λογαριασμού</a>
          <?php if (!has_role('creator') && !$inAdmin): ?>
             <a class="account__item" href="<?= url('backend/pages/become-creator.php') ?>">Γίνε Συγγραφέας</a>
          <?php endif; ?>
          <?php if (has_role('admin') && !$inAdmin): ?>
            <form action="<?= url('backend/actions/switch-mode.php') ?>" method="post">
              <button class="account__item" name="mode" value="admin">Διαχείριση</button>
            </form>
          <?php elseif ($inAdmin): ?>
            <?php /* Από τη Διαχείριση: επιστροφή στις άλλες λειτουργίες του χρήστη */ ?>
            <form action="<?= url('backend/actions/switch-mode.php') ?>" method="post">
              <?php foreach ($modes as $mode => $label): ?>
                <button class="account__item" name="mode" value="<?= e($mode) ?>">Επιστροφή σε <?= e(['player' => 'Ντετέκτιβ', 'creator' => 'Συγγραφέα'][$mode]) ?></button>
              <?php endforeach; ?>
            </form>
          <?php endif; ?>
          <form action="<?= url('backend/actions/logout.php') ?>" method="post">
            <button class="account__item" type="submit">Αποσύνδεση</button>
          </form>
        </div>
      </details>
    <?php endif; ?>
  </div>
</header>
<?php endif; ?>
<main class="page<?= $layout === 'bare' ? ' page--bare' : '' ?>">
<?php /* Μηνύματα flash() από την προηγούμενη σελίδα: εμφανίζονται μία φορά */ ?>
<?php foreach (flash_messages() as $flash): ?>
  <div class="flash flash--<?= e($flash['type']) ?>" role="status">
    <?= e($flash['msg']) ?>
  </div>
<?php endforeach; ?>
