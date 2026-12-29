<?php
declare(strict_types=1);

/**
 * Editor: Βήμα 2 — Ιστορία (εισαγωγή) και λύση, με προεπισκόπηση αναφοράς (#46)
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once APP_ROOT . '/backend/includes/scenario_steps.php';

require_role('creator');
$authorId   = (int) current_user()['id'];
$scenarioId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($scenarioId <= 0) {
    flash('error', 'Πρέπει πρώτα να αποθηκεύσεις τα βασικά στοιχεία του σεναρίου.');
    redirect('backend/pages/scenario-edit.php');
}

$stmt = db()->prepare(
    'SELECT id, creator_id, title, type, difficulty, duration, story, question, did_you_know, solution, updated_at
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

$scenario = [
    'id'         => (int) $row['id'],
    'title'      => (string) $row['title'],
    'type'       => (string) $row['type'],
    'difficulty' => (string) $row['difficulty'],
    'duration'   => $row['duration'] !== null ? (int) $row['duration'] : null,
    'story'      => (string) ($row['story'] ?? ''),
    'question'     => (string) ($row['question'] ?? ''),
    'did_you_know' => (string) ($row['did_you_know'] ?? ''),
    'solution'   => (string) ($row['solution'] ?? ''),
];

$savedAt = null;
if (!empty($row['updated_at'])) {
    $ts = strtotime((string) $row['updated_at']);
    if ($ts !== false) {
        $savedAt = saved_time($ts);
    }
}

$errors   = [];
$isEscape = $scenario['type'] === 'escape_room';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $isAutosave = !empty($_POST['autosave']);

    $scenario['story']        = trim((string) ($_POST['story'] ?? ''));
    $scenario['question']     = trim((string) ($_POST['question'] ?? ''));
    $scenario['did_you_know'] = trim((string) ($_POST['did_you_know'] ?? ''));
    $scenario['solution']     = trim((string) ($_POST['solution'] ?? ''));

    if (!$isEscape && $scenario['question'] === '') {
        $errors['question'] = 'Η ερώτηση της υπόθεσης είναι υποχρεωτική για σενάρια φόνου.';
    }

    // Αποθηκεύουμε τα έγκυρα πεδία του προχείρου ακόμη κι αν υπάρχει σφάλμα επικύρωσης
    $upd = db()->prepare(
        'UPDATE scenarios
         SET story = :story,
             question = :question,
             did_you_know = :did_you_know,
             solution = :solution
         WHERE id = :id AND creator_id = :creator_id'
    );
    $upd->execute([
        ':story'        => $scenario['story'],
        ':question'     => $scenario['question'] !== '' ? $scenario['question'] : null,
        ':did_you_know' => $scenario['did_you_know'] !== '' ? $scenario['did_you_know'] : null,
        ':solution'     => $scenario['solution'] !== '' ? $scenario['solution'] : null,
        ':id'           => $scenario['id'],
        ':creator_id'   => $authorId,
    ]);

    // Στο autosave δεν βάζουμε flash() ούτε κάνουμε redirect για να μη μαζεύονται μηνύματα
    if ($isAutosave) {
        if (!empty($errors)) {
            http_response_code(422);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'errors' => $errors], JSON_UNESCAPED_UNICODE);
            exit;
        }

        http_response_code(204);
        exit;
    }

    // Σε κανονικό POST: κρατάμε το μήνυμα σφάλματος για την επανείσοδο χωρίς να κόβουμε τη μετάβαση
    if (!empty($errors)) {
        flash('error', implode(' ', $errors));
    }

    if (isset($_POST['prev_step'])) {
        redirect('backend/pages/scenario-edit.php?id=' . $scenario['id']);
    }

    if (isset($_POST['next_step'])) {
        redirect('backend/pages/scenario-clues.php?id=' . $scenario['id']);
    }

    if (empty($errors)) {
        flash('success', 'Η ιστορία και η λύση αποθηκεύτηκαν.');
    }

    redirect('backend/pages/scenario-story.php?id=' . $scenario['id']);
}
$pageTitle        = 'Επεξεργασία σεναρίου · Βήμα 2';
$activeNav        = 'scenarios';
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

<section class="scenario-editor">
  <header class="scenario-editor__bar">
    <h1 class="scenario-editor__title">
      Επεξεργασία σεναρίου
      <?php if ($scenario['title'] !== ''): ?><span class="scenario-editor__name">· <?= e($scenario['title']) ?></span><?php endif; ?>
    </h1>
    <?php if ($savedAt !== null): ?>
      <p class="scenario-editor__saved">✓ Αποθηκεύτηκε <?= e($savedAt) ?></p>
    <?php endif; ?>
  </header>

  <?php
    $stepsDone = ($scenarioId > 0 && function_exists('scenario_steps_done'))
    ? scenario_steps_done($scenarioId)
    ? scenario_steps_done($sid)
    : [];
?>
  <nav aria-label="Βήματα οδηγού σεναρίου">
    <ol class="tabs">
      <li>
        <a class="tabs__tab" href="<?= e(url('backend/pages/scenario-edit.php?id=' . $scenario['id'])) ?>">
          1 Τύπος<?= !empty($stepsDone[1]) ? ' ✓' : '' ?>
        </a>
      </li>
      <li>
        <span class="tabs__tab" aria-current="step">
          2 Ιστορία<?= !empty($stepsDone[2]) ? ' ✓' : '' ?>
        </span>
      </li>
      <li>
        <a class="tabs__tab" href="<?= e(url('backend/pages/scenario-clues.php?id=' . $scenario['id'])) ?>">
          3 Στοιχεία &amp; γρίφοι<?= !empty($stepsDone[3]) ? ' ✓' : '' ?>
        </a>
      </li>
      <li><span class="tabs__tab"><?= $isEscape ? '4 Λουκέτα' : '4 Ύποπτοι' ?></span></li>
      <li><span class="tabs__tab">5 Δημοσίευση</span></li>
    </ol>
  </nav>

  <form class="tabs-panel scenario-form scenario-story-form" method="post"
        action="<?= e(url('backend/pages/scenario-story.php?id=' . $scenario['id'])) ?>">

    <div class="scenario-form__main">
      <h2 class="scenario-form__heading">
        Γράψε την ιστορία <small class="story-heading__sub">σαν να την έγραφες σε γραφομηχανή</small>
      </h2>

      <!-- Κάρτα 1: Η Υπόθεση -->
      <section class="story-sheet paper paper--white">
        <header class="story-sheet__head">
          <label for="story-intro" class="story-sheet__label">Η ΥΠΟΘΕΣΗ <span class="req" aria-hidden="true">*</span></label>
          <span class="story-sheet__hint">Τη διαβάζει ο παίκτης στην αρχή</span>
        </header>
        <textarea id="story-intro" name="story" class="story-sheet__textarea" rows="5"
                  placeholder="Παρίσι, Μάρτιος 1890. Ο έμπορος τέχνης Ζακ Μπερνάρ βρέθηκε νεκρός στο ατελιέ ενός νεαρού ζωγράφου στη Μονμάρτρη..."><?= e($scenario['story']) ?></textarea>
      </section>
      <div class="field<?= isset($errors['question']) ? ' field--error' : '' ?>" <?= $isEscape ? 'hidden' : '' ?>>
        <label for="story-question">Ερώτηση της υπόθεσης</label>
        <input id="story-question" name="question" type="text" class="input" maxlength="255"
              value="<?= e($scenario['question']) ?>" placeholder="π.χ. Ποιος σκότωσε τον Ζακ Μπερνάρ;">
        <?php if (isset($errors['question'])): ?>
          <p class="field__error"><?= e($errors['question']) ?></p>
        <?php endif; ?>
      </div>

      <!-- Κάρτα 2: Η Λύση -->
      <section class="story-sheet paper paper--white">
        <header class="story-sheet__head">
          <label for="story-solution" class="story-sheet__label">Η ΛΥΣΗ <span class="req" aria-hidden="true">*</span></label>
          <span class="story-sheet__hint">Κρυφή · εμφανίζεται στο τέλος</span>
        </header>
        <textarea id="story-solution" name="solution" class="story-sheet__textarea" rows="4"
                  placeholder="Ο Ανρί Ντιμπουά ισχυρίστηκε ότι ήταν στη Βιέννη, όμως η επιστολή του έχει σφραγίδα Παρισιού..."><?= e($scenario['solution']) ?></textarea>
      </section>

      <!-- Κάρτα 3: Ήξερες ότι; -->
       <section class="story-sheet paper paper--white">
          <header class="story-sheet__head">
            <label for="story-did-you-know" class="story-sheet__label">«ΗΞΕΡΕΣ ΟΤΙ;»</label>
            <span class="story-sheet__hint">Προαιρετικό · εμφανίζεται στο «Τι έμαθες»</span>
          </header>
          <textarea id="story-did-you-know" name="did_you_know" class="story-sheet__textarea" rows="2"
            placeholder="Ιστορικό ή πολιτιστικό στοιχείο που μαθαίνει ο παίκτης στο τέλος..."><?= e($scenario['did_you_know']) ?></textarea>
        </section>

      <!-- Συμβουλή -->
      <p class="story-tip">
        <strong>Συμβουλή:</strong> 3–5 προτάσεις. Πες τι, πού και πότε έγινε, χωρίς να προδώσεις τον δράστη.
      </p>
    </div>

    <!-- Δεξιά: Προεπισκόπηση αναφοράς αστυνομίας -->
    <aside class="scenario-preview" aria-label="Προεπισκόπηση αναφοράς">
      <div class="scenario-preview__head">
        <p class="scenario-preview__heading">Προεπισκόπηση <small>έτσι το βλέπει ο παίκτης</small></p>
      </div>

      <article class="police-brief">
        <h3 class="police-brief__title"><?= e($scenario['title'] !== '' ? $scenario['title'] : 'Τίτλος σεναρίου') ?></h3>
        <p class="police-brief__meta"><?= e(implode(' · ', $metaParts)) ?></p>

        <p class="police-brief__story" id="preview-story">
          <?= e($scenario['story'] !== '' ? $scenario['story'] : 'Εδώ θα εμφανιστεί η εισαγωγή της υπόθεσης όπως θα τη διαβάσει ο παίκτης...') ?>
        </p>
        <?php if (!$isEscape): ?>
          <p class="police-brief__question" id="preview-question">
            <?= e($scenario['question'] !== '' ? $scenario['question'] : 'Ερώτηση υπόθεσης...') ?>
          </p>
        <?php endif; ?>
          
        <div class="police-brief__rules">
          <strong>Κανόνες</strong>
          <ul>
            <?php if ($scenario['duration'] !== null): ?>
              <li>Εκτιμώμενη διάρκεια: <?= (int) $scenario['duration'] ?> λεπτά</li>
            <?php endif; ?>
              <li>Κάθε hint κοστίζει πόντους (−20 / −30 / −50)</li>
          </ul>
        </div>

        <span class="btn btn--primary police-brief__cta">Έναρξη υπόθεσης</span>
      </article>
    </aside>

    <footer class="scenario-form__foot">
      <button type="submit" name="prev_step" value="1" class="btn btn--secondary">← Πίσω</button>
      <span class="scenario-form__step">Βήμα 2 από 5</span>
      <button type="submit" name="next_step" value="1" class="btn btn--primary">Επόμενο →</button>
    </footer>
  </form>
</section>

<script src="<?= url('frontend/js/scenario-story.js') ?>" defer></script>
<script src="<?= e(url('frontend/js/scenario-autosave.js')) ?>?v=<?= filemtime(APP_ROOT . '/frontend/js/scenario-autosave.js') ?>" defer></script>
<?php require APP_ROOT . '/backend/includes/footer.php'; ?>