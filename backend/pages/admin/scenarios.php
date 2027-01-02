<?php
/**
 * Σελίδα Διαχειριστή: Έλεγχος σεναρίων (Mockup 32, ΚΟ-13, ΚΟ-15).
 * Διαδρομή: backend/pages/admin/scenarios.php
 *
 * Λειτουργίες:
 * - Πρόσβαση μόνο σε χρήστες με ρόλο 'admin' (require_role('admin')).
 * - Ουρά σεναρίων σε κατάσταση 'in_review'.
 * - Προβολή ολόκληρου του επιλεγμένου σεναρίου (στοιχεία, γρίφοι/απαντήσεις, ύποπτοι, λύση).
 * - Ενέργειες POST (PRG): Έγκριση ('published'), Επιστροφή ('returned'), Απόρριψη ('returned' με log).
 * - Απόσυρση δημοσιευμένου σεναρίου χωρίς αναφορά ('returned' με αιτιολογία προς τον συγγραφέα).
 * - Καταγραφή ενεργειών στο admin_action_log.
 */

require_once __DIR__ . '/../../includes/bootstrap.php';

// Κόβει άμεσα όποιον δεν έχει ρόλο διαχειριστή (εμφανίζει 403 και σταματά).
require_role('admin');
$_SESSION['mode'] = 'admin'; // σελίδα Διαχείρισης: η μπάρα δείχνει το μενού του admin

$admin = current_user();
$adminId = (int) ($admin['id'] ?? 0);

// Σταθερή λίστα ελέγχου ποιότητας πριν την απόφαση του διαχειριστή.
$checklistItems = [
    'age_appropriate'   => 'Κατάλληλο για την ηλικία',
    'solvable_clues'    => 'Οι γρίφοι λύνονται από τα στοιχεία',
    'answers_correct'   => 'Οι απαντήσεις είναι σωστές',
    'licenses_ok'       => 'Τα αντικείμενα έχουν άδεια χρήσης',
    'logic_sound'       => 'Η λύση βγαίνει λογικά',
];

/**
 * Καταγράφει ενέργεια διαχειριστή στον πίνακα admin_action_log.
 * Το target_user_id μένει NULL καθώς η ενέργεια αφορά σενάριο, ενώ τα στοιχεία
 * (scenario_id, creator_id, title, feedback, checklist) αποθηκεύονται σε JSON στο details.
 */
function log_admin_scenario_action(PDO $pdo, int $adminId, string $action, array $details): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO admin_action_log (admin_id, target_user_id, action, details)
         VALUES (:admin_id, NULL, :action, :details)'
    );
    $stmt->execute([
        ':admin_id' => $adminId,
        ':action'   => $action,
        ':details'  => json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
    ]);
}

$pdo = db();
$errors = [];

// 1. Επεξεργασία υποβολής φόρμας (POST) με ροή Post-Redirect-Get.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $scenarioId = filter_input(INPUT_POST, 'scenario_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $decision   = (string) ($_POST['decision'] ?? '');
    $feedback   = trim((string) ($_POST['admin_feedback'] ?? ''));

    // Κρατάμε μόνο έγκυρα κλειδιά λίστας ελέγχου (whitelist).
    $checked = array_values(array_intersect(
        array_keys($checklistItems),
        array_map('strval', (array) ($_POST['checklist'] ?? []))
    ));

    $allowedDecisions = ['approve', 'return', 'reject', 'unpublish'];
    if (!$scenarioId || !in_array($decision, $allowedDecisions, true)) {
        flash('error', 'Μη έγκυρο αίτημα ελέγχου σεναρίου.');
        redirect('backend/pages/admin/scenarios.php');
    }

    // Στην επιστροφή ή απόρριψη απαιτείται σχόλιο ώστε να το βλέπει ο συγγραφέας (#81).
    if (($decision === 'return' || $decision === 'reject') && $feedback === '') {
        flash('error', 'Απαιτείται σχόλιο προς τον δημιουργό κατά την επιστροφή ή απόρριψη.');
        redirect('backend/pages/admin/scenarios.php?id=' . $scenarioId);
    }
    // Και στην απόσυρση, ώστε ο συγγραφέας να ξέρει γιατί αποσύρθηκε.
    if ($decision === 'unpublish' && $feedback === '') {
        flash('error', 'Γράψε την αιτία της απόσυρσης, ώστε να τη δει ο συγγραφέας.');
        redirect('backend/pages/admin/scenarios.php');
    }

    try {
        // Συναλλαγή + FOR UPDATE για αποφυγή ταυτόχρονης επεξεργασίας του ίδιου σεναρίου.
        $pdo->beginTransaction();

        $stmt = $pdo->prepare(
            'SELECT id, creator_id, title, publication_status
               FROM scenarios
              WHERE id = :id
              FOR UPDATE'
        );
        $stmt->execute([':id' => $scenarioId]);
        $target = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$target) {
            $pdo->rollBack();
            flash('error', 'Το σενάριο δεν βρέθηκε.');
            redirect('backend/pages/admin/scenarios.php');
        }
        // Η απόσυρση αφορά μόνο δημοσιευμένα σενάρια· οι υπόλοιπες αποφάσεις μόνο σενάρια σε έλεγχο.
        $expectedStatus = $decision === 'unpublish' ? 'published' : 'in_review';
        if ($target['publication_status'] !== $expectedStatus) {
            $pdo->rollBack();
            flash('error', $decision === 'unpublish'
                ? 'Το σενάριο δεν είναι δημοσιευμένο.'
                : 'Το σενάριο δεν είναι σε κατάσταση ελέγχου.');
            redirect('backend/pages/admin/scenarios.php');
        }

        if ($decision === 'approve') {
            // Έγκριση: δημοσιεύεται ώστε να εμφανίζεται στον κατάλογο και καθαρίζει το feedback.
            $upd = $pdo->prepare(
                'UPDATE scenarios
                    SET publication_status = :status,
                        admin_feedback = NULL,
                        reviewed_by = :reviewed_by
                  WHERE id = :id'
            );
            $upd->execute([
                ':status'      => 'published',
                ':reviewed_by' => $adminId,
                ':id'          => $scenarioId,
            ]);

            log_admin_scenario_action($pdo, $adminId, 'scenario_approved', [
                'scenario_id' => $scenarioId,
                'creator_id'  => (int) $target['creator_id'],
                'title'       => (string) $target['title'],
                'checklist'   => $checked,
            ]);
            $pdo->commit();

            flash('success', 'Το σενάριο εγκρίθηκε και δημοσιεύτηκε στον κατάλογο.');
            redirect('backend/pages/admin/scenarios.php');
        }

        // Επιστροφή ή Απόρριψη: το ENUM της βάσης δεν έχει 'rejected', οπότε ορίζεται 'returned'
        // και διακρίνουμε την ενέργεια στο log ('scenario_rejected' vs 'scenario_returned').
        $upd = $pdo->prepare(
            'UPDATE scenarios
                SET publication_status = :status,
                    admin_feedback = :feedback,
                    reviewed_by = :reviewed_by
              WHERE id = :id'
        );
        $upd->execute([
            ':status'      => 'returned',
            ':feedback'    => $feedback,
            ':reviewed_by' => $adminId,
            ':id'          => $scenarioId,
        ]);

        $logAction = match ($decision) {
            'reject'    => 'scenario_rejected',
            'unpublish' => 'scenario_unpublished',   // ίδια ενέργεια με την απόσυρση από αναφορά, χωρίς report_id
            default     => 'scenario_returned',
        };
        log_admin_scenario_action($pdo, $adminId, $logAction, [
            'scenario_id' => $scenarioId,
            'creator_id'  => (int) $target['creator_id'],
            'title'       => (string) $target['title'],
            'feedback'    => $feedback,
            'checklist'   => $checked,
        ]);
        $pdo->commit();

        flash(
            'info',
            match ($decision) {
                'reject'    => 'Το σενάριο απορρίφθηκε και καταγράφηκε το σχόλιο για τον δημιουργό.',
                'unpublish' => 'Το σενάριο αποσύρθηκε από τον κατάλογο και επέστρεψε στον συγγραφέα με την αιτία.',
                default     => 'Το σενάριο επιστράφηκε στον συγγραφέα με σχόλιο διόρθωσης.',
            }
        );
        redirect('backend/pages/admin/scenarios.php');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $errors[] = 'Σφάλμα κατά την ενημέρωση του σεναρίου.';
    }
}

// 2. Φόρτωση ουράς σεναρίων που περιμένουν έλεγχο (FIFO κατά ημερομηνία υποβολής).
$queue = [];
try {
    $qStmt = $pdo->query(
        'SELECT s.id, s.title, s.type, s.era, s.duration, s.age_min, s.age_max,
                s.created_at, s.creator_id, u.username AS creator_name,
                (SELECT COUNT(*) FROM evidence e WHERE e.scenario_id = s.id) AS evidence_count,
                (SELECT COUNT(*) FROM suspects su WHERE su.scenario_id = s.id) AS suspects_count
           FROM scenarios s
           JOIN users u ON u.id = s.creator_id
          WHERE s.publication_status = \'in_review\'
          ORDER BY s.created_at ASC, s.id ASC'
    );
    $queue = $qStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    error_log('Admin scenario details error: ' . $e->getMessage());
    $errors[] = 'Αδυναμία φόρτωσης ουράς ελέγχου.';
}

// Επιλογή σεναρίου από το ?id=... ή προεπιλογή στο πρώτο της ουράς.
$selectedId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$selectedScenario = null;

if ($queue !== []) {
    foreach ($queue as $item) {
        if ($selectedId !== null && (int) $item['id'] === $selectedId) {
            $selectedScenario = $item;
            break;
        }
    }
    if ($selectedScenario === null) {
        $selectedScenario = $queue[0];
    }
}

// 3. Ανάκτηση πλήρους περιεχομένου του επιλεγμένου σεναρίου για προεπισκόπηση.
$fullScenario = null;
$evidenceList = [];
$puzzlesList  = [];
$suspectsList = [];
$scenarioArtifacts = [];

if ($selectedScenario !== null) {
    $sid = (int) $selectedScenario['id'];
    try {
        $sStmt = $pdo->prepare(
            'SELECT s.*, u.username AS creator_name
               FROM scenarios s
               JOIN users u ON u.id = s.creator_id
              WHERE s.id = :id'
        );
        $sStmt->execute([':id' => $sid]);
        $fullScenario = $sStmt->fetch(PDO::FETCH_ASSOC) ?: null;

        if ($fullScenario !== null) {
            // Εκθέματα & εικόνες σεναρίου.
            $aStmt = $pdo->prepare(
                'SELECT a.id, a.title, a.creator, a.date_text, a.description, a.image_url, a.source_url, sa.in_mystery
                   FROM scenario_artifacts sa
                   JOIN artifacts a ON a.id = sa.artifact_id
                  WHERE sa.scenario_id = :id
                  ORDER BY a.id ASC'
            );
            $aStmt->execute([':id' => $sid]);
            $scenarioArtifacts = $aStmt->fetchAll(PDO::FETCH_ASSOC);

            // Στοιχεία και συνδεδεμένο αντικείμενο artifacts (LEFT JOIN για ασφάλεια).
            $eStmt = $pdo->prepare(
                'SELECT e.id, e.position, e.description, a.title AS artifact_title, a.image_url
                  FROM evidence e
                  LEFT JOIN artifacts a ON a.id = e.artifact_id
                  WHERE e.scenario_id = :id
                  ORDER BY e.position ASC, e.id ASC'
            );
            $eStmt->execute([':id' => $sid]);
            $evidenceList = $eStmt->fetchAll(PDO::FETCH_ASSOC);

            // Γρίφοι και αποδεκτές απαντήσεις (συνενωμένες για γρήγορη επισκόπηση).
            $pStmt = $pdo->prepare(
                'SELECT p.id, p.position, p.type, p.prompt, p.points,
                        GROUP_CONCAT(pa.answer_value ORDER BY pa.is_primary DESC, pa.id ASC SEPARATOR \' / \') AS answers
                   FROM puzzles p
                   LEFT JOIN puzzle_answers pa ON pa.puzzle_id = p.id
                  WHERE p.scenario_id = :id
                  GROUP BY p.id
                  ORDER BY p.position ASC, p.id ASC'
            );
            $pStmt->execute([':id' => $sid]);
            $puzzlesList = $pStmt->fetchAll(PDO::FETCH_ASSOC);

            // Ύποπτοι, με τον δράστη πρώτο.
            $suStmt = $pdo->prepare(
                'SELECT id, name, occupation, statement, alibi, is_culprit
                  FROM suspects
                  WHERE scenario_id = :id
                  ORDER BY is_culprit DESC, id ASC'
            );
            $suStmt->execute([':id' => $sid]);
            $suspectsList = $suStmt->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (Throwable $e) {
        error_log('Admin scenario details error: ' . $e->getMessage());
        $errors[] = 'Αδυναμία φόρτωσης λεπτομερειών σεναρίου.';
    }
}

$pageTitle = 'Έλεγχος σεναρίων';
$activeNav = 'review';

require_once __DIR__ . '/../../includes/header.php';
?>

<section class="admin-review">
  <header class="admin-review__header">
    <div>
      <h1>Έλεγχος σεναρίων</h1>
      <p class="admin-review__subtitle">
        Εκκρεμή σενάρια σε έλεγχο: <strong><?= e((string) count($queue)) ?></strong>
      </p>
    </div>
    <button type="button" class="btn btn--secondary btn--sm" data-open="import-dialog">Εισαγωγή JSON</button>
  </header>

  <?php $_SESSION['scenario_import_token'] ??= bin2hex(random_bytes(32)); ?>

  <dialog class="modal paper paper--white" id="import-dialog" aria-labelledby="import-title">
    <h2 id="import-title">Εισαγωγή σεναρίου από JSON</h2>

    <form method="post" action="<?= e(url('backend/pages/admin/import.php')) ?>" enctype="multipart/form-data">
      <input type="hidden" name="csrf_token" value="<?= e($_SESSION['scenario_import_token']) ?>">

      <div class="field">
        <input type="file" id="scenario-file" name="scenario_file" accept=".json,application/json" required class="visually-hidden import-file__input">
        <label for="scenario-file" class="import-file">
          <span class="import-file__icon" aria-hidden="true">📎</span>
          <span class="import-file__name" data-file-name>Διάλεξε αρχείο .json</span>
          <span class="import-file__hint">έως 2 MB</span>
        </label>
      </div>
      <script>
        document.getElementById('scenario-file')?.addEventListener('change', (event) => {
          const file  = event.target.files[0];
          const label = event.target.nextElementSibling;
          label.querySelector('[data-file-name]').textContent = file ? file.name : 'Διάλεξε αρχείο .json';
          label.classList.toggle('is-chosen', Boolean(file));
        });
      </script>

      <button type="submit" class="btn btn--primary">Εισαγωγή</button>
      <button type="submit" formmethod="dialog" formnovalidate class="btn btn--secondary">Άκυρο</button>
    </form>
  </dialog>

  <?php foreach ($errors as $err): ?>
    <div class="flash flash--error" role="alert"><?= e($err) ?></div>
  <?php endforeach; ?>

  <?php if ($fullScenario === null): ?>
    <div class="paper paper--white admin-review__empty">
      <p>Δεν υπάρχουν σενάρια σε κατάσταση «σε έλεγχο» αυτή τη στιγμή.</p>
    </div>
  <?php else: ?>
    <div class="admin-review__toggles">
      <button type="button" class="btn btn--secondary btn--sm" data-drawer="queue" aria-controls="review-queue" aria-expanded="false">☰ Ουρά (<?= count($queue) ?>)</button>
      <button type="button" class="btn btn--primary btn--sm" data-drawer="panel" aria-controls="review-panel" aria-expanded="false">Απόφαση ✓</button>
    </div>
    <div class="admin-review__scrim" data-drawer-close hidden></div>
    <div class="admin-review__layout">
      <!-- Αριστερή στήλη: ουρά εκκρεμών σεναρίων -->
      <aside class="admin-review__queue" id="review-queue" aria-label="Ουρά ελέγχου">
        <button type="button" class="admin-review__drawer-close" data-drawer-close aria-label="Κλείσιμο">✕</button>
        <h2 class="admin-review__queue-title">Ουρά ελέγχου</h2>
        <ul class="admin-review__queue-list">
          <?php foreach ($queue as $item): ?>
            <?php $isCurrent = ((int) $item['id'] === (int) $fullScenario['id']); ?>
            <li>
              <a class="admin-review__queue-item<?= $isCurrent ? ' is-active' : '' ?>"
                 href="<?= e(url('backend/pages/admin/scenarios.php?id=' . (int) $item['id'])) ?>"
                 <?= $isCurrent ? 'aria-current="page"' : '' ?>>
                <strong class="admin-review__queue-name"><?= e((string) $item['title']) ?></strong>
                <span class="admin-review__queue-meta">
                  <?= e((string) $item['creator_name']) ?> · <?= e(substr((string) $item['created_at'], 0, 10)) ?>
                </span>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      </aside>

      <!-- Κεντρική & δεξιά περιοχή: πλήρης προβολή σεναρίου και φόρμα απόφασης -->
      <article class="paper paper--white admin-review__detail">
        <div class="admin-review__detail-head">
          <div>
            <span class="stamp"><?= e($fullScenario['type'] === 'escape_room' ? 'ESCAPE ROOM' : 'ΦΟΝΟΣ') ?></span>
            <h2><?= e((string) $fullScenario['title']) ?></h2>
            <p class="admin-review__meta">
              <?= e((string) $fullScenario['creator_name']) ?>
              <?php if (!empty($fullScenario['place'])): ?> · <?= e((string) $fullScenario['place']) ?><?php endif; ?>
              <?php if (!empty($fullScenario['era'])): ?> · <?= e((string) $fullScenario['era']) ?><?php endif; ?>
              <?php if ($fullScenario['duration'] !== null): ?> · <?= e((string) $fullScenario['duration']) ?>'<?php endif; ?>
              <?php if ($fullScenario['age_min'] !== null || $fullScenario['age_max'] !== null): ?>
                · <?= $fullScenario['age_max'] === null
                      ? e($fullScenario['age_min'] . '+')
                      : e(($fullScenario['age_min'] ?? '0') . '–' . $fullScenario['age_max']) ?> ετών
              <?php endif; ?>
              · <?= e((string) count($evidenceList)) ?> στοιχεία · <?= e((string) count($suspectsList)) ?> ύποπτοι
            </p>
          </div>   
        </div>

        <div class="admin-review__grid">
          <div class="admin-review__content">
            <section class="admin-review__block">
              <h3>Ιστορία &amp; Περιγραφή</h3>
              <p><?= nl2br(e((string) $fullScenario['story'])) ?></p>
              <?php if (!empty($fullScenario['question'])): ?>
                <p><strong>Κεντρικό ερώτημα:</strong> <?= e((string) $fullScenario['question']) ?></p>
              <?php endif; ?>
            </section>

            <?php
            $sanitizeImgUrl = static function (?string $url): string {
                $url = trim((string) $url);
                if ($url === '') {
                    return '';
                }
                if (preg_match('#^https?://#i', $url) || str_starts_with($url, '/')) {
                    return $url;
                }
                return '';
            };
            ?>

            <div class="admin-review__block">
              <h3>Στοιχεία &amp; Γρίφοι</h3>
               <?php if ($scenarioArtifacts !== []): ?>
                <div class="admin-review__clues-grid">
                  <?php foreach ($scenarioArtifacts as $art): ?>
                    <?php $imgSrc = $sanitizeImgUrl($art['image_url'] ?? ''); ?>
                    <figure class="admin-review__clue-card">
                      <?php if ($imgSrc !== ''): ?>
                        <img src="<?= e($imgSrc) ?>"
                            alt="<?= e((string) ($art['title'] ?? 'Έκθεμα')) ?>"
                            loading="lazy"
                            onerror="this.closest('figure').classList.add('is-broken'); this.remove();">
                      <?php endif; ?>
                      <figcaption class="admin-review__clue-caption">
                        <strong><?= e((string) ($art['title'] ?? '')) ?></strong>
                        <?php if (!empty($art['in_mystery'])): ?>
                          <div><?= e((string) $art['in_mystery']) ?></div>
                        <?php endif; ?>
                      </figcaption>
                    </figure>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>

              <?php if ($evidenceList !== [] && $scenarioArtifacts === []): ?>
                <ul class="admin-review__list">
                  <?php foreach ($evidenceList as $ev): ?>
                    <li>
                      <?= e((string) $ev['description']) ?>
                      <?php if (!empty($ev['artifact_title'])): ?>
                        <span class="admin-review__meta">(<?= e((string) $ev['artifact_title']) ?>)</span>
                      <?php endif; ?>
                    </li>
                  <?php endforeach; ?>
                </ul>
              <?php endif; ?>

              <?php if ($puzzlesList !== []): ?>
                <?php
                // Αντιστοίχιση τεχνικών τύπων γρίφων σε ελληνικές ετικέτες για τον διαχειριστή
                $puzzleTypeLabels = [
                    'text'            => 'Κείμενο',
                    'code'            => 'Κωδικός',
                    'multiple_choice' => 'Πολλαπλή επιλογή',
                    'cipher'          => 'Κρυπτογράφημα',
                ];
                ?>
                <ol class="admin-review__list">
                  <?php foreach ($puzzlesList as $pz): ?>
                    <?php
                    // Καθαρίζουμε τον τύπο και πέφτουμε στο raw value αν δεν υπάρχει μετάφραση
                    $rawType   = (string) ($pz['type'] ?? '');
                    $typeLabel = $puzzleTypeLabels[$rawType] ?? $rawType;
                    $points    = (int) ($pz['points'] ?? 0);
                    ?>
                    <li>
                      <?php if ($typeLabel !== ''): ?>
                        <!-- Ετικέτα τύπου γρίφου -->
                        <span class="badge"><?= e($typeLabel) ?></span>
                      <?php endif; ?>

                      <!-- Εκφώνηση / ερώτηση του γρίφου -->
                      <?= e((string) ($pz['prompt'] ?? '')) ?>

                      <?php if ($points > 0): ?>
                        <!-- Βαθμολογία γρίφου (εμφανίζεται μόνο όταν είναι > 0) -->
                        <span class="admin-review__meta">(<?= $points ?> πόντοι)</span>
                      <?php endif; ?>

                      <?php if (!empty($pz['answers'])): ?>
                        <!-- Αποδεκτές απαντήσεις από το puzzle_answers -->
                        <span class="admin-review__answer">→ <?= e((string) $pz['answers']) ?></span>
                      <?php endif; ?>
                    </li>
                  <?php endforeach; ?>
                </ol>
              <?php endif; ?>

              <?php if ($scenarioArtifacts === [] && $evidenceList === [] && $puzzlesList === []): ?>
                <p class="admin-review__meta">Δεν έχουν καταχωρηθεί ακόμη στοιχεία, εικόνες ή γρίφοι για αυτό το σενάριο.</p>
              <?php endif; ?>
            </div>

            <section class="admin-review__block">
              <h3>Λύση &amp; Ύποπτοι</h3>
              <?php if (!empty($fullScenario['solution'])): ?>
                <p><?= nl2br(e((string) $fullScenario['solution'])) ?></p>
              <?php endif; ?>
              <?php if (empty($fullScenario['solution']) && $suspectsList === []): ?>
                <p class="admin-review__meta">Δεν έχει καταχωρηθεί ακόμη λύση ή λίστα υπόπτων.</p>
              <?php endif; ?>
              <?php if ($suspectsList !== []): ?>
                <ul class="admin-review__list">
                  <?php foreach ($suspectsList as $su): ?>
                    <li>
                      <strong><?= e((string) $su['name']) ?></strong>
                      <?php if (!empty($su['occupation'])): ?> (<?= e((string) $su['occupation']) ?>)<?php endif; ?>
                      <?php if ((int) $su['is_culprit'] === 1): ?>
                        <span class="badge badge--admin">Δράστης</span>
                      <?php endif; ?>
                    </li>
                  <?php endforeach; ?>
                </ul>
              <?php endif; ?>
            </section>
          </div>

          <form method="post" action="<?= e(url('backend/pages/admin/scenarios.php')) ?>" class="admin-review__panel" id="review-panel">
            <button type="button" class="admin-review__drawer-close" data-drawer-close aria-label="Κλείσιμο">✕</button>
            <input type="hidden" name="scenario_id" value="<?= (int) $fullScenario['id'] ?>">

            <h3>Λίστα ελέγχου</h3>
            <fieldset class="admin-review__checklist">
              <?php foreach ($checklistItems as $key => $label): ?>
                <label class="admin-review__check">
                  <input type="checkbox" name="checklist[]" value="<?= e($key) ?>">
                  <span><?= e($label) ?></span>
                </label>
              <?php endforeach; ?>
            </fieldset>

            <div class="field">
              <label for="admin-feedback">Σχόλιο προς τον δημιουργό</label>
              <textarea id="admin-feedback"
                        name="admin_feedback"
                        class="input"
                        rows="5"
                        placeholder="Απαιτείται στην επιστροφή ή απόρριψη ώστε να το δει ο συγγραφέας..."><?= e((string) ($fullScenario['admin_feedback'] ?? '')) ?></textarea>
            </div>

            <div class="admin-review__actions">
              <button type="submit" name="decision" value="approve" class="btn btn--success">Έγκριση</button>
              <button type="submit" name="decision" value="return" class="btn btn--outline-red">Επιστροφή</button>
              <button type="submit" name="decision" value="reject" class="btn btn--secondary">Απόρριψη</button>
              <a class="btn btn--secondary" href="<?= e(url('backend/actions/scenario-export.php?id=' . (int) $sid)) ?>">Λήψη JSON</a>
            </div>
          </form>
        </div>
      </article>
    </div>
  <?php endif; ?>
  </section>

  <script>
  (() => {
    const root  = document.querySelector('.admin-review');
    const scrim = root?.querySelector('.admin-review__scrim');
    if (!root || !scrim) return;

    const close = () => {
      root.classList.remove('is-queue-open', 'is-panel-open');
      scrim.hidden = true;
      root.querySelectorAll('[data-drawer]').forEach((b) => b.setAttribute('aria-expanded', 'false'));
    };

    root.addEventListener('click', (event) => {
      const btn = event.target.closest('[data-drawer]');
      if (btn) {
        const wasOpen = root.classList.contains('is-' + btn.dataset.drawer + '-open');
        close();
        if (!wasOpen) {
          root.classList.add('is-' + btn.dataset.drawer + '-open');
          scrim.hidden = false;
          btn.setAttribute('aria-expanded', 'true');
        }
        return;
      }
      if (event.target.closest('[data-drawer-close]')) close();
    });

    document.addEventListener('keydown', (event) => { if (event.key === 'Escape') close(); });
  })();
  </script>
<?php
$exportScenarios = [];
$exportLoadError = false;

try {
    $exportScenarios = db()->query(
        'SELECT id, title, type FROM scenarios
         WHERE publication_status = \'published\'
         ORDER BY title'
    )->fetchAll();

} catch (Throwable $e) {
    error_log($e->getMessage());
    $exportLoadError = true;
}
?>

<?php if ($exportLoadError): ?>
  <p class="flash flash--error" role="alert">
    Δεν ήταν δυνατή η φόρτωση των σεναρίων.
  </p>
<?php elseif ($exportScenarios): ?>
  <details class="paper paper--white admin-export">
    <summary>Δημοσιευμένα σενάρια (<?= count($exportScenarios) ?>)</summary>

    <ul class="admin-export__list">
      <?php foreach ($exportScenarios as $item): ?>
        <li class="admin-export__item">
          <span>
            <?= e($item['title']) ?> · <?= $item['type'] === 'escape_room' ? 'Escape room' : 'Μυστήριο' ?>
          </span>
          <span class="admin-export__actions">
            <a class="btn btn--secondary btn--sm"
               href="<?= e(url('backend/actions/scenario-export.php?id=' . (int) $item['id'])) ?>">
              Λήψη JSON
            </a>
            <form method="post" action="<?= e(url('backend/pages/admin/scenarios.php')) ?>"
                  class="inline-form js-unpublish-form"
                  data-scenario-title="<?= e($item['title']) ?>">
              <input type="hidden" name="scenario_id" value="<?= (int) $item['id'] ?>">
              <input type="hidden" name="decision" value="unpublish">
              <input type="hidden" name="admin_feedback" value="">
              <button type="submit" class="btn btn--outline-red btn--sm">Απόσυρση</button>
            </form>
          </span>
        </li>
      <?php endforeach; ?>
    </ul>
  </details>

  <!-- Απόσυρση χωρίς αναφορά: το ίδιο modal με τις αναφορές (#189), με αιτιολογία για τον συγγραφέα -->
  <dialog class="modal paper paper--aged" id="unpublish-modal" aria-labelledby="unpublish-title" aria-describedby="unpublish-desc">
    <h2 id="unpublish-title">Απόσυρση σεναρίου</h2>
    <p id="unpublish-desc">Να αποσυρθεί το σενάριο από τον κατάλογο;</p>
    <div class="field">
      <label for="unpublish-reason">Αιτία (τη βλέπει ο συγγραφέας)</label>
      <textarea id="unpublish-reason" class="input" rows="3" required
                placeholder="π.χ. Λάθος στοιχεία σε ένα έκθεμα· διόρθωσέ το και υπόβαλέ το ξανά."></textarea>
    </div>
    <div class="modal__actions">
      <button class="btn btn--secondary" type="button" data-modal-cancel>Ακύρωση</button>
      <button class="btn btn--primary" type="button" id="unpublish-confirm">Απόσυρση</button>
    </div>
  </dialog>

  <script>
  (() => {
    const modal = document.getElementById('unpublish-modal');
    const desc = document.getElementById('unpublish-desc');
    const reason = document.getElementById('unpublish-reason');
    const confirmBtn = document.getElementById('unpublish-confirm');
    if (!modal || typeof modal.showModal !== 'function') return;

    let pendingForm = null;
    let trigger = null;

    document.querySelectorAll('.js-unpublish-form').forEach((form) => {
      form.addEventListener('submit', (e) => {
        e.preventDefault();
        const title = form.dataset.scenarioTitle || '';
        desc.textContent = title
          ? `Να αποσυρθεί το «${title}» από τον κατάλογο; Θα επιστρέψει στον συγγραφέα για διόρθωση.`
          : 'Να αποσυρθεί το σενάριο από τον κατάλογο;';
        reason.value = '';
        pendingForm = form;
        trigger = e.submitter || form.querySelector('button[type="submit"]');
        modal.showModal();
        reason.focus();
      });
    });

    modal.querySelector('[data-modal-cancel]')?.addEventListener('click', () => modal.close());
    confirmBtn?.addEventListener('click', () => {
      if (!reason.value.trim()) { reason.reportValidity(); return; }   // χωρίς αιτία δεν στέλνεται
      const form = pendingForm;
      form.querySelector('input[name="admin_feedback"]').value = reason.value.trim();
      pendingForm = null;
      trigger = null;
      modal.close();
      form?.submit();
    });
    modal.addEventListener('close', () => {
      trigger?.focus();
      pendingForm = null;
      trigger = null;
    });
  })();
  </script>
<?php endif; ?>

<?php
require_once __DIR__ . '/../../includes/footer.php';
