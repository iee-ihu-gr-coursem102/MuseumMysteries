<?php
declare(strict_types=1);

/**
 * Editor: νέο σενάριο, βασικά στοιχεία, πρόχειρο (#45)
 
 */
require_once __DIR__ . '/../includes/bootstrap.php';

// TODO (#44): Αντικατέστησε με require_role('creator') μόλις κλείσει το #44.
$currentUser = function_exists('current_user') ? current_user() : null;
$authorId    = (int) ($currentUser['id'] ?? ($_SESSION['user_id'] ?? 1));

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

        flash('success', 'Το πρόχειρο αποθηκεύτηκε.');
        redirect('backend/pages/scenario-edit.php?id=' . $savedId);
    }
}

$pageTitle = 'Νέο σενάριο · Βήμα 1';
$activeNav = 'scenarios';

$difficultyLevels = [
    'easy'   => 1,
    'medium' => 2,
    'hard'   => 3,
];
$difficultyLabels = [
    'easy'   => 'Εύκολη',
    'medium' => 'Μέτρια',
    'hard'   => 'Δύσκολη',
];
$typeLabels = [
    'mystery'     => 'Φόνος',
    'escape_room' => 'Escape room',
];

require APP_ROOT . '/backend/includes/header.php';
?>

<section class="catalog-screen">
  <header class="catalog-header motion-rise">
    <div>
      <h1 class="catalog-title">Νέο σενάριο</h1>
      <p class="catalog-subtitle">Κατάσταση: <strong>Πρόχειρο</strong></p>
    </div>
  </header>

  <nav aria-label="Βήματα οδηγού σεναρίου">
    <ol class="tabs">
      <li><span class="tabs__tab" aria-current="page">1 Τύπος</span></li>
      <li><span class="tabs__tab">2 Ιστορία</span></li>
      <li><span class="tabs__tab">3 Στοιχεία &amp; γρίφοι</span></li>
      <li><span class="tabs__tab">4 Ύποπτοι</span></li>
      <li><span class="tabs__tab">5 Δημοσίευση</span></li>
    </ol>
  </nav>

  <div class="tabs-panel">
    <p>Βήμα 1: Βασικά στοιχεία σεναρίου (συγγραφέας #<?= e((string) $authorId) ?>).</p>
  </div>
</section>

<?php require APP_ROOT . '/backend/includes/footer.php'; ?>