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

    // 2. Ανακτούμε την κατάταξη μέσω της κοινής συνάρτησης load_scenario_leaders()
    //    (μία εγγραφή ανά παίκτη με την καλύτερη προσπάθειά του & εξαίρεση δημιουργού ΚΟ-05).
    $leaders = load_scenario_leaders($scenarioId, $limit);

    // Προσθέτουμε τη θέση κατάταξης (rank: 1, 2, 3...) και καθαρούς τύπους δεδομένων.
    $entries = [];
    foreach ($leaders as $index => $leader) {
        $entries[] = [
            'rank'              => $index + 1,
            'playerDisplayName' => (string) $leader['name'],
            'score'             => (int) $leader['score'],
            'completionTimeSec' => (int) $leader['seconds'],
        ];
    }

    // Επιστρέφουμε επιτυχή απάντηση JSON";
    $p1 = strpos($content, $needleStart);
    $p2 = strpos($content, $needleEnd);
    if ($p1 === false || $p2 === false) {
        $p1 = strpos($content, "    \$sql = \"");
        $p2 = strpos($content, "    // Επιστρέφουμε επιτυχή απάντηση JSON");
    }
    if ($p1 === false || $p2 === false) { fwrite(STDERR, "Markers not found\n"); exit(1); }
    $replacement = <<<'\''PHP'\''
    // 2. Ανακτούμε την κατάταξη μέσω της κοινής συνάρτησης load_scenario_leaders()
    //    (μία εγγραφή ανά παίκτη με την καλύτερη προσπάθειά του & εξαίρεση δημιουργού ΚΟ-05).
    $leaders = load_scenario_leaders($scenarioId, $limit);

    // Προσθέτουμε τη θέση κατάταξης (rank: 1, 2, 3...) και καθαρούς τύπους δεδομένων.
    $entries = [];
    foreach ($leaders as $index => $leader) {
        $entries[] = [
            '\''rank'\''              => $index + 1,
            '\''playerDisplayName'\'' => (string) $leader['\''name'\''],
            '\''score'\''             => (int) $leader['\''score'\''],
            '\''completionTimeSec'\'' => (int) $leader['\''seconds'\''],
        ];
    }

    PHP;
    file_put_contents($file, substr($content, 0, $p1) . $replacement . substr($content, $p2));
    '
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
