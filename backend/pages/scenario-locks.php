<?php
declare(strict_types=1);

/**
 * Editor: Βήμα 4 (escape room) — Λουκέτα, κωδικοί & χρονολογική σειρά (Mockup 29)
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
    'SELECT id, creator_id, title, type, story, duration, updated_at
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
$artifacts   = [];
$locks       = [
    ['code' => '', 'artifact_id' => 0, 'target' => ''],
    ['code' => '', 'artifact_id' => 0, 'target' => ''],
    ['code' => '', 'artifact_id' => 0, 'target' => ''],
];
$chronoItems = ['', '', '', ''];

try {
    $artStmt = $pdo->prepare(
        'SELECT e.artifact_id AS id, CONCAT("Έκθεμα ", e.position, " · ", a.title) AS title
           FROM evidence e
           JOIN artifacts a ON a.id = e.artifact_id
          WHERE e.scenario_id = :sid
          ORDER BY e.position'
    );
} catch (Throwable $e) {
    error_log($e->getMessage());
    $artifacts = [];
}

$hasLocksTable = false;
try {
    $chk = $pdo->query("SHOW TABLES LIKE 'scenario_locks'");
    $hasLocksTable = (bool) ($chk && $chk->fetchColumn());
} catch (Throwable $e) {
    $hasLocksTable = false;
}

if ($hasLocksTable) {
    try {
        $lkStmt = $pdo->prepare(
            'SELECT position, code, artifact_id, target_label
             FROM scenario_locks
             WHERE scenario_id = :sid
             ORDER BY position ASC, id ASC'
        );
        $lkStmt->execute([':sid' => $scenarioId]);
        $rows = $lkStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        if (!empty($rows)) {
            $locks = array_map(static fn(array $r): array => [
                'code'        => (string) ($r['code'] ?? ''),
                'artifact_id' => (int) ($r['artifact_id'] ?? 0),
                'target'      => (string) ($r['target_label'] ?? ''),
            ], $rows);
        }
    } catch (Throwable $e) {
        error_log($e->getMessage());
    }
}

$hasChronoTable = false;
try {
    $chk = $pdo->query("SHOW TABLES LIKE 'scenario_chronology'");
    $hasChronoTable = (bool) ($chk && $chk->fetchColumn());
} catch (Throwable $e) {
    $hasChronoTable = false;
}

if ($hasChronoTable) {
    try {
        $chStmt = $pdo->prepare(
            'SELECT position, label
             FROM scenario_chronology
             WHERE scenario_id = :sid
             ORDER BY position ASC, id ASC'
        );
        $chStmt->execute([':sid' => $scenarioId]);
        $chRows = $chStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        if (!empty($chRows)) {
            $chronoItems = array_pad(
                array_slice(array_map(static fn(array $r): string => (string) ($r['label'] ?? ''), $chRows), 0, 6),
                4,
                ''
            );
        }
    } catch (Throwable $e) {
        error_log($e->getMessage());
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $durationRaw   = trim((string) ($_POST['duration'] ?? ''));
    $durationParam = ($durationRaw !== '' && ctype_digit($durationRaw)) ? max(1, (int) $durationRaw) : null;

    $rawLocks    = is_array($_POST['locks'] ?? null) ? $_POST['locks'] : [];
    $parsedLocks = [];
    $validArtIds = array_flip(array_map(static fn(array $a): int => (int) $a['id'], $artifacts));

    foreach (array_slice(array_values($rawLocks), 0, 6) as $item) {
        if (!is_array($item)) {
            continue;
        }
        $code   = trim((string) ($item['code'] ?? ''));
        $artId  = (int) ($item['artifact_id'] ?? 0);
        $target = trim((string) ($item['target'] ?? ''));

        if ($code === '' && $artId === 0 && $target === '') {
            continue;
        }
        $parsedLocks[] = [
            'code'        => $code,
            'artifact_id' => isset($validArtIds[$artId]) ? $artId : null,
            'target'      => $target,
        ];
    }

    $rawChrono    = is_array($_POST['chrono'] ?? null) ? $_POST['chrono'] : [];
    $chronoItems  = array_pad(
        array_slice(array_map(static fn($v): string => trim((string) $v), $rawChrono), 0, 6),
        4,
        ''
    );
    $locks = !empty($parsedLocks)
        ? array_map(static fn(array $l): array => [
            'code'        => $l['code'],
            'artifact_id' => (int) ($l['artifact_id'] ?? 0),
            'target'      => $l['target'],
        ], $parsedLocks)
        : $locks;
    $scenario['duration'] = $durationParam;

    try {
        $pdo->beginTransaction();

        $updSc = $pdo->prepare(
            'UPDATE scenarios
             SET duration = :duration
             WHERE id = :id AND creator_id = :creator_id'
        );
        $updSc->execute([
            ':duration'   => $durationParam,
            ':id'         => $scenarioId,
            ':creator_id' => $authorId,
        ]);

        if ($hasLocksTable) {
        
            $pdo->prepare('DELETE FROM scenario_locks WHERE scenario_id = :sid')
                ->execute([':sid' => $scenarioId]);
            $lkIns = $pdo->prepare(
                'INSERT INTO scenario_locks (scenario_id, position, code, artifact_id, target_label)
                 VALUES (:sid, :pos, :code, :art_id, :target)'
            );
            foreach ($parsedLocks as $i => $l) {
                $lkIns->execute([
                    ':sid'    => $scenarioId,
                    ':pos'    => $i + 1,
                    ':code'   => $l['code'] !== '' ? $l['code'] : null,
                    ':art_id' => $l['artifact_id'],
                    ':target' => $l['target'] !== '' ? $l['target'] : null,
                ]);
            }
        }

        if ($hasChronoTable) {
            $pdo->prepare('DELETE FROM scenario_chronology WHERE scenario_id = :sid')
                ->execute([':sid' => $scenarioId]);
            $chIns = $pdo->prepare(
                'INSERT INTO scenario_chronology (scenario_id, position, label)
                 VALUES (:sid, :pos, :label)'
            );
            foreach ($chronoItems as $i => $label) {
                if ($label === '') {
                    continue;
                }
                $chIns->execute([
                    ':sid'   => $scenarioId,
                    ':pos'   => $i + 1,
                    ':label' => $label,
                ]);
            }
        }

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log($e->getMessage());
        $errors['db'] = 'Η αποθήκευση δεν ολοκληρώθηκε.';
    }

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

<section class="scenario-editor">
  <header class="scenario-editor__bar">
    <h1 class="scenario-editor__title">
      Επεξεργασία σεναρίου
      <?php if ((string) ($scenario['title'] ?? '') !== ''): ?>
        <span class="scenario-editor__name">· <?= e($scenario['title']) ?></span>
      <?php endif; ?>
    </h1>
    <div class="scenario-editor__meta">
      <?php if ($savedAt !== null): ?>
        <p class="scenario-editor__saved">✓ Αποθηκεύτηκε <?= e($savedAt) ?></p>
      <?php endif; ?>
      <span class="badge badge--author">Λειτουργία: Συγγραφέας</span>
    </div>
  </header>
  <?php
 $step1Done = (string) ($scenario['title'] ?? '') !== '';
 $step2Done = (string) ($scenario['story'] ?? '') !== '';
 $step3Done = !empty($artifacts);
  ?>

 
 <nav aria-label="Βήματα οδηγού σεναρίου">
   <ol class="tabs">
     <li><a class="tabs__tab" href="<?= e(url('backend/pages/scenario-edit.php?id=' . $scenarioId)) ?>">1 Τύπος<?= $step1Done ? ' ✓' : '' ?></a></li>
     <li>
       <?php if (is_file(APP_ROOT . '/backend/pages/scenario-story.php')): ?>
         <a class="tabs__tab" href="<?= e(url('backend/pages/scenario-story.php?id=' . $scenarioId)) ?>">2 Ιστορία<?= $step2Done ? ' ✓' : '' ?></a>       
        <?php else: ?>
         <span class="tabs__tab">2 Ιστορία<?= $step2Done ? ' ✓' : '' ?></span>
       <?php endif; ?>
     </li>
     <li>
       <?php if (is_file(APP_ROOT . '/backend/pages/scenario-clues.php')): ?>
         <a class="tabs__tab" href="<?= e(url('backend/pages/scenario-clues.php?id=' . $scenarioId)) ?>">3 Στοιχεία &amp; γρίφοι<?= $step3Done ? ' ✓' : '' ?></a>
       <?php else: ?>
         <span class="tabs__tab">3 Στοιχεία &amp; γρίφοι ✓</span>
       <?php endif; ?>
     </li>
     <li><span class="tabs__tab" aria-current="step">4 Λουκέτα</span></li>
     <li>
       <?php if (is_file(APP_ROOT . '/backend/pages/scenario-publish.php')): ?>
         <a class="tabs__tab" href="<?= e(url('backend/pages/scenario-publish.php?id=' . $scenarioId)) ?>">5 Δημοσίευση</a>
       <?php else: ?>
         <span class="tabs__tab">5 Δημοσίευση</span>
       <?php endif; ?>
     </li>
   </ol>
 </nav>

  <form class="tabs-panel scenario-form locks-form" method="post"
        action="<?= e(url('backend/pages/scenario-locks.php?id=' . $scenarioId)) ?>">
    <div class="locks-main">
       <?php if (!empty($errors)): ?>
        <div class="flash flash--error" role="alert">
          <?php foreach ($errors as $msg): ?>
            <p><?= e($msg) ?></p>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
      <section class="locks-board paper paper--kraft">
        <header class="locks-board__head">
          <div>
            <h2 class="scenario-form__heading">ΤΑ ΛΟΥΚΕΤΑ ΤΗΣ ΠΟΡΤΑΣ</h2>
            <p class="locks-board__hint">Για κάθε λουκέτο: ποιος είναι ο κωδικός και πού τον βρίσκει ο παίκτης.</p>
          </div>
          <button type="button" class="btn btn--secondary btn--sm" id="add-lock-btn">+ Λουκέτο</button>
        </header>

        <div class="locks-list" id="locks-list">
          <?php foreach ($locks as $idx => $lock): ?>
            <article class="lock-row paper paper--white" data-lock-index="<?= $idx ?>">
              <span class="lock-row__badge"><?= $idx + 1 ?></span>
              <div class="field">
                <label for="lock-code-<?= $idx ?>">Κωδικός</label>
                <input id="lock-code-<?= $idx ?>" name="locks[<?= $idx ?>][code]" type="text"
                       class="input input--sm lock-code-input" value="<?= e((string) ($lock['code'] ?? '')) ?>"
                       placeholder="π.χ. 1889">
              </div>
              <div class="field">
                <label for="lock-artifact-<?= $idx ?>">Κρύβεται στο</label>
                <select id="lock-artifact-<?= $idx ?>" name="locks[<?= $idx ?>][artifact_id]"
                        class="input input--sm input--select lock-artifact-select">
                  <option value="">— Επίλεξε έκθεμα —</option>
                  <?php foreach ($artifacts as $art): ?>
                    <option value="<?= (int) $art['id'] ?>" <?= (int) ($lock['artifact_id'] ?? 0) === (int) $art['id'] ? 'selected' : '' ?>>
                      <?= e((string) $art['title']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="field">
                <label for="lock-target-<?= $idx ?>">Τι πρέπει να βρει</label>
                <input id="lock-target-<?= $idx ?>" name="locks[<?= $idx ?>][target]" type="text"
                       class="input input--sm lock-target-input" value="<?= e((string) ($lock['target'] ?? '')) ?>"
                       placeholder="π.χ. χρονιά του πίνακα">
              </div>
              <button type="button" class="lock-row__remove" aria-label="Αφαίρεση λουκέτου">✕</button>
            </article>
          <?php endforeach; ?>
        </div>
      </section>

      <section class="locks-chronology paper paper--kraft">
        <h2 class="scenario-form__heading">Γρίφος βιτρίνας (προαιρετικός): σωστή χρονολογική σειρά</h2>
        <div class="locks-chrono-grid" id="chrono-list">
          <?php foreach ($chronoItems as $pos => $item): ?>
            <div class="field">
              <label for="chrono-<?= $pos ?>"><?= $pos + 1 ?>.</label>
              <input id="chrono-<?= $pos ?>" name="chrono[]" type="text" class="input input--sm"
                     value="<?= e((string) $item) ?>" placeholder="π.χ. Γέφυρα 1860">
            </div>
          <?php endforeach; ?>
        </div>

        <div class="field locks-duration">
          <label for="scenario-duration">Χρόνος (λεπτά)</label>
          <input id="scenario-duration" name="duration" type="number" min="1" class="input"
                 value="<?= e($scenario['duration'] !== null ? (string) $scenario['duration'] : '') ?>"
                 placeholder="30">
        </div>
      </section>
    </div>

    <aside class="scenario-preview" aria-label="Προεπισκόπηση πόρτας">
      <div class="scenario-preview__head">
        <p class="scenario-preview__heading">Προεπισκόπηση <small>έτσι το βλέπει ο παίκτης</small></p>
      </div>

      <div class="door-preview" id="door-preview">
        <span class="door-preview__timer" id="preview-timer">
          <?= $scenario['duration'] !== null ? e((string) $scenario['duration']) . ':00' : '30:00' ?>
        </span>
        <div class="door-preview__panel">
          <p class="door-preview__title">ΑΡΧΕΙΟ</p>
          <div class="door-preview__locks" id="door-locks-stage"></div>
        </div>
      </div>
    </aside>

    <footer class="scenario-form__foot">
      <button type="submit" name="prev_step" value="1" class="btn btn--secondary">← Πίσω</button>
      <span class="scenario-form__step">Βήμα 4 από 5</span>
      <button type="submit" name="next_step" value="1" class="btn btn--primary">Επόμενο →</button>
    </footer>
  </form>
</section>
<?php if (is_file(APP_ROOT . '/frontend/js/scenario-locks.js')): ?>
  <script src="<?= url('frontend/js/scenario-locks.js?v=' . filemtime(APP_ROOT . '/frontend/js/scenario-locks.js')) ?>" defer></script>
<?php endif; ?>
<?php require APP_ROOT . '/backend/includes/footer.php'; ?>