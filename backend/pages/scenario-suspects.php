<?php
declare(strict_types=1);

/**
 * Editor: Βήμα 4 — Ύποπτοι, δράστης & στοιχεία ενοχής (Mockup 28)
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
    'SELECT id, creator_id, title, type, duration, max_accusations, updated_at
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
if ($isEscape && is_file(APP_ROOT . '/backend/pages/scenario-locks.php')) {
    redirect('backend/pages/scenario-locks.php?id=' . $scenarioId);
}

$savedAt = null;
if (!empty($scenario['updated_at'])) {
    $ts = strtotime((string) $scenario['updated_at']);
    if ($ts !== false) {
        $savedAt = date('H:i', $ts);
    }
}

// Διαθέσιμα πορτρέτα από frontend/img/suspects/
$portraits = [];
$suspectsDir = APP_ROOT . '/frontend/img/suspects';
if (is_dir($suspectsDir)) {
    foreach (glob($suspectsDir . '/*.{png,jpg,jpeg,webp}', GLOB_BRACE) ?: [] as $file) {
        $portraits[] = basename($file);
    }
    sort($portraits);
}

// Στοιχεία από το Βήμα 3 (για σύνδεση με την ενοχή του δράστη)
$evStmt = $pdo->prepare(
    'SELECT e.id, e.position, e.description, a.title AS artifact_title
     FROM evidence e
     LEFT JOIN artifacts a ON a.id = e.artifact_id
     WHERE e.scenario_id = :sid
     ORDER BY e.position ASC, e.id ASC'
);
$evStmt->execute([':sid' => $scenarioId]);
$evidenceList = $evStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

// Υπάρχοντες ύποπτοι
$susStmt = $pdo->prepare(
    'SELECT id, name, portrait, alibi, statement, is_culprit, position
     FROM suspects
     WHERE scenario_id = :sid
     ORDER BY position ASC, id ASC'
);
$susStmt->execute([':sid' => $scenarioId]);
$suspects = $susStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

if (empty($suspects)) {
    $suspects = [
        ['name' => '', 'portrait' => $portraits[0] ?? '', 'alibi' => '', 'statement' => '', 'is_culprit' => 0],
        ['name' => '', 'portrait' => $portraits[1] ?? ($portraits[0] ?? ''), 'alibi' => '', 'statement' => '', 'is_culprit' => 1],
        ['name' => '', 'portrait' => $portraits[2] ?? ($portraits[0] ?? ''), 'alibi' => '', 'statement' => '', 'is_culprit' => 0],
    ];
}
// Επιλεγμένα στοιχεία ενοχής (αν υπάρχει πίνακας suspect_evidence)
$selectedEvidenceIds = [];
$hasSuspectEvidence  = false;
try {
    $chk = $pdo->query("SHOW TABLES LIKE 'suspect_evidence'");
    $hasSuspectEvidence = (bool) ($chk && $chk->fetchColumn());
} catch (Throwable $e) {
    $hasSuspectEvidence = false;
}

if ($hasSuspectEvidence) {
    $seStmt = $pdo->prepare(
        'SELECT se.evidence_id
         FROM suspect_evidence se
         INNER JOIN suspects s ON s.id = se.suspect_id
         WHERE s.scenario_id = :sid'
    );
    $seStmt->execute([':sid' => $scenarioId]);
    $selectedEvidenceIds = array_map('intval', array_column($seStmt->fetchAll(PDO::FETCH_ASSOC) ?: [], 'evidence_id'));
}