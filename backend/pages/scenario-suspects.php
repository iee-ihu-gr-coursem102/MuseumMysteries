<?php
declare(strict_types=1);

/**
 * Editor: Βήμα 4 — Ύποπτοι, δράστης & στοιχεία ενοχής (Mockup 28)
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/review-feedback.php';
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
$portraits   = [];
$suspectsDir = APP_ROOT . '/frontend/img/suspects';
if (is_dir($suspectsDir)) {
    foreach (glob($suspectsDir . '/suspect-*.svg') ?: [] as $file) {
        $base = basename($file);
        $name = basename($file, '.svg');
        if (preg_match('/-full$/i', $name)) {
          continue;
        }
        $portraits[] = $name;
    }
    $portraits = array_values(array_unique($portraits));
    sort($portraits);
}

$portraitLabels = [
    'suspect-01' => 'Νεαρός',
    'suspect-02' => 'Νεαρή',
    'suspect-03' => 'Ηλικιωμένος',
    'suspect-04' => 'Ηλικιωμένη',
    'suspect-05' => 'Ψηλός λεπτός',
    'suspect-06' => 'Κοντόχοντρος',
    'suspect-07' => 'Γυναίκα με καπέλο',
    'suspect-08' => 'Άντρας με μουστάκι',
    'suspect-09' => 'Γυναίκα με μπούκλες',
    'suspect-10' => 'Άντρας με γένια',
];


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
    'SELECT id, name, occupation, image_ref AS portrait, alibi, statement, is_culprit
     FROM suspects
     WHERE scenario_id = :sid
     ORDER BY id ASC'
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
$dbSuspectIds = array_map('intval', array_filter(array_column($suspects, 'id')));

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
                'id'         => isset($item['id']) ? (int) $item['id'] : 0,
                'name'       => $name !== '' ? $name : ('Ύποπτος ' . (count($parsed) + 1)),
                'portrait'   => in_array($portrait, $portraits, true) ? $portrait : ($portraits[0] ?? ''),
                'alibi'      => $alibi,
                'statement'  => $statement,
                'is_culprit' => $isCulprit,
            ];
        }
    }

    if (count($parsed) < 3) {
        $errors['suspects'] = 'Χρειάζονται τουλάχιστον 3 ύποπτοι.';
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
            $existingIds = $dbSuspectIds;
            
            $keptIds = [];

            $susUpd = $pdo->prepare(
                'UPDATE suspects
                 SET name = :name,
                     image_ref = :portrait,
                     alibi = :alibi,
                     statement = :statement,
                     is_culprit = :culprit
                 WHERE id = :id AND scenario_id = :sid'
            );
            $susIns = $pdo->prepare(
                'INSERT INTO suspects (scenario_id, name, image_ref, alibi, statement, is_culprit)
                 VALUES (:sid, :name, :portrait, :alibi, :statement, :culprit)'
            );

            foreach ($parsed as $s) {
                if ($s['id'] > 0 && in_array($s['id'], $existingIds, true)) {
                    $susUpd->execute([
                        ':name'      => $s['name'],
                        ':portrait'  => $s['portrait'] !== '' ? $s['portrait'] : null,
                        ':alibi'     => $s['alibi'] !== '' ? $s['alibi'] : null,
                        ':statement' => $s['statement'] !== '' ? $s['statement'] : null,
                        ':culprit'   => $s['is_culprit'],
                        ':id'        => $s['id'],
                        ':sid'       => $scenarioId,
                    ]);
                    $suspectId = $s['id'];
                } else {
                    $susIns->execute([
                        ':sid'       => $scenarioId,
                        ':name'      => $s['name'],
                        ':portrait'  => $s['portrait'] !== '' ? $s['portrait'] : null,
                        ':alibi'     => $s['alibi'] !== '' ? $s['alibi'] : null,
                        ':statement' => $s['statement'] !== '' ? $s['statement'] : null,
                        ':culprit'   => $s['is_culprit'],
                    ]);
                    $suspectId = (int) $pdo->lastInsertId();
                }
                $keptIds[] = $suspectId;

                if ($hasSuspectEvidence) {
                    $pdo->prepare('DELETE FROM suspect_evidence WHERE suspect_id = :sus_id')
                        ->execute([':sus_id' => $suspectId]);
                    if ($s['is_culprit'] === 1) {
                        $seIns = $pdo->prepare(
                            'INSERT INTO suspect_evidence (suspect_id, evidence_id) VALUES (:sus_id, :ev_id)'
                        );
                        foreach ($selectedEvidenceIds as $evId) {
                            $seIns->execute([':sus_id' => $suspectId, ':ev_id' => $evId]);
                        }
                    }
                }
            }

            $removedIds = array_values(array_diff($existingIds, $keptIds));
            if (!empty($removedIds)) {
                $placeholders = implode(',', array_fill(0, count($removedIds), '?'));
                $params = array_merge([$scenarioId], $removedIds);
                $pdo->prepare("DELETE FROM suspects WHERE scenario_id = ? AND id IN ($placeholders)")
                    ->execute($params);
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

require APP_ROOT . '/backend/includes/header.php';
?>
<section class="scenario-editor">
    <header class="scenario-editor__bar">
    <h1 class="scenario-editor__title">
      Επεξεργασία σεναρίου
      <?php if ((string) ($scenario['title'] ?? '') !== ''): ?>
        <span class="scenario-editor__name">· <?= e($scenario['title']) ?></span>
      <?php endif; ?>
    </h1>
    <?php if ($savedAt !== null): ?>
      <p class="scenario-editor__saved">✓ Αποθηκεύτηκε <?= e($savedAt) ?></p>
    <?php endif; ?>
  </header>
  <?= review_feedback($scenarioId) ?>   <!-- #180: σχόλιο ελέγχου όταν το σενάριο επιστράφηκε -->

  <?php scenario_tabs($scenarioId, $isEscape, 4); ?>

  <form class="tabs-panel scenario-form suspects-form" method="post"
        action="<?= e(url('backend/pages/scenario-suspects.php?id=' . $scenarioId)) ?>">

    <div class="suspects-main">
      <?php if (!empty($errors)): ?>
        <div class="flash flash--error" role="alert">
          <?php foreach ($errors as $msg): ?>
            <p><?= e($msg) ?></p>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <section class="suspects-board paper paper--kraft">
        <header class="suspects-board__head">
          <div class="suspects-board__title-wrap">
            <h2 class="scenario-form__heading">ΟΙ ΥΠΟΠΤΟΙ</h2>
            <span class="suspects-board__rule">τουλάχιστον 3 ύποπτοι · μέγιστο 6</span>
          </div>
          <button type="button" class="btn btn--secondary btn--sm" id="add-suspect-btn">+ Ύποπτος</button>
        </header>

        <div class="suspects-grid" id="suspects-grid">
          <?php foreach ($suspects as $idx => $s): ?>
            
            <?php
              $portraitFile = (string) ($s['portrait'] ?? ''); 
              $portraitBase = preg_replace('/\.svg$/i', '', $portraitFile);
              $portraitUrl  = $portraitBase !== ''
                  ? url('frontend/img/suspects/' . $portraitBase . '.svg')
                  : url('frontend/img/suspects/suspect-01.svg');
              $isCulprit = (int) ($s['is_culprit'] ?? 0) === 1;
            ?>
            <article class="suspect-card polaroid paper paper--white<?= $isCulprit ? ' is-culprit' : '' ?>" data-suspect-index="<?= $idx ?>">
              <?= paperclip() ?>
              <?php if (!empty($s['id'])): ?>
                <input type="hidden" name="suspects[<?= $idx ?>][id]" value="<?= (int) $s['id'] ?>">
              <?php endif; ?>
              <button type="button" class="suspect-card__remove" aria-label="Αφαίρεση υπόπτου">✕</button>
              

              <figure class="suspect-card__photo">
                <img src="<?= e($portraitUrl) ?>" alt="<?= e((string) (($s['name'] ?? '') !== '' ? $s['name'] : 'Ύποπτος')) ?>">
                <?php if ($isCulprit): ?>
                  <span class="stamp suspect-card__stamp">ΔΡΑΣΤΗΣ</span>
                <?php endif; ?>
            </figure>

              <div class="field">
                <label class="visually-hidden" for="suspect-name-<?= $idx ?>">Όνομα</label>
                <input id="suspect-name-<?= $idx ?>" name="suspects[<?= $idx ?>][name]" type="text"
                       class="input input--sm suspect-card__field suspect-name-input" value="<?= e((string) ($s['name'] ?? '')) ?>"
                       placeholder="Όνομα υπόπτου">
              </div>

              <div class="field">
                <label for="suspect-portrait-<?= $idx ?>">Πορτρέτο</label>
                <select id="suspect-portrait-<?= $idx ?>" name="suspects[<?= $idx ?>][portrait]" class="input input--sm suspect-portrait-select">
                  <?php foreach ($portraits as $p): ?>
                    <?php $pBase = preg_replace('/\.svg$/i', '', $p); ?>
                    <option value="<?= e($pBase) ?>" data-src="<?= e(url('frontend/img/suspects/' . $pBase . '.svg')) ?>" <?= $pBase === $portraitBase ? 'selected' : '' ?>>
                      <?= e($portraitLabels[$pBase] ?? $pBase) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="field">
                <label for="suspect-alibi-<?= $idx ?>">Άλλοθι</label>
                <textarea id="suspect-alibi-<?= $idx ?>" name="suspects[<?= $idx ?>][alibi]"
                          class="input input--sm suspect-card__field suspect-alibi-input" rows="2"
                          placeholder="π.χ. Στην Όπερα, θεωρείο 12"><?= e((string) ($s['alibi'] ?? '')) ?></textarea>
              </div>

              <div class="field">
                <label for="suspect-statement-<?= $idx ?>">Κατάθεση</label>
                <textarea id="suspect-statement-<?= $idx ?>" name="suspects[<?= $idx ?>][statement]"
                          class="input input--sm suspect-card__field suspect-statement-input" rows="2"
                          placeholder="Τι κατέθεσε ο ύποπτος..."><?= e((string) ($s['statement'] ?? '')) ?></textarea>
              </div>

              <label class="suspect-card__culprit">
                <input type="radio" name="culprit_index" value="<?= $idx ?>" <?= $isCulprit ? 'checked' : '' ?>>
                <span>Δράστης</span>
              </label>
            </article>
          <?php endforeach; ?>
        </div>
      </section>

      <section class="suspects-evidence">
        <h2 class="scenario-form__heading">Ποια στοιχεία αποδεικνύουν την ενοχή;</h2>
        <p class="suspects-evidence__hint">Αυτά θα πρέπει να διαλέξει ο παίκτης στην παράταξη υπόπτων.</p>

        <?php if (empty($evidenceList)): ?>
          <p class="scenario-preview__note">Δεν έχουν καταχωρηθεί ακόμη στοιχεία στο Βήμα 3.</p>
        <?php else: ?>
          <div class="suspects-evidence__chips">
            <?php foreach ($evidenceList as $ev): ?>
              <?php
                $eid     = (int) $ev['id'];
                $label   = (string) ($ev['description'] !== '' ? $ev['description'] : ($ev['artifact_title'] ?? ('Στοιχείο #' . $eid)));
                $checked = in_array($eid, $selectedEvidenceIds, true);
              ?>
              <label class="chip chip--kraft suspect-evidence-chip">
                <input type="checkbox" name="evidence_ids[]" value="<?= $eid ?>" <?= $checked ? 'checked' : '' ?>>
                <span><?= e($label) ?></span>
              </label>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>

      <section class="suspects-limits scenario-form__grid">
        <div class="field">
          <label for="scenario-duration">Όριο χρόνου (λεπτά)</label>
          <input id="scenario-duration" name="duration" type="number" min="1" class="input"
                 value="<?= e($scenario['duration'] !== null ? (string) $scenario['duration'] : '') ?>"
                 placeholder="π.χ. 20">
        </div>

        <div class="field">
          <label for="scenario-accusations">Προσπάθειες κατηγορίας</label>
          <input id="scenario-accusations" name="max_accusations" type="number" min="1" max="5" class="input"
                 value="<?= e((string) ($scenario['max_accusations'] ?? 3)) ?>">
        </div>
      </section>
    </div>

    <aside class="scenario-preview" aria-label="Προεπισκόπηση παράταξης υπόπτων">
      <div class="scenario-preview__head">
        <p class="scenario-preview__heading">Προεπισκόπηση <small>έτσι το βλέπει ο παίκτης</small></p>
      </div>
      <div class="lineup lineup--preview" id="lineup-preview">
        <p class="lineup__plate">Παράταξη υπόπτων</p>
        <ol class="lineup__ruler" aria-hidden="true">
          <?php foreach ([200, 180, 160, 140, 120, 100] as $cm): ?>
            <li style="--cm: <?= $cm ?>"><span><?= $cm ?></span><span><?= $cm ?></span></li>
          <?php endforeach; ?>
        </ol>
        <ul class="lineup__list" id="lineup-stage"></ul>
      </div>
      <span class="btn btn--primary lineup-preview__cta">Κατηγόρησε ύποπτο</span>
    </aside>

    <footer class="scenario-form__foot">
      <button type="submit" name="prev_step" value="1" class="btn btn--secondary">← Πίσω</button>
      <span class="scenario-form__step">Βήμα 4 από 5</span>
      <button type="submit" name="next_step" value="1" class="btn btn--primary">Επόμενο →</button>
    </footer>
  </form>
</section>

<script src="<?= e(url('frontend/js/scenario-suspects.js?v=' . filemtime(APP_ROOT . '/frontend/js/scenario-suspects.js'))) ?>" defer></script>
<?php if (is_file(APP_ROOT . '/frontend/js/scenario-autosave.js')): ?>
  <script src="<?= url('frontend/js/scenario-autosave.js?v=' . filemtime(APP_ROOT . '/frontend/js/scenario-autosave.js')) ?>" defer></script>
<?php endif; ?>
<?php require APP_ROOT . '/backend/includes/footer.php'; ?>
