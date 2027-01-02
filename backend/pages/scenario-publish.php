<?php
declare(strict_types=1);

/**
 * Editor: Βήμα 5 — Έλεγχος και υποβολή (#78)
 * Mockup 30 · ΕΔ-10, ΕΔ-12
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
    'SELECT id, creator_id, title, type, difficulty, duration, era, story, solution,
            cover_image, publication_status, visibility, updated_at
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
    "SELECT COUNT(*)
     FROM evidence e
     INNER JOIN artifacts a ON a.id = e.artifact_id
     WHERE e.scenario_id = :sid AND (a.date_text IS NULL OR TRIM(a.date_text) = '')"
);
$missingYearStmt->execute([':sid' => $scenarioId]);
$missingYearsCount = (int) $missingYearStmt->fetchColumn();

$suspectsCount = 0;
$culpritCount  = 0;
$locksCount     = 0;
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
} else {
    try {
        $lockStmt = $pdo->prepare('SELECT COUNT(*) FROM locks WHERE scenario_id = :sid');
        $lockStmt->execute([':sid' => $scenarioId]);
        $locksCount = (int) $lockStmt->fetchColumn();
    } catch (Throwable $e) {
        $locksCount = 0;
    }
}

$hasBasics   = trim((string) ($scenario['title'] ?? '')) !== '' && trim((string) ($scenario['era'] ?? '')) !== '';
$hasStory    = trim((string) ($scenario['story'] ?? '')) !== '';
$hasSolution = trim((string) ($scenario['solution'] ?? '')) !== '';
$hasClues    = $evidenceCount >= 3;
$hasCulprit  = $isEscape || $culpritCount >= 1;
$hasLocks    = !$isEscape || $locksCount >= 1;

$missingReasons = [];
if (!$hasBasics) {
    $missingReasons[] = 'λείπουν βασικά στοιχεία (τίτλος ή εποχή)';
}
if (!$hasStory) {
    $missingReasons[] = 'δεν έχει συμπληρωθεί ιστορία';
}
if (!$hasClues) {
    $missingReasons[] = 'λιγότερα από 3 στοιχεία (' . $evidenceCount . '/3)';
}
if (!$hasSolution) {
    $missingReasons[] = 'δεν έχει συμπληρωθεί λύση';
}
if (!$hasCulprit) {
    $missingReasons[] = 'δεν έχει οριστεί δράστης';
}
if (!$hasLocks) {
    $missingReasons[] = 'δεν έχουν οριστεί λουκέτα';
}

$currentStatus = (string) ($scenario['publication_status'] ?? 'draft');
$currentVis    = (string) ($scenario['visibility'] ?? 'public');

$visibility = (string) ($_POST['visibility'] ?? $scenario['visibility'] ?? 'public');
if (!in_array($visibility, ['public', 'teams_only'], true)) {
    $visibility = 'public';
}

$isPublished     = $currentStatus === 'published';
$isTeamsDirect   = $isPublished && $visibility === 'teams_only';
$needsReReview   = $isPublished && $visibility === 'public'; // περιλαμβάνει και teams_only -> public
$canSubmit       = empty($missingReasons)
    && (in_array($currentStatus, ['draft', 'returned'], true) || $isPublished);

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

        $nextStatus = $isTeamsDirect ? 'published' : 'in_review';

        $upd = $pdo->prepare(
            'UPDATE scenarios
             SET publication_status = :next_status, visibility = :visibility
             WHERE id = :id AND creator_id = :creator_id
               AND publication_status IN (\'draft\', \'returned\', \'published\')'
        );
        $upd->execute([
            ':next_status' => $nextStatus,
            ':visibility'  => $visibility,
            ':id'          => $scenarioId,
            ':creator_id'  => $authorId,
        ]);

        if ($upd->rowCount() === 0) {
            flash('error', 'Το σενάριο έχει ήδη υποβληθεί ή δημοσιευτεί και δεν μπορεί να σταλεί ξανά σε έλεγχο.');
            redirect('backend/pages/scenario-publish.php?id=' . $scenarioId);
        }


        if ($isTeamsDirect) {
            $msg = 'Οι αλλαγές αποθηκεύτηκαν άμεσα (ορατότητα: μόνο για τις συνεδρίες μου).';
        } elseif ($needsReReview && $currentVis === 'teams_only') {
            $msg = 'Το σενάριο υποβλήθηκε για δημόσια δημοσίευση και μπήκε σε έλεγχο (εκτός καταλόγου μέχρι την έγκριση).';
        } elseif ($needsReReview) {
            $msg = 'Οι αλλαγές σε δημόσιο σενάριο έστειλαν το σενάριο ξανά σε έλεγχο (εκτός καταλόγου μέχρι την έγκριση).';
        } else {
            $msg = $visibility === 'teams_only'
                ? 'Το σενάριο υποβλήθηκε σε έλεγχο (ορατότητα: μόνο για τις συνεδρίες μου).'
                : 'Το σενάριο υποβλήθηκε σε έλεγχο (ορατότητα: δημόσιο μετά από έγκριση admin).';
        }
        flash('success', $msg);
        redirect('backend/pages/scenario-publish.php?id=' . $scenarioId);
    }
}

$difficultyLevels = ['easy' => 1, 'medium' => 2, 'hard' => 3];
$difficultyLabels = ['easy' => 'Εύκολη', 'medium' => 'Μέτρια', 'hard' => 'Δύσκολη'];
$previewLevel     = $difficultyLevels[$scenario['difficulty'] ?? 'medium'] ?? 2;
$previewTypeLabel = $isEscape ? 'ESCAPE ROOM' : 'ΦΟΝΟΣ';
$previewTitle     = trim((string) ($scenario['title'] ?? '')) !== '' ? (string) $scenario['title'] : 'Τίτλος σεναρίου';
$previewCover     = trim((string) ($scenario['cover_image'] ?? '')) !== ''
    ? (string) $scenario['cover_image']
    : url('frontend/img/no-image.svg');
    

$pageTitle = 'Επεξεργασία σεναρίου · Βήμα 5';
$activeNav = 'scenarios';

require APP_ROOT . '/backend/includes/header.php';
?>

<section class="scenario-editor">
  <?php scenario_tabs($scenarioId, $isEscape, 5); ?>

  <form class="tabs-panel scenario-form publish-form" method="post"
        action="<?= e(url('backend/pages/scenario-publish.php?id=' . $scenarioId)) ?>">

    <div class="scenario-form__main">
      <h2 class="scenario-form__heading">ΈΛΕΓΧΟΣ ΥΠΌΘΕΣΗΣ</h2>

      <?php if (($scenario['publication_status'] ?? '') === 'in_review'): ?>
        <?php if ($currentStatus === 'in_review'): ?>
        <p class="publish-status-banner" role="status">
          ✓ Το σενάριο βρίσκεται σε κατάσταση <strong>«σε έλεγχο»</strong>.
        </p>
        <?php elseif ($currentStatus === 'returned'): ?>
        <div class="publish-alert" role="alert">
          Το σενάριο επιστράφηκε από τον admin για διορθώσεις.
        </div>
      <?php elseif ($isPublished): ?>
        <p class="publish-status-banner" role="status">
          Το σενάριο είναι δημοσιευμένο (<?= $currentVis === 'teams_only' ? 'μόνο για τις συνεδρίες μου' : 'δημόσιο' ?>).
        </p>
      <?php endif; ?>

      <ul class="publish-checklist" aria-label="Έλεγχος πληρότητας σεναρίου">
        <li class="publish-check <?= $hasBasics ? 'is-ok' : 'is-warn' ?>">
          <span class="publish-check__icon" aria-hidden="true"><?= $hasBasics ? '✓' : '!' ?></span>
          <span>Τίτλος, εποχή &amp; εξώφυλλο</span>
        </li>
        <li class="publish-check <?= ($hasStory && $hasSolution) ? 'is-ok' : 'is-error' ?>">
          <span class="publish-check__icon" aria-hidden="true"><?= ($hasStory && $hasSolution) ? '✓' : '✕' ?></span>
          <span>
            Ιστορία &amp; λύση
            <?php if (!$hasSolution): ?><strong>(λείπει η λύση)</strong><?php elseif (!$hasStory): ?><strong>(λείπει η ιστορία)</strong><?php endif; ?>
          </span>
        </li>
        <li class="publish-check <?= $hasClues ? 'is-ok' : 'is-error' ?>">
          <span class="publish-check__icon" aria-hidden="true"><?= $hasClues ? '✓' : '✕' ?></span>
          <span>
            <?= $evidenceCount ?> στοιχεία<?= $puzzlesCount > 0 ? ' (' . $puzzlesCount . ' με γρίφους)' : '' ?>
            <?php if (!$hasClues): ?><strong>(απαιτούνται τουλάχιστον 3)</strong><?php endif; ?>
          </span>
        </li>
        <?php if (!$isEscape): ?>
          <li class="publish-check <?= $hasCulprit ? 'is-ok' : 'is-error' ?>">
            <span class="publish-check__icon" aria-hidden="true"><?= $hasCulprit ? '✓' : '✕' ?></span>
            <span>
              <?= $suspectsCount ?> ύποπτοι, <?= $culpritCount ?> δράστης
              <?php if (!$hasCulprit): ?><strong>(δεν έχει οριστεί δράστης)</strong><?php endif; ?>
            </span>
          </li>
        <?php else: ?>
         <li class="publish-check <?= $hasLocks ? 'is-ok' : 'is-error' ?>">
            <span class="publish-check__icon" aria-hidden="true"><?= $hasLocks ? '✓' : '✕' ?></span>
            <span>
              <?= $locksCount ?> λουκέτα
              <?php if (!$hasLocks): ?><strong>(δεν έχουν οριστεί λουκέτα)</strong><?php endif; ?>
            </span>
         </li>
        <?php endif; ?>
        <li class="publish-check <?= $missingYearsCount === 0 ? 'is-ok' : 'is-warn' ?>">
          <span class="publish-check__icon" aria-hidden="true"><?= $missingYearsCount === 0 ? '✓' : '!' ?></span>
          <span><?= $missingYearsCount === 0 ? 'Όλα τα αντικείμενα έχουν χρονιά' : $missingYearsCount . ' αντικείμενα χωρίς χρονιά (προαιρετικό)' ?></span>
        </li>
      </ul>

      <?php if ($missingReasons): ?>
        <div class="publish-alert" role="alert">
          Δεν επιτρέπεται η υποβολή ακόμα. Λείπουν: <strong><?= e(implode(', ', $missingReasons)) ?></strong>.
        </div>
      <?php elseif (!$canSubmit): ?>
        <div class="publish-alert" role="status">
          Το σενάριο έχει ήδη υποβληθεί ή δημοσιευτεί.
        </div>
      <?php endif; ?>

      <fieldset class="publish-visibility">
        <legend class="publish-visibility__legend">Ποιος θα μπορεί να το παίξει;</legend>
        <div class="publish-visibility__grid">
          <label class="visibility-card">
            <input type="radio" name="visibility" value="public" <?= $visibility === 'public' ? 'checked' : '' ?>>
            <span class="visibility-card__text">
              <strong class="visibility-card__title">Δημόσιο</strong>
              <small class="visibility-card__desc">Στον κατάλογο για όλους (μετά από έγκριση admin)</small>
            </span>
          </label>
          <label class="visibility-card">
            <input type="radio" name="visibility" value="teams_only" <?= $visibility === 'teams_only' ? 'checked' : '' ?>>
            <span class="visibility-card__text">
              <strong class="visibility-card__title">Μόνο για τις συνεδρίες μου</strong>
              <small class="visibility-card__desc">Μόνο με κωδικό συνεδρίας</small>
            </span>
          </label>
        </div>
      </fieldset>
    </div>

<aside class="scenario-preview" aria-label="Προεπισκόπηση κάρτας">
      <div class="scenario-preview__head">
        <p class="scenario-preview__heading">Προεπισκόπηση <small>έτσι το βλέπει ο παίκτης</small></p>
        <?php if ($savedAt !== null): ?>
          <p class="scenario-editor__saved scenario-preview__saved">✓ Αποθηκεύτηκε <?= e($savedAt) ?></p>
        <?php endif; ?>
      </div>

      <article class="case-card paper paper--kraft folder">
        <?= paperclip() ?>
        <figure class="case-card__photo polaroid paper paper--white">
          <img src="<?= e($previewCover) ?>" alt="">
          <figcaption>
            <h3 class="case-card__title"><?= e($previewTitle) ?></h3>
          </figcaption>
        </figure>
        <div class="case-card__meta">
          <span class="case-card__difficulty" title="Δυσκολία: <?= e($difficultyLabels[$scenario['difficulty'] ?? 'medium'] ?? 'Μέτρια') ?>">
            <?php for ($i = 1; $i <= 3; $i++): ?>
              <svg class="case-card__lens<?= $i > $previewLevel ? ' case-card__lens--off' : '' ?>"
                   aria-hidden="true" width="18" height="18" viewBox="0 0 24 24"
                   fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
                <circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>
              </svg>
            <?php endfor; ?>
          </span>
          <?php if (!empty($scenario['duration'])): ?>
            <span class="case-card__time"><?= e((string) $scenario['duration']) ?>'</span>
          <?php endif; ?>
          <span class="stamp case-card__stamp"><?= e($previewTypeLabel) ?></span>
        </div>
      </article>

      <p class="scenario-preview__note">
        Μετά τη δημοσίευση μπορείς να ξεκινήσεις συνεδρία με κωδικό.
      </p>
    </aside>

    <footer class="scenario-form__foot">
      <button type="submit" name="prev_step" value="1" class="btn btn--secondary">← Πίσω</button>
      <span class="scenario-form__step">Βήμα 5 από 5</span>
      <a class="btn btn--secondary" href="<?= e(url('backend/pages/scenario-edit.php?id=' . $scenarioId)) ?>">Δοκίμασέ το</a>
      <button type="submit" name="submit_scenario" value="1" class="btn btn--primary"
              <?= !$canSubmit ? 'disabled aria-disabled="true"' : '' ?>>
        <?= $isTeamsDirect ? 'Αποθήκευση αλλαγών' : ($isPublished ? 'Υποβολή σε έλεγχο' : 'Δημοσίευση') ?>
      </button>
    </footer>
  </form>
</section>

<?php require APP_ROOT . '/backend/includes/footer.php'; ?>    