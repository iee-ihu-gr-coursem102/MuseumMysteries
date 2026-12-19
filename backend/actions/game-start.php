<?php
/**
 * Έναρξη υπόθεσης: POST id → νέα γραμμή στο game_attempts → οθόνη παιχνιδιού.
 * Issue #65
 */
require __DIR__ . '/../includes/bootstrap.php';
require_once APP_ROOT . '/backend/includes/game.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    redirect('backend/pages/catalog.php');
}

require_role('player');                    // μόνο ο ντετέκτιβ παίζει

$id   = (int) ($_POST['id'] ?? 0);
$case = load_case($id);
if ($case === null) {
    redirect('backend/pages/catalog.php');
}

$userId    = (int) current_user()['id'];
$attemptId = find_open_attempt($id, $userId) ?? start_attempt($id, $userId);   // ΠΑ-05: συνέχεια, αλλιώς νέα

// Μία ενεργή προσπάθεια ανά υπόθεση: attempts[id υπόθεσης] = id προσπάθειας
$_SESSION['attempts'][$id] = $attemptId;

redirect('backend/pages/game/play.php?id=' . $id);