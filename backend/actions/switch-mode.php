<?php
/**
 * Αλλαγή λειτουργίας (Ντετέκτιβ / Συγγραφέας / Διαχείριση).
 * POST mode=player|creator|admin → αρχική της νέας λειτουργίας.
 */
require __DIR__ . '/../includes/bootstrap.php';

require_login();

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    redirect('index.php');
}

$sessionToken = $_SESSION['csrf_token'] ?? '';
$postedToken = $_POST['csrf_token'] ?? '';

if (
    !is_string($sessionToken) ||
    !is_string($postedToken) ||
    $sessionToken === '' ||
    $postedToken === '' ||
    !hash_equals($sessionToken, $postedToken)
) {
    flash('error', 'Μη έγκυρο αίτημα αλλαγής λειτουργίας.');
    redirect('index.php');
}

$mode = is_string($_POST['mode'] ?? null) ? $_POST['mode'] : '';

if (!in_array($mode, ['player', 'creator', 'admin'], true)) {
    flash('error', 'Μη έγκυρη λειτουργία.');
    redirect('index.php');
}

if (!has_role($mode)) {
    flash('error', 'Δεν έχεις δικαίωμα πρόσβασης σε αυτή τη λειτουργία.');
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
