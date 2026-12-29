<?php
declare(strict_types=1);

/**
 * Editor: Βήμα 5 — Έλεγχος και υποβολή (#78)
 * Mockup 30 · ΕΔ-10, ΕΔ-12
 */
require_once __DIR__ . '/../includes/bootstrap.php';

require_role('creator');
$authorId   = (int) current_user()['id'];
$scenarioId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($scenarioId <= 0) {
    flash('error', 'Πρέπει πρώτα να επιλέξεις ή να δημιουργήσεις σενάριο.');
    redirect('backend/pages/scenario-edit.php');
}

$pdo  = db();
$stmt = $pdo->prepare(
    'SELECT id, creator_id, title, type, difficulty, duration, era, story, solution,
            cover_image, publication_status, updated_at
     FROM scenarios
     WHERE id = :id
     LIMIT 1'
);
$stmt->execute([':id' => $scenarioId]);
$scenario = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$scenario) {
    flash('error', 'Το σενάριο δεν βρέθηκε.');
    redirect('backend/pages/scenario-edit.php');
}

if ((int) $scenario['creator_id'] !== $authorId) {
    http_response_code(403);
    flash('error', 'Δεν έχεις δικαίωμα επεξεργασίας αυτού του σεναρίου.');
    redirect('backend/pages/scenario-edit.php');
}

$isEscape = ($scenario['type'] ?? '') === 'escape_room';
$savedAt  = null;
if (!empty($scenario['updated_at'])) {
    $ts = strtotime((string) $scenario['updated_at']);
    if ($ts !== false) {
        $savedAt = date('H:i', $ts);
    }
}

$evCountStmt = $pdo->prepare('SELECT COUNT(*) FROM evidence WHERE scenario_id = :sid');
$evCountStmt->execute([':sid' => $scenarioId]);
$evidenceCount = (int) $evCountStmt->fetchColumn();

$pzCountStmt = $pdo->prepare('SELECT COUNT(*) FROM puzzles WHERE scenario_id = :sid');
$pzCountStmt->execute([':sid' => $scenarioId]);
$puzzlesCount = (int) $pzCountStmt->fetchColumn();

$missingYearStmt = $pdo->prepare(
    'SELECT COUNT(*)
     FROM evidence e
     INNER JOIN artifacts a ON a.id = e.artifact_id
     WHERE e.scenario_id = :sid AND (a.year IS NULL OR a.year = "")'
);
$missingYearStmt->execute([':sid' => $scenarioId]);
$missingYearsCount = (int) $missingYearStmt->fetchColumn();

$suspectsCount = 0;
$culpritCount  = 0;
if (!$isEscape) {
    try {
        $suspStmt = $pdo->prepare(
            'SELECT COUNT(*) AS total, COALESCE(SUM(CASE WHEN is_culprit = 1 THEN 1 ELSE 0 END), 0) AS culprits
             FROM suspects
             WHERE scenario_id = :sid'
        );
        $suspStmt->execute([':sid' => $scenarioId]);
        $suspRow       = $suspStmt->fetch(PDO::FETCH_ASSOC) ?: [];
        $suspectsCount = (int) ($suspRow['total'] ?? 0);
        $culpritCount  = (int) ($suspRow['culprits'] ?? 0);
    } catch (Throwable $e) {
        $suspectsCount = 0;
        $culpritCount  = 0;
    }
}

$hasBasics   = trim((string) ($scenario['title'] ?? '')) !== '' && trim((string) ($scenario['era'] ?? '')) !== '';
$hasStory    = trim((string) ($scenario['story'] ?? '')) !== '';
$hasSolution = trim((string) ($scenario['solution'] ?? '')) !== '';
$hasClues    = $evidenceCount >= 3;
$hasCulprit  = $isEscape || $culpritCount >= 1;

$missingReasons = [];
if (!$hasClues) {
    $missingReasons[] = 'λιγότερα από 3 στοιχεία (' . $evidenceCount . '/3)';
}
if (!$hasSolution) {
    $missingReasons[] = 'δεν έχει συμπληρωθεί λύση';
}
if (!$hasCulprit) {
    $missingReasons[] = 'δεν έχει οριστεί δράστης';
}

$canSubmit  = empty($missingReasons);
$visibility = (string) ($_POST['visibility'] ?? 'public');
if (!in_array($visibility, ['public', 'groups'], true)) {
    $visibility = 'public';
}

$prevPage = $isEscape
    ? 'backend/pages/scenario-locks.php'
    : 'backend/pages/scenario-suspects.php';


if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (isset($_POST['prev_step'])) {
        if (is_file(APP_ROOT . '/' . $prevPage)) {
            redirect($prevPage . '?id=' . $scenarioId);
        }
        redirect('backend/pages/scenario-clues.php?id=' . $scenarioId);
    }

    if (isset($_POST['submit_scenario'])) {
        if (!$canSubmit) {
            flash('error', 'Δεν επιτρέπεται υποβολή: ' . implode(', ', $missingReasons) . '.');
            redirect('backend/pages/scenario-publish.php?id=' . $scenarioId);
        }

        $upd = $pdo->prepare(
            "UPDATE scenarios
             SET publication_status = 'in_review'
             WHERE id = :id AND creator_id = :creator_id"
        );
        $upd->execute([
            ':id'         => $scenarioId,
            ':creator_id' => $authorId,
        ]);

        $msg = $visibility === 'groups'
            ? 'Το σενάριο υποβλήθηκε σε έλεγχο (ορατότητα: μόνο οι ομάδες μου).'
            : 'Το σενάριο υποβλήθηκε σε έλεγχο (ορατότητα: δημόσιο μετά από έγκριση admin).';
        flash('success', $msg);
        redirect('backend/pages/scenario-publish.php?id=' . $scenarioId);
    }
}