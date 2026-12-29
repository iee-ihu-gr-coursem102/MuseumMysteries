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

$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $durationRaw     = trim((string) ($_POST['duration'] ?? ''));
    $durationParam   = ($durationRaw !== '' && ctype_digit($durationRaw)) ? max(1, (int) $durationRaw) : null;
    $accusationsParm = max(1, min(5, (int) ($_POST['max_accusations'] ?? ($scenario['max_accusations'] ?? 3))));

    $rawSuspects  = $_POST['suspects'] ?? [];
    $culpritKey   = isset($_POST['culprit_index']) ? (string) $_POST['culprit_index'] : '';
    $parsed       = [];
    $culpritFound = false;

    if (is_array($rawSuspects)) {
        foreach (array_slice($rawSuspects, 0, 6, true) as $key => $item) {
            if (!is_array($item)) {
                continue;
            }
            $name      = trim((string) ($item['name'] ?? ''));
            $portrait  = basename(trim((string) ($item['portrait'] ?? '')));
            $alibi     = trim((string) ($item['alibi'] ?? ''));
            $statement = trim((string) ($item['statement'] ?? ''));

            if ($name === '' && $alibi === '' && $statement === '') {
                continue;
            }

            $isCulprit = (!$culpritFound && (string) $key === $culpritKey) ? 1 : 0;
            if ($isCulprit === 1) {
                $culpritFound = true;
            }

            $parsed[] = [
                'name'       => $name !== '' ? $name : ('Ύποπτος ' . (count($parsed) + 1)),
                'portrait'   => in_array($portrait, $portraits, true) ? $portrait : ($portraits[0] ?? ''),
                'alibi'      => $alibi,
                'statement'  => $statement,
                'is_culprit' => $isCulprit,
            ];
        }
    }

    if (count($parsed) < 2) {
        $errors['suspects'] = 'Χρειάζονται τουλάχιστον 2 ύποπτοι.';
    }

    $culpritCount = array_sum(array_column($parsed, 'is_culprit'));
    if (empty($errors) && $culpritCount !== 1) {
        $errors['culprit'] = 'Πρέπει να επιλέξεις ακριβώς έναν δράστη.';
    }

    $postedEvidenceIds = [];
    if (is_array($_POST['evidence_ids'] ?? null)) {
        $validIds = array_flip(array_map(static fn($e) => (int) $e['id'], $evidenceList));
        foreach ($_POST['evidence_ids'] as $eid) {
            $idInt = (int) $eid;
            if (isset($validIds[$idInt])) {
                $postedEvidenceIds[$idInt] = $idInt;
            }
        }
    }

    $suspects                    = $parsed;
    $selectedEvidenceIds         = array_values($postedEvidenceIds);
    $scenario['duration']        = $durationParam;
    $scenario['max_accusations'] = $accusationsParm;

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $updSc = $pdo->prepare(
                'UPDATE scenarios
                 SET duration = :duration,
                     max_accusations = :max_accusations
                 WHERE id = :id AND creator_id = :creator_id'
            );
            $updSc->execute([
                ':duration'        => $durationParam,
                ':max_accusations' => $accusationsParm,
                ':id'              => $scenarioId,
                ':creator_id'      => $authorId,
            ]);

            if ($hasSuspectEvidence) {
                $pdo->prepare(
                    'DELETE se FROM suspect_evidence se
                     INNER JOIN suspects s ON s.id = se.suspect_id
                     WHERE s.scenario_id = :sid'
                )->execute([':sid' => $scenarioId]);
            }
            $pdo->prepare('DELETE FROM suspects WHERE scenario_id = :sid')->execute([':sid' => $scenarioId]);

            $susIns = $pdo->prepare(
                'INSERT INTO suspects (scenario_id, name, portrait, alibi, statement, is_culprit, position)
                 VALUES (:sid, :name, :portrait, :alibi, :statement, :culprit, :pos)'
            );
            $seIns = $hasSuspectEvidence
                ? $pdo->prepare('INSERT INTO suspect_evidence (suspect_id, evidence_id) VALUES (:sus_id, :ev_id)')
                : null;

            foreach ($parsed as $idx => $s) {
                $susIns->execute([
                    ':sid'       => $scenarioId,
                    ':name'      => $s['name'],
                    ':portrait'  => $s['portrait'] !== '' ? $s['portrait'] : null,
                    ':alibi'     => $s['alibi'] !== '' ? $s['alibi'] : null,
                    ':statement' => $s['statement'] !== '' ? $s['statement'] : null,
                    ':culprit'   => $s['is_culprit'],
                    ':pos'       => $idx + 1,
                ]);
                $suspectId = (int) $pdo->lastInsertId();

                if ($seIns && $s['is_culprit'] === 1) {
                    foreach ($selectedEvidenceIds as $evId) {
                        $seIns->execute([':sus_id' => $suspectId, ':ev_id' => $evId]);
                    }
                }
            }

            $pdo->commit();

            if (isset($_POST['prev_step'])) {
                redirect('backend/pages/scenario-clues.php?id=' . $scenarioId);
            }
            if (isset($_POST['next_step']) && is_file(APP_ROOT . '/backend/pages/scenario-publish.php')) {
                redirect('backend/pages/scenario-publish.php?id=' . $scenarioId);
            }

            flash('success', 'Οι ύποπτοι και ο δράστης αποθηκεύτηκαν.');
            redirect('backend/pages/scenario-suspects.php?id=' . $scenarioId);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log($e->getMessage());
            $errors['db'] = 'Η αποθήκευση δεν ολοκληρώθηκε. Έλεγξε τη βάση δεδομένων.';
        }
    }
}

$pageTitle  = 'Επεξεργασία σεναρίου · Βήμα 4';
$activeNav  = 'scenarios';
$hasPublish = is_file(APP_ROOT . '/backend/pages/scenario-publish.php');

require APP_ROOT . '/backend/includes/header.php';
?>