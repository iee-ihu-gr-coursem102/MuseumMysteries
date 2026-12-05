<?php
/**
 * Κοινό header. Πριν το include, η σελίδα ορίζει:
 *   $pageTitle  – τίτλος της σελίδας
 *   $activeNav  – κλειδί του ενεργού στοιχείου μενού
 *   $layout     – 'bare' για σελίδες χωρίς μπάρα (σύνδεση, εγγραφή, είσοδος επισκέπτη)
 */
$pageTitle = $pageTitle ?? 'Museum Mysteries';
$activeNav = $activeNav ?? '';
$layout = $layout ?? 'default';    // μόνο στις σελίδες χωρίς μπάρα· οι υπόλοιπες δεν τη γράφουν καθόλου
?>
<!DOCTYPE html>
<html lang="el">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?> · Museum Mysteries</title>
  <link rel="stylesheet" href="<?= url('frontend/css/main.css') ?>">
</head>
<body>
<?php if ($layout !== 'bare'): ?>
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
    <?php $menu = (require APP_ROOT . '/backend/includes/nav.php')[current_mode()] ?? []; ?>
    <?php if (current_mode() === 'player'): ?>
        <form class="navbar__search" action="<?= url('backend/pages/catalog.php') ?>" method="get" role="search">
        <label class="visually-hidden" for="nav-q">Αναζήτηση υπόθεσης</label>
        <input class="input" id="nav-q" type="search" name="q" placeholder="Αναζήτηση υπόθεσης…">
        </form>
    <?php endif; ?>
  <nav class="navbar__menu" aria-label="Κύριο μενού">
    <ul>
      <?php foreach ($menu as $key => [$label, $href]): ?>
        <li>
          <a href="<?= url($href) ?>"
             <?= $key === $activeNav ? 'aria-current="page"' : '' ?>>
            <?= e($label) ?>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>
  </nav>

  <div class="navbar__actions">
    <?php if (current_mode() === 'visitor'): ?>
      <a class="link-flicker" href="<?= url('backend/pages/login.php') ?>">Σύνδεση</a>
      <a class="btn btn--candle" href="<?= url('backend/pages/register.php') ?>">Γίνε ντετέκτιβ</a>
    <?php endif; ?>
    <!-- Βήμα 4: εναλλαγή λειτουργίας + avatar -->
  </div>
</header>
<?php endif; ?>
<main class="page<?= $layout === 'bare' ? ' page--bare' : '' ?>">