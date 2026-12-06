<?php
/**
 * Σελίδα Καταλόγου Υποθέσεων (Mockup 06).
 * Διαδρομή: backend/pages/catalog.php
 * Issue: #48
 */

// Φορτώνει το βασικό περιβάλλον της εφαρμογής (ρυθμίσεις, βάση δεδομένων, helpers, session/auth).
require __DIR__ . '/../includes/bootstrap.php';

// Ανάκτηση κατάστασης χρήστη και ρόλων μέσω των επίσημων helpers (όχι απευθείας $_SESSION).
$currentUser = current_user();
$currentMode = current_mode();
$isAdmin     = has_role('admin');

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

// Μεταβλητές που περιμένουν τα κοινά header.php και footer.php.
$pageTitle = 'Κατάλογος υποθέσεων';
$activeNav = 'catalog';
require APP_ROOT . '/backend/includes/header.php';
?>

<main class="container" style="padding-top: 28px; padding-bottom: 40px;">
  <section class="paper paper--aged" style="padding: 24px; margin-bottom: 24px;">
    <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: baseline; gap: 12px; margin-bottom: 18px;">
      <div>
        <h1 style="margin: 0 0 6px;"><?= e($pageTitle) ?></h1>
        <p style="margin: 0; color: var(--muted);">
          Δημόσια και δημοσιευμένα σενάρια μυστηρίου και escape room.
        </p>
      </div>

      <?php if ($currentUser !== null): ?>
        <div style="font-size: 14px; color: var(--muted);">
          Λειτουργία: <strong><?= e($currentMode) ?></strong><?= $isAdmin ? ' · Διαχειριστής' : '' ?>
        </div>
      <?php endif; ?>
    </div>

    <!-- Καρτέλες φίλτρου τύπου: Όλες / Φόνος / Escape room -->
    <div style="display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 20px;">
      <a class="btn btn--sm <?= $type === 'all' ? 'btn--primary' : 'btn--secondary' ?>"
         href="<?= e($buildCatalogUrl(['type' => 'all'])) ?>">
        Όλες
      </a>
      <a class="btn btn--sm <?= $type === 'mystery' ? 'btn--primary' : 'btn--secondary' ?>"
         href="<?= e($buildCatalogUrl(['type' => 'mystery'])) ?>">
        Φόνος
      </a>
      <a class="btn btn--sm <?= $type === 'escape_room' ? 'btn--primary' : 'btn--secondary' ?>"
         href="<?= e($buildCatalogUrl(['type' => 'escape_room'])) ?>">
        Escape room
      </a>
    </div>

    <!-- Φόρμα αναζήτησης με λέξη από τον τίτλο (?q=λέξη), φίλτρο εποχής και ταξινόμηση -->
    <form method="get"
          action="<?= e(url('backend/pages/catalog.php')) ?>"
          style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 14px; align-items: end;">
      <!-- Κρατάμε την τρέχουσα καρτέλα τύπου όταν υποβάλλεται η φόρμα -->
      <input type="hidden" name="type" value="<?= e($type) ?>">

      <div class="field">
        <label for="catalog-q">Αναζήτηση στον τίτλο</label>
        <input type="search"
               id="catalog-q"
               name="q"
               class="input"
               placeholder="Π.χ. ατελιέ, σφραγίδα..."
               value="<?= e($q) ?>">
      </div>

      <div class="field">
        <label for="catalog-era">Εποχή</label>
        <select id="catalog-era" name="era" class="input input--select">
          <option value="">Όλες οι εποχές</option>
          <?php foreach ($eras as $eraOption): ?>
            <option value="<?= e($eraOption) ?>" <?= $era === $eraOption ? 'selected' : '' ?>>
              <?= e($eraOption) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="field">
        <label for="catalog-sort">Ταξινόμηση</label>
        <select id="catalog-sort" name="sort" class="input input--select">
          <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Νεότερα</option>
          <option value="rating_desc" <?= $sort === 'rating_desc' ? 'selected' : '' ?>>Βαθμολογία</option>
          <option value="title_asc" <?= $sort === 'title_asc' ? 'selected' : '' ?>>Τίτλος (Α–Ω)</option>
          <option value="title_desc" <?= $sort === 'title_desc' ? 'selected' : '' ?>>Τίτλος (Ω–Α)</option>
          <option value="difficulty_asc" <?= $sort === 'difficulty_asc' ? 'selected' : '' ?>>Δυσκολία</option>
        </select>
      </div>

      <div style="display: flex; gap: 8px; align-items: center;">
        <button type="submit" class="btn btn--primary">Εφαρμογή</button>
        <?php if ($q !== '' || $type !== 'all' || $era !== '' || $sort !== 'newest'): ?>
          <a href="<?= e(url('backend/pages/catalog.php')) ?>"
             class="btn btn--secondary"
             title="Καθαρισμός φίλτρων">
            Καθαρισμός
          </a>
        <?php endif; ?>
      </div>
    </form>
  </section>

  <?php if ($dbError !== null): ?>
    <!-- Μήνυμα σφάλματος βάσης -->
    <div class="paper paper--white" style="padding: 18px; border-left: 4px solid var(--red);">
      <strong>Σφάλμα:</strong> <?= e($dbError) ?>
    </div>
  <?php elseif (empty($scenarios)): ?>
    <!-- Άδεια κατάσταση (όταν δεν υπάρχουν σενάρια ή δεν ταιριάζουν τα φίλτρα) -->
    <div class="paper paper--white" style="padding: 20px;">
      <p style="margin: 0; color: var(--muted);">
        Δεν βρέθηκαν δημόσια σενάρια που να ταιριάζουν με τα επιλεγμένα κριτήρια.
      </p>
    </div>
  <?php else: ?>
    <p style="margin: 0 0 14px; color: var(--paper); font-size: 14px;">
      Εμφανίζονται <strong><?= e((string) count($scenarios)) ?></strong> υποθέσεις.
    </p>

    <!-- Λίστα καρτών σεναρίων -->
    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 20px;">
      <?php foreach ($scenarios as $scenario): ?>
        <?php
          $rowType       = (string) $scenario['type'];
          $rowDifficulty = (string) $scenario['difficulty'];
          $typeLabel     = $typeLabels[$rowType] ?? $rowType;
          $diffLabel     = $difficultyLabels[$rowDifficulty] ?? $rowDifficulty;
        ?>
        <article class="paper paper--white" style="padding: 18px; display: flex; flex-direction: column; justify-content: space-between; gap: 12px;">
          <div>
            <?php if (!empty($scenario['cover_image'])): ?>
              <img src="<?= e($scenario['cover_image']) ?>"
                   alt="<?= e($scenario['title']) ?>"
                   style="width: 100%; height: 160px; object-fit: cover; border-radius: 4px; margin-bottom: 12px;">
            <?php endif; ?>

            <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; margin-bottom: 8px;">
              <span class="stamp stamp--blue"><?= e($typeLabel) ?></span>
              <span style="font-size: 13px; color: var(--muted);">
                <?php if ($scenario['rating'] !== null): ?>
                  ★ <?= e(number_format((float) $scenario['rating'], 1)) ?>
                  (<?= e((string) $scenario['ratings_count']) ?>)
                <?php else: ?>
                  Χωρίς βαθμολογία
                <?php endif; ?>
              </span>
            </div>

            <h2 style="margin: 0 0 6px; font-size: 19px;"><?= e($scenario['title']) ?></h2>

            <p style="margin: 0 0 10px; font-size: 13px; color: var(--muted);">
              <?= e($scenario['era'] ?? 'Άγνωστη εποχή') ?>
              · Δυσκολία: <strong><?= e($diffLabel) ?></strong>
              <?php if ($scenario['duration'] !== null): ?>
                · <?= e((string) $scenario['duration']) ?>'
              <?php endif; ?>
            </p>

            <?php if (!empty($scenario['short_description'])): ?>
              <p style="margin: 0; font-size: 14px;"><?= e($scenario['short_description']) ?></p>
            <?php endif; ?>
          </div>

          <div style="padding-top: 10px; border-top: 1px solid rgb(0 0 0 / .12); display: flex; justify-content: space-between; align-items: center; gap: 8px;">
            <span style="font-size: 13px; color: var(--muted);"><?= e($scenario['place'] ?? '') ?></span>
            <a href="<?= e(url('backend/pages/scenario.php?id=' . (int) $scenario['id'])) ?>"
               class="btn btn--sm btn--primary">
              Προβολή
            </a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</main>

<?php require APP_ROOT . '/backend/includes/footer.php'; ?>
