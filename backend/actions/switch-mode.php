<?php
/**
 * Αλλαγή λειτουργίας (Ντετέκτιβ / Συγγραφέας / Διαχείριση).
 * POST mode=player|creator|admin → αρχική της νέας λειτουργίας.
 */
require __DIR__ . '/../includes/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    redirect('index.php');
}

$mode = is_string($_POST['mode'] ?? null) ? $_POST['mode'] : '';

if (!in_array($mode, ['player', 'creator', 'admin'], true) || !has_role($mode)) {
    redirect('index.php');
}

$_SESSION['mode'] = $mode;

// Αρχική κάθε λειτουργίας = το πρώτο στοιχείο του μενού της (nav.php)
$menu = (require APP_ROOT . '/backend/includes/nav.php')[$mode] ?? [];
if ($menu) {
    [, $href] = reset($menu);
    redirect($href);
}
redirect('index.php');
