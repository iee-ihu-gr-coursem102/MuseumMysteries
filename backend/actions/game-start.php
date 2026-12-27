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

$userId = (int) current_user()['id'];
$open   = find_open_attempt($id, $userId);

// ΠΑ-18 (#102): «Ξεκίνα από την αρχή» → η ανοιχτή κλείνει (εγκαταλειμμένη) και ξεκινά νέα
if ($open !== null && !empty($_POST['restart'])) {
    abandon_attempt($open);
    $open = null;
}

$attemptId = $open ?? start_attempt($id, $userId);   // ΠΑ-05: συνέχεια, αλλιώς νέα (και μετά από λύση/αποτυχία: ξαναπαίξιμο)

// Μία ενεργή προσπάθεια ανά υπόθεση: attempts[id υπόθεσης] = id προσπάθειας
$_SESSION['attempts'][$id] = $attemptId;

redirect('backend/pages/game/play.php?id=' . $id);