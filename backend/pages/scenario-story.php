 <?php
declare(strict_types=1);

/**
 * Editor: Βήμα 2 — Ιστορία (εισαγωγή) και λύση, με προεπισκόπηση αναφοράς (#46)
 */
require_once __DIR__ . '/../includes/bootstrap.php';

require_role('creator');
$authorId   = (int) current_user()['id'];
$scenarioId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($scenarioId <= 0) {
    flash('error', 'Πρέπει πρώτα να αποθηκεύσεις τα βασικά στοιχεία του σεναρίου.');
    redirect('backend/pages/scenario-edit.php');
}

$stmt = db()->prepare(
    'SELECT id, creator_id, title, type, difficulty, duration, story, solution, updated_at
     FROM scenarios
     WHERE id = :id
     LIMIT 1'
);
$stmt->execute([':id' => $scenarioId]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$row) {
    flash('error', 'Το σενάριο δεν βρέθηκε.');
    redirect('backend/pages/scenario-edit.php');
}

if ((int) $row['creator_id'] !== $authorId) {
    http_response_code(403);
    flash('error', 'Δεν έχεις δικαίωμα επεξεργασίας αυτού του σεναρίου.');
    redirect('backend/pages/scenario-edit.php');
}

$scenario = [
    'id'         => (int) $row['id'],
    'title'      => (string) $row['title'],
    'type'       => (string) $row['type'],
    'difficulty' => (string) $row['difficulty'],
    'duration'   => $row['duration'] !== null ? (int) $row['duration'] : null,
    'story'      => (string) ($row['story'] ?? ''),
    'solution'   => (string) ($row['solution'] ?? ''),
];

$savedAt = null;
if (!empty($row['updated_at'])) {
    $ts = strtotime((string) $row['updated_at']);
    if ($ts !== false) {
        $savedAt = date('H:i', $ts);
    }
}
