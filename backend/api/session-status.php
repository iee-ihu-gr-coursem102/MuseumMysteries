<?php
/**
 * Για τον παίκτη συνεδρίας μέσα στο παιχνίδι (#96, game-timer.js): τελείωσε η συνεδρία; πόσος είναι ο χρόνος τώρα;
 * GET → {"finished": false, "limit": 1320}   (limit σε δευτερόλεπτα: διάρκεια σεναρίου + έξτρα λεπτά)
 */
require __DIR__ . '/../includes/bootstrap.php';
require_once APP_ROOT . '/backend/includes/sessions.php';

$guest = current_guest();
if (!$guest) {
    json_response(['error' => 'Δεν είσαι σε συνεδρία.'], 404);
}

$stmt = db()->prepare(
    'SELECT gs.status, (s.duration + gs.extra_minutes) * 60 AS limit_seconds
       FROM game_sessions gs
       JOIN scenarios s ON s.id = gs.scenario_id
      WHERE gs.id = ?'
);
$stmt->execute([(int) $guest['session_id']]);
$row = $stmt->fetch();

json_response([
    'finished' => $row['status'] === 'finished',
    'limit'    => (int) $row['limit_seconds'],
]);
