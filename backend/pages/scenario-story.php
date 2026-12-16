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

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $scenario['story']    = trim((string) ($_POST['story'] ?? ''));
    $scenario['solution'] = trim((string) ($_POST['solution'] ?? ''));

    $upd = db()->prepare(
        'UPDATE scenarios
         SET story = :story,
             solution = :solution
         WHERE id = :id AND creator_id = :creator_id'
    );
    $upd->execute([
        ':story'      => $scenario['story'],
        ':solution'   => $scenario['solution'] !== '' ? $scenario['solution'] : null,
        ':id'         => $scenario['id'],
        ':creator_id' => $authorId,
    ]);

    if (isset($_POST['prev_step'])) {
        redirect('backend/pages/scenario-edit.php?id=' . $scenario['id']);
    }

    if (isset($_POST['next_step']) && is_file(APP_ROOT . '/backend/pages/scenario-clues.php')) {
        redirect('backend/pages/scenario-clues.php?id=' . $scenario['id']);
    }

    flash('success', 'Η ιστορία και η λύση αποθηκεύτηκαν.');
    redirect('backend/pages/scenario-story.php?id=' . $scenario['id']);
}

$pageTitle        = 'Επεξεργασία σεναρίου · Βήμα 2';
$activeNav        = 'scenarios';
$isEscape         = $scenario['type'] === 'escape_room';
$difficultyLabels = ['easy' => 'Εύκολη', 'medium' => 'Μέτρια', 'hard' => 'Δύσκολη'];
$typeLabelUpper   = $isEscape ? 'ESCAPE ROOM' : 'ΦΟΝΟΣ';
$diffLabel        = $difficultyLabels[$scenario['difficulty']] ?? 'Μέτρια';

$metaParts = [$typeLabelUpper];
if ($scenario['duration'] !== null) {
    $metaParts[] = $scenario['duration'] . ' λεπτά';
}
$metaParts[] = $diffLabel;

require APP_ROOT . '/backend/includes/header.php';
?>