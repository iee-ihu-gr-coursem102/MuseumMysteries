<?php
/**
 * Σημειωματάριο (ΠΑ-21 · #102): αποθήκευση των σημειώσεων της τρέχουσας προσπάθειας.
 * POST id=<υπόθεση>, text=<σημειώσεις> → {"saved": true}
 * Η προσπάθεια βρίσκεται από το session ($_SESSION['attempts']), άρα ο καθένας γράφει μόνο στο δικό του
 * σημειωματάριο, και ως παίκτης συνεδρίας (#87) χωρίς λογαριασμό.
 */
require __DIR__ . '/../includes/bootstrap.php';
require_once APP_ROOT . '/backend/includes/game.php';

// Μόνο από τη JS της σελίδας (fetch / sendBeacon με POST)
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    json_response(['error' => 'Μόνο POST.'], 405);
}

$caseId    = (int) ($_POST['id'] ?? 0);
$attemptId = (int) ($_SESSION['attempts'][$caseId] ?? 0);
if ($attemptId === 0) {
    json_response(['error' => 'Δεν παίζεις αυτή την υπόθεση.'], 404);
}

save_notes($attemptId, (string) ($_POST['text'] ?? ''));
json_response(['saved' => true]);
