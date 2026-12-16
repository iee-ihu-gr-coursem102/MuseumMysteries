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

$pageTitle = 'Νέο σενάριο · Βήμα 1';
$activeNav = 'scenarios';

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