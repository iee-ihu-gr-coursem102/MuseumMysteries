<?php
/**
 * REST API endpoint για ανάκτηση του leaderboard ενός δημόσιου σεναρίου σε JSON.
 * Issue: #88 (ΚΟ-17)
 */

// Φορτώνουμε το βασικό περιβάλλον της εφαρμογής (ρυθμίσεις, db(), helpers).
// Δεν τυπώνουμε ποτέ HTML/κενά εκτός PHP ώστε το JSON να μένει έγκυρο.
require_once __DIR__ . '/../includes/bootstrap.php';

// Επιτρέπουμε μόνο αιτήματα τύπου GET.
// Σε οποιαδήποτε άλλη μέθοδο (POST, PUT, DELETE κ.λπ.) επιστρέφουμε 405 Method Not Allowed.
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
if ($method !== 'GET') {
    json_response([
        'ok'    => false,
        'error' => 'Method not allowed. Use GET.',
    ], 405);
}

// Διαβάζουμε και ελέγχουμε το αναγνωριστικό σεναρίου από το query string (?id=...).
// Το filter_var με FILTER_VALIDATE_INT εξασφαλίζει ότι είναι έγκυρος θετικός ακέραιος.
$rawId = $_GET['id'] ?? null;
$scenarioId = filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

if ($scenarioId === false || $scenarioId === null) {
    json_response([
        'ok'    => false,
        'error' => 'Invalid or missing scenario id.',
    ], 400);
}
$scenarioId = (int) $scenarioId;

// Προαιρετική παράμετρος limit (προεπιλογή 20, μέγιστο 50).
$rawLimit = $_GET['limit'] ?? 20;
$limit = filter_var($rawLimit, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 50]]);
$limit = ($limit === false || $limit === null) ? 20 : (int) $limit;

try {
    // 1. Επιβεβαιώνουμε ότι το σενάριο υπάρχει και είναι δημόσιο/δημοσιευμένο.
    //    Χρησιμοποιούμε prepared statement με ? για ασφάλεια έναντι SQL Injection.
    $stmt = db()->prepare(
        "SELECT id, title, creator_id
           FROM scenarios
          WHERE id = ?
            AND publication_status = 'published'
            AND visibility = 'public'
          LIMIT 1"
    );
    $stmt->execute([$scenarioId]);
    $scenario = $stmt->fetch();

    if (!$scenario) {
        json_response([
            'ok'    => false,
            'error' => 'Public scenario not found.',
        ], 404);
    }

    // 2. Ανακτούμε την κατάταξη για το σενάριο:
    //    - Μόνο ολοκληρωμένες προσπάθειες (ga.status = 'completed')
    //    - Εξαιρούμε τον δημιουργό του σεναρίου (ga.user_id <> s.creator_id)
    //    - Επιστρέφουμε μόνο δημόσια πεδία (u.username, score, elapsed_seconds), ποτέ email.
    $sql = "
        SELECT u.username AS player_name,
               ga.score AS score,
               ga.elapsed_seconds AS completion_time_sec
          FROM game_attempts ga
          JOIN scenarios s ON s.id = ga.scenario_id
          JOIN users u     ON u.id = ga.user_id
         WHERE ga.scenario_id = ?
           AND ga.status = 'completed'
           AND ga.user_id IS NOT NULL
           AND ga.user_id <> s.creator_id
         ORDER BY ga.score DESC, ga.elapsed_seconds ASC
         LIMIT " . $limit;

    $lbStmt = db()->prepare($sql);
    $lbStmt->execute([$scenarioId]);
    $rows = $lbStmt->fetchAll();

    // Προσθέτουμε τη θέση κατάταξης (rank: 1, 2, 3...) και καθαρούς τύπους δεδομένων.
    $entries = [];
    foreach ($rows as $index => $row) {
        $entries[] = [
            'rank'              => $index + 1,
            'playerDisplayName' => (string) $row['player_name'],
            'score'             => (int) $row['score'],
            'completionTimeSec' => (int) $row['completion_time_sec'],
        ];
    }

    // Επιστρέφουμε επιτυχή απάντηση JSON με HTTP κωδικό 200.
    json_response([
        'ok'         => true,
        'scenarioId' => (int) $scenario['id'],
        'title'      => (string) $scenario['title'],
        'count'      => count($entries),
        'entries'    => $entries,
    ], 200);
} catch (PDOException $e) {
    // Σε σφάλμα σύνδεσης ή ερωτήματος βάσης επιστρέφουμε καθαρό JSON με κωδικό 500.
    json_response([
        'ok'    => false,
        'error' => 'Database error while loading scenario leaderboard.',
    ], 500);
}
