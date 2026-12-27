<?php
/**
 * Σελίδα Καταλόγου Υποθέσεων (Mockup 06).
 * Διαδρομή: backend/pages/catalog.php
 * Issue: #48
 */

// Φορτώνει το βασικό περιβάλλον της εφαρμογής (ρυθμίσεις, βάση δεδομένων, helpers, session/auth).
require_once __DIR__ . '/../includes/bootstrap.php';

// Διαβάζουμε και καθαρίζουμε τις παραμέτρους από το URL ($_GET).
// 1. Αναζήτηση με λέξη από τον τίτλο (?q=λέξη)
$q = trim((string) ($_GET['q'] ?? ''));

// 2. Καρτέλα / φίλτρο τύπου σεναρίου: 'all' (Όλες), 'mystery' (Φόνος), 'escape_room' (Escape room)
$requestedType = (string) ($_GET['type'] ?? 'all');
$allowedTypes  = ['all', 'mystery', 'escape_room'];
$type = in_array($requestedType, $allowedTypes, true) ? $requestedType : 'all';

// 3. Φίλτρο εποχής (era)
$era = trim((string) ($_GET['era'] ?? ''));

// 4. Ταξινόμηση (whitelist επιτρεπόμενων επιλογών)
$requestedSort = (string) ($_GET['sort'] ?? 'newest');
$allowedSorts  = ['newest', 'rating_desc', 'title_asc', 'title_desc', 'difficulty_asc'];
$sort = in_array($requestedSort, $allowedSorts, true) ? $requestedSort : 'newest';

// Αρχικοποίηση μεταβλητών για το dropdown εποχής, τα σενάρια και τυχόν σφάλμα βάσης.
$eras      = [];
$scenarios = [];
$dbError   = null;

try {
    // Ανάκτηση διαθέσιμων εποχών από δημοσιευμένα δημόσια σενάρια με prepared statement.
    $eraStmt = db()->prepare("
        SELECT DISTINCT era
        FROM scenarios
        WHERE publication_status = :status
          AND visibility = :visibility
          AND era IS NOT NULL
          AND era <> ''
        ORDER BY era ASC
    ");
    $eraStmt->execute([
        ':status'     => 'published',
        ':visibility' => 'public',
    ]);
    $eras = array_column($eraStmt->fetchAll(), 'era');

    // Χρησιμοποιούμε την κοινή συνάρτηση fetch_public_scenarios() (ίδιο query με το REST API #47)
    // περνώντας τα φίλτρα αναζήτησης, τύπου, εποχής και ταξινόμησης.
    $scenarios = fetch_public_scenarios([
        'q'    => $q,
        'type' => $type,
        'era'  => $era,
        'sort' => $sort,
    ]);
} catch (PDOException $e) {
    // Καθαρό μήνυμα σφάλματος σε περίπτωση προβλήματος στη βάση δεδομένων.
    $dbError = 'Δεν ήταν δυνατή η ανάκτηση των υποθέσεων από τη βάση δεδομένων.';
}

// Βοηθητική συνάρτηση για να χτίζουμε συνδέσμους φίλτρων κρατώντας τις υπόλοιπες επιλογές.
$buildCatalogUrl = static function (array $overrides = []) use ($q, $type, $era, $sort): string {
    $params = array_merge([
        'q'    => $q,
        'type' => $type,
        'era'  => $era,
        'sort' => $sort,
    ], $overrides);

    if (($params['q'] ?? '') === '') {
        unset($params['q']);
    }
    if (($params['type'] ?? 'all') === 'all') {
        unset($params['type']);
    }
    if (($params['era'] ?? '') === '') {
        unset($params['era']);
    }
    if (($params['sort'] ?? 'newest') === 'newest') {
        unset($params['sort']);
    }

    $query = http_build_query($params);
    return url('backend/pages/catalog.php') . ($query !== '' ? '?' . $query : '');
};

// Ελληνικές ετικέτες για εμφάνιση τύπου και δυσκολίας στις κάρτες.
$typeLabels = [
    'mystery'     => 'Φόνος',
    'escape_room' => 'Escape room',
];

$difficultyLabels = [
    'easy'   => 'Εύκολη',
    'medium' => 'Μέτρια',
    'hard'   => 'Δύσκολη',
];

$difficultyLevels = [
    'easy'   => 1,
    'medium' => 2,
    'hard'   => 3,
];

$sortLabels = [
    'newest'         => 'Νεότερα',
    'rating_desc'    => 'Βαθμολογία',
    'title_asc'      => 'Τίτλος (Α–Ω)',
    'title_desc'     => 'Τίτλος (Ω–Α)',
    'difficulty_asc' => 'Δυσκολία',
];

// Μεταβλητές που περιμένουν τα κοινά header.php και footer.php.
$pageTitle = 'Κατάλογος υποθέσεων';
$activeNav = 'catalog';
require APP_ROOT . '/backend/includes/header.php';
?>

<section class="catalog-screen">
  <header class="catalog-header motion-rise">
    <div>
      <h1 class="catalog-title"><?= e($pageTitle) ?></h1>
      <p class="catalog-subtitle">Δημόσια και δημοσιευμένα σενάρια μυστηρίου και escape room.</p>
    </div>
  </header>

  <div class="catalog-toolbar"> 
    <!-- Καρτέλες φίλτρου τύπου: Όλες οι υποθέσεις / Φόνος / Escape room -->
    <nav class="tabs catalog-tabs" aria-label="Φίλτρο τύπου υπόθεσης">
      <?php $tabItems = ['all' => 'Όλες οι υποθέσεις'] + $typeLabels; ?>
      <?php foreach ($tabItems as $tabKey => $tabLabel): ?>
        <?php $isActiveTab = ($type === $tabKey); ?>
        <a class="tabs__tab"
          href="<?= e($buildCatalogUrl(['type' => $tabKey])) ?>"
          <?= $isActiveTab ? 'aria-current="page"' : '' ?>>
          <?= e($tabLabel) ?>
        </a>
      <?php endforeach; ?>
    </nav>
    <form method="get"
            action="<?= e(url('backend/pages/catalog.php')) ?>"
            class="catalog-form">
        <input type="hidden" name="type" value="<?= e($type) ?>">

        <div class="field">
          <label class="visually-hidden" for="catalog-q">Αναζήτηση στον τίτλο</label>
          <input type="search"
                id="catalog-q"
                name="q"
                class="input"
                placeholder="Π.χ. ατελιέ, σφραγίδα..."
                value="<?= e($q) ?>">
        </div>

        <div class="field">
          <label class="visually-hidden" for="catalog-era">Εποχή</label>
          <select id="catalog-era" name="era" class="input input--select">
            <option value="">Εποχή: όλες</option>
            <?php foreach ($eras as $eraOption): ?>
              <option value="<?= e($eraOption) ?>" <?= $era === $eraOption ? 'selected' : '' ?>>
                <?= e($eraOption) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="field">
          <label class="visually-hidden" for="catalog-sort">Ταξινόμηση</label>
          <select id="catalog-sort" name="sort" class="input input--select">
            <?php foreach ($sortLabels as $sortKey => $sortLabel): ?>
              <option value="<?= e($sortKey) ?>" <?= $sort === $sortKey ? 'selected' : '' ?>>
                <?= e($sortLabel) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="catalog-actions">
          <button type="submit" class="btn btn--primary btn--sm">Εφαρμογή</button>
          <?php if ($q !== '' || $type !== 'all' || $era !== '' || $sort !== 'newest'): ?>
            <a href="<?= e(url('backend/pages/catalog.php')) ?>"
               class="btn btn--secondary"
               title="Καθαρισμός φίλτρων">
              Καθαρισμός
            </a>
          <?php endif; ?>
        </div>
      </form>
  </div>
  <!-- Περιοχή περιεχομένου καρτελών (χωρίς φόντο φελλού ή χαρτιού από πίσω) -->
  <div class="tabs-panel">

    <!-- 1. Αν υπάρχει σφάλμα βάσης δεδομένων, δείχνει μήνυμα σφάλματος -->
    <?php if ($dbError !== null): ?>
      <p class="flash flash--error"><?= e($dbError) ?></p>

    <!-- 2. Αν δεν υπάρχουν αποτελέσματα για τα φίλτρα, δείχνει ενημερωτικό μήνυμα -->
    <?php elseif (empty($scenarios)): ?>
      <p class="flash flash--info">Δεν βρέθηκαν δημόσια σενάρια που να ταιριάζουν με τα επιλεγμένα κριτήρια.</p>

    <!-- 3. Αλλιώς εμφανίζει απευθείας το πλέγμα των καρτών (χωρίς wrapper .corkboard) -->
    <?php else: ?>
      <div class="case-grid motion-stagger">
        <?php foreach ($scenarios as $scenario): ?>
          <?php
            // Προετοιμασία στοιχείων και ετικετών της κάθε υπόθεσης
            $rowType       = (string) ($scenario['type'] ?? '');
            $rowDifficulty = (string) ($scenario['difficulty'] ?? 'easy');
            $typeLabel     = $typeLabels[$rowType] ?? $rowType;
            $diffLabel     = $difficultyLabels[$rowDifficulty] ?? $rowDifficulty;
            $levelCount    = $difficultyLevels[$rowDifficulty] ?? 1;
            $scenarioUrl   = url('backend/pages/game/intro.php?id=' . (int) $scenario['id']);
            $hasRating     = isset($scenario['rating']) && $scenario['rating'] !== null;
            $ratingsCount  = (int) ($scenario['ratings_count'] ?? 0);
            // Εξώφυλλο: πλήρες URL (Europeana) ή διαδρομή της εφαρμογής μέσω url() (#184)
            $coverSrc      = !empty($scenario['cover_image'])
                ? url((string) $scenario['cover_image'])
                : url('frontend/img/no-image.svg');
          ?>
          <article class="case-card paper paper--kraft folder">
            <?= paperclip() ?>

            <!-- Φωτογραφία εξωφύλλου και τίτλος υπόθεσης -->
            <figure class="case-card__photo polaroid paper paper--white">
              <img src="<?= e($coverSrc) ?>" alt="">
              <figcaption>
                <h2 class="case-card__title">
                  <a href="<?= e($scenarioUrl) ?>"><?= e($scenario['title']) ?></a>
                </h2>
              </figcaption>
            </figure>

            <!-- Δυσκολία (μεγεθυντικοί φακοί), διάρκεια και σφραγίδα τύπου -->
            <div class="case-card__meta">
              <span class="case-card__difficulty"
                    aria-label="Δυσκολία: <?= e((string) $levelCount) ?> από 3"
                    title="Δυσκολία: <?= e($diffLabel) ?>">
                <?php for ($i = 1; $i <= 3; $i++): ?>
                  <svg class="case-card__lens<?= $i > $levelCount ? ' case-card__lens--off' : '' ?>"
                      aria-hidden="true" width="18" height="18" viewBox="0 0 24 24"
                      fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
                    <circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>
                  </svg>
                <?php endfor; ?>
              </span>

              <?php if (isset($scenario['duration']) && $scenario['duration'] !== null): ?>
                <span class="case-card__time">
                  <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none"
                      stroke="currentColor" stroke-width="2.2" stroke-linecap="round">
                    <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
                  </svg>
                  <?= e((string) $scenario['duration']) ?>'
                </span>
              <?php endif; ?>

              <span class="stamp case-card__stamp"><?= e($typeLabel) ?></span>
            </div>

            <!-- Μέση βαθμολογία ή ένδειξη ότι δεν έχει βαθμολογία ακόμη -->
            <p class="case-card__rating">
              <?php if ($hasRating): ?>
                <span aria-hidden="true">★</span>
                <?= e(number_format((float) $scenario['rating'], 1, ',', '.')) ?>
                <span class="case-card__votes">(<?= e((string) $ratingsCount) ?>)</span>
              <?php else: ?>
                <span class="case-card__votes">Χωρίς βαθμολογία</span>
              <?php endif; ?>
            </p>

            <!-- Σύνδεσμος που καλύπτει όλη την κάρτα για άνοιγμα της υπόθεσης -->
            <a class="case-card__cover" href="<?= e($scenarioUrl) ?>" tabindex="-1" aria-hidden="true"></a>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require APP_ROOT . '/backend/includes/footer.php'; ?>
