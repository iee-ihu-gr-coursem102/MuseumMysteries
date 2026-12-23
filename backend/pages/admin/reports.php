<?php

declare(strict_types=1);

/**
 * Σελίδα Διαχειριστή: Αναφορές & Διορθώσεις (Issue #99 · ΚΟ-08, ΚΟ-14 · Mockup 34).
 * Διαδρομή: backend/pages/admin/reports.php
 * Λειτουργίες:
 * - Έλεγχος ρόλου 'admin' (#44) και συγχρονισμός λειτουργίας διαχείρισης στο session.
 * - Κοινή διάταξη tabs για Αναφορές παικτών (#99) και Διορθώσεις δεδομένων (#100).
 * - Προβολή, φιλτράρισμα και επίλυση/απόρριψη αναφορών (PRG) με καταγραφή στο admin_action_log (#101).
 */

// Αρχικοποίηση εφαρμογής και helpers
require_once __DIR__ . '/../../includes/bootstrap.php';

// Έλεγχος ρόλου διαχειριστή (#44): κόβει με 403 όποιον δεν είναι admin
require_role('admin');

// Συγχρονισμός λειτουργίας στο session ώστε το header/nav να δείχνει το μενού admin
if (session_status() === PHP_SESSION_ACTIVE) {
    $_SESSION['mode'] = 'admin';
}

$pageTitle = 'Αναφορές & Διορθώσεις';
$activeNav = 'reports';

// Επικύρωση φίλτρου κατάστασης αναφορών από το query string
$allowedStatuses = ['pending', 'resolved', 'dismissed', 'all'];
$statusFilter = (string) ($_GET['status'] ?? 'pending');
if (!in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = 'pending';
}

// Ενεργό tab κοινής σελίδας admin: 'reports' (#99) ή 'corrections' (#100)
$activeTab = (string) ($_GET['tab'] ?? 'reports');
if (!in_array($activeTab, ['reports', 'corrections'], true)) {
    $activeTab = 'reports';
}

$pdo = db();

// Χειρισμός ενεργειών POST (επίλυση / απόρριψη αναφοράς) με μοτίβο PRG
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reportId = filter_input(INPUT_POST, 'report_id', FILTER_VALIDATE_INT);
    $action   = (string) ($_POST['action'] ?? '');

    // Αντιστοίχιση ενέργειας φόρμας σε επιτρεπτή τιμή enum του πίνακα reports
    $newStatus = match ($action) {
        'resolve' => 'resolved',
        'dismiss' => 'dismissed',
        default   => null,
    };

    // Διατήρηση του ενεργού tab και φίλτρου μετά την ανακατεύθυνση
    $redirectParams = ['tab' => 'reports'];
    if ($statusFilter !== 'pending') {
        $redirectParams['status'] = $statusFilter;
    }
    $redirectUrl = 'backend/pages/admin/reports.php?' . http_build_query($redirectParams);

    if (!$reportId || $reportId <= 0 || $newStatus === null) {
        flash('error', 'Μη έγκυρη ενέργεια αναφοράς.');
        redirect($redirectUrl);
    }

    try {
        // Συναλλαγή ώστε η ενημέρωση αναφοράς και το audit log (#101) να μένουν συνεπή
        $pdo->beginTransaction();

        // Ανάκτηση αναφοράς για επιβεβαίωση ύπαρξης και στοιχείων log
        $fetchStmt = $pdo->prepare(
            'SELECT id, user_id, scenario_id, status
             FROM reports
             WHERE id = :id
             LIMIT 1'
        );
        $fetchStmt->execute([':id' => $reportId]);
        $report = $fetchStmt->fetch(PDO::FETCH_ASSOC);

        if (!$report) {
            $pdo->rollBack();
            flash('error', 'Η αναφορά δεν βρέθηκε.');
            redirect($redirectUrl);
        }

        // Ενημέρωση κατάστασης αναφοράς
        $updStmt = $pdo->prepare(
            'UPDATE reports SET status = :status WHERE id = :id'
        );
        $updStmt->execute([
            ':status' => $newStatus,
            ':id'     => $reportId,
        ]);

        // Καταγραφή ενέργειας διαχειριστή στο admin_action_log (#101)
        $adminId = (int) (current_user()['id'] ?? 0);
        $logAction = $newStatus === 'resolved' ? 'report_resolved' : 'report_dismissed';
        $details = json_encode([
            'report_id'   => (int) $report['id'],
            'scenario_id' => (int) $report['scenario_id'],
            'status'      => $newStatus,
        ], JSON_UNESCAPED_UNICODE);

        $logStmt = $pdo->prepare(
            'INSERT INTO admin_action_log (admin_id, target_user_id, action, details)
             VALUES (:admin_id, :target_user_id, :action, :details)'
        );
        $logStmt->execute([
            ':admin_id'       => $adminId,
            ':target_user_id' => (int) $report['user_id'],
            ':action'         => $logAction,
            ':details'        => $details,
        ]);

        $pdo->commit();
        flash(
            'success',
            $newStatus === 'resolved'
                ? 'Η αναφορά σημειώθηκε ως επιλυμένη.'
                : 'Η αναφορά απορρίφθηκε.'
        );
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Admin report update error: ' . $e->getMessage());
        flash('error', 'Αδυναμία ενημέρωσης αναφοράς.');
    }

    redirect($redirectUrl);
}

// Συγκέντρωση μετρητών ανά κατάσταση για τα φίλτρα και το badge του tab
$counts = ['pending' => 0, 'resolved' => 0, 'dismissed' => 0];
$countStmt = $pdo->query('SELECT status, COUNT(*) AS cnt FROM reports GROUP BY status');
foreach ($countStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $st = (string) $row['status'];
    if (array_key_exists($st, $counts)) {
        $counts[$st] = (int) $row['cnt'];
    }
}

// Ανάκτηση αναφορών με στοιχεία σεναρίου και χρήστη (εκκρεμείς πρώτες)
$sql = 'SELECT r.id, r.user_id, r.scenario_id, r.reason, r.status, r.created_at,
               s.title AS scenario_title,
               u.username AS reporter_username
        FROM reports r
        INNER JOIN scenarios s ON s.id = r.scenario_id
        INNER JOIN users u ON u.id = r.user_id';
$params = [];

if ($statusFilter !== 'all') {
    $sql .= ' WHERE r.status = :status';
    $params[':status'] = $statusFilter;
}

$sql .= " ORDER BY (r.status = 'pending') DESC, r.created_at DESC, r.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reports = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/../../includes/header.php';
?>
<div class="admin-reports">
  <h1>Αναφορές &amp; Διορθώσεις</h1>

  <!-- Tabs κοινής σελίδας διαχείρισης (#99 αναφορές, #100 διορθώσεις δεδομένων) -->
  <nav class="admin-tabs" aria-label="Ενότητες διαχείρισης">
    <a class="btn <?= $activeTab === 'reports' ? 'btn--primary' : 'btn--secondary' ?>"
       href="<?= e(url('backend/pages/admin/reports.php?tab=reports&status=' . urlencode($statusFilter))) ?>">
      Αναφορές παικτών (<?= e((string) $counts['pending']) ?>)
    </a>
    <a class="btn <?= $activeTab === 'corrections' ? 'btn--primary' : 'btn--secondary' ?>"
       href="<?= e(url('backend/pages/admin/reports.php?tab=corrections')) ?>">
      Διορθώσεις δεδομένων (#100)
    </a>
  </nav>

  <!-- Εφάπαξ μηνύματα flash μετά από ενέργεια POST -->
  <?php foreach (flash_messages() as $msg): ?>
    <div class="flash flash--<?= e((string) $msg['type']) ?>">
      <?= e((string) $msg['message']) ?>
    </div>
  <?php endforeach; ?>

  <?php if ($activeTab === 'corrections'): ?>
    <!-- Placeholder ενότητας που θα συμπληρωθεί στο Issue #100 -->
    <section class="admin-section">
      <p>Η ενότητα διορθώσεων μεταδεδομένων ανήκει στο Issue #100 και θα προστεθεί εδώ.</p>
    </section>
  <?php else: ?>
    <!-- Φίλτρα κατάστασης αναφορών -->
    <nav class="admin-filters" aria-label="Φίλτρο αναφορών">
      <?php
      $filterLabels = [
          'pending'   => 'Εκκρεμείς (' . $counts['pending'] . ')',
          'resolved'  => 'Επιλυμένες (' . $counts['resolved'] . ')',
          'dismissed' => 'Απορριφθείσες (' . $counts['dismissed'] . ')',
          'all'       => 'Όλες',
      ];
      foreach ($filterLabels as $key => $label):
          $href = 'backend/pages/admin/reports.php?tab=reports&status=' . urlencode($key);
      ?>
        <a class="btn btn--sm <?= $statusFilter === $key ? 'btn--primary' : 'btn--secondary' ?>"
           href="<?= e(url($href)) ?>">
          <?= e($label) ?>
        </a>
      <?php endforeach; ?>
    </nav>

    <?php if ($reports === []): ?>
      <p>Δεν υπάρχουν αναφορές σε αυτή την κατάσταση.</p>
    <?php else: ?>
      <!-- Λίστα αναφορών με escaping και ενέργειες επίλυσης/απόρριψης -->
      <ul class="admin-reports__list">
        <?php foreach ($reports as $report): ?>
          <li class="admin-report-card">
            <div class="admin-report-card__meta">
              <strong><?= e((string) $report['scenario_title']) ?></strong>
              <span> · από <?= e((string) $report['reporter_username']) ?></span>
              <span> · <?= e((string) $report['created_at']) ?></span>
              <span class="badge badge--<?= e((string) $report['status']) ?>">
                <?= e((string) $report['status']) ?>
              </span>
            </div>
            <p class="admin-report-card__reason"><?= nl2br(e((string) $report['reason'])) ?></p>
            <div class="admin-report-card__actions">
              <?php
              $actionUrl = 'backend/pages/admin/reports.php?tab=reports&status=' . urlencode($statusFilter);
              ?>
              <form method="post" action="<?= e(url($actionUrl)) ?>" class="inline-form">
                <input type="hidden" name="report_id" value="<?= (int) $report['id'] ?>">
                <button type="submit" name="action" value="resolve" class="btn btn--primary btn--sm">
                  ✓ Επίλυση
                </button>
                <button type="submit" name="action" value="dismiss" class="btn btn--secondary btn--sm">
                  Απόρριψη
                </button>
              </form>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  <?php endif; ?>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>