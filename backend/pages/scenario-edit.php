<?php
declare(strict_types=1);

/**
 * Editor: νέο σενάριο, βασικά στοιχεία, πρόχειρο (#45)
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once APP_ROOT . '/backend/includes/scenario_steps.php';

require_role('creator'); // μόνο Συγγραφείς (#44)
$authorId = (int) current_user()['id'];

$scenarioId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$savedAt    = null;

$scenario = [
    'id'                 => 0,
    'type'               => 'mystery', // 'mystery' (φόνος) ή 'escape_room'
    'title'              => '',
    'language'           => 'el',
    'era'                => '',
    'place'              => '',
    'age_min'            => '',
    'age_max'            => '',
    'difficulty'         => 'medium', // 'easy' | 'medium' | 'hard'
    'duration'           => '',
    'max_accusations'    => '3',
    'short_description'  => '',
    'cover_image'        => '',
    'publication_status' => 'draft',
];

if ($scenarioId > 0) {
    $stmt = db()->prepare(
        'SELECT id, creator_id, title, language, type, difficulty, duration, max_accusations, era,
                age_min, age_max, publication_status, place, short_description,
                cover_image, updated_at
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
        'id'                 => (int) $row['id'],
        'type'               => (string) $row['type'],
        'title'              => (string) $row['title'],
        'language'           => (string) ($row['language'] ?? 'el'),
        'era'                => (string) ($row['era'] ?? ''),
        'place'              => (string) ($row['place'] ?? ''),
        'age_min'            => $row['age_min'] !== null ? (string) $row['age_min'] : '',
        'age_max'            => $row['age_max'] !== null ? (string) $row['age_max'] : '',
        'difficulty'         => (string) $row['difficulty'],
        'duration'           => $row['duration'] !== null ? (string) $row['duration'] : '',
        'max_accusations'    => (string) ($row['max_accusations'] ?? '3'),
        'short_description'  => (string) ($row['short_description'] ?? ''),
        'cover_image'        => (string) ($row['cover_image'] ?? ''),
        'publication_status' => (string) ($row['publication_status'] ?? 'draft'),
    ];

    if (!empty($row['updated_at'])) {
        $ts = strtotime((string) $row['updated_at']);
        if ($ts !== false) {
            $savedAt = saved_time($ts);
        }
    }
}

$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $rawType          = (string) ($_POST['type'] ?? 'mystery');
    $scenario['type'] = in_array($rawType, ['mystery', 'escape_room'], true) ? $rawType : 'mystery';

    $scenario['title']    = trim((string) ($_POST['title'] ?? ''));
    $rawLang              = trim((string) ($_POST['language'] ?? 'el'));
    $scenario['language'] = $rawLang !== '' ? substr($rawLang, 0, 10) : 'el';

    $scenario['era']               = trim((string) ($_POST['era'] ?? ''));
    $scenario['place']             = trim((string) ($_POST['place'] ?? ''));
    $scenario['age_min']           = trim((string) ($_POST['age_min'] ?? ''));
    $scenario['age_max']           = trim((string) ($_POST['age_max'] ?? ''));
    $rawDiff                       = (string) ($_POST['difficulty'] ?? 'medium');
    $scenario['difficulty']        = in_array($rawDiff, ['easy', 'medium', 'hard'], true) ? $rawDiff : 'medium';
    $scenario['duration']          = trim((string) ($_POST['duration'] ?? ''));
    $scenario['short_description'] = trim((string) ($_POST['short_description'] ?? ''));
    $scenario['cover_image']       = trim((string) ($_POST['cover_image'] ?? ''));

    $ageMinParam         = ($scenario['age_min'] !== '' && ctype_digit($scenario['age_min'])) ? (int) $scenario['age_min'] : null;
    $ageMaxParam         = ($scenario['age_max'] !== '' && ctype_digit($scenario['age_max'])) ? (int) $scenario['age_max'] : null;
    $durationParam       = ($scenario['duration'] !== '' && ctype_digit($scenario['duration'])) ? (int) $scenario['duration'] : null;
    $maxAccusationsParam = $scenario['type'] === 'escape_room'
        ? null
        : max(1, min(5, (int) ($_POST['max_accusations'] ?? 3)));

    if ($ageMinParam !== null && $ageMaxParam !== null && $ageMinParam > $ageMaxParam) {
        $errors['age_max'] = 'Η ελάχιστη ηλικία δεν μπορεί να είναι μεγαλύτερη από τη μέγιστη.';
    }

    if (empty($errors)) {
        $titleToSave = $scenario['title'] !== '' ? $scenario['title'] : 'Πρόχειρο χωρίς τίτλο';
        $pdo         = db();

        if ($scenario['id'] > 0) {
            $upd = $pdo->prepare(
                "UPDATE scenarios
                 SET title = :title,
                     language = :language,
                     type = :type,
                     difficulty = :difficulty,
                     duration = :duration,
                     era = :era,
                     age_min = :age_min,
                     age_max = :age_max,
                     publication_status = 'draft',
                     place = :place,
                     max_accusations = :max_accusations,
                     short_description = :short_description,
                     cover_image = :cover_image
                 WHERE id = :id AND creator_id = :creator_id"
            );
            $upd->execute([
                ':title'             => $titleToSave,
                ':language'          => $scenario['language'],
                ':type'              => $scenario['type'],
                ':difficulty'        => $scenario['difficulty'],
                ':duration'          => $durationParam,
                ':max_accusations' => $maxAccusationsParam,
                ':era'               => $scenario['era'] !== '' ? $scenario['era'] : null,
                ':age_min'           => $ageMinParam,
                ':age_max'           => $ageMaxParam,
                ':place'             => $scenario['place'] !== '' ? $scenario['place'] : null,
                ':short_description' => $scenario['short_description'] !== '' ? $scenario['short_description'] : null,
                ':cover_image'       => $scenario['cover_image'] !== '' ? $scenario['cover_image'] : null,
                ':id'                => $scenario['id'],
                ':creator_id'        => $authorId,
            ]);
            $savedId = $scenario['id'];
        } else {
            $ins = $pdo->prepare(
                "INSERT INTO scenarios (
                    creator_id, title, language, story, type, difficulty,
                    duration, max_accusations, era, age_min, age_max, publication_status,
                    place, short_description, cover_image
                 ) VALUES (
                    :creator_id, :title, :language, :story, :type, :difficulty,
                    :duration, :max_accusations, :era, :age_min, :age_max, 'draft',
                    :place, :short_description, :cover_image
                 )"
            );
            $ins->execute([
                ':creator_id'        => $authorId,
                ':title'             => $titleToSave,
                ':language'          => $scenario['language'],
                ':story'             => '',
                ':type'              => $scenario['type'],
                ':difficulty'        => $scenario['difficulty'],
                ':duration'          => $durationParam,
                ':max_accusations' => $maxAccusationsParam,
                ':era'               => $scenario['era'] !== '' ? $scenario['era'] : null,
                ':age_min'           => $ageMinParam,
                ':age_max'           => $ageMaxParam,
                ':place'             => $scenario['place'] !== '' ? $scenario['place'] : null,
                ':short_description' => $scenario['short_description'] !== '' ? $scenario['short_description'] : null,
                ':cover_image'       => $scenario['cover_image'] !== '' ? $scenario['cover_image'] : null,
            ]);
            $savedId        = (int) $pdo->lastInsertId();
            $scenario['id'] = $savedId;
        }

        // Στο autosave επιστρέφουμε το πραγματικό $savedId (όχι το παλιό $scenarioId=0) χωρίς flash/redirect
        if (!empty($_POST['autosave'])) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => true, 'id' => $savedId], JSON_UNESCAPED_UNICODE);
            exit;
        }

        // «Επόμενο →» πάντα ενεργό: πηγαίνει απευθείας στο Βήμα 2 μόλις υπάρξει ID σεναρίου
        if (isset($_POST['next_step']) && $savedId > 0) {
            redirect('backend/pages/scenario-story.php?id=' . $savedId);
        }

        flash('success', 'Το πρόχειρο αποθηκεύτηκε.');
        redirect('backend/pages/scenario-edit.php?id=' . $savedId);
    }

    // Σε σφάλμα επικύρωσης κατά το autosave, επιστρέφουμε 422 JSON χωρίς να μπει flash στη συνεδρία
    if (!empty($_POST['autosave'])) {
        http_response_code(422);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'errors' => $errors], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

$isNew     = $scenario['id'] === 0;
$pageTitle = ($isNew ? 'Νέο σενάριο' : 'Επεξεργασία σεναρίου') . ' · Βήμα 1';
$activeNav = 'scenarios';
$sid       = (int) $scenario['id'];

$difficultyLabels = ['easy' => 'Εύκολη', 'medium' => 'Μέτρια', 'hard' => 'Δύσκολη'];
$previewCover     = $scenario['cover_image'] !== '' ? $scenario['cover_image'] : url('frontend/img/no-image.svg');
$isEscape         = $scenario['type'] === 'escape_room';

/** Φακός δυσκολίας (ίδιος με την κάρτα του καταλόγου) */
$lens = fn(string $class = ''): string =>
    '<svg class="' . $class . '" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>';

require APP_ROOT . '/backend/includes/header.php';
?>

<section class="scenario-editor">
  <!-- Πάνω μπάρα: τίτλος και πότε αποθηκεύτηκε (mockup 25) -->
  <header class="scenario-editor__bar">
    <h1 class="scenario-editor__title">
      <?= $isNew ? 'Νέο σενάριο' : 'Επεξεργασία σεναρίου' ?>
      <?php if ($scenario['title'] !== ''): ?><span class="scenario-editor__name">· <?= e($scenario['title']) ?></span><?php endif; ?>
    </h1>
    <?php if ($savedAt !== null): ?>
      <p class="scenario-editor__saved" data-autosave-status>✓ Αποθηκεύτηκε <?= e($savedAt) ?></p>
    <?php else: ?>
      <p class="scenario-editor__saved" data-autosave-status hidden></p>
    <?php endif; ?>
  </header>

  <?php
  // Η scenario_steps_done() επιστρέφει αριθμητικά κλειδιά (1, 2, 3, 4)
  $stepsDone = ($sid > 0 && function_exists('scenario_steps_done'))
      ? scenario_steps_done($sid)
      : [];
  ?>
  <nav aria-label="Βήματα οδηγού σεναρίου">
    <ol class="tabs">
      <li>
        <span class="tabs__tab<?= !empty($stepsDone[1]) ? ' tabs__tab--done' : '' ?>" aria-current="step">
          1 Τύπος<?= !empty($stepsDone[1]) ? ' ✓' : '' ?>
        </span>
      </li>
      <li>
        <?php if ($sid > 0): ?>
          <a class="tabs__tab<?= !empty($stepsDone[2]) ? ' tabs__tab--done' : '' ?>"
             href="<?= e(url('backend/pages/scenario-story.php?id=' . $sid)) ?>">
            2 Ιστορία<?= !empty($stepsDone[2]) ? ' ✓' : '' ?>
          </a>
        <?php else: ?>
          <span class="tabs__tab">2 Ιστορία</span>
        <?php endif; ?>
      </li>
      <li>
        <?php if ($sid > 0): ?>
          <a class="tabs__tab<?= !empty($stepsDone[3]) ? ' tabs__tab--done' : '' ?>"
             href="<?= e(url('backend/pages/scenario-clues.php?id=' . $sid)) ?>">
            3 Στοιχεία &amp; γρίφοι<?= !empty($stepsDone[3]) ? ' ✓' : '' ?>
          </a>
        <?php else: ?>
          <span class="tabs__tab">3 Στοιχεία &amp; γρίφοι</span>
        <?php endif; ?>
      </li>
      <li>
        <?php
        $step4File  = $scenario['type'] === 'escape_room'
            ? 'backend/pages/scenario-locks.php'
            : 'backend/pages/scenario-suspects.php';
        $step4Label = $scenario['type'] === 'escape_room' ? '4 Λουκέτα' : '4 Ύποπτοι';
        $step4Done  = !empty($stepsDone[4]);
        ?>
        <?php if ($sid > 0 && is_file(APP_ROOT . '/' . $step4File)): ?>
          <a class="tabs__tab<?= $step4Done ? ' tabs__tab--done' : '' ?>"
             href="<?= e(url($step4File . '?id=' . $sid)) ?>">
            <?= e($step4Label) ?><?= $step4Done ? ' ✓' : '' ?>
          </a>
        <?php else: ?>
          <span id="step-4-tab" class="tabs__tab<?= $step4Done ? ' tabs__tab--done' : '' ?>">
            <?= e($step4Label) ?><?= $step4Done ? ' ✓' : '' ?>
          </span>
        <?php endif; ?>
      </li>
      <li><span class="tabs__tab">5 Δημοσίευση</span></li>
    </ol>
  </nav>

  <form class="tabs-panel scenario-form" method="post"
        action="<?= e(url('backend/pages/scenario-edit.php' . ($isNew ? '' : '?id=' . $sid))) ?>"
        data-autosave-form
        data-autosave-url="<?= e(url('backend/pages/scenario-edit.php' . ($isNew ? '' : '?id=' . $sid))) ?>">

    <div class="scenario-form__main">
      <!-- Τύπος: δύο κάρτες, η επιλεγμένη με κόκκινο περίγραμμα και ✓ -->
      <fieldset class="scenario-type">
        <legend class="scenario-form__heading">Τι είδους μυστήριο θα γράψεις;</legend>

        <label class="type-card">
          <input class="visually-hidden" type="radio" name="type" value="mystery" <?= !$isEscape ? 'checked' : '' ?>>
          <?= $lens('type-card__icon') ?>
          <span class="type-card__text">
            <strong class="type-card__title">Λύσε τον φόνο</strong>
            <span class="type-card__desc">Ο παίκτης εξετάζει στοιχεία, λύνει γρίφους και βρίσκει τον δράστη.</span>
          </span>
          <span class="type-card__check" aria-hidden="true">✓</span>
        </label>

        <label class="type-card">
          <input class="visually-hidden" type="radio" name="type" value="escape_room" <?= $isEscape ? 'checked' : '' ?>>
          <span class="type-card__icon type-card__icon--lock" aria-hidden="true"><?= padlock() ?></span>
          <span class="type-card__text">
            <strong class="type-card__title">Escape room</strong>
            <span class="type-card__desc">Ο παίκτης ανοίγει λουκέτα με κωδικούς πριν τελειώσει ο χρόνος.</span>
          </span>
          <span class="type-card__check" aria-hidden="true">✓</span>
        </label>
      </fieldset>

      <div class="scenario-form__grid">
        <div class="field scenario-form__wide">
          <label for="scenario-title">Τίτλος <span class="req" aria-hidden="true">*</span></label>
          <input id="scenario-title" name="title" type="text" class="input" maxlength="255" value="<?= e($scenario['title']) ?>" placeholder="π.χ. Θάνατος στο ατελιέ">
        </div>
        <div class="field">
          <label for="scenario-language">Γλώσσα</label>
          <select id="scenario-language" name="language" class="input input--select">
            <option value="el" <?= $scenario['language'] === 'el' ? 'selected' : '' ?>>Ελληνικά</option>
            <option value="en" <?= $scenario['language'] === 'en' ? 'selected' : '' ?>>English</option>
          </select>
        </div>

        <div class="field">
          <label for="scenario-era">Εποχή</label>
          <input id="scenario-era" name="era" type="text" class="input" maxlength="100" value="<?= e($scenario['era']) ?>" placeholder="π.χ. 1850 – 1900">
        </div>
        <div class="field">
          <label for="scenario-place">Τόπος</label>
          <input id="scenario-place" name="place" type="text" class="input" maxlength="255" value="<?= e($scenario['place']) ?>" placeholder="π.χ. Παρίσι">
        </div>
        <div class="field<?= isset($errors['age_max']) ? ' field--error' : '' ?>">
          <span class="field__label" id="ages-label">Ηλικίες</span>
          <div class="scenario-form__ages" role="group" aria-labelledby="ages-label">
            <input name="age_min" type="number" min="0" max="120" class="input" value="<?= e($scenario['age_min']) ?>" placeholder="12" aria-label="Από">
            <span aria-hidden="true">–</span>
            <input name="age_max" type="number" min="0" max="120" class="input" value="<?= e($scenario['age_max']) ?>" placeholder="15" aria-label="Έως">
          </div>
          <?php if (isset($errors['age_max'])): ?><p class="field__error"><?= e($errors['age_max']) ?></p><?php endif; ?>
        </div>

        <!-- Δυσκολία: τρεις φακοί σαν αστέρια βαθμολογίας -->
        <fieldset class="field difficulty">
          <legend class="field__label">Δυσκολία</legend>
          <div class="difficulty__lenses">
            <?php foreach ($difficultyLabels as $value => $label): ?>
              <label class="difficulty__opt" title="<?= e($label) ?>">
                <input class="visually-hidden" type="radio" name="difficulty" value="<?= $value ?>" <?= $scenario['difficulty'] === $value ? 'checked' : '' ?>>
                <?= $lens('difficulty__lens') ?>
                <span class="visually-hidden"><?= e($label) ?></span>
              </label>
            <?php endforeach; ?>
            <span class="difficulty__text" id="difficulty-text"><?= e($difficultyLabels[$scenario['difficulty']] ?? 'Μέτρια') ?></span>
          </div>
        </fieldset>
        <div class="field">
          <label for="scenario-duration">Εκτιμώμενη διάρκεια (λεπτά)</label>
          <input id="scenario-duration" name="duration" type="number" min="1" class="input" value="<?= e($scenario['duration']) ?>" placeholder="20">
        </div>
        <div class="field" id="accusations-field" <?= $isEscape ? 'hidden' : '' ?>>
          <label for="scenario-accusations">Προσπάθειες κατηγορίας</label>
          <input id="scenario-accusations" name="max_accusations" type="number" min="1" max="5" class="input" value="<?= e($scenario['max_accusations']) ?>">
        </div>
        <div class="field">
          <label for="scenario-cover-image">Εξώφυλλο</label>
          <div class="scenario-form__cover">
            <img class="scenario-form__thumb" id="cover-thumb" src="<?= e($previewCover) ?>" alt="">
            <a class="btn btn--secondary btn--sm" href="<?= url('backend/pages/archive.php') ?>">Από Europeana</a>
          </div>
          <input id="scenario-cover-image" name="cover_image" type="text" class="input input--sm" value="<?= e($scenario['cover_image']) ?>" placeholder="ή URL εικόνας">
        </div>

        <div class="field scenario-form__full">
          <label for="scenario-short-description">Σύντομη περιγραφή (για τον κατάλογο)</label>
          <textarea id="scenario-short-description" name="short_description" class="input" rows="2" placeholder="Ένας έμπορος τέχνης βρίσκεται νεκρός στο ατελιέ ενός ζωγράφου…"><?= e($scenario['short_description']) ?></textarea>
        </div>
      </div>
    </div>

    <!-- Προεπισκόπηση: η κάρτα όπως θα φαίνεται στον κατάλογο, ενημερώνεται καθώς γράφεις -->
    <aside class="scenario-preview" aria-label="Προεπισκόπηση κάρτας">
      <div class="scenario-preview__head">
        <p class="scenario-preview__heading">Προεπισκόπηση <small>έτσι το βλέπει ο παίκτης</small></p>
      </div>

      <article class="case-card paper paper--kraft folder">
        <?= paperclip() ?>
        <figure class="case-card__photo polaroid paper paper--white">
          <img id="preview-cover" src="<?= e($previewCover) ?>" alt="">
          <figcaption><h2 class="case-card__title" id="preview-title"><?= e($scenario['title'] !== '' ? $scenario['title'] : 'Τίτλος σεναρίου') ?></h2></figcaption>
        </figure>
        <div class="case-card__meta">
          <span class="case-card__difficulty" id="preview-difficulty">
            <?php $level = array_search($scenario['difficulty'], array_keys($difficultyLabels), true) + 1; ?>
            <?php for ($i = 1; $i <= 3; $i++): ?><?= $lens('case-card__lens' . ($i > $level ? ' case-card__lens--off' : '')) ?><?php endfor; ?>
          </span>
          <span class="case-card__time" id="preview-time"><?= $scenario['duration'] !== '' ? e($scenario['duration']) . "'" : '' ?></span>
          <span class="stamp case-card__stamp" id="preview-stamp"><?= $isEscape ? 'Escape room' : 'Φόνος' ?></span>
        </div>
      </article>
      <p class="scenario-preview__note">Έτσι θα εμφανίζεται στον κατάλογο των υποθέσεων.</p>
    </aside>

    <footer class="scenario-form__foot">
      <span class="scenario-form__step">Βήμα 1 από 5</span>
      <button type="submit" name="save_draft" value="1" class="btn btn--secondary">Αποθήκευση ως πρόχειρο</button>
      <button type="submit" name="next_step" value="1" class="btn btn--primary">Επόμενο →</button>
    </footer>
  </form>
</section>

<script src="<?= url('frontend/js/scenario-edit.js') ?>" defer></script>
<script src="<?= e(url('frontend/js/scenario-autosave.js')) ?>?v=<?= filemtime(APP_ROOT . '/frontend/js/scenario-autosave.js') ?>" defer></script>
<?php require APP_ROOT . '/backend/includes/footer.php'; ?>