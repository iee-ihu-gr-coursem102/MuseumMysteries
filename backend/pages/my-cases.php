<?php
declare(strict_types=1);

/**
 * Οι υποθέσεις μου (#187): το αρχείο του ντετέκτιβ.
 * - Σε εξέλιξη: κάρτες με πρόοδο και «Συνέχεια» από εκεί που έμεινε (ΠΑ-05)
 * - Ολοκληρωμένες: λυμένες και ανεξιχνίαστες, με πόντους, χρόνο, ημερομηνία,
 *   «Παίξε ξανά» και «Τι έμαθες» (ΠΑ-18)
 * Οι εγκαταλειμμένες (ξεκίνα από την αρχή) δεν φαίνονται.
 */

require_once __DIR__ . '/../includes/bootstrap.php';

require_role('player');

$userId = (int) current_user()['id'];
$pdo    = db();

// Σε εξέλιξη: μία ανοιχτή ανά υπόθεση, με πόσα στοιχεία έχουν λυθεί από τα συνολικά
$stmt = $pdo->prepare(
    "SELECT ga.id, ga.scenario_id, ga.elapsed_seconds, ga.score,
            COALESCE(ga.resumed_at, ga.started_at) AS activity_at,
            s.title, s.type, s.cover_image,
            (SELECT COUNT(*) FROM puzzles p WHERE p.scenario_id = s.id) AS total,
            (SELECT COUNT(*) FROM puzzle_progress pp
              WHERE pp.attempt_id = ga.id AND pp.status = 'solved') AS solved
       FROM game_attempts ga
       JOIN scenarios s ON s.id = ga.scenario_id
      WHERE ga.user_id = ? AND ga.status = 'in_progress'
      ORDER BY activity_at DESC"
);
$stmt->execute([$userId]);
$open = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Ολοκληρωμένες: φίλτρο από τα chips (όλες / λυμένες / ανεξιχνίαστες)
$filters = [
    'all'      => ['Όλες', "ga.status IN ('completed', 'failed')"],
    'solved'   => ['Λυμένες', "ga.status = 'completed'"],
    'unsolved' => ['Ανεξιχνίαστες', "ga.status = 'failed'"],
];
$filter = (string) ($_GET['f'] ?? 'all');
if (!isset($filters[$filter])) {
    $filter = 'all';
}

$stmt = $pdo->prepare(
    "SELECT ga.id, ga.scenario_id, ga.status, ga.score, ga.elapsed_seconds,
            COALESCE(ga.ended_at, ga.started_at) AS ended_at,
            s.title, s.type
       FROM game_attempts ga
       JOIN scenarios s ON s.id = ga.scenario_id
      WHERE ga.user_id = ? AND " . $filters[$filter][1] . "
      ORDER BY ended_at DESC"
);
$stmt->execute([$userId]);
$done = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Πόσες έχει σε κάθε φίλτρο (για τον αριθμό δίπλα στο chip)
$stmt = $pdo->prepare(
    "SELECT SUM(status = 'completed') AS solved, SUM(status = 'failed') AS unsolved
       FROM game_attempts WHERE user_id = ? AND status IN ('completed', 'failed')"
);
$stmt->execute([$userId]);
$counts = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
$counts = [
    'solved'   => (int) ($counts['solved'] ?? 0),
    'unsolved' => (int) ($counts['unsolved'] ?? 0),
];
$counts['all'] = $counts['solved'] + $counts['unsolved'];

// Το αποτέλεσμα με λέξεις: στο escape room «Απέδρασες / Δεν πρόλαβες»
$resultLabel = static function (array $row): array {
    $escape = ($row['type'] ?? '') === 'escape_room';
    return $row['status'] === 'completed'
        ? [$escape ? 'Απέδρασες' : 'Λύθηκε', 'green']
        : [$escape ? 'Δεν πρόλαβες' : 'Ανεξιχνίαστη', 'red'];
};

$typeLabels = ['mystery' => 'Φόνος', 'escape_room' => 'Escape room'];
$formatTime = static fn(int $s): string => sprintf('%02d:%02d', intdiv($s, 60), $s % 60);
$formatDate = static fn(?string $d): string => $d ? date('d/m/Y', (int) strtotime($d)) : '—';

$pageTitle = 'Οι υποθέσεις μου';
$activeNav = 'my-cases';
require APP_ROOT . '/backend/includes/header.php';
?>
<section class="my-cases">
  <header class="my-cases__head">
    <h1><?= e($pageTitle) ?></h1>
    <p class="my-cases__intro">Οι υποθέσεις που άνοιξες: συνέχισε όσες έμειναν στη μέση ή ξαναπαίξε για καλύτερο σκορ.</p>
  </header>

  <?php if ($open === [] && $counts['all'] === 0): ?>
    <!-- Δεν έχει παίξει ακόμα τίποτα -->
    <div class="my-cases__empty paper paper--white">
      <h2>Ο φάκελός σου είναι άδειος</h2>
      <p>Διάλεξε μια υπόθεση από τον κατάλογο και ξεκίνα την πρώτη σου έρευνα.</p>
      <a class="btn btn--primary" href="<?= url('backend/pages/catalog.php') ?>">Κατάλογος υποθέσεων</a>
    </div>
  <?php else: ?>

    <?php if ($open !== []): ?>
      <h2 class="my-cases__title">Σε εξέλιξη <span class="my-cases__count"><?= count($open) ?></span></h2>
      <div class="case-grid my-cases__open">
        <?php foreach ($open as $row): ?>
          <?php
            $total   = (int) $row['total'];
            $solved  = (int) $row['solved'];
            $percent = $total > 0 ? (int) round($solved * 100 / $total) : 0;
            $cover   = !empty($row['cover_image'])
                ? url((string) $row['cover_image'])
                : url('frontend/img/no-image.svg');
          ?>
          <article class="case-card paper paper--kraft folder my-cases__card">
            <?= paperclip() ?>
            <figure class="case-card__photo polaroid paper paper--white">
              <img src="<?= e($cover) ?>" alt="">
              <figcaption>
                <h3 class="case-card__title"><?= e($row['title']) ?></h3>
              </figcaption>
            </figure>

            <div class="my-cases__progress">
              <span class="progress" role="progressbar" aria-label="Πρόοδος"
                    aria-valuenow="<?= $percent ?>" aria-valuemin="0" aria-valuemax="100">
                <span class="progress__fill" style="--value: <?= $percent ?>%"></span>
              </span>
              <p class="my-cases__meta" title="Τελευταία φορά: <?= e($formatDate($row['activity_at'])) ?>">
                <span><?= $solved ?> από <?= $total ?> στοιχεία</span>
                <span title="Χρόνος μέχρι τώρα"><?= $formatTime((int) $row['elapsed_seconds']) ?></span>
              </p>
            </div>

            <!-- Η ίδια φόρμα με την εισαγωγή: το game-start βρίσκει την ανοιχτή προσπάθεια και συνεχίζει -->
            <form method="post" action="<?= url('backend/actions/game-start.php') ?>">
              <input type="hidden" name="id" value="<?= (int) $row['scenario_id'] ?>">
              <button class="btn btn--primary btn--block" type="submit">Συνέχεια</button>
            </form>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <div class="my-cases__done paper paper--white">
      <div class="my-cases__done-head">
        <h2 class="my-cases__title my-cases__title--ink">Ολοκληρωμένες</h2>
        <nav class="my-cases__filters" aria-label="Φίλτρο">
          <?php foreach ($filters as $key => [$label]): ?>
            <a class="chip" href="<?= url('backend/pages/my-cases.php' . ($key === 'all' ? '' : '?f=' . $key)) ?>"
               <?= $key === $filter ? 'aria-pressed="true" aria-current="page"' : '' ?>>
              <?= e($label) ?> (<?= $counts[$key] ?>)
            </a>
          <?php endforeach; ?>
        </nav>
      </div>

      <?php if ($done === []): ?>
        <p class="my-cases__none">
          <?= $counts['all'] === 0 ? 'Δεν έχεις ολοκληρώσει ακόμα κάποια υπόθεση.' : 'Καμία υπόθεση σε αυτό το φίλτρο.' ?>
        </p>
      <?php else: ?>
        <div class="table-wrap">
          <table class="table my-cases__table">
            <thead>
              <tr>
                <th>Υπόθεση</th>
                <th>Αποτέλεσμα</th>
                <th class="table__num">Πόντοι</th>
                <th class="table__num">Χρόνος</th>
                <th>Ημερομηνία</th>
                <th><span class="visually-hidden">Ενέργειες</span></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($done as $row): ?>
                <?php [$result, $color] = $resultLabel($row); ?>
                <tr>
                  <td data-label="Υπόθεση">
                    <strong class="my-cases__case"><?= e($row['title']) ?></strong>
                    <span class="my-cases__type"><?= e($typeLabels[$row['type']] ?? $row['type']) ?></span>
                  </td>
                  <td data-label="Αποτέλεσμα"><span class="status status--<?= $color === 'green' ? 'ok' : 'warn' ?>"><?= e($result) ?></span></td>
                  <td data-label="Πόντοι" class="table__num"><?= (int) $row['score'] ?></td>
                  <td data-label="Χρόνος" class="table__num"><?= $formatTime((int) $row['elapsed_seconds']) ?></td>
                  <td data-label="Ημερομηνία" class="table__num"><?= e($formatDate($row['ended_at'])) ?></td>
                  <td>
                    <div class="table__actions">
                      <a class="btn btn--secondary btn--sm" href="<?= url('backend/pages/game/learned.php?id=' . (int) $row['scenario_id']) ?>">Τι έμαθες</a>
                      <a class="btn btn--primary btn--sm" href="<?= url('backend/pages/game/intro.php?id=' . (int) $row['scenario_id']) ?>">Παίξε ξανά</a>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</section>
<?php require APP_ROOT . '/backend/includes/footer.php'; ?>
