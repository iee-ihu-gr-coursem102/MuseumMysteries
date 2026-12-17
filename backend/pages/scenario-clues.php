<?php
declare(strict_types=1);

/**
 * Editor: Βήμα 3 — Στοιχεία υπόθεσης & γρίφοι (Mockup 27)
 */
require_once __DIR__ . '/../includes/bootstrap.php';

require_role('creator');
$authorId   = (int) current_user()['id'];
$scenarioId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($scenarioId <= 0) {
    flash('error', 'Πρέπει πρώτα να επιλέξεις ή να δημιουργήσεις σενάριο.');
    redirect('backend/pages/scenario-edit.php');
}

$stmt = db()->prepare(
    'SELECT id, creator_id, title, type, updated_at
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

$savedAt = null;
if (!empty($row['updated_at'])) {
    $ts = strtotime((string) $row['updated_at']);
    if ($ts !== false) {
        $savedAt = date('H:i', $ts);
    }
}

$makeEmptyClue = static function (int $index): array {
    return [
        'title'         => 'Στοιχείο ' . $index,
        'europeana_url' => '',
        'year'          => '',
        'riddle'        => '',
        'answer'        => '',
        'variants'      => '',
        'hints'         => ['', '', ''],
        'in_mystery'    => '',
    ];
};

$draftKey = 'scenario_step3_' . $row['id'];
if (!isset($_SESSION[$draftKey]) || !is_array($_SESSION[$draftKey])) {
    $_SESSION[$draftKey] = [
        'did_you_know' => '',
        'clues'        => [$makeEmptyClue(1), $makeEmptyClue(2), $makeEmptyClue(3)],
    ];
}

$didYouKnow = (string) ($_SESSION[$draftKey]['did_you_know'] ?? '');
$clues      = is_array($_SESSION[$draftKey]['clues'] ?? null) ? $_SESSION[$draftKey]['clues'] : [];
if (count($clues) < 3) {
    for ($i = count($clues) + 1; $i <= 3; $i++) {
        $clues[] = $makeEmptyClue($i);
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $didYouKnow = trim((string) ($_POST['did_you_know'] ?? ''));
    $rawClues   = $_POST['clues'] ?? [];
    $parsed     = [];

    if (is_array($rawClues)) {
        foreach (array_slice(array_values($rawClues), 0, 6) as $idx => $item) {
            if (!is_array($item)) {
                continue;
            }
            $hintsRaw = $item['hints'] ?? [];
            $hints    = [
                trim((string) ($hintsRaw[0] ?? '')),
                trim((string) ($hintsRaw[1] ?? '')),
                trim((string) ($hintsRaw[2] ?? '')),
            ];
            $parsed[] = [
                'title'         => trim((string) ($item['title'] ?? '')) !== '' ? trim((string) ($item['title'])) : ('Στοιχείο ' . ($idx + 1)),
                'europeana_url' => trim((string) ($item['europeana_url'] ?? '')),
                'year'          => trim((string) ($item['year'] ?? '')),
                'riddle'        => trim((string) ($item['riddle'] ?? '')),
                'answer'        => trim((string) ($item['answer'] ?? '')),
                'variants'      => trim((string) ($item['variants'] ?? '')),
                'hints'         => $hints,
                'in_mystery'    => trim((string) ($item['in_mystery'] ?? '')),
            ];
        }
    }

    while (count($parsed) < 3) {
        $parsed[] = $makeEmptyClue(count($parsed) + 1);
    }

    $clues = $parsed;
    $_SESSION[$draftKey] = [
        'did_you_know' => $didYouKnow,
        'clues'        => $clues,
    ];

    if (isset($_POST['prev_step'])) {
        redirect('backend/pages/scenario-story.php?id=' . $row['id']);
    }

    if (isset($_POST['next_step'])) {
        $nextPage = $row['type'] === 'escape_room'
            ? 'backend/pages/scenario-locks.php'
            : 'backend/pages/scenario-suspects.php';
        if (is_file(APP_ROOT . '/' . $nextPage)) {
            redirect($nextPage . '?id=' . $row['id']);
        }
    }

    flash('success', 'Τα στοιχεία και οι γρίφοι αποθηκεύτηκαν στο πρόχειρο.');
    redirect('backend/pages/scenario-clues.php?id=' . $row['id']);
}

$pageTitle = 'Επεξεργασία σεναρίου · Βήμα 3';
$activeNav = 'scenarios';
$isEscape  = $row['type'] === 'escape_room';

require APP_ROOT . '/backend/includes/header.php';
?>

<section class="scenario-editor">
  <header class="scenario-editor__bar">
    <h1 class="scenario-editor__title">
      Νέο σενάριο
      <?php if ((string) $row['title'] !== ''): ?><span class="scenario-editor__name">· <?= e($row['title']) ?></span><?php endif; ?>
    </h1>
    <?php if ($savedAt !== null): ?>
      <p class="scenario-editor__saved">✓ Αποθηκεύτηκε <?= e($savedAt) ?></p>
    <?php endif; ?>
    <span class="scenario-editor__mode">Λειτουργία: Συγγραφέας</span>
  </header>

  <nav aria-label="Βήματα οδηγού σεναρίου">
    <ol class="tabs">
      <li><a class="tabs__tab" href="<?= e(url('backend/pages/scenario-edit.php?id=' . $row['id'])) ?>">1 Τύπος ✓</a></li>
      <li><a class="tabs__tab" href="<?= e(url('backend/pages/scenario-story.php?id=' . $row['id'])) ?>">2 Ιστορία ✓</a></li>
      <li><span class="tabs__tab" aria-current="step">3 Στοιχεία &amp; γρίφοι</span></li>
      <li><span class="tabs__tab"><?= $isEscape ? '4 Λουκέτα' : '4 Ύποπτοι' ?></span></li>
      <li><span class="tabs__tab">5 Δημοσίευση</span></li>
    </ol>
  </nav>

  <form class="tabs-panel scenario-form clues-form" method="post"
        action="<?= e(url('backend/pages/scenario-clues.php?id=' . $row['id'])) ?>">

    <div class="clues-layout">
      <!-- Αριστερή στήλη: Αναζήτηση στο Europeana -->
      <aside class="clues-archive paper paper--white" aria-label="Αναζήτηση στο Europeana">
        <h2 class="clues-archive__title">ΑΝΑΖΗΤΗΣΗ ΣΤΟ EUROPEANA</h2>

        <div class="field">
          <label for="archive-search" class="visually-hidden">Αναζήτηση</label>
          <input id="archive-search" type="search" class="input input--sm" value="Paris 1890" placeholder="π.χ. Paris 1890">
        </div>

        <div class="clues-archive__filters">
          <select id="archive-type" class="input input--sm" aria-label="Τύπος μέσου">
            <option value="images" selected>Εικόνες</option>
            <option value="all">Όλα</option>
          </select>
          <select id="archive-era" class="input input--sm" aria-label="Χρονική περίοδος">
            <option value="1880-1900" selected>1880-1900</option>
            <option value="all">Όλες</option>
          </select>
          <label class="clues-archive__check">
            <input type="checkbox" id="archive-full" checked> πλήρη
          </label>
        </div>

        <div class="clues-archive__grid" id="archive-presets">
          <?php foreach ($archiveItems as $preset): ?>
            <button type="button"
                    class="archive-card"
                    draggable="true"
                    data-preset-title="<?= e($preset['title']) ?>"
                    data-preset-label="<?= e($preset['label']) ?>">
              <span class="archive-card__thumb" aria-hidden="true"></span>
              <span class="archive-card__caption"><?= e($preset['label']) ?></span>
            </button>
          <?php endforeach; ?>
        </div>

        <div class="field clues-archive__url">
          <label for="clue-europeana-url">Σύνδεσμος Europeana (URL)</label>
          <input id="clue-europeana-url" type="url" class="input input--sm" placeholder="https://www.europeana.eu/...">
        </div>

        <p class="clues-archive__drag-note">Σύρε ένα αντικείμενο σε μια θέση →</p>
      </aside>