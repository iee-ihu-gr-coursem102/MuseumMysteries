<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';
require_role('admin');

$pdo = db();

$pageTitle = 'Πίνακας ελέγχου';
$activeNav = 'dashboard';                      // ενεργό «Πίνακας ελέγχου» στο μενού
$pageStyles = ['frontend/css/screens/admin-dashboard.css'];

// 1. KPI μετρήσεις
$usersTotal      = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$creatorsTotal   = (int) $pdo->query("SELECT COUNT(DISTINCT ur.user_id) FROM user_roles ur JOIN roles r ON r.id = ur.role_id WHERE r.name = 'creator'")->fetchColumn();
$scenariosTotal  = (int) $pdo->query('SELECT COUNT(*) FROM scenarios')->fetchColumn();
$scenariosPub    = (int) $pdo->query("SELECT COUNT(*) FROM scenarios WHERE publication_status = 'published'")->fetchColumn();
$scenariosReview = (int) $pdo->query("SELECT COUNT(*) FROM scenarios WHERE publication_status = 'pending_review'")->fetchColumn();

$openReports = 0;
try {
    $openReports = (int) $pdo->query("SELECT COUNT(*) FROM reports WHERE status = 'pending'")->fetchColumn();
} catch (Throwable $e) {
    $openReports = 0;
}

$openCorrections = 0;
try {
    $openCorrections = (int) $pdo->query("SELECT COUNT(*) FROM metadata_corrections WHERE status = 'pending'")->fetchColumn();
} catch (Throwable $e) {
    $openCorrections = 0;
}

$attentionTotal = $openReports + $openCorrections;

// 2. Ουρά «Χρειάζονται προσοχή»
$pendingScenarios = $pdo->query(
    "SELECT s.id, s.title, s.updated_at, u.username
       FROM scenarios s
       LEFT JOIN users u ON u.id = s.creator_id
      WHERE s.publication_status = 'pending_review'
      ORDER BY s.updated_at ASC, s.id ASC
      LIMIT 5"
)->fetchAll(PDO::FETCH_ASSOC);

$pendingReports = [];
try {
    $pendingReports = $pdo->query(
        "SELECT r.id, r.reason, r.created_at, s.title AS scenario_title
           FROM reports r
           LEFT JOIN scenarios s ON s.id = r.scenario_id
          WHERE r.status = 'pending'
          ORDER BY r.created_at DESC, r.id DESC
          LIMIT 5"
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $pendingReports = [];
}

// 3. Παιχνίδια ανά ημέρα (τελευταίες 7 ημέρες)
$daysMap = [];
$dayLabels = [
    'Mon' => 'Δευ', 'Tue' => 'Τρι', 'Wed' => 'Τετ',
    'Thu' => 'Πεμ', 'Fri' => 'Παρ', 'Sat' => 'Σαβ', 'Sun' => 'Κυρ',
];
for ($i = 6; $i >= 0; $i--) {
    $ts = strtotime("-{$i} days");
    $key = date('Y-m-d', $ts);
    $daysMap[$key] = [
        'label' => $dayLabels[date('D', $ts)] ?? date('D', $ts),
        'count' => 0,
    ];
}

try {
    $rows = $pdo->query(
        "SELECT DATE(started_at) AS d, COUNT(*) AS c
           FROM game_attempts
          WHERE started_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
          GROUP BY DATE(started_at)"
    )->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $row) {
        if (isset($daysMap[$row['d']])) {
            $daysMap[$row['d']]['count'] = (int) $row['c'];
        }
    }
} catch (Throwable $e) {
    // Κρατάμε μηδενικά αν δεν υπάρχει δραστηριότητα
}

$maxDayCount = max(1, ...array_column($daysMap, 'count'));

// 4. Κατάσταση συστήματος / Ενεργές συνδέσεις
$activeSessions = 0;
$activePlayers  = 0;
try {
    $activeSessions = (int) $pdo->query("SELECT COUNT(*) FROM game_sessions WHERE status IN ('waiting', 'active')")->fetchColumn();
    $activePlayers  = (int) $pdo->query(
        "SELECT COUNT(*) FROM participants p
           JOIN game_sessions gs ON gs.id = p.session_id
          WHERE gs.status IN ('waiting', 'active')"
    )->fetchColumn();
} catch (Throwable $e) {
    $activeSessions = 0;
    $activePlayers  = 0;
}
$missingImages = 0;
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM artifacts WHERE image_url IS NULL OR TRIM(image_url) = ''");
    $missingImages = (int) $stmt->fetchColumn();
} catch (Throwable $e) {
    $missingImages = 0;
}
// 5. Καταγραφή σημαντικών ενεργειών admin (admin_action_log)
// Europeana: ρυθμισμένο κλειδί και αποτυχίες στις τελευταίες 24 ώρες (artifact_cache_log)
$europeanaKey      = (string) config('europeana_key', '') !== '';
$europeanaFailures = 0;
try {
    $europeanaFailures = (int) $pdo->query(
        "SELECT COUNT(*) FROM artifact_cache_log
          WHERE status = 'failure' AND created_at >= NOW() - INTERVAL 1 DAY"
    )->fetchColumn();
} catch (Throwable $e) {
    $europeanaFailures = 0;
}

$actionLogs = [];
try {
    $actionLogs = $pdo->query(
        "SELECT l.id, l.action, l.details, l.created_at,
                au.username AS admin_username,
                tu.username AS target_username
           FROM admin_action_log l
           LEFT JOIN users au ON au.id = l.admin_id
           LEFT JOIN users tu ON tu.id = l.target_user_id
          ORDER BY l.created_at DESC, l.id DESC
          LIMIT 15"
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $actionLogs = [];
}

// Ενέργειες του admin_action_log στα ελληνικά (ό,τι δεν είναι εδώ φαίνεται όπως είναι)
$actionLabels = [
    'scenario_approved'    => 'Έγκριση σεναρίου',
    'scenario_returned'    => 'Επιστροφή σεναρίου',
    'scenario_rejected'    => 'Απόρριψη σεναρίου',
    'scenario_unpublished' => 'Απόσυρση σεναρίου',
    'report_resolved'      => 'Αναφορά: λύθηκε',
    'report_dismissed'     => 'Αναφορά: απορρίφθηκε',
    'metadata_approved'    => 'Διόρθωση: εγκρίθηκε',
    'metadata_rejected'    => 'Διόρθωση: απορρίφθηκε',
    'update_user_roles'    => 'Αλλαγή ρόλων',
    'suspend_user'         => 'Αναστολή χρήστη',
    'unsuspend_user'       => 'Άρση αναστολής',
];

/** Οι λεπτομέρειες (JSON) σε μία σύντομη φράση: σενάριο, πεδίο, ρόλοι ή αιτία */
function admin_log_summary(?string $json): string
{
    $d = json_decode((string) $json, true);
    if (!is_array($d)) {
        return trim((string) $json) !== '' ? (string) $json : '—';
    }
    $fields = ['title' => 'τίτλος', 'date_text' => 'χρονολογία', 'place' => 'τόπος', 'creator' => 'δημιουργός'];
    $parts  = [];
    if (!empty($d['scenario_title'])) $parts[] = '«' . $d['scenario_title'] . '»';
    if (!empty($d['field']))          $parts[] = 'πεδίο: ' . ($fields[$d['field']] ?? $d['field']);
    if (!empty($d['new_roles']))      $parts[] = 'ρόλοι: ' . (is_array($d['new_roles']) ? implode(', ', $d['new_roles']) : $d['new_roles']);
    if (!empty($d['reason']))         $parts[] = mb_strimwidth((string) $d['reason'], 0, 60, '…');
    return $parts ? implode(' · ', $parts) : '—';
}

$monthsEl = [1 => 'Ιανουαρίου', 'Φεβρουαρίου', 'Μαρτίου', 'Απριλίου', 'Μαΐου', 'Ιουνίου', 'Ιουλίου', 'Αυγούστου', 'Σεπτεμβρίου', 'Οκτωβρίου', 'Νοεμβρίου', 'Δεκεμβρίου'];
$daysEl   = ['Sunday' => 'Κυριακή', 'Monday' => 'Δευτέρα', 'Tuesday' => 'Τρίτη', 'Wednesday' => 'Τετάρτη', 'Thursday' => 'Πέμπτη', 'Friday' => 'Παρασκευή', 'Saturday' => 'Σάββατο'];
$todayLabel = ($daysEl[date('l')] ?? '') . ' ' . date('j') . ' ' . ($monthsEl[(int) date('n')] ?? '');

require_once __DIR__ . '/../../includes/header.php';
?>

<section class="admin-dash">
  <header class="admin-dash__head">
    <h1 class="admin-dash__title">Πίνακας ελέγχου</h1>
    <span class="admin-dash__date"><?= e($todayLabel) ?></span>
  </header>

  <!-- KPI Κάρτες -->
  <div class="admin-dash__kpis">
    <a class="kpi-box" href="<?= e(url('backend/pages/admin/users.php')) ?>">
      <strong class="kpi-box__num"><?= $usersTotal ?></strong>
      <span class="kpi-box__label">χρήστες</span>
      <span class="kpi-box__meta"><?= $creatorsTotal ?> δημιουργοί</span>
    </a>

    <a class="kpi-box" href="<?= e(url('backend/pages/admin/scenarios.php')) ?>">
      <strong class="kpi-box__num"><?= $scenariosTotal ?></strong>
      <span class="kpi-box__label">σενάρια</span>
      <span class="kpi-box__meta"><?= $scenariosPub ?> δημόσια</span>
    </a>

    <a class="kpi-box kpi-box--warn" href="<?= e(url('backend/pages/admin/scenarios.php')) ?>">
      <strong class="kpi-box__num"><?= $scenariosReview ?></strong>
      <span class="kpi-box__label">σε αναμονή</span>
      <span class="kpi-box__meta">για έγκριση</span>
    </a>

    <a class="kpi-box kpi-box--alert" href="<?= e(url('backend/pages/admin/reports.php')) ?>">
      <strong class="kpi-box__num"><?= $attentionTotal ?></strong>
      <span class="kpi-box__label">θέλουν προσοχή</span>
      <span class="kpi-box__meta"><?= $openReports ?> αναφορές · <?= $openCorrections ?> διορθώσεις</span>
    </a>
  </div>

  <!-- Κύριο Grid -->
  <div class="admin-dash__grid">
    <!-- Αριστερά: Χρειάζονται προσοχή (όσο ψηλή η δεξιά στήλη) -->
    <article class="dash-panel dash-panel--attention">
      <div class="dash-panel__head">
        <h2>Χρειάζονται προσοχή</h2>
      </div>

      <?php if ($pendingScenarios === [] && $pendingReports === [] && $openCorrections === 0): ?>
        <div class="dash-allclear">
          <span class="dash-allclear__icon" aria-hidden="true">✓</span>
          <p><strong>Όλα εντάξει</strong>Δεν υπάρχουν σενάρια σε έλεγχο, αναφορές ή διορθώσεις που περιμένουν.</p>
        </div>
      <?php else: ?>
        <ul class="attention-list">
          <?php foreach ($pendingScenarios as $sc): ?>
            <li>
              <a class="attention-item" href="<?= e(url('backend/pages/admin/scenarios.php?id=' . (int) $sc['id'])) ?>">
                <span class="att-badge att-badge--review">ΕΛΕΓΧΟΣ</span>
                <span class="attention-item__body">
                  <strong><?= e((string) $sc['title']) ?></strong>
                  <small><?= e((string) ($sc['username'] ?? 'Δημιουργός')) ?></small>
                </span>
                <span class="attention-item__arrow" aria-hidden="true">→</span>
              </a>
            </li>
          <?php endforeach; ?>

          <?php foreach ($pendingReports as $rep): ?>
            <li>
              <a class="attention-item" href="<?= e(url('backend/pages/admin/reports.php')) ?>">
                <span class="att-badge att-badge--report">ΑΝΑΦΟΡΑ</span>
                <span class="attention-item__body">
                  <strong><?= e(mb_strimwidth((string) ($rep['reason'] ?? 'Αναφορά'), 0, 70, '…')) ?></strong>
                  <small><?= e((string) ($rep['scenario_title'] ?? 'Σενάριο')) ?></small>
                </span>
                <span class="attention-item__arrow" aria-hidden="true">→</span>
              </a>
            </li>
          <?php endforeach; ?>

          <?php if ($openCorrections > 0): ?>
            <li>
              <a class="attention-item" href="<?= e(url('backend/pages/admin/reports.php')) ?>">
                <span class="att-badge att-badge--fix">ΔΙΟΡΘΩΣΗ</span>
                <span class="attention-item__body">
                  <strong><?= $openCorrections ?> <?= $openCorrections === 1 ? 'νέα διόρθωση' : 'νέες διορθώσεις' ?> μεταδεδομένων</strong>
                  <small>προς έλεγχο από διαχειριστή</small>
                </span>
                <span class="attention-item__arrow" aria-hidden="true">→</span>
              </a>
            </li>
          <?php endif; ?>
        </ul>
      <?php endif; ?>
    </article>

    <!-- Δεξιά: Παιχνίδια 7 ημερών + Κατάσταση συστήματος -->
    <div class="admin-dash__side">
      <article class="dash-panel">
        <div class="dash-panel__head">
          <h2>Παιχνίδια ανά ημέρα</h2>
          <span class="dash-panel__sub">τελευταίες 7 μέρες</span>
        </div>
        <div class="week-chart" role="img" aria-label="Ραβδόγραμμα παιχνιδιών τελευταίων 7 ημερών">
          <?php $i = 0; foreach ($daysMap as $day): $pct = (int) round(($day['count'] / $maxDayCount) * 100); $isLast = ($i === 6); $i++; ?>
            <div class="week-chart__col">
              <span class="week-chart__val"><?= $day['count'] ?></span>
              <div class="week-chart__track">
                <div class="week-chart__bar<?= $isLast ? ' is-today' : '' ?>" style="height: <?= max($day['count'] > 0 ? 8 : 2, $pct) ?>%"></div>
              </div>
              <span class="week-chart__lbl"><?= e($day['label']) ?></span>
            </div>
          <?php endforeach; ?>
        </div>
      </article>

      <article class="dash-panel">
        <div class="dash-panel__head">
          <h2>Κατάσταση συστήματος</h2>
        </div>
        <ul class="status-list">
          <li>
            <span class="status-dot <?= !$europeanaKey ? 'is-alert' : ($europeanaFailures > 0 ? 'is-warn' : 'is-ok') ?>"></span>
            <strong>Europeana API</strong>
            <span><?= !$europeanaKey ? 'λείπει κλειδί API' : ($europeanaFailures > 0 ? (int) $europeanaFailures . ' αποτυχίες (24 ώρες)' : 'εντάξει') ?></span>
          </li>
          <li>
            <span class="status-dot is-ok"></span>
            <strong>Βάση δεδομένων</strong>
            <span>εντάξει</span>
          </li>
          <li>
            <span class="status-dot is-info"></span>
            <strong>Ενεργές συνεδρίες</strong>
            <span><?= (int) $activeSessions ?> τώρα (<?= (int) $activePlayers ?> παίκτες)</span>
          </li>
          <li>
            <span class="status-dot <?= $missingImages > 0 ? 'is-warn' : 'is-ok' ?>"></span>
            <strong>Εικόνες εκθεμάτων</strong>
            <span><?= $missingImages === 0 ? 'εντάξει' : (int) $missingImages . ' χωρίς URL' ?></span>
          </li>
        </ul>
      </article>
    </div>
  </div>

  <!-- Καταγραφή σημαντικών ενεργειών admin -->
  <article class="dash-panel admin-dash__logs">
    <div class="dash-panel__head">
      <h2>Πρόσφατες ενέργειες διαχειριστή</h2>
    </div>

    <?php if ($actionLogs === []): ?>
      <p class="dash-empty">Δεν έχουν καταγραφεί ακόμα ενέργειες διαχειριστή.</p>
    <?php else: ?>
      <div class="log-table-wrap">
        <table class="log-table">
          <thead>
            <tr>
              <th>Ημερομηνία</th>
              <th>Διαχειριστής</th>
              <th>Ενέργεια</th>
              <th>Χρήστης-στόχος</th>
              <th>Λεπτομέρειες</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($actionLogs as $log): ?>
             <tr>
                <td><?= e(date('d/m H:i', strtotime((string) $log['created_at']))) ?></td>
                <td><?= e((string) ($log['admin_username'] ?? '—')) ?></td>
                <td><span class="log-action"><?= e($actionLabels[$log['action']] ?? (string) $log['action']) ?></span></td>
                <td><?= e((string) ($log['target_username'] ?? '—')) ?></td>
                <td><?= e(admin_log_summary($log['details'] ?? null)) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </article>
</section>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>