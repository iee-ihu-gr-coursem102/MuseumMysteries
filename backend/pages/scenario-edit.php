<?php
declare(strict_types=1);

/**
 * Editor: νέο σενάριο, βασικά στοιχεία, πρόχειρο (#45)
 
 */
require_once __DIR__ . '/../includes/bootstrap.php';

require_role('creator');                         // μόνο Συγγραφείς (#44)
$authorId = (int) current_user()['id'];

$scenarioId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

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
    'short_description'  => '',
    'cover_image'        => '',
    'publication_status' => 'draft',
];

if ($scenarioId > 0) {
    $stmt = db()->prepare(
        'SELECT id, creator_id, title, language, type, difficulty, duration, era,
                age_min, age_max, publication_status, place, short_description,
                cover_image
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
        http_response_code(403);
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
        'short_description'  => (string) ($row['short_description'] ?? ''),
        'cover_image'        => (string) ($row['cover_image'] ?? ''),
        'publication_status' => (string) ($row['publication_status'] ?? 'draft'),
    ];
    $savedAt = date('H:i', strtotime((string) $row['updated_at']));   // «Αποθηκεύτηκε 20:14»
}

$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $rawType = (string) ($_POST['type'] ?? 'mystery');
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

    $ageMinParam   = ($scenario['age_min'] !== '' && ctype_digit($scenario['age_min'])) ? (int) $scenario['age_min'] : null;
    $ageMaxParam   = ($scenario['age_max'] !== '' && ctype_digit($scenario['age_max'])) ? (int) $scenario['age_max'] : null;
    $durationParam = ($scenario['duration'] !== '' && ctype_digit($scenario['duration'])) ? (int) $scenario['duration'] : null;

    if ($ageMinParam !== null && $ageMaxParam !== null && $ageMinParam > $ageMaxParam) {
        $errors['age_max'] = 'Η ελάχιστη ηλικία δεν μπορεί να είναι μεγαλύτερη από τη μέγιστη.';
    }

    if (empty($errors)) {
        $titleToSave = $scenario['title'] !== '' ? $scenario['title'] : 'Πρόχειρο χωρίς τίτλο';
        $pdo = db();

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
                    duration, era, age_min, age_max, publication_status,
                    place, short_description, cover_image
                 ) VALUES (
                    :creator_id, :title, :language, :story, :type, :difficulty,
                    :duration, :era, :age_min, :age_max, 'draft',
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
                ':era'               => $scenario['era'] !== '' ? $scenario['era'] : null,
                ':age_min'           => $ageMinParam,
                ':age_max'           => $ageMaxParam,
                ':place'             => $scenario['place'] !== '' ? $scenario['place'] : null,
                ':short_description' => $scenario['short_description'] !== '' ? $scenario['short_description'] : null,
                ':cover_image'       => $scenario['cover_image'] !== '' ? $scenario['cover_image'] : null,
            ]);
            $savedId = (int) $pdo->lastInsertId();
        }

        // «Επόμενο» → βήμα 2 (μέχρι να υπάρξει, μένει στο βήμα 1)
        if (isset($_POST['next_step']) && is_file(APP_ROOT . '/backend/pages/scenario-story.php')) {
            redirect('backend/pages/scenario-story.php?id=' . $savedId);

        flash('success', 'Το πρόχειρο αποθηκεύτηκε.');
        redirect('backend/pages/scenario-edit.php?id=' . $savedId);
    }
}

$isNew     = $scenario['id'] === 0;
$pageTitle = ($isNew ? 'Νέο σενάριο' : 'Επεξεργασία σεναρίου') . ' · Βήμα 1';

$difficultyLabels = ['easy' => 'Εύκολη', 'medium' => 'Μέτρια', 'hard' => 'Δύσκολη'];
$previewCover     = $scenario['cover_image'] !== '' ? $scenario['cover_image'] : url('frontend/img/sample.jpg');
$isEscape         = $scenario['type'] === 'escape_room';

/** Φακός δυσκολίας (ίδιος με την κάρτα του καταλόγου) */
$lens = fn(string $class = ''): string =>
    '<svg class="' . $class . '" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>';

require APP_ROOT . '/backend/includes/header.php';
?>

<style>
  .tabs-panel .field label,
  .tabs-panel fieldset legend {
    color: var(--paper);
  }

  .tabs-panel .input {
    background: #f5efe6;
    color: var(--ink);
  }

  .tabs-panel .input::placeholder {
    color: #5c4f42;
    opacity: 0.85;
  }
</style> 

<section class="catalog-screen">
  <header class="catalog-header motion-rise">
    <div>
      <h1 class="catalog-title">Νέο σενάριο<?php if ($scenario['title'] !== ''): ?> · <?= e($scenario['title']) ?><?php endif; ?></h1>
      <p class="catalog-subtitle">Κατάσταση: <strong>Πρόχειρο</strong></p>
    </div>
  </header>

  <nav aria-label="Βήματα οδηγού σεναρίου">
    <ol class="tabs">
      <li><span class="tabs__tab" aria-current="page">1 Τύπος</span></li>
      <li><span class="tabs__tab">2 Ιστορία</span></li>
      <li><span class="tabs__tab">3 Στοιχεία &amp; γρίφοι</span></li>
      <li>
        <span id="step-4-tab" class="tabs__tab">
          <?= $scenario['type'] === 'escape_room' ? '4 Λουκέτα' : '4 Ύποπτοι' ?>
        </span>
      </li>
      <li><span class="tabs__tab">5 Δημοσίευση</span></li>
    </ol>
  </nav>

  <div class="tabs-panel" style="display: grid; grid-template-columns: minmax(0, 1.8fr) minmax(250px, 1fr); gap: 28px; align-items: start;">
    <form method="post" action="<?= e(url('backend/pages/scenario-edit.php' . ($scenario['id'] > 0 ? '?id=' . $scenario['id'] : ''))) ?>" style="display: grid; gap: 16px;">
      <fieldset class="field" style="border: 0; padding: 0; margin: 0;">
        <legend style="font-size: 18px; font-weight: 700; margin-bottom: 10px;">Τι είδους μυστήριο θα γράψεις;</legend>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px;">
          <label class="paper paper--white" style="padding: 14px; cursor: pointer; display: block;">
            <input type="radio" name="type" value="mystery" <?= $scenario['type'] === 'mystery' ? 'checked' : '' ?>>
            <strong>Λύσε τον φόνο</strong>
            <span style="display: block; font-size: 13px; color: var(--muted); margin-top: 4px;">
              Ο παίκτης εξετάζει στοιχεία, λύνει γρίφους και βρίσκει τον δράστη.
            </span>
          </label>

          <label class="paper paper--white" style="padding: 14px; cursor: pointer; display: block;">
            <input type="radio" name="type" value="escape_room" <?= $scenario['type'] === 'escape_room' ? 'checked' : '' ?>>
            <strong>Escape room</strong>
            <span style="display: block; font-size: 13px; color: var(--muted); margin-top: 4px;">
              Ο παίκτης ανοίγει λουκέτα με κωδικούς πριν τελειώσει ο χρόνος.
            </span>
          </label>
        </div>
      </fieldset>

      <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px;">
        <div class="field">
          <label for="scenario-title">Τίτλος</label>
          <input id="scenario-title" name="title" type="text" class="input" value="<?= e($scenario['title']) ?>">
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
          <input id="scenario-era" name="era" type="text" class="input" value="<?= e($scenario['era']) ?>" placeholder="π.χ. 1850 – 1900">
        </div>

        <div class="field">
          <label for="scenario-place">Τόπος</label>
          <input id="scenario-place" name="place" type="text" class="input" value="<?= e($scenario['place']) ?>" placeholder="π.χ. Παρίσι">
        </div>

        <div class="field">
          <label for="scenario-age-min">Ηλικίες από</label>
          <input id="scenario-age-min" name="age_min" type="number" min="0" max="120" class="input" value="<?= e($scenario['age_min']) ?>" placeholder="12">
        </div>

        <div class="field<?= isset($errors['age_max']) ? ' field--error' : '' ?>">
          <label for="scenario-age-max">Ηλικίες έως</label>
          <input id="scenario-age-max" name="age_max" type="number" min="0" max="120" class="input" value="<?= e($scenario['age_max']) ?>" placeholder="15">
          <?php if (isset($errors['age_max'])): ?>
            <p class="field__error"><?= e($errors['age_max']) ?></p>
          <?php endif; ?>
        </div>

        <div class="field">
          <label for="scenario-difficulty">Δυσκολία</label>
          <select id="scenario-difficulty" name="difficulty" class="input input--select">
            <option value="easy" <?= $scenario['difficulty'] === 'easy' ? 'selected' : '' ?>>Εύκολη</option>
            <option value="medium" <?= $scenario['difficulty'] === 'medium' ? 'selected' : '' ?>>Μέτρια</option>
            <option value="hard" <?= $scenario['difficulty'] === 'hard' ? 'selected' : '' ?>>Δύσκολη</option>
          </select>
        </div>

        <div class="field">
          <label for="scenario-duration">Εκτιμώμενη διάρκεια (λεπτά)</label>
          <input id="scenario-duration" name="duration" type="number" min="1" class="input" value="<?= e($scenario['duration']) ?>" placeholder="20">
        </div>
      </div>

      <div class="field">
        <label for="scenario-cover-image">Εξώφυλλο (URL εικόνας)</label>
        <input id="scenario-cover-image" name="cover_image" type="text" class="input" value="<?= e($scenario['cover_image']) ?>" placeholder="Από Europeana ή διαδρομή εικόνας">
      </div>

      <div class="field">
        <label for="scenario-short-description">Σύντομη περιγραφή (για τον κατάλογο)</label>
        <textarea id="scenario-short-description" name="short_description" class="input" rows="4"><?= e($scenario['short_description']) ?></textarea>
      </div>

      <div style="display: flex; flex-wrap: wrap; justify-content: space-between; gap: 10px; margin-top: 6px;">
        <button type="submit" name="save_draft" value="1" class="btn btn--secondary">Αποθήκευση ως πρόχειρο</button>
        <button type="submit" name="next_step" value="1" class="btn btn--primary">Επόμενο →</button>
      </div>
    </form>
    <?php
$previewLevelCount = $difficultyLevels[$scenario['difficulty']] ?? 2;
$previewTypeLabel  = $typeLabels[$scenario['type']] ?? 'Φόνος';
$previewTitle      = $scenario['title'] !== '' ? $scenario['title'] : 'Τίτλος σεναρίου';
$previewCover      = $scenario['cover_image'] !== '' ? $scenario['cover_image'] : url('frontend/img/sample.jpg');
?>

    <aside aria-label="Προεπισκόπηση κάρτας">
      <p style="margin: 0 0 10px; font-size: 13px; font-weight: 700; text-transform: uppercase; letter-spacing: .05em;">
        Προεπισκόπηση
      </p>
      <article class="case-card paper paper--kraft folder">
        <?= paperclip() ?>
        <figure class="case-card__photo polaroid paper paper--white">
          <img src="<?= e($previewCover) ?>" alt="">
          <figcaption>
            <h2 class="case-card__title"><?= e($previewTitle) ?></h2>
          </figcaption>
        </figure>
        <div class="case-card__meta">
          <span class="case-card__difficulty" title="Δυσκολία: <?= e($difficultyLabels[$scenario['difficulty']] ?? 'Μέτρια') ?>">
            <?php for ($i = 1; $i <= 3; $i++): ?>
              <svg class="case-card__lens<?= $i > $previewLevelCount ? ' case-card__lens--off' : '' ?>"
                   aria-hidden="true" width="18" height="18" viewBox="0 0 24 24"
                   fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
                <circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>
              </svg>
            <?php endfor; ?>
          </span>
          <?php if ($scenario['duration'] !== ''): ?>
            <span class="case-card__time"><?= e($scenario['duration']) ?>'</span>
          <?php endif; ?>
          <span class="stamp case-card__stamp"><?= e($previewTypeLabel) ?></span>
        </div>
      </article>
    </aside>
  </div>
</section>

<script>
(() => {
  const typeInputs = document.querySelectorAll('input[name="type"]');
  const stampEl    = document.querySelector('.case-card__stamp');
  const step4El    = document.getElementById('step-4-tab');

  if (!typeInputs.length || !stampEl) return;

    const updateByType = () => {
        const checked   = document.querySelector('input[name="type"]:checked');
        const isEscape  = Boolean(checked && checked.value === 'escape_room');

        if (stampEl) {
      stampEl.textContent = isEscape ? 'Escape room' : 'Φόνος';
        }
        if (step4El) {
      step4El.textContent = isEscape ? '4 Λουκέτα' : '4 Ύποπτοι';
        }
    };

  typeInputs.forEach((input) => input.addEventListener('change', updateByType));
  updateByType();
});
</script>

<?php require APP_ROOT . '/backend/includes/footer.php'; ?>