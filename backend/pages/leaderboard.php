<?php
/**
 * Σελίδα Leaderboard (Mockup 15 / Issue #88):
 * Κατάταξη ανά σενάριο (ΚΟ-01) και γενική κατάταξη (ΚΟ-02),
 * με εξαίρεση του δημιουργού του σεναρίου (ΚΟ-05, ga.user_id <> s.creator_id),
 * κορυφαίους σε polaroid κάρτες και πίνακα κατάταξης (styleguide ενότητα 12).
 */

// Φορτώνουμε το βασικό περιβάλλον (ρυθμίσεις, db(), helpers).
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/game.php';

// Καθορίζουμε ενεργή προβολή: 'scenario' (ανά σενάριο) ή 'global' (γενική).
$requestedView = (string) ($_GET['view'] ?? 'scenario');
$view = in_array($requestedView, ['scenario', 'global'], true) ? $requestedView : 'scenario';

// Ανακτούμε όλα τα δημόσια & δημοσιευμένα σενάρια για την επιλογή σεναρίου.
$scenarios = [];
$dbError = null;

try {
    $scenStmt = db()->prepare(
        "SELECT id, title, era, place, creator_id
           FROM scenarios
          WHERE publication_status = 'published'
            AND visibility = 'public'
          ORDER BY title ASC"
    );
    $scenStmt->execute();
    $scenarios = $scenStmt->fetchAll();
} catch (PDOException $e) {
    $dbError = 'Δεν ήταν δυνατή η φόρτωση των σεναρίων από τη βάση δεδομένων.';
}

// Επιλέγουμε το ενεργό σενάριο από το ?id= του URL ή το πρώτο διαθέσιμο.
$selectedScenarioId = null;
$selectedScenario = null;

if (!empty($scenarios)) {
    $rawId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $validIds = array_map(static fn(array $s): int => (int) $s['id'], $scenarios);

    if ($rawId !== false && $rawId !== null && in_array((int) $rawId, $validIds, true)) {
        $selectedScenarioId = (int) $rawId;
    } else {
        $selectedScenarioId = $validIds[0];
    }

    foreach ($scenarios as $s) {
        if ((int) $s['id'] === $selectedScenarioId) {
            $selectedScenario = $s;
            break;
        }
    }
}

// Βοηθητική συνάρτηση: μετατρέπει δευτερόλεπτα σε ΜΜ:ΔΔ (π.χ. 290 -> 04:50).
$formatDuration = static function (int $seconds): string {
    $safeSeconds = max(0, $seconds);
    return sprintf('%02d:%02d', intdiv($safeSeconds, 60), $safeSeconds % 60);
};

$rows = [];
$extraCount = 0;
$limit = 50;
$selectedScenarioTitle = $selectedScenario ? (string) $selectedScenario['title'] : '';
$selectedScenarioMeta = '';

if ($selectedScenario) {
    $metaParts = [];
    if (!empty($selectedScenario['era'])) {
        $metaParts[] = (string) $selectedScenario['era'];
    }
    if (!empty($selectedScenario['place'])) {
        $metaParts[] = (string) $selectedScenario['place'];
    }
    $selectedScenarioMeta = implode(' · ', $metaParts);
}

if ($dbError === null) {
    try {
        if ($view === 'scenario') {
            // --- Κατάταξη ανά σενάριο (ΚΟ-01, ΚΟ-05) ---
            // Χρησιμοποιούμε την κοινή load_scenario_leaders() ώστε ο κανόνας
            // «ένας παίκτης = μία θέση με την καλύτερη προσπάθειά του» και η εξαίρεση
            // του δημιουργού να βρίσκονται σε ένα μόνο σημείο.
            if ($selectedScenarioId !== null) {
                $fetchedLeaders = load_scenario_leaders($selectedScenarioId, $limit + 1);
                $mapped = [];
                foreach ($fetchedLeaders as $leader) {
                    $mapped[] = [
                        'player_name'    => (string) $leader['name'],
                        'attempt_status' => 'completed',
                        'score'          => (int) $leader['score'],
                        'seconds'        => (int) $leader['seconds'],
                    ];
                }

                if (count($mapped) > $limit) {
                    $extraCount = count($mapped) - $limit;
                    $rows = array_slice($mapped, 0, $limit);
                } else {
                    $rows = $mapped;
                }
            }
        } else {
            // --- Γενική κατάταξη (ΚΟ-02, ΚΟ-05) ---
            // Κάθε παίκτης μετράει το πολύ μία φορά ανά δημόσιο δημοσιευμένο σενάριο
            // με την καλύτερη ολοκληρωμένη προσπάθειά του (score DESC, elapsed_seconds ASC),
            // εξαιρώντας τον δημιουργό του σεναρίου (εκτός αν creator_id είναι NULL).
            $sql = "
                SELECT u.username AS player_name,
                       SUM(best_per_scenario.best_score) AS total_score,
                       COUNT(*) AS solved_count,
                       SUM(best_per_scenario.best_seconds) AS total_seconds
                  FROM (
                        SELECT ranked.user_id,
                               ranked.scenario_id,
                               ranked.score AS best_score,
                               ranked.elapsed_seconds AS best_seconds
                          FROM (
                                SELECT ga.user_id,
                                       ga.scenario_id,
                                       ga.score,
                                       ga.elapsed_seconds,
                                       ROW_NUMBER() OVER (
                                           PARTITION BY ga.user_id, ga.scenario_id
                                           ORDER BY ga.score DESC, ga.elapsed_seconds ASC
                                       ) AS rn
                                  FROM game_attempts ga
                                  JOIN scenarios s ON s.id = ga.scenario_id
                                 WHERE ga.status = 'completed'
                                   AND s.publication_status = 'published'
                                   AND s.visibility = 'public'
                                   AND ga.user_id IS NOT NULL
                                   AND (s.creator_id IS NULL OR ga.user_id <> s.creator_id)
                               ) ranked
                         WHERE ranked.rn = 1
                       ) best_per_scenario
                  JOIN users u ON u.id = best_per_scenario.user_id
                 GROUP BY u.id, u.username
                 ORDER BY total_score DESC, solved_count DESC, total_seconds ASC
                 LIMIT " . ($limit + 1);
            $stmt = db()->prepare($sql);
            $stmt->execute();
            $fetched = $stmt->fetchAll();

            if (count($fetched) > $limit) {
                $extraCount = count($fetched) - $limit;
                $rows = array_slice($fetched, 0, $limit);
            } else {
                $rows = $fetched;
            }
        }
    } catch (PDOException $e) {
        $dbError = 'Δεν ήταν δυνατή η ανάκτηση της κατάταξης από τη βάση δεδομένων.';
    }
}

// Κορυφαία τριάδα (1, 2, 3) για τις polaroid κάρτες.
$topThree = array_slice($rows, 0, 3);

// Μεταβλητές για τα κοινά header.php και footer.php.
$pageTitle = 'Leaderboard';
$activeNav = 'leaderboard';
require APP_ROOT . '/backend/includes/header.php';
?>

<section class="leaderboard-screen">
  <header class="leaderboard-header">
    <h1 class="leaderboard-title"><?= e($pageTitle) ?></h1>
    <p class="leaderboard-subtitle">
      <?php if ($view === 'scenario' && $selectedScenarioTitle !== ''): ?>
        <strong><?= e($selectedScenarioTitle) ?></strong>
        <?php if ($selectedScenarioMeta !== ''): ?>
          <span> · <?= e($selectedScenarioMeta) ?></span>
        <?php endif; ?>
      <?php else: ?>
        Συνολική κατάταξη ντετέκτιβ σε δημόσια σενάρια
      <?php endif; ?>
    </p>
  </header>

  <!-- Καρτέλες εναλλαγής προβολής (styleguide ενότητα 8) -->
  <nav class="tabs" aria-label="Επιλογή κατάταξης">
    <?php
      $scenarioTabUrl = url('backend/pages/leaderboard.php?view=scenario'
          . ($selectedScenarioId !== null ? '&id=' . $selectedScenarioId : ''));
      $globalTabUrl = url('backend/pages/leaderboard.php?view=global');
    ?>
    <a class="tabs__tab<?= $view === 'scenario' ? ' is-active' : '' ?>"
       href="<?= e($scenarioTabUrl) ?>"
       <?= $view === 'scenario' ? 'aria-current="page"' : '' ?>>
      Ανά σενάριο
    </a>
    <a class="tabs__tab<?= $view === 'global' ? ' is-active' : '' ?>"
       href="<?= e($globalTabUrl) ?>"
       <?= $view === 'global' ? 'aria-current="page"' : '' ?>>
      Γενική κατάταξη
    </a>
  </nav>

  <div class="tabs-panel">
    <?php if ($view === 'scenario' && !empty($scenarios)): ?>
      <!-- Επιλογή σεναρίου -->
      <form method="get"
            action="<?= e(url('backend/pages/leaderboard.php')) ?>"
            class="leaderboard-picker">
        <input type="hidden" name="view" value="scenario">
        <div class="field leaderboard-picker__field">
          <label for="leaderboard-scenario">Επιλογή σεναρίου</label>
          <select id="leaderboard-scenario" name="id" class="input input--select">
            <?php foreach ($scenarios as $scenario): ?>
              <?php $sid = (int) $scenario['id']; ?>
              <option value="<?= $sid ?>" <?= $sid === $selectedScenarioId ? 'selected' : '' ?>>
                <?= e((string) $scenario['title']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <button type="submit" class="btn btn--primary leaderboard-picker__btn">Προβολή</button>
      </form>
    <?php endif; ?>

    <?php if ($dbError !== null): ?>
      <p class="flash flash--error"><?= e($dbError) ?></p>
    <?php elseif (empty($rows)): ?>
      <p class="flash flash--info">Δεν υπάρχουν ακόμη ολοκληρωμένες προσπάθειες για αυτή την κατάταξη.</p>
    <?php else: ?>
      <div class="leaderboard-board">
        <h2 class="leaderboard-board__heading">Πίνακας τιμής ντετέκτιβ</h2>

        <div class="leaderboard-content">
          <!-- Κορυφαία τριάδα (1, 2, 3) σε polaroid κάρτες -->
          <div class="leaderboard-podium-col">
            <div class="leaderboard-podium" aria-label="Κορυφαίοι ντετέκτιβ">
              <?php foreach ($topThree as $idx => $leader): ?>
                <?php
                  $place = $idx + 1;
                  $tiltClass = $place === 1 ? '' : ($place === 2 ? 'paper--tilt-left' : 'paper--tilt-right');
                  $leaderScore = $view === 'scenario' ? (int) $leader['score'] : (int) $leader['total_score'];
                  $leaderTime  = $view === 'scenario'
                      ? $formatDuration((int) $leader['seconds'])
                      : $formatDuration((int) $leader['total_seconds']);
                ?>
                <figure class="polaroid paper paper--white <?= $tiltClass ?> leaderboard-card leaderboard-card--rank-<?= $place ?>">
                  <span class="rank-badge rank-badge--<?= $place ?>" aria-label="Θέση <?= $place ?>"><?= $place ?></span>
                  <div class="leaderboard-avatar" aria-hidden="true">🕵️</div>
                  <figcaption>
                    <div class="leaderboard-card__name"><?= e((string) $leader['player_name']) ?></div>
                    <div class="leaderboard-card__stats">
                      <div><strong><?= $leaderScore ?></strong> πόντοι</div>
                      <div><?= e($leaderTime) ?></div>
                    </div>
                  </figcaption>
                </figure>
              <?php endforeach; ?>
            </div>

            <?php if (!empty($topThree)): ?>
              <p class="leaderboard-best-badge">Καλύτερος ντετέκτιβ: <?= e((string) $topThree[0]['player_name']) ?></p>
            <?php endif; ?>
          </div>

          <!-- Πίνακας κατάταξης (styleguide ενότητα 12: .paper.table-wrap > table.table) -->
          <div class="leaderboard-table-col">
            <div class="paper paper--white table-wrap leaderboard-table-wrap">
              <table class="table leaderboard-table">
                <caption class="visually-hidden">
                  <?= $view === 'scenario'
                      ? e('Κατάταξη σεναρίου: ' . $selectedScenarioTitle)
                      : 'Γενική κατάταξη παικτών' ?>
                </caption>
                <thead>
                  <tr>
                    <th scope="col">#</th>
                    <th scope="col">Ντετέκτιβ</th>
                    <?php if ($view === 'scenario'): ?>
                      <th scope="col">Αποτέλεσμα</th>
                      <th scope="col">Πόντοι</th>
                      <th scope="col">Χρόνος</th>
                    <?php else: ?>
                      <th scope="col">Συνολικοί πόντοι</th>
                      <th scope="col">Λυμένα σενάρια</th>
                      <th scope="col">Συνολικός χρόνος</th>
                    <?php endif; ?>
                  </tr>
                </thead>
                <tbody class="motion-stagger">
                  <?php foreach ($rows as $index => $row): ?>
                    <?php $pos = $index + 1; ?>
                    <tr>
                      <td class="table__num">
                        <span class="rank-badge<?= $pos <= 3 ? ' rank-badge--' . $pos : ' rank-badge--plain' ?>">
                          <?= $pos ?>
                        </span>
                      </td>
                      <td class="leaderboard-player"><?= e((string) $row['player_name']) ?></td>
                      <?php if ($view === 'scenario'): ?>
                        <td>
                          <?php if (($row['attempt_status'] ?? '') === 'completed'): ?>
                            <span class="leaderboard-status leaderboard-status--solved">ΛΥΘΗΚΕ</span>
                          <?php endif; ?>
                        </td>
                        <td class="table__num leaderboard-score"><?= (int) $row['score'] ?></td>
                        <td class="table__num leaderboard-time"><?= e($formatDuration((int) $row['seconds'])) ?></td>
                      <?php else: ?>
                        <td class="table__num leaderboard-score"><?= (int) $row['total_score'] ?></td>
                        <td class="table__num"><?= (int) $row['solved_count'] ?></td>
                        <td class="table__num leaderboard-time"><?= e($formatDuration((int) $row['total_seconds'])) ?></td>
                      <?php endif; ?>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>

            <?php if ($extraCount > 0): ?>
              <p class="leaderboard-extra">+ <?= $extraCount ?> ακόμα ντετέκτιβ...</p>
            <?php endif; ?>
          </div>
        </div>

        <!-- Κάτω μπάρα: κανόνας κατάταξης & πλοήγηση -->
        <footer class="leaderboard-footer">
          <p class="leaderboard-rule">
            Κατάταξη: πόντοι ↓, μετά χρόνος ↑ · Ο δημιουργός δεν συμμετέχει στην κατάταξη των δικών του σεναρίων.
          </p>
          <div class="leaderboard-actions">
            <a href="<?= e(url('backend/pages/catalog.php')) ?>" class="btn btn--secondary">Άλλη υπόθεση</a>
          </div>
        </footer>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require APP_ROOT . '/backend/includes/footer.php'; ?>