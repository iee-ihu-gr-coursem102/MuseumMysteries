<?php
/**
 * Έναρξη υπόθεσης για παίκτη συνεδρίας (#87): POST → προσπάθεια με participant_id → οθόνη παιχνιδιού.
 * Ίδια ροή με το game-start.php των λογαριασμών, αλλά ο παίκτης είναι ο συμμετέχων της συνεδρίας.
 */
require __DIR__ . '/../includes/bootstrap.php';
require_once APP_ROOT . '/backend/includes/sessions.php';
require_once APP_ROOT . '/backend/includes/game.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !session_csrf_ok()) {
    redirect('index.php');
}

$guest = current_guest();
if (!$guest) {
    redirect('index.php');
}

$scenarioId = (int) $guest['scenario_id'];
$case       = load_case($scenarioId);
if ($case === null) {
    redirect('index.php');
}

// Έπαιξε ήδη σε αυτή τη συνεδρία (#96: μία φορά ανά παίκτη) → στο αποτέλεσμά του
$attempt = participant_attempt((int) $guest['participant_id']);
if ($attempt !== null && $attempt['status'] !== 'in_progress') {
    $_SESSION['last_attempt'][$scenarioId] = (int) $attempt['id'];
    $page = $attempt['status'] === 'completed' ? ($case['escape'] ? 'escaped' : 'solved') : 'unsolved';
    redirect('backend/pages/game/' . $page . '.php?id=' . $scenarioId);
}

// Ξεκινά μόνο όταν η συνεδρία είναι ζωντανή (ο Συγγραφέας πάτησε «Ξεκίνα την υπόθεση»).
// Με κλειδωμένη είσοδο (#96) δεν μπαίνουν νέοι, αλλά όσοι είναι ήδη μέσα ξεκινούν κανονικά
if (!in_array($guest['status'], ['active', 'locked'], true)) {
    redirect('index.php');
}

// Μία προσπάθεια ανά παίκτη, όπως στο game-start: attempts[id υπόθεσης] = id προσπάθειας
$_SESSION['attempts'][$scenarioId] = guest_attempt($scenarioId, (int) $guest['participant_id']);

redirect('backend/pages/game/play.php?id=' . $scenarioId);
