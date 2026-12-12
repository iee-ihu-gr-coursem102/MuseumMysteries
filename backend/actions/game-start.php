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

$attemptId = start_attempt($id, (int) current_user()['id']);

// Μία ενεργή προσπάθεια ανά υπόθεση: attempts[id υπόθεσης] = id προσπάθειας
$_SESSION['attempts'][$id] = $attemptId;

redirect('backend/pages/game/play.php?id=' . $id);