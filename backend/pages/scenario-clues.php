<?php
declare(strict_types=1);

/**
 * Editor: Βήμα 3 — Στοιχεία υπόθεσης & γρίφοι (Mockup 27)
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/review-feedback.php';
require_once APP_ROOT . '/backend/includes/scenario-tabs.php';
require_once __DIR__ . '/../europeana/client.php';
require_once APP_ROOT . '/backend/includes/metadata-corrections.php';

require_role('creator');
if (empty($_SESSION['collection_csrf_token'])) {
    $_SESSION['collection_csrf_token'] = bin2hex(random_bytes(32));
}
$authorId   = (int) current_user()['id'];
$scenarioId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($scenarioId <= 0) {
    flash('error', 'Πρέπει πρώτα να επιλέξεις ή να δημιουργήσεις σενάριο.');
    redirect('backend/pages/scenario-edit.php');
}

$pdo  = db();
$stmt = $pdo->prepare(
    'SELECT id, creator_id, title, type, updated_at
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
    flash('error', 'Δεν έχεις δικαίωμα επεξεργασίας αυτού του σεναρίου.');
    redirect('backend/pages/scenario-edit.php');
}

$savedAt = null;
if (!empty($row['updated_at'])) {
    $ts = strtotime((string) $row['updated_at']);
    if ($ts !== false) {
        $savedAt = saved_time($ts);           // ίδια μορφή με τα βήματα 1–2 (σήμερα 12:28 · χθες 18:40)
    }
}

$makeEmptyClue = static function (int $index): array {
    return [
        'title'           => 'Στοιχείο ' . $index,
        'europeana_url'   => '',
        'year'            => '',
        'place'           => '',
        'creator'         => '',
        'missing_year'    => false,
        'missing_place'   => false,
        'missing_creator' => false,
        'riddle'          => '',
        'answer'          => '',
        'variants'        => '',
        'hints'           => ['', '', ''],
        'in_mystery'      => '',
    ];
};

$extractEuropeanaId = static function (string $url): string {
    $url = trim($url);
    if ($url === '') {
        return '';
    }
    $path = parse_url($url, PHP_URL_PATH);
    if (!is_string($path) || $path === '') {
        return ltrim($url, '/');
    }
    if (preg_match('#/item/([^/]+/[^/]+)#i', $path, $m)) {
        return '/' . $m[1];
    }
    if (preg_match('#^/([^/]+/[^/]+)$#', $path, $m)) {
        return '/' . $m[1];
    }
    return $path;
};

$loadCluesFromDb = static function (PDO $pdo, int $scenarioId) use ($makeEmptyClue, $authorId): array {
    $clues = [];

    // Οι δικές του προτάσεις που περιμένουν έγκριση: φαίνονται στο πεδίο, αλλά δεν έχουν μπει ακόμα στο έκθεμα
    $pendingStmt = $pdo->prepare(
        "SELECT field_name, proposed_value FROM metadata_corrections
          WHERE artifact_id = :aid AND proposed_by = :uid AND status = 'pending'
            AND field_name IN ('date_text', 'place', 'creator')
          ORDER BY id"
    );

    $evStmt = $pdo->prepare(
        'SELECT e.id, e.description, e.artifact_id, e.position,
                a.europeana_id, a.title AS artifact_title, a.date_text, a.place, a.creator, a.source_url,
                a.image_url, sa.in_mystery
         FROM evidence e
         LEFT JOIN artifacts a ON a.id = e.artifact_id
         LEFT JOIN scenario_artifacts sa ON sa.scenario_id = e.scenario_id AND sa.artifact_id = e.artifact_id
         WHERE e.scenario_id = :sid
         ORDER BY e.position ASC, e.id ASC'
    );
    $evStmt->execute([':sid' => $scenarioId]);
    $evidenceRows = $evStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

    $pzStmt = $pdo->prepare(
        'SELECT id, type, prompt, position
         FROM puzzles
         WHERE scenario_id = :sid
         ORDER BY position ASC, id ASC'
    );
    $pzStmt->execute([':sid' => $scenarioId]);
    $puzzleRows = $pzStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

    $puzzlesByPos = [];
    $ansStmt      = $pdo->prepare(
        'SELECT answer_value, is_primary
         FROM puzzle_answers
         WHERE puzzle_id = :pid
         ORDER BY is_primary DESC, id ASC'
    );
    $hintStmt     = $pdo->prepare('SELECT hint_text FROM hints WHERE puzzle_id = :pid ORDER BY position ASC, id ASC');

    foreach ($puzzleRows as $pz) {
        $pid = (int) $pz['id'];
        $ansStmt->execute([':pid' => $pid]);
        $answers = array_column($ansStmt->fetchAll(PDO::FETCH_ASSOC) ?: [], 'answer_value');

        $hintStmt->execute([':pid' => $pid]);
        $hints = array_column($hintStmt->fetchAll(PDO::FETCH_ASSOC) ?: [], 'hint_text');
        while (count($hints) < 3) {
            $hints[] = '';
        }

        $puzzlesByPos[(int) $pz['position']] = [
            'riddle'   => (string) ($pz['prompt'] ?? ''),
            'answer'   => (string) ($answers[0] ?? ''),
            'variants' => implode(', ', array_slice($answers, 1)),
            'hints'    => array_slice($hints, 0, 3),
        ];
    }

    foreach ($evidenceRows as $i => $ev) {
        $pos     = (int) ($ev['position'] ?? ($i + 1));
        $pz      = $puzzlesByPos[$pos] ?? ['riddle' => '', 'answer' => '', 'variants' => '', 'hints' => ['', '', '']];
        $hasId   = !empty($ev['europeana_id']);
        $year    = (string) ($ev['date_text'] ?? '');
        $place   = (string) ($ev['place'] ?? '');
        $creator = (string) ($ev['creator'] ?? '');
        $missingYear    = $hasId && $year === '';
        $missingPlace   = $hasId && $place === '';
        $missingCreator = $hasId && $creator === '';

        $pending = [];
        if (!empty($ev['artifact_id'])) {
            $pendingStmt->execute([':aid' => (int) $ev['artifact_id'], ':uid' => $authorId]);
            foreach ($pendingStmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $p) {
                $pending[$p['field_name']] = (string) $p['proposed_value'];
            }
        }
        if ($missingYear && isset($pending['date_text'])) { $year = $pending['date_text']; }
        if ($missingPlace && isset($pending['place'])) { $place = $pending['place']; }
        if ($missingCreator && isset($pending['creator'])) { $creator = $pending['creator']; }

        $clues[] = [
            'title'           => (string) ($ev['description'] !== '' ? $ev['description'] : ($ev['artifact_title'] ?? ('Στοιχείο ' . ($i + 1)))),
            // Σύνδεσμος Europeana από το europeana_id· το source_url είναι σελίδα του μουσείου και έδινε άλλο id,
            // οπότε κάθε αποθήκευση έφτιαχνε νέο (διπλό) έκθεμα χωρίς τις διορθώσεις του
            'europeana_url'   => $hasId ? 'https://www.europeana.eu/item' . $ev['europeana_id'] : (string) ($ev['source_url'] ?? ''),
            'image_url'       => (string) ($ev['image_url'] ?? ''),
            'year'            => $year,
            'place'           => $place,
            'creator'         => $creator,
            'missing_year'    => $missingYear,
            'missing_place'   => $missingPlace,
            'missing_creator' => $missingCreator,
            'pending_meta'    => $pending !== [],
            'riddle'          => $pz['riddle'],
            'answer'          => $pz['answer'],
            'variants'        => $pz['variants'],
            'hints'           => $pz['hints'],
            'in_mystery'      => (string) ($ev['in_mystery'] ?? ''),
        ];
    }

    while (count($clues) < 3) {
        $clues[] = $makeEmptyClue(count($clues) + 1);
    }

    return array_slice($clues, 0, 6);
};

$clues = $loadCluesFromDb($pdo, $scenarioId);

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $isAutosave = !empty($_POST['autosave']);
    $rawClues   = $_POST['clues'] ?? [];
    $parsed     = [];

    if (is_array($rawClues)) {
        foreach (array_slice(array_values($rawClues), 0, 6) as $idx => $item) {
            if (!is_array($item)) {
                continue;
            }
            $hintsRaw = $item['hints'] ?? [];
            $hints    = [
                trim((string) ($hintsRaw[0] ?? '')),
                trim((string) ($hintsRaw[1] ?? '')),
                trim((string) ($hintsRaw[2] ?? '')),
            ];
            $parsed[] = [
                'title'         => trim((string) ($item['title'] ?? '')) !== '' ? trim((string) $item['title']) : ('Στοιχείο ' . ($idx + 1)),
                'europeana_url' => trim((string) ($item['europeana_url'] ?? '')),
                'year'          => trim((string) ($item['year'] ?? '')),
                'place'         => trim((string) ($item['place'] ?? '')),
                'creator'       => trim((string) ($item['creator'] ?? '')),
                'riddle'        => trim((string) ($item['riddle'] ?? '')),
                'answer'        => trim((string) ($item['answer'] ?? '')),
                'variants'      => trim((string) ($item['variants'] ?? '')),
                'hints'         => $hints,
                'in_mystery'    => trim((string) ($item['in_mystery'] ?? '')),
            ];
        }
    }

    while (count($parsed) < 3) {
        $parsed[] = $makeEmptyClue(count($parsed) + 1);
    }

    // Το πρόχειρο αποθηκεύεται πάντα, ακόμα και μισό: στοιχείο χωρίς έκθεμα μένει με artifact_id NULL
    // (migration 005). Το αν λείπει έκθεμα ελέγχεται στη Δημοσίευση (βήμα 5, #78).
    try {
        $pdo->beginTransaction();
        $pdo->prepare('DELETE FROM evidence WHERE scenario_id = :sid')->execute([':sid' => $scenarioId]);
        $pdo->prepare('DELETE FROM puzzles WHERE scenario_id = :sid')->execute([':sid' => $scenarioId]);
        // Και τα εκθέματα του σεναρίου: αλλιώς ένα έκθεμα που άλλαξε μένει συνδεδεμένο με το σενάριο
        $pdo->prepare('DELETE FROM scenario_artifacts WHERE scenario_id = :sid')->execute([':sid' => $scenarioId]);

        $artUpsert = $pdo->prepare(
            'INSERT INTO artifacts (europeana_id, title, date_text, place, creator, source_url, image_url)
             VALUES (:europeana_id, :title, :date_text, :place, :creator, :source_url, :image_url)
             ON DUPLICATE KEY UPDATE
               title = COALESCE(NULLIF(title, ""), VALUES(title)),
               date_text = COALESCE(NULLIF(date_text, ""), VALUES(date_text)),
               place = COALESCE(NULLIF(place, ""), VALUES(place)),
               creator = COALESCE(NULLIF(creator, ""), VALUES(creator)),
               source_url = COALESCE(NULLIF(source_url, ""), VALUES(source_url)),
               image_url = COALESCE(NULLIF(image_url, ""), VALUES(image_url)),
               id = LAST_INSERT_ID(id)'
        );
        // Το έκθεμα είναι κοινό για όλα τα σενάρια: γεμίζει μόνο από την Europeana και δεν αλλάζει τιμές που υπάρχουν.
        // Ό,τι συμπληρώνει ο Συγγραφέας (χρονιά, τόπος, δημιουργός) γίνεται πρόταση διόρθωσης για τον admin.
        $artCurrent = $pdo->prepare('SELECT date_text, place, creator FROM artifacts WHERE id = :id');
        $proposals  = [];
        $scArtIns = $pdo->prepare(
            'INSERT INTO scenario_artifacts (scenario_id, artifact_id, in_mystery) VALUES (:sid, :aid, :im)
             ON DUPLICATE KEY UPDATE in_mystery = VALUES(in_mystery)'
        );
        $evIns     = $pdo->prepare('INSERT INTO evidence (scenario_id, description, artifact_id, position) VALUES (:sid, :desc, :aid, :pos)');
        $pzIns     = $pdo->prepare('INSERT INTO puzzles (scenario_id, type, prompt, position, points) VALUES (:sid, :type, :prompt, :pos, 100)');
        $ansIns    = $pdo->prepare('INSERT INTO puzzle_answers (puzzle_id, answer_value, is_primary) VALUES (:pid, :ans, :primary)');
        $hintIns   = $pdo->prepare('INSERT INTO hints (puzzle_id, hint_text, point_cost, position) VALUES (:pid, :hint, :cost, :pos)');
        $unlockIns = $pdo->prepare('INSERT INTO puzzle_unlocks (puzzle_id, evidence_id) VALUES (:pid, :eid)');

        foreach ($parsed as $idx => $clue) {
            $pos        = $idx + 1;
            $artifactId = null;
            $recordId   = $extractEuropeanaId($clue['europeana_url']);

            if ($recordId !== '') {
                $record = null;
                try {
                    $record = europeana_record($recordId)['artifact'] ?? null;
                } catch (Throwable $e) {
                    error_log($e->getMessage());   // χωρίς Europeana κρατάμε ό,τι έγραψε ο συγγραφέας
                }
                $recTitle   = (string) ($record['title'] ?? '') !== '' ? (string) $record['title'] : $clue['title'];
                $recYear    = (string) ($record['date_text'] ?? '');
                $recPlace   = (string) ($record['place'] ?? '');
                $recCreator = (string) ($record['creator'] ?? '');
                $recImage   = (string) ($record['image_url'] ?? '');

                $artUpsert->execute([
                    ':europeana_id' => $recordId,
                    ':title'        => $recTitle,
                    ':date_text'    => $recYear !== '' ? $recYear : null,
                    ':place'        => $recPlace !== '' ? $recPlace : null,
                    ':creator'      => $recCreator !== '' ? $recCreator : null,
                    ':source_url'   => $clue['europeana_url'],
                    ':image_url'    => $recImage !== '' ? $recImage : null,
                ]);
                $artifactId = (int) $pdo->lastInsertId();

                $artCurrent->execute([':id' => $artifactId]);
                $current = $artCurrent->fetch(PDO::FETCH_ASSOC) ?: [];
                foreach (['date_text' => 'year', 'place' => 'place', 'creator' => 'creator'] as $field => $key) {
                    if ($clue[$key] !== '' && trim((string) ($current[$field] ?? '')) === '') {
                        $proposals[] = ['artifact_id' => $artifactId, 'europeana_id' => $recordId, 'field' => $field, 'value' => $clue[$key]];
                    }
                }

                $scArtIns->execute([':sid' => $scenarioId, ':aid' => $artifactId, ':im' => $clue['in_mystery'] !== '' ? $clue['in_mystery'] : null]);
            }

            $evIns->execute([
                ':sid'  => $scenarioId,
                ':desc' => $clue['title'],
                ':aid'  => $artifactId,
                ':pos'  => $pos,
            ]);
            $evidenceId = (int) $pdo->lastInsertId();

            if ($clue['riddle'] !== '' || $clue['answer'] !== '') {
                $pzIns->execute([
                    ':sid'    => $scenarioId,
                    ':type'   => 'text',
                    ':prompt' => $clue['riddle'],
                    ':pos'    => $pos,
                ]);
                $puzzleId = (int) $pdo->lastInsertId();
                $unlockIns->execute([':pid' => $puzzleId, ':eid' => $evidenceId]);

                $answers = $clue['answer'] !== '' ? [$clue['answer']] : [];
                if ($clue['variants'] !== '') {
                    foreach (explode(',', $clue['variants']) as $v) {
                        $v = trim($v);
                        if ($v !== '') {
                            $answers[] = $v;
                        }
                    }
                }
                foreach ($answers as $n => $ansText) {
                    $ansIns->execute([':pid' => $puzzleId, ':ans' => $ansText, ':primary' => $n === 0 ? 1 : 0]);
                }

                $hintPos = 1;
                foreach ($clue['hints'] as $hintText) {
                    if ($hintText === '') {
                        continue;
                    }
                    $hintIns->execute([':pid' => $puzzleId, ':hint' => $hintText, ':cost' => [1 => 20, 2 => 30, 3 => 50][$hintPos] ?? 50, ':pos' => $hintPos++]);
                }
            }
        }

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log($e->getMessage());

        // Στο autosave επιστρέφουμε JSON σφάλματος χωρίς flash/redirect
        if ($isAutosave) {
            http_response_code(500);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'error' => 'Η αποθήκευση δεν έγινε.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        flash('error', 'Η αποθήκευση δεν έγινε. Δοκίμασε ξανά.');
        redirect('backend/pages/scenario-clues.php?id=' . $scenarioId);
    }

    // Στο autosave δεν βάζουμε flash() ούτε κάνουμε redirect για να μη μαζεύονται μηνύματα.
    // Ούτε στέλνουμε προτάσεις διόρθωσης: θα έφευγαν μισογραμμένες τιμές καθώς πληκτρολογεί.
    if ($isAutosave) {
        http_response_code(204);
        exit;
    }

    // Προτάσεις διόρθωσης για ό,τι έλειπε από την Europeana: περνούν στο έκθεμα μόνο με έγκριση του admin
    $sentProposals = 0;
    $samePending = $pdo->prepare(
        "SELECT id, proposed_value FROM metadata_corrections
          WHERE artifact_id = :aid AND proposed_by = :uid AND field_name = :field AND status = 'pending'
          ORDER BY id DESC LIMIT 1"
    );
    $updPending = $pdo->prepare('UPDATE metadata_corrections SET proposed_value = :val WHERE id = :id');
    foreach ($proposals as $prop) {
        try {
            $value = metadata_validate_correction($prop['field'], $prop['value']);
            $samePending->execute([':aid' => $prop['artifact_id'], ':uid' => $authorId, ':field' => $prop['field']]);
            $existing = $samePending->fetch(PDO::FETCH_ASSOC);
            if ($existing) {
                // Άλλαξε την πρότασή του πριν την ελέγξει ο admin: ενημερώνουμε την ίδια, όχι νέα
                if ((string) $existing['proposed_value'] !== $value) {
                    $updPending->execute([':val' => $value, ':id' => (int) $existing['id']]);
                    $sentProposals++;
                }
                continue;
            }
            metadata_submit_correction($authorId, $prop['europeana_id'], $prop['field'], $value);
            $sentProposals++;
        } catch (InvalidArgumentException $e) {
            // ίδια τιμή με την υπάρχουσα ή μη έγκυρη: δεν στέλνεται
        } catch (Throwable $e) {
            error_log($e->getMessage());
        }
    }
    if ($sentProposals > 0) {
        flash('info', $sentProposals === 1
            ? 'Η συμπλήρωση στάλθηκε στον διαχειριστή για έγκριση. Θα εμφανιστεί στο έκθεμα μόλις εγκριθεί.'
            : "Οι {$sentProposals} συμπληρώσεις στάλθηκαν στον διαχειριστή για έγκριση. Θα εμφανιστούν στο έκθεμα μόλις εγκριθούν.");
    }

    if (isset($_POST['prev_step'])) {
        redirect('backend/pages/scenario-story.php?id=' . $row['id']);
    }

    if (isset($_POST['next_step'])) {
        $nextPage = $row['type'] === 'escape_room'
            ? 'backend/pages/scenario-locks.php'
            : 'backend/pages/scenario-suspects.php';

        // Guard μέχρι να υλοποιηθούν οι σελίδες του Βήματος 4 (#166 / locks) ώστε να μην προκύπτει 404
        if (is_file(APP_ROOT . '/' . $nextPage)) {
            redirect($nextPage . '?id=' . $row['id']);
        }

        flash('info', 'Το Βήμα 4 δεν είναι ακόμη διαθέσιμο.');
        redirect('backend/pages/scenario-clues.php?id=' . $row['id']);
    }

    

    flash('success', 'Τα στοιχεία και οι γρίφοι αποθηκεύτηκαν στη βάση δεδομένων.');
    redirect('backend/pages/scenario-clues.php?id=' . $row['id']);
}

$pageTitle = 'Επεξεργασία σεναρίου · Βήμα 3';
$activeNav = 'scenarios';
$isEscape  = $row['type'] === 'escape_room';

require APP_ROOT . '/backend/includes/header.php';
?>

<section class="scenario-editor">
  <header class="scenario-editor__bar">
    <h1 class="scenario-editor__title">
      Επεξεργασία σεναρίου
      <?php if ((string) $row['title'] !== ''): ?><span class="scenario-editor__name">· <?= e((string) $row['title']) ?></span><?php endif; ?>
    </h1>
    <?php if ($savedAt !== null): ?>
      <p class="scenario-editor__saved" data-autosave-status>✓ Αποθηκεύτηκε <?= e($savedAt) ?></p>
    <?php else: ?>
      <p class="scenario-editor__saved" data-autosave-status hidden></p>
    <?php endif; ?>
  </header>

  <?= review_feedback($scenarioId) ?>   <!-- #180: σχόλιο ελέγχου όταν το σενάριο επιστράφηκε -->

  <?php scenario_tabs((int) $row['id'], $isEscape, 3); ?>

  <form class="tabs-panel scenario-form clues-form" method="post"
        action="<?= e(url('backend/pages/scenario-clues.php?id=' . $row['id'])) ?>"
        data-autosave-form
        data-search-url="<?= e(url('backend/europeana/search.php')) ?>"
        data-collection-url="<?= e(url('backend/api/save-collection.php')) ?>"
        data-check-answer-url="<?= e(url('backend/api/check-answer.php')) ?>"
        data-collection-token="<?= e($_SESSION['collection_csrf_token']) ?>">

    <div class="clues-layout">
      <!-- Αριστερή στήλη: Αναζήτηση στο Europeana -->
      <aside class="clues-archive paper paper--white" aria-label="Αναζήτηση στο Europeana">
        <h2 class="clues-archive__title">ΑΝΑΖΗΤΗΣΗ ΣΤΟ EUROPEANA</h2>

        <div class="field clues-archive__search-row">
          <label for="archive-search" class="visually-hidden">Αναζήτηση</label>
          <input id="archive-search" type="search" class="input input--sm" value="Paris 1890" placeholder="π.χ. Paris 1890">
          <button type="button" class="btn btn--secondary btn--sm" id="archive-search-btn">Αναζήτηση</button>
        </div>

        <div class="clues-archive__filters">
          <select id="archive-type" class="input input--sm" aria-label="Τύπος μέσου">
            <option value="IMAGE" selected>Εικόνες</option>
            <option value="">Όλα</option>
          </select>
          <select id="archive-era" class="input input--sm" aria-label="Χρονική περίοδος">
            <option value="1880-1900" selected>1880-1900</option>
            <option value="all">Όλες</option>
          </select>
          <label class="clues-archive__check">
            <input type="checkbox" id="archive-full" checked> πλήρη
          </label>
        </div>

        <div class="clues-archive__empty" id="collection-empty" hidden>
          <p id="collection-count">Η συλλογή σου είναι άδεια.</p>
          <a class="btn btn--secondary btn--sm" href="<?= e(url('backend/pages/archive.php')) ?>">Μετάβαση στο Αρχείο</a>
          <button type="button" class="btn btn--secondary btn--sm" id="reload-collection-btn">Η συλλογή μου</button>
        </div>


        <div class="clues-archive__grid" id="archive-presets" aria-live="polite"></div>
        <p class="clues-archive__status" id="archive-status" role="status" aria-live="polite" hidden></p>

        <div class="field clues-archive__url">
          <label for="clue-europeana-url">Σύνδεσμος Europeana (URL)</label>
          <input id="clue-europeana-url" type="url" class="input input--sm" placeholder="https://www.europeana.eu/...">
        </div>
      </aside>

      <button type="button" class="btn btn--secondary clues-mobile-picker-btn" id="open-archive-drawer-btn">
        Διάλεξε έκθεμα
      </button>


      <!-- Δεξιά κύρια περιοχή: Στοιχεία υπόθεσης & φόρμα γρίφου -->
      <div class="clues-main">
        <div class="clues-top">
          <h2 class="scenario-form__heading">
            ΣΤΟΙΧΕΙΑ ΥΠΟΘΕΣΗΣ <small class="story-heading__sub" id="clues-count-label"><?= count($clues) ?> από 3–6</small>
          </h2>
        </div>

        <div class="clues-slots-wrap">
          <div class="clues-slots" id="clues-slots" role="tablist" aria-label="Λίστα στοιχείων">
            <?php foreach ($clues as $idx => $clue): ?>
              <div class="clue-slot-item" data-slot-wrap="<?= $idx ?>" data-thumb="<?= e((string) ($clue['image_url'] ?? '')) ?>">
                <button type="button"
                        class="clue-slot<?= $idx === 0 ? ' is-active' : '' ?>"
                        data-clue-index="<?= $idx ?>"
                        role="tab"
                        aria-selected="<?= $idx === 0 ? 'true' : 'false' ?>">
                  <span class="clue-slot__box" aria-hidden="true"></span>
                </button>
                <span class="clue-slot__label">
                  <span class="clue-slot__num"><?= ($idx + 1) ?>.</span>
                  <span class="clue-slot__name"><?= e($clue['title']) ?></span>
                </span>
              </div>
            <?php endforeach; ?>
          </div>

          <button type="button" class="clue-add-card" id="add-clue-btn" aria-label="Προσθήκη στοιχείου">+</button>
        </div>

        <div id="clue-editors">
          <?php foreach ($clues as $idx => $clue): ?>
            <fieldset class="clue-editor paper paper--white<?= $idx !== 0 ? ' is-hidden' : '' ?>" data-clue-panel="<?= $idx ?>">
              <legend class="clue-editor__legend">
                Στοιχείο <?= ($idx + 1) ?><?php if ($clue['title'] !== 'Στοιχείο ' . ($idx + 1)): ?> · <span data-clue-heading-title="<?= $idx ?>"><?= e($clue['title']) ?></span><?php endif; ?>
                <span class="clue-editor__tools">
                  <!-- ΕΔ-17 (#106): αλλαγή σειράς· αποθηκεύεται με τη σειρά που φαίνεται -->
                  <button type="button" class="clue-editor__tool" data-move-clue="-1" aria-label="Μετακίνηση αριστερά" title="Μετακίνηση αριστερά">←</button>
                  <button type="button" class="clue-editor__tool" data-move-clue="1" aria-label="Μετακίνηση δεξιά" title="Μετακίνηση δεξιά">→</button>
                  <button type="button" class="clue-editor__tool clue-editor__remove" data-remove-clue="<?= $idx ?>" aria-label="Διαγραφή στοιχείου <?= ($idx + 1) ?>" title="Διαγραφή">✕</button>
                </span>
              </legend>

              <?php $hasMissingMeta = !empty($clue['missing_year']) || !empty($clue['missing_place']) || !empty($clue['missing_creator']); ?>
              <div class="clue-year-banner" <?= !$hasMissingMeta ? 'hidden' : '' ?> data-missing-banner="<?= $idx ?>">
                <span class="clue-year-banner__text">
                  <span aria-hidden="true">⚠</span> Λείπουν στοιχεία από τη Europeana. Συμπλήρωσέ τα:
                  <small class="clue-year-banner__note"><?= !empty($clue['pending_meta']) ? 'Σε αναμονή έγκρισης από τον διαχειριστή.' : 'Θα σταλούν για έγκριση στον διαχειριστή.' ?></small>
                </span>
                <input id="clue-year-<?= $idx ?>" name="clues[<?= $idx ?>][year]" type="text"
                       class="input input--sm clue-year-input" value="<?= e($clue['year']) ?>" placeholder="Χρονιά" <?= empty($clue['missing_year']) ? 'hidden' : '' ?>>
                <input id="clue-place-<?= $idx ?>" name="clues[<?= $idx ?>][place]" type="text"
                       class="input input--sm clue-place-input" value="<?= e($clue['place']) ?>" placeholder="Τόπος" <?= empty($clue['missing_place']) ? 'hidden' : '' ?>>
                <input id="clue-creator-<?= $idx ?>" name="clues[<?= $idx ?>][creator]" type="text"
                       class="input input--sm clue-creator-input" value="<?= e($clue['creator']) ?>" placeholder="Δημιουργός" <?= empty($clue['missing_creator']) ? 'hidden' : '' ?>>
              </div>

              <div class="scenario-form__grid">
                <div class="field">
                  <label for="clue-title-<?= $idx ?>">Τίτλος αντικειμένου <span class="req" aria-hidden="true">*</span></label>
                  <input id="clue-title-<?= $idx ?>" name="clues[<?= $idx ?>][title]" type="text"
                         class="input clue-title-input" data-clue-idx="<?= $idx ?>"
                         value="<?= e($clue['title']) ?>" placeholder="π.χ. Χάρτης του Παρισιού">
                </div>

                <div class="field">
                  <label for="clue-url-<?= $idx ?>">Σύνδεσμος Europeana</label>
                  <input id="clue-url-<?= $idx ?>" name="clues[<?= $idx ?>][europeana_url]" type="text"
                         class="input clue-url-input" data-clue-idx="<?= $idx ?>"
                         value="<?= e($clue['europeana_url']) ?>" placeholder="https://www.europeana.eu/...">
                </div>

                <div class="field scenario-form__full">
                  <label for="clue-riddle-<?= $idx ?>">Γρίφος (ερώτηση) <span class="req" aria-hidden="true">*</span></label>
                  <input id="clue-riddle-<?= $idx ?>" name="clues[<?= $idx ?>][riddle]" type="text"
                         class="input" value="<?= e($clue['riddle']) ?>" placeholder="Σε ποια συνοικία βρίσκεται το ατελιέ στον χάρτη;">
                </div>

                <div class="field">
                  <label for="clue-answer-<?= $idx ?>">Σωστή απάντηση <span class="req" aria-hidden="true">*</span></label>

                  <!-- Μικρός wrapper ώστε το input και το κουμπί να κάθονται δίπλα-δίπλα -->
                  <div class="field__inline">
                    <input id="clue-answer-<?= $idx ?>" name="clues[<?= $idx ?>][answer]" type="text"
                          class="input" value="<?= e($clue['answer']) ?>" placeholder="Μονμάρτρη">

                    <!-- Κουμπί δοκιμής: type="button" για να μην κάνει submit τη φόρμα του σεναρίου -->
                    <button type="button" class="btn btn--secondary btn--sm" data-test-answer>
                      Δοκίμασε
                    </button>
                  </div>

                  <!-- Κρυφό κουτί δοκιμής: ανοίγει μόνο όταν πατηθεί το «Δοκίμασε» -->
                  <div class="answer-test" hidden>
                    <input type="text" class="input" placeholder="Γράψε δοκιμαστική απάντηση…" data-test-given>
                    <button type="button" class="btn btn--primary btn--sm" data-test-submit>Έλεγχος</button>
                    <span class="answer-test__result" role="status" aria-live="polite"></span>
                  </div>
                </div>

                <div class="field scenario-form__wide">
                  <label for="clue-variants-<?= $idx ?>">Δεκτές και παραλλαγές <small class="field__hint">χωρισμένες με κόμμα · κεφαλαία και τόνοι δεν μετράνε</small></label>
                  <input id="clue-variants-<?= $idx ?>" name="clues[<?= $idx ?>][variants]" type="text"
                         class="input" value="<?= e($clue['variants']) ?>" placeholder="montmartre, μονμαρτη">
                </div>

                <div class="field scenario-form__full">
                  <span class="field__label">Hints (έως 3)</span>
                  <div class="clues-hints">
                    <input name="clues[<?= $idx ?>][hints][0]" type="text" class="input"
                           value="<?= e($clue['hints'][0] ?? '') ?>" placeholder="Hint 1">
                    <input name="clues[<?= $idx ?>][hints][1]" type="text" class="input"
                           value="<?= e($clue['hints'][1] ?? '') ?>" placeholder="Hint 2">
                    <input name="clues[<?= $idx ?>][hints][2]" type="text" class="input"
                           value="<?= e($clue['hints'][2] ?? '') ?>" placeholder="+ hint">
                  </div>
                </div>

                <div class="field scenario-form__full">
                  <label for="clue-mystery-<?= $idx ?>">Στο μυστήριο (τι αποδεικνύει το στοιχείο)</label>
                  <textarea id="clue-mystery-<?= $idx ?>" name="clues[<?= $idx ?>][in_mystery]"
                            class="input" rows="2" placeholder="Τι αποδεικνύει αυτό το στοιχείο στην υπόθεση..."><?= e($clue['in_mystery']) ?></textarea>
                </div>
              </div>
            </fieldset>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <footer class="scenario-form__foot">
      <button type="submit" name="prev_step" value="1" class="btn btn--secondary">← Πίσω</button>
      <span class="scenario-form__step">Βήμα 3 από 5</span>
      <button type="submit" name="next_step" value="1" class="btn btn--primary">Επόμενο →</button>
    </footer>
  </form>

  <!-- #189: κοινό modal επιβεβαίωσης διαγραφής στοιχείου (styleguide 11), το κείμενο το γράφει το scenario-clues.js -->
  <dialog class="modal paper paper--aged" id="remove-clue-modal" aria-labelledby="remove-clue-title" aria-describedby="remove-clue-desc">
    <h2 id="remove-clue-title">Διαγραφή στοιχείου</h2>
    <p id="remove-clue-desc">Να διαγραφεί το στοιχείο;</p>
    <div class="modal__actions">
      <button class="btn btn--secondary" type="button" data-modal-cancel autofocus>Ακύρωση</button>
      <button class="btn btn--primary" type="button" id="remove-clue-confirm">Διαγραφή</button>
    </div>
  </dialog>
</section>

<script src="<?= url('frontend/js/scenario-clues.js') ?>" defer></script>
<script src="<?= e(url('frontend/js/scenario-autosave.js')) ?>?v=<?= filemtime(APP_ROOT . '/frontend/js/scenario-autosave.js') ?>" defer></script>

<?php require APP_ROOT . '/backend/includes/footer.php'; ?>
