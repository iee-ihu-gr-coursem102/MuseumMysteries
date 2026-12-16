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