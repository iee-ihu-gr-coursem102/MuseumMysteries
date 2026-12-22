<?php
/**
 * Η ζωντανή συνεδρία για τον Συγγραφέα (#96 · mockup 23): ό,τι αλλάζει κάθε 5" στη σελίδα session.php.
 * GET ?id=3 → {"status": "active", "label": "ΖΩΝΤΑΝΑ", "ends_at": 1766400000000, "count": 12,
 *              "chips": "<ul …>", "rows": "<tr>…</tr>"}
 * Μόνο για τον Συγγραφέα της συνεδρίας (ΧΡ-31).
 */
require __DIR__ . '/../includes/bootstrap.php';
require_once APP_ROOT . '/backend/includes/sessions.php';
require_once APP_ROOT . '/backend/includes/session-live.php';

if (!has_role('creator')) {
    json_response(['error' => 'Μόνο για Συγγραφείς.'], 403);
}

$session = load_own_session((int) ($_GET['id'] ?? 0), (int) current_user()['id']);
if (!$session) {
    json_response(['error' => 'Η συνεδρία δεν βρέθηκε.'], 404);
}

$participants = session_participants((int) $session['id']);
$columns      = session_columns((int) $session['scenario_id'], $session['scenario_type']);

json_response([
    'status'  => $session['status'],
    'label'   => SESSION_STATUS_LABELS[$session['status']] ?? '',
    'ends_at' => session_ends_at($session),
    'count'   => count($participants),
    'chips'   => render_session_chips($participants, $session['status'] !== 'finished'),
    'rows'    => render_session_rows(session_progress($session), $columns),
]);
