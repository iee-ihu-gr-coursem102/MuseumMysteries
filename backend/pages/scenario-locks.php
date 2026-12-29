<?php
declare(strict_types=1);

/**
 * Editor: Βήμα 4 (escape room) — Λουκέτα, κωδικοί & χρονολογική σειρά (Mockup 29)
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
    'SELECT id, creator_id, title, type, duration, updated_at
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

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    // Εδώ θα συνδέσουμε τα λουκέτα (κωδικός, έκθεμα/στοιχείο, τι πρέπει να βρει),
    // τη χρονολογική σειρά και το duration σε transaction.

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
  <?php scenario_tabs($scenarioId, true, 4); ?>

  <form class="tabs-panel scenario-form locks-form" method="post"
        action="<?= e(url('backend/pages/scenario-locks.php?id=' . $scenarioId)) ?>">
    <div class="locks-main">
      <!-- Λουκέτα της πόρτας + γρίφος χρονολογικής σειράς + χρόνος -->
    </div>

    <aside class="scenario-preview" aria-label="Προεπισκόπηση πόρτας">
      <!-- ΑΡΧΕΙΟ + λουκέτα + χρονόμετρο -->
    </aside>

    <footer class="scenario-form__foot">
      <button type="submit" name="prev_step" value="1" class="btn btn--secondary">← Πίσω</button>
      <span class="scenario-form__step">Βήμα 4 από 5</span>
      <button type="submit" name="next_step" value="1" class="btn btn--primary">Επόμενο →</button>
    </footer>
  </form>
</section>
<?php require APP_ROOT . '/backend/includes/footer.php'; ?>