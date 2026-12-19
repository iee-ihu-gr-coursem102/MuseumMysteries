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

$archiveItems = [
    ['label' => 'Πίνακας',  'title' => 'Πίνακας του ατελιέ',   'meta' => '1889 · Παρίσι'],
    ['label' => 'Επιστολή', 'title' => 'Επιστολή με σφραγίδα', 'meta' => '1890 · Αρχείο'],
    ['label' => 'Χάρτης',   'title' => 'Χάρτης του Παρισιού',  'meta' => '1889 · Μονμάρτρη'],
    ['label' => 'Δρόμος',   'title' => 'Δρόμος της Μονμάρτρης','meta' => '1890 · Φωτογραφία'],
    ['label' => 'Πορτρέτα', 'title' => 'Πορτρέτο καλλιτέχνη',  'meta' => '1888 · Συλλογή'],
    ['label' => 'Όπερα',    'title' => 'Όπερα των Παρισίων',   'meta' => '1885 · Αρχιτεκτονική'],
    ['label' => 'Γέφυρα',   'title' => 'Γέφυρα στον Σηκουάνα', 'meta' => '1887 · Τοπίο'],
    ['label' => 'Ατελιέ',   'title' => 'Εσωτερικό ατελιέ',     'meta' => '1890 · Σκηνή'],
    ['label' => 'Σφραγίδα', 'title' => 'Επίσημη σφραγίδα',     'meta' => '1890 · Τεκμήριο'],
];

require APP_ROOT . '/backend/includes/header.php';
?>

<section class="scenario-editor">
  <header class="scenario-editor__bar">
    <h1 class="scenario-editor__title">
      Επεξεργασία σεναρίου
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

      <!-- Δεξιά κύρια περιοχή: Στοιχεία υπόθεσης & φόρμα γρίφου -->
      <div class="clues-main">
        <div class="clues-top">
          <h2 class="scenario-form__heading">
            ΣΤΟΙΧΕΙΑ ΥΠΟΘΕΣΗΣ <small class="story-heading__sub" id="clues-count-label"><?= count($clues) ?> από 3–6</small>
          </h2>
        </div>

        <div class="clues-slots-wrap">
          <div class="clues-slots" id="clues-slots" role="tablist" aria-label="Λίστα στοιχείων">
            <?php foreach ($clues as $idx => $clue): ?>
              <div class="clue-slot-item" data-slot-wrap="<?= $idx ?>">
                <button type="button"
                        class="clue-slot<?= $idx === 0 ? ' is-active' : '' ?>"
                        data-clue-index="<?= $idx ?>"
                        role="tab"
                        aria-selected="<?= $idx === 0 ? 'true' : 'false' ?>">
                  <span class="clue-slot__box" aria-hidden="true"></span>
                </button>
                <span class="clue-slot__label">
                  <span class="clue-slot__num"><?= ($idx + 1) ?>.</span>
                  <span class="clue-slot__name"><?= e($clue['title']) ?></span>
                </span>
              </div>
            <?php endforeach; ?>
          </div>

          <button type="button" class="clue-add-card" id="add-clue-btn" aria-label="Προσθήκη στοιχείου">+</button>
        </div>

        <div id="clue-editors">
          <?php foreach ($clues as $idx => $clue): ?>
            <fieldset class="clue-editor paper paper--white<?= $idx !== 0 ? ' is-hidden' : '' ?>" data-clue-panel="<?= $idx ?>">
              <legend class="clue-editor__legend">
                Στοιχείο <?= ($idx + 1) ?> · <span data-clue-heading-title="<?= $idx ?>"><?= e($clue['title']) ?></span>
              </legend>

              <div class="clue-year-banner">
                <span class="clue-year-banner__text">
                  <span aria-hidden="true">⚠</span> Το αντικείμενο δεν έχει χρονιά στο Europeana. Συμπλήρωσέ τη:
                </span>
                <input id="clue-year-<?= $idx ?>" name="clues[<?= $idx ?>][year]" type="text"
                       class="input input--sm clue-year-input" value="<?= e($clue['year']) ?>" placeholder="1889">
              </div>

              <div class="scenario-form__grid">
                <div class="field">
                  <label for="clue-title-<?= $idx ?>">Τίτλος αντικειμένου</label>
                  <input id="clue-title-<?= $idx ?>" name="clues[<?= $idx ?>][title]" type="text"
                         class="input clue-title-input" data-clue-idx="<?= $idx ?>"
                         value="<?= e($clue['title']) ?>" placeholder="π.χ. Χάρτης του Παρισιού">
                </div>

                <div class="field">
                  <label for="clue-url-<?= $idx ?>">Σύνδεσμος Europeana</label>
                  <input id="clue-url-<?= $idx ?>" name="clues[<?= $idx ?>][europeana_url]" type="text"
                         class="input clue-url-input" data-clue-idx="<?= $idx ?>"
                         value="<?= e($clue['europeana_url']) ?>" placeholder="https://www.europeana.eu/...">
                </div>

                <div class="field scenario-form__full">
                  <label for="clue-riddle-<?= $idx ?>">Γρίφος (ερώτηση)</label>
                  <input id="clue-riddle-<?= $idx ?>" name="clues[<?= $idx ?>][riddle]" type="text"
                         class="input" value="<?= e($clue['riddle']) ?>" placeholder="Σε ποια συνοικία βρίσκεται το ατελιέ στον χάρτη;">
                </div>

                <div class="field">
                  <label for="clue-answer-<?= $idx ?>">Σωστή απάντηση</label>
                  <input id="clue-answer-<?= $idx ?>" name="clues[<?= $idx ?>][answer]" type="text"
                         class="input" value="<?= e($clue['answer']) ?>" placeholder="Μονμάρτρη">
                </div>

                <div class="field scenario-form__wide">
                  <label for="clue-variants-<?= $idx ?>">Δεκτές και παραλλαγές</label>
                  <input id="clue-variants-<?= $idx ?>" name="clues[<?= $idx ?>][variants]" type="text"
                         class="input" value="<?= e($clue['variants']) ?>" placeholder="montmartre, μονμαρτη">
                </div>

                <div class="field scenario-form__full">
                  <span class="field__label">Hints (έως 3)</span>
                  <div class="clues-hints">
                    <input name="clues[<?= $idx ?>][hints][0]" type="text" class="input"
                           value="<?= e($clue['hints'][0] ?? '') ?>" placeholder="Hint 1">
                    <input name="clues[<?= $idx ?>][hints][1]" type="text" class="input"
                           value="<?= e($clue['hints'][1] ?? '') ?>" placeholder="Hint 2">
                    <input name="clues[<?= $idx ?>][hints][2]" type="text" class="input"
                           value="<?= e($clue['hints'][2] ?? '') ?>" placeholder="+ hint">
                  </div>
                </div>

                <div class="field scenario-form__full">
                  <label for="clue-mystery-<?= $idx ?>">Στο μυστήριο (τι αποδεικνύει το στοιχείο)</label>
                  <textarea id="clue-mystery-<?= $idx ?>" name="clues[<?= $idx ?>][in_mystery]"
                            class="input" rows="2" placeholder="Τι αποδεικνύει αυτό το στοιχείο στην υπόθεση..."><?= e($clue['in_mystery']) ?></textarea>
                </div>
              </div>
            </fieldset>
          <?php endforeach; ?>
        </div>

        <div class="field did-you-know-box paper paper--white">
          <label for="scenario-did-you-know">«Ήξερες ότι…» (για το σενάριο)</label>
          <textarea id="scenario-did-you-know" name="did_you_know" class="input" rows="2"
                    placeholder="Ιστορικό ή μουσειακό trivia σχετικό με το σενάριο..."><?= e($didYouKnow) ?></textarea>
        </div>
      </div>
    </div>

    <footer class="scenario-form__foot">
      <button type="submit" name="prev_step" value="1" class="btn btn--secondary">← Πίσω</button>
      <span class="scenario-form__step">Βήμα 3 από 5</span>
      <button type="submit" name="next_step" value="1" class="btn btn--primary">Επόμενο →</button>
    </footer>
  </form>
</section>

<script src="<?= url('frontend/js/scenario-clues.js') ?>" defer></script>
<?php require APP_ROOT . '/backend/includes/footer.php'; ?>