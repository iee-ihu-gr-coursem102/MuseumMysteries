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

// Ξεκινά μόνο όταν η συνεδρία είναι ζωντανή (ο Συγγραφέας πάτησε «Ξεκίνα την υπόθεση»)
if ($guest['status'] !== 'active') {
    redirect('index.php');
}

$scenarioId = (int) $guest['scenario_id'];
if (load_case($scenarioId) === null) {
    redirect('index.php');
}

// Μία ενεργή προσπάθεια ανά υπόθεση, όπως στο game-start: attempts[id υπόθεσης] = id προσπάθειας
$_SESSION['attempts'][$scenarioId] = guest_attempt($scenarioId, (int) $guest['participant_id']);

redirect('backend/pages/game/play.php?id=' . $scenarioId);
