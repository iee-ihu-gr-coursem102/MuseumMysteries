<?php
declare(strict_types=1);

// Φόρτωση βασικού περιβάλλοντος εφαρμογής (DB helper, helpers, auth) και διαχείρισης συνεδρίας.
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/sessions.php';

// Επιβολή ρόλου δημιουργού (creator) πριν την πρόσβαση στα στατιστικά σεναρίου.
require_role('creator');
$user = current_user();
$authorId = (int) $user['id'];
$pdo = db();

// Επικύρωση παραμέτρου id σεναρίου από το query string.
$scenarioId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($scenarioId <= 0) {
    flash('error', 'Μη έγκυρο σενάριο.');
    redirect(url('backend/pages/scenarios.php'));
}

// Έλεγχος ιδιοκτησίας: ο τρέχων δημιουργός πρέπει να είναι ο κάτοχος του σεναρίου.
$stmt = $pdo->prepare('
    SELECT id, title, type, duration, publication_status, creator_id
    FROM scenarios
    WHERE id = :id AND creator_id = :creator_id
    LIMIT 1
');
$stmt->execute(['id' => $scenarioId, 'creator_id' => $authorId]);
$scenario = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$scenario) {
    flash('error', 'Δεν έχετε πρόσβαση στα στατιστικά αυτού του σεναρίου.');
    redirect(url('backend/pages/scenarios.php'));
}

// Ανάλυση φίλτρου εύρους (scope): all | session:<id> | team:<id>.
$filterRaw = (string) ($_GET['scope'] ?? 'all');
$filterType = 'all';
$filterId = 0;

if (preg_match('/^(session|team):(\d+)$/', $filterRaw, $m)) {
    $filterType = $m[1];
    $filterId = (int) $m[2];
}

// Ανάκτηση συνεδριών και σχετικών ομάδων του σεναρίου για το dropdown φίλτρου.
$sessionsStmt = $pdo->prepare('
    SELECT gs.id, gs.join_code, gs.status, gs.created_at, t.id AS team_id, t.name AS team_name
    FROM game_sessions gs
    LEFT JOIN teams t ON t.id = gs.team_id
    WHERE gs.scenario_id = :scenario_id
    ORDER BY gs.created_at DESC
');
$sessionsStmt->execute(['scenario_id' => $scenarioId]);
$sessions = $sessionsStmt->fetchAll(PDO::FETCH_ASSOC);

// Συλλογή μοναδικών ομάδων (key: team_id, value: team_name).
$teams = [];
foreach ($sessions as $s) {
    if (!empty($s['team_id'])) {
        $teams[(int) $s['team_id']] = (string) $s['team_name'];
    }
}

// Δυναμική κατασκευή JOIN, WHERE και παραμέτρων PDO ανάλογα με το επιλεγμένο scope.
$joins = '';
$where = ['ga.scenario_id = :scenario_id'];
$params = ['scenario_id' => $scenarioId];

if ($filterType === 'session' && $filterId > 0) {
    $joins .= ' INNER JOIN participants p ON p.id = ga.participant_id ';
    $where[] = 'p.session_id = :session_id';
    $params['session_id'] = $filterId;
} elseif ($filterType === 'team' && $filterId > 0) {
    $joins .= ' INNER JOIN participants p ON p.id = ga.participant_id INNER JOIN game_sessions gs ON gs.id = p.session_id ';
    $where[] = 'gs.team_id = :team_id';
    $params['team_id'] = $filterId;
}

$whereSql = implode(' AND ', $where);

// Υπολογισμός βασικών KPIs (συνολικές προσπάθειες, ολοκληρώσεις, μέσος χρόνος, 7ήμερο).
$kpiStmt = $pdo->prepare("
    SELECT
        COUNT(*) AS plays_count,
        SUM(CASE WHEN ga.status = 'completed' THEN 1 ELSE 0 END) AS solved_count,
        ROUND(AVG(CASE WHEN ga.status = 'completed' AND ga.elapsed_seconds > 0 THEN ga.elapsed_seconds / 60 END)) AS avg_minutes,
        SUM(CASE WHEN ga.started_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 1 ELSE 0 END) AS plays_7d
    FROM game_attempts ga
    {$joins}
    WHERE {$whereSql}
");
$kpiStmt->execute($params);
$kpis = $kpiStmt->fetch(PDO::FETCH_ASSOC) ?: [
    'plays_count' => 0,
    'solved_count' => 0,
    'avg_minutes' => null,
    'plays_7d' => 0,
];

// Συγκεντρωτική βαθμολογία και πλήθος αξιολογήσεων σεναρίου.
$ratingStmt = $pdo->prepare('
    SELECT COUNT(*) AS ratings_count, ROUND(AVG(rating), 1) AS rating_avg
    FROM ratings
    WHERE scenario_id = :scenario_id
');
$ratingStmt->execute(['scenario_id' => $scenarioId]);
$rating = $ratingStmt->fetch(PDO::FETCH_ASSOC) ?: ['ratings_count' => 0, 'rating_avg' => null];

// Παράγωγες μεταβλητές KPIs για ασφαλή απόδοση στις κάρτες.
$totalPlays    = (int) ($kpis['plays_count'] ?? 0);
$solvedCount   = (int) ($kpis['solved_count'] ?? 0);
$plays7d       = (int) ($kpis['plays_7d'] ?? 0);
$solvePct      = $totalPlays > 0 ? (int) round(($solvedCount / $totalPlays) * 100) : 0;
$avgMinutes    = isset($kpis['avg_minutes']) && $kpis['avg_minutes'] !== null ? (int) round((float) $kpis['avg_minutes']) : null;
$durationLimit = isset($scenario['duration']) && $scenario['duration'] !== null ? (int) $scenario['duration'] : null;
$ratingsCount  = (int) ($rating['ratings_count'] ?? 0);
$ratingAvgText = isset($rating['rating_avg']) && $rating['rating_avg'] !== null ? (string) $rating['rating_avg'] : '—';

// Πρόοδος ανά γρίφο και μέσος όρος hints.
// Χρησιμοποιείται :p_scenario_id για αποφυγή SQLSTATE[HY093] και το φίλτρο εφαρμόζεται στο LEFT JOIN
// ώστε γρίφοι χωρίς σχετικές προσπάθειες στο scope να μην χάνονται.
$attemptJoinSql = "LEFT JOIN game_attempts ga ON ga.id = pp.attempt_id";
if ($filterType === 'session' && $filterId > 0) {
    $attemptJoinSql .= " INNER JOIN participants p ON p.id = ga.participant_id AND p.session_id = :session_id";
} elseif ($filterType === 'team' && $filterId > 0) {
    $attemptJoinSql .= " INNER JOIN participants p ON p.id = ga.participant_id INNER JOIN game_sessions gs ON gs.id = p.session_id AND gs.team_id = :team_id";
}
$attemptJoinSql .= " AND ga.scenario_id = :scenario_id";

$puzzlesStmt = $pdo->prepare("
    SELECT
        p.id,
        p.position,
        p.prompt,
        (SELECT e.description FROM puzzle_unlocks pu JOIN evidence e ON e.id = pu.evidence_id
          WHERE pu.puzzle_id = p.id ORDER BY e.position LIMIT 1) AS evidence_title,
        COUNT(pp.attempt_id) AS attempts_cnt,
        SUM(CASE WHEN pp.status = 'solved' THEN 1 ELSE 0 END) AS solved_cnt,
        COALESCE(h_stats.avg_hints, 0) AS avg_hints
    FROM puzzles p
    LEFT JOIN puzzle_progress pp ON pp.puzzle_id = p.id
    {$attemptJoinSql}
    LEFT JOIN (
        SELECT
            h.puzzle_id,
            ROUND(AVG(uh_per_attempt.hints_cnt), 1) AS avg_hints
        FROM hints h
        INNER JOIN (
            SELECT attempt_id, hint_id, COUNT(*) AS hints_cnt
            FROM used_hints
            GROUP BY attempt_id, hint_id
        ) uh_per_attempt ON uh_per_attempt.hint_id = h.id
        GROUP BY h.puzzle_id
    ) h_stats ON h_stats.puzzle_id = p.id
    WHERE p.scenario_id = :p_scenario_id
    GROUP BY p.id, p.position, p.prompt, h_stats.avg_hints
    ORDER BY p.position ASC, p.id ASC
");
$puzzleParams = array_merge($params, ['p_scenario_id' => $scenarioId]);
$puzzlesStmt->execute($puzzleParams);
$puzzles = $puzzlesStmt->fetchAll(PDO::FETCH_ASSOC);

// Κατανομή κατηγοριών ανά ύποπτο. Φέρνουμε και s.is_culprit (πηγή αλήθειας δράστη)
// πέρα από το MAX(a.is_correct) ώστε η σφραγίδα «ΔΡΑΣΤΗΣ» να μην εξαρτάται μόνο από κατηγορίες.
$suspectsStmt = $pdo->prepare("
    SELECT s.id, s.name, s.image_ref, s.is_culprit, COUNT(x.id) AS accusations_cnt, 0 AS is_correct
      FROM suspects s
      LEFT JOIN (
            SELECT a.id, a.suspect_id
              FROM accusations a
              INNER JOIN game_attempts ga ON ga.id = a.attempt_id
              {$joins}
             WHERE {$whereSql}
           ) x ON x.suspect_id = s.id
     WHERE s.scenario_id = :s_scenario_id
     GROUP BY s.id, s.name, s.image_ref, s.is_culprit
     ORDER BY s.id
");
$suspectsStmt->execute($params + ['s_scenario_id' => $scenarioId]);
$suspects = $suspectsStmt->fetchAll(PDO::FETCH_ASSOC);

// Υπολογισμός μέγιστου πλήθους κατηγοριών και πιο συχνού λάθος υπόπτου.
$maxAccusations = 0;
$topWrongSuspect = null;
$topWrongCnt = 0;
foreach ($suspects as $s) {
    $cnt = (int) ($s['accusations_cnt'] ?? 0);
    if ($cnt > $maxAccusations) {
        $maxAccusations = $cnt;
    }
    $isCulprit = ((int) ($s['is_culprit'] ?? 0) === 1) || ((int) ($s['is_correct'] ?? 0) === 1);
    if (!$isCulprit && $cnt > $topWrongCnt) {
        $topWrongCnt = $cnt;
        $topWrongSuspect = $s;
    }
}

// Ιστόγραμμα χρόνου λύσης σε διαστήματα λεπτών (buckets).
$timesStmt = $pdo->prepare("
    SELECT
        CASE
            WHEN ga.status = 'failed' OR ga.status = 'abandoned' THEN 'expired'
            WHEN (ga.elapsed_seconds / 60) < 10 THEN 'lt_10'
            WHEN (ga.elapsed_seconds / 60) < 13 THEN '10_13'
            WHEN (ga.elapsed_seconds / 60) < 16 THEN '13_16'
            WHEN (ga.elapsed_seconds / 60) < 19 THEN '16_19'
            ELSE '19_20'
        END AS bucket_key,
        COUNT(*) AS cnt
    FROM game_attempts ga
    {$joins}
    WHERE {$whereSql}
    GROUP BY bucket_key
");
$timesStmt->execute($params);

// Αρχικοποίηση όλων των buckets στο 0 ώστε να εμφανίζονται σταθερά στο ιστόγραμμα.
$timeBuckets = [
    'lt_10'   => 0,
    '10_13'   => 0,
    '13_16'   => 0,
    '16_19'   => 0,
    '19_20'   => 0,
    'expired' => 0,
];
foreach ($timesStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $k = (string) $row['bucket_key'];
    if (isset($timeBuckets[$k])) {
        $timeBuckets[$k] = (int) $row['cnt'];
    }
}

// Ενιαίος πίνακας ετικετών για το ιστόγραμμα χρόνου (αποφεύγει διπλότυπο fallback στο HTML).
$timeLabels = [
    'lt_10'   => "<10'",
    '10_13'   => "10–13'",
    '13_16'   => "13–16'",
    '16_19'   => "16–19'",
    '19_20'   => "19–20'",
    'expired' => 'Έληξε',
];

// Ανάκτηση των 5 πιο πρόσφατων σχολίων μαζί με βαθμολογία χρήστη (αν υπάρχει).
$commentsStmt = $pdo->prepare('
    SELECT c.body, c.created_at, u.username, r.rating
    FROM comments c
    INNER JOIN users u ON u.id = c.user_id
    LEFT JOIN ratings r ON r.scenario_id = c.scenario_id AND r.user_id = c.user_id
    WHERE c.scenario_id = :scenario_id
    ORDER BY c.created_at DESC
    LIMIT 5
');
$commentsStmt->execute(['scenario_id' => $scenarioId]);
$comments = $commentsStmt->fetchAll(PDO::FETCH_ASSOC);

// Εντοπισμός του δυσκολότερου γρίφου (χαμηλότερο ποσοστό επιτυχίας με τουλάχιστον 1 προσπάθεια).
$hardestPuzzle = null;
$lowestRate = INF;
foreach ($puzzles as $pz) {
    $att = (int) ($pz['attempts_cnt'] ?? 0);
    if ($att <= 0) {
        continue;
    }
    $sol = (int) ($pz['solved_cnt'] ?? 0);
    $rate = $sol / $att;
    if ($rate < $lowestRate) {
        $lowestRate = $rate;
        $hardestPuzzle = $pz;
        $hardestPuzzle['pct'] = (int) round($rate * 100);
    }
}

// Μέγιστη τιμή bucket για κανονικοποίηση ύψους στηλών (με ασφάλεια διαίρεσης με το μηδέν).
$maxTimeBucket = $timeBuckets !== [] ? max($timeBuckets) : 0;

$pageTitle = $scenario['title'] . ' · Στατιστικά';
require_once __DIR__ . '/../includes/header.php';
?>
<!-- Layout του Mockup 24: φάκελος με αυτάκι επιστροφής και φύλλο στατιστικών -->
<div class="stats-folder">
  <div class="stats-folder__tab">
    <a class="stats-folder__back" href="<?= e(url('backend/pages/scenarios.php')) ?>">← Τα σενάριά μου</a>
  </div>

  <section class="stats-folder__sheet" aria-labelledby="stats-title">
    <header class="stats-head">
      <div>
        <h1 id="stats-title" class="stats-title">
          <?= e((string) $scenario['title']) ?> <span>· Στατιστικά</span>
        </h1>
      </div>

      <!-- Φίλτρο ομάδας / συνεδρίας -->
      <form method="get" class="stats-filter">
        <input type="hidden" name="id" value="<?= $scenarioId ?>">
        <label for="scope-select">Δείξε</label>
        <select id="scope-select" name="scope" onchange="this.form.submit()">
          <option value="all" <?= $filterType === 'all' ? 'selected' : '' ?>>Όλα τα παιχνίδια</option>
          <?php if ($teams !== []): ?>
            <optgroup label="Ομάδες">
              <?php foreach ($teams as $teamId => $teamName): ?>
                <?php $val = 'team:' . $teamId; ?>
                <option value="<?= e($val) ?>" <?= $filterRaw === $val ? 'selected' : '' ?>>
                  <?= e($teamName) ?>
                </option>
              <?php endforeach; ?>
            </optgroup>
          <?php endif; ?>
          <?php if ($sessions !== []): ?>
            <optgroup label="Συνεδρίες">
              <?php foreach ($sessions as $sess): ?>
                <?php $val = 'session:' . (int) $sess['id']; ?>
                <option value="<?= e($val) ?>" <?= $filterRaw === $val ? 'selected' : '' ?>>
                  #<?= (int) $sess['id'] ?> (<?= e((string) $sess['join_code']) ?>)
                </option>
              <?php endforeach; ?>
            </optgroup>
          <?php endif; ?>
        </select>
      </form>
    </header>

    <!-- 4 KPIs -->
    <div class="kpi-grid">
      <article class="kpi-card">
        <div class="kpi-card__value"><?= $totalPlays ?></div>
        <div class="kpi-card__label">παιχνίδια</div>
        <div class="kpi-card__meta">+<?= $plays7d ?> αυτή την εβδομάδα</div>
      </article>

      <article class="kpi-card">
        <div class="kpi-card__value"><?= $solvePct ?>%</div>
        <div class="kpi-card__label">έλυσαν την υπόθεση</div>
        <div class="kpi-card__meta"><?= $solvedCount ?> από <?= $totalPlays ?></div>
      </article>

      <article class="kpi-card">
        <div class="kpi-card__value"><?= $avgMinutes !== null ? $avgMinutes . "'" : '—' ?></div>
        <div class="kpi-card__label">μέσος χρόνος</div>
        <div class="kpi-card__meta"><?= $durationLimit !== null ? 'όριο ' . $durationLimit . "'" : 'χωρίς όριο' ?></div>
      </article>

      <article class="kpi-card">
        <div class="kpi-card__value">★ <?= e($ratingAvgText) ?></div>
        <div class="kpi-card__label">βαθμολογία</div>
        <div class="kpi-card__meta">
          <a href="<?= e(url('backend/pages/scenario-reviews.php?id=' . $scenarioId)) ?>">
            <?= $ratingsCount ?> αξιολογήσεις
          </a>
        </div>
      </article>
    </div>

    <!-- Πλέγμα 2 στηλών αναλυτικών γραφημάτων -->
    <div class="stats-grid">
      <!-- Πού κολλάνε οι παίκτες -->
      <section class="panel" aria-labelledby="puzzles-heading">
        <div class="panel__head">
          <h2 id="puzzles-heading">Πού κολλάνε οι παίκτες</h2>
          <span class="panel__sub">ποσοστό λύσης · μέσος hints</span>
        </div>

        <?php if ($puzzles === []): ?>
          <p class="empty-state">Δεν υπάρχουν ακόμη καταγεγραμμένα στοιχεία/γρίφοι για αυτό το σενάριο.</p>
        <?php else: ?>
          <ul class="puzzle-bars">
            <?php foreach ($puzzles as $p): ?>
              <?php
              $att = (int) $p['attempts_cnt'];
              $pct = $att > 0 ? (int) round(((int) $p['solved_cnt'] / $att) * 100) : 0;
              $barClass = $pct < 55 ? 'bar--warn' : 'bar--ok';
              ?>
              <li class="puzzle-bar">
                <div class="puzzle-bar__label">
                  <?= (int) $p['position'] ?>. <?= e((string) ($p['evidence_title'] ?? mb_strimwidth((string) $p['prompt'], 0, 40, '…'))) ?>
                </div>
                <div class="puzzle-bar__track">
                  <div class="puzzle-bar__fill <?= $barClass ?>" style="width: <?= $pct ?>%"></div>
                </div>
                <div class="puzzle-bar__pct"><?= $pct ?>%</div>
                <div class="puzzle-bar__hints"><?= e(number_format((float) $p['avg_hints'], 1, ',', '.')) ?> hints</div>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>

        <?php if ($hardestPuzzle !== null && $hardestPuzzle['pct'] < 60): ?>
          <div class="callout-warn">
            <div>
              <strong>Ο γρίφος #<?= (int) $hardestPuzzle['position'] ?> δυσκολεύει τους περισσότερους παίκτες (<?= (int) $hardestPuzzle['pct'] ?>%).</strong>
              <span>Πρόσθεσε ένα πιο σαφές hint ή άλλαξε την ερώτηση.</span>
            </div>
            <a class="btn btn--secondary" href="<?= e(url('backend/pages/scenario-edit.php?id=' . $scenarioId)) ?>">
              Διόρθωσε
            </a>
          </div>
        <?php endif; ?>
      </section>

      <!-- Ποιον κατηγόρησαν -->
      <section class="panel" aria-labelledby="suspects-heading">
        <div class="panel__head">
          <h2 id="suspects-heading">Ποιον κατηγόρησαν</h2>
        </div>

        <?php if ($suspects === []): ?>
          <p class="empty-state">Δεν υπάρχουν ακόμη κατηγορίες για το επιλεγμένο φίλτρο.</p>
        <?php else: ?>
          <div class="suspects-grid">
            <?php foreach ($suspects as $s): ?>
              <?php
              $cnt = (int) $s['accusations_cnt'];
              $pct = $maxAccusations > 0 ? (int) round(($cnt / $maxAccusations) * 100) : 0;
              $isCulprit = ((int) ($s['is_culprit'] ?? 0) === 1) || ((int) ($s['is_correct'] ?? 0) === 1);
              ?>
              <article class="suspect-card <?= $isCulprit ? 'is-culprit' : '' ?>">
                <div class="suspect-card__avatar" aria-hidden="true">
                  <?php if ($isCulprit): ?>
                    <span class="stamp-culprit">ΔΡΑΣΤΗΣ</span>
                  <?php endif; ?>
                </div>
                <div class="suspect-card__name"><?= e((string) $s['name']) ?></div>
                <div class="suspect-card__pct"><?= $pct ?>%</div>
                <div class="suspect-card__bar">
                  <span style="width: <?= $pct ?>%"></span>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
          <?php if ($topWrongSuspect !== null): ?>
            <p class="suspects-note">
              Ο πιο συχνός λάθος ύποπτος: <strong><?= e((string) $topWrongSuspect['name']) ?></strong>
            </p>
          <?php endif; ?>
        <?php endif; ?>
      </section>

      <!-- Χρόνος λύσης -->
      <section class="panel" aria-labelledby="time-heading">
        <div class="panel__head">
          <h2 id="time-heading">Χρόνος λύσης</h2>
          <span class="panel__sub">λεπτά</span>
        </div>

        <div class="hist">
          <?php foreach ($timeBuckets as $key => $cnt): ?>
            <?php $heightPct = $maxTimeBucket > 0 ? (int) round(($cnt / $maxTimeBucket) * 100) : 0; ?>
            <div class="hist__col">
              <span class="hist__val"><?= $cnt ?></span>
              <div class="hist__bar-wrap">
                <div class="hist__bar <?= $key === 'expired' ? 'hist__bar--muted' : '' ?>" style="height: <?= $heightPct ?>%"></div>
              </div>
              <span class="hist__label"><?= e((string) ($timeLabels[$key] ?? $key)) ?></span>
            </div>
          <?php endforeach; ?>
        </div>
      </section>

      <!-- Σχόλια παικτών -->
      <section class="panel" aria-labelledby="comments-heading">
        <div class="panel__head">
          <h2 id="comments-heading">Σχόλια παικτών</h2>
        </div>

        <?php if ($comments === []): ?>
          <p class="empty-state">Δεν υπάρχουν ακόμη σχόλια για αυτό το σενάριο.</p>
        <?php else: ?>
          <ul class="comments-list">
            <?php foreach ($comments as $c): ?>
              <li class="comment-card">
                <p class="comment-card__body">«<?= e((string) $c['body']) ?>»</p>
                <div class="comment-card__meta">
                  <span><?= e((string) $c['username']) ?></span>
                  <?php if ($c['rating'] !== null): ?>
                    <span class="comment-card__stars"><?= str_repeat('★', (int) $c['rating']) ?></span>
                  <?php endif; ?>
                </div>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </section>
    </div>
  </section>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>