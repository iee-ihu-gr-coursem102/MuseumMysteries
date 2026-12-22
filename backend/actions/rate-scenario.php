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

$user = current_user();
if ($user === null) {
    flash('error', 'Πρέπει να συνδεθείτε για να αξιολογήσετε ένα σενάριο.');
    redirect('backend/pages/login.php');
}

$userId     = (int) $user['id'];
$scenarioId = filter_input(INPUT_POST, 'scenario_id', FILTER_VALIDATE_INT);
$rating     = filter_input(INPUT_POST, 'rating', FILTER_VALIDATE_INT);
$comment    = trim((string) ($_POST['comment'] ?? ''));

// Επιστροφή πίσω στο learned.php αν έχουμε έγκυρο scenario_id
$returnUrl = $scenarioId
    ? 'backend/pages/game/learned.php?id=' . $scenarioId . '#review-form'
    : 'backend/pages/catalog.php';

if (!$scenarioId || $scenarioId <= 0) {
    flash('error', 'Μη έγκυρο σενάριο.');
    redirect('backend/pages/catalog.php');
}

if (!$rating || $rating < 1 || $rating > 5) {
    flash('error', 'Επιλέξτε βαθμολογία από 1 έως 5 αστέρια.');
    redirect($returnUrl);
}

if (mb_strlen($comment) > 1000) {
    flash('error', 'Το σχόλιο δεν μπορεί να ξεπερνά τους 1.000 χαρακτήρες.');
    redirect($returnUrl);
}

$pdo = db();

// Έλεγχος ότι ο παίκτης έχει ολοκληρώσει τουλάχιστον μία φορά το σενάριο
$stmtAttempt = $pdo->prepare(
    "SELECT 1
       FROM game_attempts
      WHERE scenario_id = :scenario_id
        AND user_id = :user_id
        AND status = 'completed'
      LIMIT 1"
);
$stmtAttempt->execute([
    ':scenario_id' => $scenarioId,
    ':user_id'     => $userId,
]);

if (!$stmtAttempt->fetchColumn()) {
    flash('error', 'Μπορείτε να αξιολογήσετε μόνο σενάρια που έχετε ολοκληρώσει.');
    redirect($returnUrl);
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

    // Αποθήκευση σχολίου μόνο αν συμπληρώθηκε
    if ($comment !== '') {
        $stmtComment = $pdo->prepare(
            "INSERT INTO comments (user_id, scenario_id, body)
             VALUES (:user_id, :scenario_id, :body)"
        );
        $stmtComment->execute([
            ':user_id'     => $userId,
            ':scenario_id' => $scenarioId,
            ':body'        => $comment,
        ]);
    }

    $pdo->commit();
    flash('success', $comment !== ''
        ? 'Η βαθμολογία και το σχόλιό σας αποθηκεύτηκαν.'
        : 'Η βαθμολογία σας αποθηκεύτηκε.'
    );
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    flash('error', 'Παρουσιάστηκε σφάλμα κατά την αποθήκευση της αξιολόγησης.');
}

redirect($returnUrl);
