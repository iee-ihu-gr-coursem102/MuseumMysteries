<?php
declare(strict_types=1);

/**
 * Υποβολή βαθμολογίας (1-5) και προαιρετικού σχολίου για ένα σενάριο (ΚΟ-06, ΚΟ-07).
 * Απαιτεί σύνδεση χρήστη και ολοκληρωμένη προσπάθεια (game_attempts.status = 'completed').
 */
require_once __DIR__ . '/../includes/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    redirect('backend/pages/catalog.php');
}

// Η εφημερίδα στέλνει τα αστέρια με fetch (frontend/js/rating.js) και περιμένει JSON,
// για να μη φορτώσει ξανά η σελίδα. Το «Τι έμαθες» στέλνει κανονική φόρμα (flash + redirect).
$wantsJson = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');

function rating_reply(bool $ok, string $message, string $to, bool $json): void
{
    if ($json) {
        http_response_code($ok ? 200 : 422);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => $ok, 'message' => $message], JSON_UNESCAPED_UNICODE);
        exit;
    }
    flash($ok ? 'success' : 'error', $message);
    redirect($to);
}

$user = current_user();
if ($user === null) {
    rating_reply(false, 'Πρέπει να συνδεθείτε για να αξιολογήσετε ένα σενάριο.', 'backend/pages/login.php', $wantsJson);
}

$userId     = (int) $user['id'];
$scenarioId = filter_input(INPUT_POST, 'scenario_id', FILTER_VALIDATE_INT);
$rating     = filter_input(INPUT_POST, 'rating', FILTER_VALIDATE_INT);
$comment    = trim((string) ($_POST['comment'] ?? ''));

// Επιστροφή στην οθόνη από την οποία ήρθε (εφημερίδα ή «Τι έμαθες»), μόνο από αυτές τις τρεις
$pages     = ['solved' => 'solved.php', 'unsolved' => 'unsolved.php', 'learned' => 'learned.php'];
$page      = $pages[$_POST['return'] ?? ''] ?? 'learned.php';
$returnUrl = $scenarioId
    ? 'backend/pages/game/' . $page . '?id=' . $scenarioId . '#review'
    : 'backend/pages/catalog.php';

if (!$scenarioId || $scenarioId <= 0) {
    rating_reply(false, 'Μη έγκυρο σενάριο.', 'backend/pages/catalog.php', $wantsJson);
}

if (!$rating || $rating < 1 || $rating > 5) {
    rating_reply(false, 'Επιλέξτε βαθμολογία από 1 έως 5 αστέρια.', $returnUrl, $wantsJson);
}

if (mb_strlen($comment) > 1000) {
    rating_reply(false, 'Το σχόλιο δεν μπορεί να ξεπερνά τους 1.000 χαρακτήρες.', $returnUrl, $wantsJson);
}

$pdo = db();

// Έλεγχος ότι ο παίκτης έχει ολοκληρώσει τουλάχιστον μία φορά το σενάριο
$stmtAttempt = $pdo->prepare(
    "SELECT 1
       FROM game_attempts
      WHERE scenario_id = :scenario_id
        AND user_id = :user_id
        AND status IN ('completed', 'failed')
      LIMIT 1"
);
$stmtAttempt->execute([
    ':scenario_id' => $scenarioId,
    ':user_id'     => $userId,
]);

if (!$stmtAttempt->fetchColumn()) {
    rating_reply(false, 'Μπορείτε να αξιολογήσετε μόνο σενάρια που έχετε ολοκληρώσει.', $returnUrl, $wantsJson);
}

try {
    $pdo->beginTransaction();

    // Upsert βαθμολογίας (λόγω UNIQUE (user_id, scenario_id) στον πίνακα ratings)
    $stmtRating = $pdo->prepare(
        "INSERT INTO ratings (user_id, scenario_id, rating)
         VALUES (:user_id, :scenario_id, :rating)
         ON DUPLICATE KEY UPDATE rating = VALUES(rating)"
    );
    $stmtRating->execute([
        ':user_id'     => $userId,
        ':scenario_id' => $scenarioId,
        ':rating'      => $rating,
    ]);

    // Σχόλιο: μόνο από το «Τι έμαθες» (η εφημερίδα στέλνει μόνο αστέρια, και δεν πρέπει να σβήσει το σχόλιο).
    // Ένα ανά παίκτη και σενάριο: η «Ενημέρωση» το αντικαθιστά, ή το σβήνει αν αδειάσει
    if (array_key_exists('comment', $_POST)) {
        $pdo->prepare('DELETE FROM comments WHERE user_id = :user_id AND scenario_id = :scenario_id')
            ->execute([':user_id' => $userId, ':scenario_id' => $scenarioId]);
        if ($comment !== '') {
            $pdo->prepare('INSERT INTO comments (user_id, scenario_id, body) VALUES (:user_id, :scenario_id, :body)')
                ->execute([':user_id' => $userId, ':scenario_id' => $scenarioId, ':body' => $comment]);
        }
    }

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    rating_reply(false, 'Παρουσιάστηκε σφάλμα κατά την αποθήκευση της αξιολόγησης.', $returnUrl, $wantsJson);
}

rating_reply(true, 'Ευχαριστούμε! Η αξιολόγησή σου αποθηκεύτηκε.', $returnUrl, $wantsJson);
