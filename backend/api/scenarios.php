<?php
/**
 * REST API endpoint για ανάκτηση δημόσιων σεναρίων σε μορφή JSON.
 * Διαδρομή: GET backend/api/scenarios.php
 * Issue: #47
 */

// Φορτώνουμε το βασικό περιβάλλον της εφαρμογής (ρυθμίσεις, db(), helpers).
require_once __DIR__ . '/../includes/bootstrap.php';

// Επιτρέπουμε μόνο αιτήματα τύπου GET.
// Αν κάποιος στείλει POST, PUT, DELETE κ.λπ., επιστρέφουμε κωδικό 405 (Method Not Allowed).
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
if ($method !== 'GET') {
    json_response([
        'ok'    => false,
        'error' => 'Method not allowed. Use GET.',
    ], 405);
}

try {
    // Καλούμε την κοινή συνάρτηση fetch_public_scenarios() από το helpers.php,
    // ώστε να χρησιμοποιεί το ίδιο ερώτημα βάσης με τον κατάλογο (#48).
    $scenarios = fetch_public_scenarios();

    // Επιστρέφουμε JSON με Content-Type: application/json; charset=utf-8 και HTTP κωδικό 200.
    json_response([
        'ok'        => true,
        'count'     => count($scenarios),
        'scenarios' => $scenarios,
    ], 200);
} catch (PDOException $e) {
    // Σε σφάλμα βάσης επιστρέφουμε καθαρή απάντηση JSON με κωδικό 500.
    json_response([
        'ok'    => false,
        'error' => 'Database error while loading public scenarios.',
    ], 500);
}
