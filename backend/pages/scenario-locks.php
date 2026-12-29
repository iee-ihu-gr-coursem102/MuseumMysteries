<?php
declare(strict_types=1);

/**
 * Editor: Βήμα 4 (escape room) — Λουκέτα, κωδικοί & χρονολογική σειρά (Mockup 29)
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once APP_ROOT . '/backend/includes/scenario-tabs.php';

require_role('creator');
$authorId   = (int) current_user()['id'];
$scenarioId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($scenarioId <= 0) {
    flash('error', 'Πρέπει πρώτα να επιλέξεις ή να δημιουργήσεις σενάριο.');
    redirect('backend/pages/scenario-edit.php');
}

$pdo  = db();
$stmt = $pdo->prepare(
    'SELECT id, creator_id, title, type, duration, updated_at
     FROM scenarios
     WHERE id = :id
     LIMIT 1'
);
$stmt->execute([':id' => $scenarioId]);
$scenario = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$scenario || (int) $scenario['creator_id'] !== $authorId) {
    flash('error', 'Το σενάριο δεν βρέθηκε ή δεν έχεις δικαίωμα επεξεργασίας.');
    redirect('backend/pages/scenario-edit.php');
}

if (($scenario['type'] ?? '') !== 'escape_room') {
    redirect('backend/pages/scenario-suspects.php?id=' . $scenarioId);
}

$savedAt = null;
if (!empty($scenario['updated_at'])) {
    $ts = strtotime((string) $scenario['updated_at']);
    if ($ts !== false) {
        $savedAt = date('H:i', $ts);
    }
}

$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    // Εδώ θα συνδέσουμε τα λουκέτα (κωδικός, έκθεμα/στοιχείο, τι πρέπει να βρει),
    // τη χρονολογική σειρά και το duration σε transaction.

    if (empty($errors)) {
        if (isset($_POST['prev_step'])) {
            redirect('backend/pages/scenario-clues.php?id=' . $scenarioId);
        }
        if (isset($_POST['next_step']) && is_file(APP_ROOT . '/backend/pages/scenario-publish.php')) {
            redirect('backend/pages/scenario-publish.php?id=' . $scenarioId);
        }
        flash('success', 'Τα λουκέτα αποθηκεύτηκαν.');
        redirect('backend/pages/scenario-locks.php?id=' . $scenarioId);
    }
}

$pageTitle = 'Επεξεργασία σεναρίου · Βήμα 4';
$activeNav = 'scenarios';

require APP_ROOT . '/backend/includes/header.php';
?>