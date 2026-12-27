<?php
declare(strict_types=1);

/**
 * Βοήθεια: συχνές ερωτήσεις (#105 · ΕΜ-10, ΕΜ-11 · mockup 35).
 * Ανοιχτή σε όλους, και χωρίς λογαριασμό.
 * Αναζήτηση και φίλτρα κατηγορίας στο frontend/js/help.js (χωρίς JS φαίνονται όλες οι ερωτήσεις).
 */
require_once __DIR__ . '/../includes/bootstrap.php';

$pageTitle = 'Βοήθεια — Museum Mysteries';

// Κατηγορίες: κλειδί => ετικέτα στα φίλτρα
$categories = [
    'players'  => 'Παίκτες',
    'creators' => 'Συγγραφείς',
    'sessions' => 'Συνεδρίες',
    'account'  => 'Λογαριασμός',
];

/*
 * Οι ερωτήσεις. Για κάθε μία:
 *   'category' – ένα από τα κλειδιά του $categories
 *   'question' – η ερώτηση
 *   'steps'    – (προαιρετικό) αριθμημένα βήματα
 *   'answer'   – (προαιρετικό) κείμενο απάντησης
 *   'tip'      – (προαιρετικό) συμβουλή με πλάγια γράμματα στο τέλος
 * Η πρώτη ερώτηση είναι ανοιχτή όταν φορτώνει η σελίδα.
 */
$faqs = [
    [
        'category' => 'creators',
        'question' => 'Πώς φτιάχνω το πρώτο μου σενάριο;',          // ΕΜ-11
        'steps'    => [
            'Από το μενού πάτα «Τα σενάριά μου» → «+ Νέο σενάριο».',
            'Διάλεξε τύπο: «Λύσε τον φόνο» ή «Escape room».',
            'Γράψε την ιστορία και πρόσθεσε εκθέματα από το «Αρχείο μουσείου».',
            'Όρισε υπόπτους ή λουκέτα και στείλε το για έλεγχο από το βήμα «Δημοσίευση».',
        ],
        'tip'      => '',
    ],
    [
        'category' => 'players',
        'question' => 'Πώς μπαίνω σε υπόθεση με κωδικό;',
        'answer'   => '',
    ],
    [
        'category' => 'account',
        'question' => 'Χρειάζομαι λογαριασμό για να παίξω;',
        'answer'   => '',
    ],
    [
        'category' => 'players',
        'question' => 'Πόσους πόντους κοστίζει ένα hint;',
        'answer'   => '',
    ],
    [
        'category' => 'creators',
        'question' => 'Γιατί το σενάριό μου είναι «Σε έλεγχο»;',
        'answer'   => '',
    ],
    [
        'category' => 'sessions',
        'question' => 'Πώς φτιάχνω συνεδρία για την ομάδα μου;',
        'answer'   => '',
    ],
    [
        'category' => 'account',
        'question' => 'Πώς γίνομαι Συγγραφέας;',
        'answer'   => '',
    ],
];

require APP_ROOT . '/backend/includes/header.php';
?>

<section class="help" aria-labelledby="help-title">
  <header class="help__head">
    <p class="help__eyebrow">Αρχείο βοήθειας</p>
    <h1 class="help__title" id="help-title">Συχνές ερωτήσεις</h1>
    <p class="help__lead">Ό,τι χρειάζεσαι για να λύσεις την πρώτη σου υπόθεση ή να γράψεις το πρώτο σου σενάριο.</p>
  </header>

  <div class="help__layout">
    <div class="help__main">
      <div class="field help__search">
        <label class="visually-hidden" for="help-search">Αναζήτηση στη βοήθεια</label>
        <input class="input" id="help-search" type="search" placeholder="Αναζήτηση στη βοήθεια…" autocomplete="off">
      </div>

      <div class="help__filters" role="group" aria-label="Κατηγορίες ερωτήσεων">
        <button class="chip" type="button" data-help-filter="all" aria-pressed="true">Όλα</button>
        <?php foreach ($categories as $key => $label): ?>
          <button class="chip" type="button" data-help-filter="<?= e($key) ?>" aria-pressed="false"><?= e($label) ?></button>
        <?php endforeach; ?>
      </div>

      <div class="help__list">
        <?php foreach ($faqs as $i => $faq): ?>
          <details class="paper paper--white help__item" data-category="<?= e($faq['category']) ?>" <?= $i === 0 ? 'open' : '' ?>>
            <summary class="help__question"><?= e($faq['question']) ?></summary>
            <div class="help__answer">
              <?php if (!empty($faq['steps'])): ?>
                <ol>
                  <?php foreach ($faq['steps'] as $step): ?>
                    <li><?= e($step) ?></li>
                  <?php endforeach; ?>
                </ol>
              <?php endif; ?>
              <?php if (!empty($faq['answer'])): ?>
                <p><?= e($faq['answer']) ?></p>
              <?php endif; ?>
              <?php if (!empty($faq['tip'])): ?>
                <p class="help__tip">Συμβουλή: <?= e($faq['tip']) ?></p>
              <?php endif; ?>
            </div>
          </details>
        <?php endforeach; ?>

        <p class="paper help__empty" data-help-empty hidden>Δεν βρέθηκε ερώτηση. Δοκίμασε άλλη λέξη ή διάλεξε «Όλα».</p>
      </div>
    </div>

    <aside class="help__side">
      <div class="help__card help__card--dark">
        <h2>Νέος/α εδώ;</h2>
        <p>Δες σε ένα λεπτό πώς λύνεις την πρώτη σου υπόθεση: στοιχεία, γρίφοι, hints και κατηγορία.</p>
        <!-- TODO: όταν μπει ο γρήγορος οδηγός (feature/guide), ο σύνδεσμος να ανοίγει τον οδηγό -->
        <a class="btn btn--primary" href="<?= e(url('backend/pages/catalog.php')) ?>">Γρήγορος οδηγός</a>
      </div>

      <div class="paper paper--white help__card">
        <h2>Δεν βρήκες απάντηση;</h2>
        <p>Μάθε περισσότερα για την εφαρμογή και τα δεδομένα της Europeana.</p>
        <a class="btn btn--secondary" href="<?= e(url('backend/pages/about.php')) ?>">Σχετικά</a>
      </div>
    </aside>
  </div>
</section>

<script src="<?= e(url('frontend/js/help.js')) ?>?v=<?= filemtime(APP_ROOT . '/frontend/js/help.js') ?>" defer></script>
<?php require APP_ROOT . '/backend/includes/footer.php'; ?>
