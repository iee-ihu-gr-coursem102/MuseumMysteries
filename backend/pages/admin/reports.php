<?php

declare(strict_types=1);

/**
 * Σελίδα Διαχειριστή: Αναφορές & Διορθώσεις (ΚΟ-08, ΚΟ-14 · Mockup 34).
 * Διαδρομή: backend/pages/admin/reports.php
 * Λειτουργίες:
 * - Έλεγχος ρόλου 'admin' και συγχρονισμός λειτουργίας διαχείρισης στο session.
 * - Κοινή διάταξη tabs για Αναφορές παικτών και Διορθώσεις δεδομένων.
 * - Προβολή, φιλτράρισμα, επίλυση/απόρριψη αναφορών και απόσυρση σεναρίου (PRG)
 *   με καταγραφή στο admin_action_log.
 */

// Αρχικοποίηση εφαρμογής και helpers
require_once __DIR__ . '/../../includes/bootstrap.php';

// Έλεγχος ρόλου διαχειριστή: κόβει με 403 όποιον δεν είναι admin
require_role('admin');
require_once __DIR__ . '/../../includes/metadata-corrections.php';

if (empty($_SESSION['metadata_review_token'])) {
    $_SESSION['metadata_review_token'] = bin2hex(random_bytes(32));
}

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

// Ενεργό tab κοινής σελίδας admin: 'reports' ή 'corrections'
$activeTab = (string) ($_GET['tab'] ?? 'reports');
if (!in_array($activeTab, ['reports', 'corrections'], true)) {
    $activeTab = 'reports';
}

$pdo = db();

// Χειρισμός ενεργειών POST (επίλυση / απόρριψη / απόσυρση σεναρίου) με μοτίβο PRG
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Διατήρηση του ενεργού tab και φίλτρου μετά την ανακατεύθυνση
    $redirectParams = ['tab' => 'reports'];
    if ($statusFilter !== 'pending') {
        $redirectParams['status'] = $statusFilter;
    }
    $redirectUrl = 'backend/pages/admin/reports.php?' . http_build_query($redirectParams);

    // Έλεγχος CSRF token αν υπάρχει helper στο repository
    if (function_exists('verify_csrf') && !verify_csrf($_POST['csrf_token'] ?? '')) {
        flash('error', 'Μη έγκυρο αίτημα ασφαλείας (CSRF).');
        redirect($redirectUrl);
    }

    $reportId = filter_input(INPUT_POST, 'report_id', FILTER_VALIDATE_INT);
    $action   = (string) ($_POST['action'] ?? '');

    // Υποστηρίζουμε και 'unpublish' (απόσυρση σεναρίου -> 'resolved' στην αναφορά)
    $newStatus = match ($action) {
        'resolve'   => 'resolved',
        'dismiss'   => 'dismissed',
        'unpublish' => 'resolved',
        default     => null,
    };

    if (!$reportId || $reportId <= 0 || $newStatus === null) {
        flash('error', 'Μη έγκυρη ενέργεια αναφοράς.');
        redirect($redirectUrl);
    }

    try {
        // Συναλλαγή ώστε η ενημέρωση αναφοράς/σεναρίου και το audit log να μένουν συνεπή
        $pdo->beginTransaction();

        // Κλείδωμα αναφοράς και ανάκτηση reason για το admin_feedback στην απόσυρση
        $fetchStmt = $pdo->prepare(
            'SELECT id, user_id, scenario_id, reason, status
             FROM reports
             WHERE id = :id
             LIMIT 1
             FOR UPDATE'
        );
        $fetchStmt->execute([':id' => $reportId]);
        $report = $fetchStmt->fetch(PDO::FETCH_ASSOC);

        if (!$report) {
            $pdo->rollBack();
            flash('error', 'Η αναφορά δεν βρέθηκε.');
            redirect($redirectUrl);
        }

        $adminId = (int) (current_user()['id'] ?? 0);

        // Κλάδος απόσυρσης δημοσιευμένου σεναρίου
        if ($action === 'unpublish') {
            $scenarioId = (int) $report['scenario_id'];

            // Κλείδωμα σεναρίου ώστε να ελέγξουμε ύπαρξη και δημιουργό
            $scenStmt = $pdo->prepare(
                'SELECT id, creator_id, title, publication_status
                 FROM scenarios
                 WHERE id = :id
                 LIMIT 1
                 FOR UPDATE'
            );
            $scenStmt->execute([':id' => $scenarioId]);
            $scenario = $scenStmt->fetch(PDO::FETCH_ASSOC);

            if (!$scenario) {
                $pdo->rollBack();
                flash('error', 'Το σενάριο δεν βρέθηκε.');
                redirect($redirectUrl);
            }

            // Επιστροφή στον συγγραφέα με το κείμενο της αναφοράς στο admin_feedback
            $feedback = (string) $report['reason'];
            $updScen = $pdo->prepare(
                'UPDATE scenarios
                 SET publication_status = :status,
                     admin_feedback = :feedback,
                     reviewed_by = :reviewed_by
                 WHERE id = :id'
            );
            $updScen->execute([
                ':status'      => 'returned',
                ':feedback'    => $feedback,
                ':reviewed_by' => $adminId > 0 ? $adminId : null,
                ':id'          => $scenarioId,
            ]);

            // Η αναφορά σημειώνεται ως επιλυμένη
            $updReport = $pdo->prepare(
                "UPDATE reports SET status = 'resolved' WHERE id = :id"
            );
            $updReport->execute([':id' => $reportId]);

            // Καταγραφή απόσυρσης στο admin_action_log με action scenario_unpublished
            $details = json_encode([
                'report_id'   => (int) $report['id'],
                'scenario_id' => $scenarioId,
                'title'       => (string) $scenario['title'],
                'feedback'    => $feedback,
            ], JSON_UNESCAPED_UNICODE);

            $logStmt = $pdo->prepare(
                'INSERT INTO admin_action_log (admin_id, target_user_id, action, details)
                 VALUES (:admin_id, :target_user_id, :action, :details)'
            );
            $logStmt->execute([
                ':admin_id'       => $adminId,
                ':target_user_id' => $scenario['creator_id'] !== null ? (int) $scenario['creator_id'] : null,
                ':action'         => 'scenario_unpublished',
                ':details'        => $details,
            ]);

            $pdo->commit();
            flash('success', 'Το σενάριο αποσύρθηκε (returned) και η αναφορά σημειώθηκε ως επιλυμένη.');
            redirect($redirectUrl);
        }

        // Ενημέρωση κατάστασης αναφοράς (resolve / dismiss)
        $updStmt = $pdo->prepare(
            'UPDATE reports SET status = :status WHERE id = :id'
        );
        $updStmt->execute([
            ':status' => $newStatus,
            ':id'     => $reportId,
        ]);

        // Καταγραφή ενέργειας διαχειριστή στο admin_action_log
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

// Φέρνουμε cover_image και publication_status σεναρίου για το polaroid & την απόσυρση
$sql = 'SELECT r.id, r.user_id, r.scenario_id, r.reason, r.status, r.created_at,
               s.title AS scenario_title,
               s.cover_image,
               s.publication_status AS scenario_status,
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
// Μετρητές και φίλτρα διορθώσεων μεταδεδομένων.
$correctionCounts = [
    'pending' => 0,
    'approved' => 0,
    'rejected' => 0,
];

$countStmt = $pdo->query(
    'SELECT status, COUNT(*) AS cnt
     FROM metadata_corrections
     GROUP BY status'
);

foreach ($countStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $correctionCounts[$row['status']] = (int) $row['cnt'];
}

$correctionFilter = $_GET['correction_status'] ?? 'pending';

if (!in_array($correctionFilter, ['pending', 'approved', 'rejected', 'all'], true)) {
    $correctionFilter = 'pending';
}

$corrections = [];
$correctionFields = metadata_correction_fields();

if ($activeTab === 'corrections') {
    $sql = 'SELECT mc.*, a.title, a.creator, a.museum,
                   a.date_text, a.description, a.place,
                   a.object_type, a.image_url, a.source_url,
                   a.europeana_id,
                   u.username AS proposer_username
            FROM metadata_corrections mc
            JOIN artifacts a ON a.id = mc.artifact_id
            JOIN users u ON u.id = mc.proposed_by';

    $params = [];

    if ($correctionFilter !== 'all') {
        $sql .= ' WHERE mc.status = ?';
        $params[] = $correctionFilter;
    }

    $sql .= " ORDER BY (mc.status = 'pending') DESC,
                       mc.created_at DESC, mc.id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $corrections = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

require_once __DIR__ . '/../../includes/header.php';
?>
<div class="admin-reports">
  <!-- Tabs κοινής σελίδας διαχείρισης -->
  <nav class="admin-tabs" aria-label="Ενότητες διαχείρισης">
    <a class="btn <?= $activeTab === 'reports' ? 'btn--primary' : 'btn--secondary' ?>"
       href="<?= e(url('backend/pages/admin/reports.php?tab=reports&status=' . urlencode($statusFilter))) ?>">
      Αναφορές παικτών (<?= e((string) $counts['pending']) ?>)
    </a>
    <a class="btn <?= $activeTab === 'corrections' ? 'btn--primary' : 'btn--secondary' ?>"
       href="<?= e(url('backend/pages/admin/reports.php?tab=corrections')) ?>">
      Διορθώσεις δεδομένων (<?= e((string) $correctionCounts['pending']) ?>)
    </a>
  </nav>

  <!-- Εφάπαξ μηνύματα flash μετά από ενέργεια POST -->

  <?php if ($activeTab === 'corrections'): ?>
        <nav class="admin-filters" aria-label="Φίλτρο διορθώσεων">
      <?php
      $correctionLabels = [
          'pending' => 'Εκκρεμείς',
          'approved' => 'Εγκεκριμένες',
          'rejected' => 'Απορριφθείσες',
          'all' => 'Όλες',
      ];

      foreach ($correctionLabels as $key => $label):
          $href = 'backend/pages/admin/reports.php?tab=corrections&correction_status=' . $key;
      ?>
        <a class="btn btn--sm <?= $correctionFilter === $key ? 'btn--primary' : 'btn--secondary' ?>"
           href="<?= e(url($href)) ?>">
          <?= e($label) ?>
          (<?= $key === 'all' ? array_sum($correctionCounts) : $correctionCounts[$key] ?>)
        </a>
      <?php endforeach; ?>
    </nav>

    <p>Οι εγκεκριμένες διορθώσεις αποθηκεύονται στην τοπική βάση και εφαρμόζονται στα αντικείμενα των σεναρίων.</p>

    <?php if ($corrections === []): ?>
      <p class="admin-reports__empty">Δεν υπάρχουν διορθώσεις σε αυτή την κατάσταση.</p>
    <?php else: ?>
      <ul class="admin-reports__list">
        <?php foreach ($corrections as $correction): ?>
          <?php
          $field = $correction['field_name'];
          $fieldLabel = $correctionFields[$field]['label'] ?? $field;
          $currentValue = $correction[$field] ?? '';
          $imageUrl = (string) ($correction['image_url'] ?? '');
          $sourceUrl = (string) ($correction['source_url'] ?? '');

          if (!preg_match('~^https?://~i', $imageUrl)) {
              $imageUrl = url('frontend/img/no-image.svg');
          }
          ?>

          <li class="report-card metadata-correction-card">
            <figure class="report-card__thumb">
              <?php
              $thumbUrl = preg_match('~^https?://~i', $imageUrl)
                  ? 'https://api.europeana.eu/thumbnail/v3/400/' . md5($imageUrl)
                  : $imageUrl;
              ?>

              <img src="<?= e($thumbUrl) ?>"
                   data-full="<?= e($imageUrl) ?>"
                   alt="" loading="lazy"
                   onerror="if (this.dataset.full) { this.src = this.dataset.full; delete this.dataset.full; } else { this.nextElementSibling.hidden = false; this.remove(); }">
              <span hidden>Χωρίς εικόνα</span>
            </figure>

            <div class="report-card__body">
              <div class="report-card__meta">
                <strong><?= e($correction['title']) ?></strong>
                <span>· από <?= e($correction['proposer_username']) ?></span>
                <span>· <?= e(date('d/m/Y H:i', strtotime($correction['created_at']))) ?></span>
                <span class="badge">
                  <?= e($correctionLabels[$correction['status']]) ?>
                </span>
              </div>

              <?php if (preg_match('~^https?://~i', $sourceUrl)): ?>
                <p><a href="<?= e($sourceUrl) ?>" target="_blank" rel="noopener noreferrer">Πηγή αντικειμένου</a></p>
              <?php endif; ?>

              <p><strong>Πεδίο:</strong> <?= e($fieldLabel) ?></p>

              <?php if ($correction['status'] !== 'approved'): ?>
                <p><strong>Τρέχουσα τιμή:</strong> <?= e($currentValue !== '' ? $currentValue : 'Δεν υπάρχει') ?></p>
              <?php endif; ?>

              <p><strong>Προτεινόμενη τιμή:</strong> <?= e($correction['proposed_value']) ?></p>
            </div>

            <?php if ($correction['status'] === 'pending'): ?>
              <form method="post"
                    class="report-card__actions"
                    action="<?= e(url('backend/actions/metadata-review.php')) ?>">

                <input type="hidden" name="csrf_token"
                       value="<?= e($_SESSION['metadata_review_token']) ?>">

                <input type="hidden" name="correction_id"
                       value="<?= (int) $correction['id'] ?>">

                <button type="submit" name="decision" value="approve"
                        class="btn btn--success btn--sm">Έγκριση</button>

                <button type="submit" name="decision" value="reject"
                        class="btn btn--outline-red btn--sm">Απόρριψη</button>
              </form>
            <?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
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
      <p class="admin-reports__empty">Δεν υπάρχουν αναφορές σε αυτή την κατάσταση.</p>
    <?php else: ?>
      <!-- Λίστα αναφορών με polaroid thumbnail, escaping και ενέργειες POST (PRG) -->
      <ul class="admin-reports__list">
        <?php foreach ($reports as $report): ?>
          <?php
            // Ασφαλής εικόνα σεναρίου· χωρίς εικόνα → no-image.svg (#184)
            $rawCover    = trim((string) ($report['cover_image'] ?? ''));
            $fallbackUrl = url('frontend/img/no-image.svg');
            $coverUrl    = $rawCover !== ''
                ? (preg_match('#^(https?://|/)#i', $rawCover) ? $rawCover : url($rawCover))
                : $fallbackUrl;

            // Στοιχεία μεταδεδομένων αναφοράς
            $scenarioTitle = (string) ($report['scenario_title'] ?? ('Σενάριο #' . (int) ($report['scenario_id'] ?? 0)));
            $reporterName  = (string) ($report['reporter_username'] ?? ('Χρήστης #' . (int) ($report['user_id'] ?? 0)));
            $rawCreatedAt  = trim((string) ($report['created_at'] ?? ''));
            $createdAt     = '';
            if ($rawCreatedAt !== '') {
                try {
                    $createdAt = (new DateTimeImmutable($rawCreatedAt))->format('d/m/Y H:i');
                } catch (Throwable) {
                    $ts = strtotime($rawCreatedAt);
                    $createdAt = $ts !== false ? date('d/m/Y H:i', $ts) : $rawCreatedAt;
                }
            }

            $statusKey     = strtolower((string) ($report['status'] ?? 'pending'));
            $scenarioPub   = (string) ($report['scenario_status'] ?? '');
            $statusLabels  = [
                'pending'   => 'ΕΚΚΡΕΜΗΣ',
                'resolved'  => 'ΕΠΙΛΥΘΗΚΕ',
                'dismissed' => 'ΑΠΟΡΡΙΦΘΗΚΕ',
            ];
            $statusText = $statusLabels[$statusKey] ?? strtoupper($statusKey);
          ?>
          <li class="report-card">
            <figure class="report-card__thumb" aria-hidden="true">
              <img src="<?= e($coverUrl) ?>"
                   alt=""
                   loading="lazy"
                   onerror="this.onerror=null;this.src='<?= e($fallbackUrl) ?>';">
            </figure>

            <div class="report-card__body">
              <div class="report-card__meta">
                <strong><?= e($scenarioTitle) ?></strong>
                <span>· από <?= e($reporterName) ?></span>
                <?php if ($createdAt !== ''): ?>
                  <span>· <?= e($createdAt) ?></span>
                <?php endif; ?>
                <span class="badge"><?= e($statusText) ?></span>
              </div>
              <p class="report-card__reason"><?= nl2br(e((string) ($report['reason'] ?? ''))) ?></p>
            </div>

            <div class="report-card__actions">
              <?php if ($statusKey === 'pending'): ?>
                <form method="post" action="<?= e(url('backend/pages/admin/reports.php?tab=reports')) ?>" class="inline-form">
                  <?php if (function_exists('csrf_field')): ?>
                    <?= csrf_field() ?>
                  <?php endif; ?>
                  <input type="hidden" name="report_id" value="<?= (int) ($report['id'] ?? 0) ?>">
                  <input type="hidden" name="action" value="resolve">
                  <button type="submit" class="btn btn--primary btn--sm">✓ Επίλυση</button>
                </form>

                <form method="post" action="<?= e(url('backend/pages/admin/reports.php?tab=reports')) ?>" class="inline-form">
                  <?php if (function_exists('csrf_field')): ?>
                    <?= csrf_field() ?>
                  <?php endif; ?>
                  <input type="hidden" name="report_id" value="<?= (int) ($report['id'] ?? 0) ?>">
                  <input type="hidden" name="action" value="dismiss">
                  <button type="submit" class="btn btn--secondary btn--sm">Απόρριψη</button>
                </form>

                <?php if ($scenarioPub === 'published'): ?>
                  <!-- Κουμπί απόσυρσης δημοσιευμένου σεναρίου -->
                  <form method="post"
                        action="<?= e(url('backend/pages/admin/reports.php?tab=reports')) ?>"
                        class="inline-form js-unpublish-form"
                        data-scenario-title="<?= e($scenarioTitle) ?>">
                    <?php if (function_exists('csrf_field')): ?>
                      <?= csrf_field() ?>
                    <?php endif; ?>
                    <input type="hidden" name="report_id" value="<?= (int) ($report['id'] ?? 0) ?>">
                    <input type="hidden" name="action" value="unpublish">
                    <button type="submit" class="btn btn--outline-red btn--sm">Απόσυρση σεναρίου</button>
                  </form>
                <?php endif; ?>
              <?php endif; ?>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  <?php endif; ?>
</div>

<!-- #189: κοινό modal επιβεβαίωσης απόσυρσης (styleguide 11) αντί για το confirm() του browser -->
<dialog class="modal paper paper--aged" id="unpublish-modal" aria-labelledby="unpublish-title" aria-describedby="unpublish-desc">
  <h2 id="unpublish-title">Απόσυρση σεναρίου</h2>
  <p id="unpublish-desc">Να αποσυρθεί το σενάριο από τον κατάλογο;</p>
  <div class="modal__actions">
    <button class="btn btn--secondary" type="button" data-modal-cancel autofocus>Ακύρωση</button>
    <button class="btn btn--primary" type="button" id="unpublish-confirm">Απόσυρση</button>
  </div>
</dialog>

<script>
(() => {
  const modal = document.getElementById('unpublish-modal');
  const desc = document.getElementById('unpublish-desc');
  const confirmBtn = document.getElementById('unpublish-confirm');
  if (!modal || typeof modal.showModal !== 'function') return;   // χωρίς <dialog>: η φόρμα στέλνεται κανονικά

  let pendingForm = null;
  let trigger = null;

  document.querySelectorAll('.js-unpublish-form').forEach((form) => {
    form.addEventListener('submit', (e) => {
      e.preventDefault();
      const title = form.dataset.scenarioTitle || '';
      desc.textContent = title
        ? `Να αποσυρθεί το «${title}» από τον κατάλογο; Οι παίκτες δεν θα μπορούν πια να το βρουν.`
        : 'Να αποσυρθεί το σενάριο από τον κατάλογο;';
      pendingForm = form;
      trigger = e.submitter || form.querySelector('button[type="submit"]');
      modal.showModal();
    });
  });

  modal.querySelector('[data-modal-cancel]')?.addEventListener('click', () => modal.close());
  confirmBtn?.addEventListener('click', () => {
    const form = pendingForm;
    pendingForm = null;
    trigger = null;
    modal.close();
    form?.submit();   // το submit() δεν ξαναπυροδοτεί το event, άρα δεν ξανανοίγει το modal
  });
  // Escape ή «Ακύρωση»: η εστίαση γυρνά στο κουμπί που το άνοιξε
  modal.addEventListener('close', () => {
    trigger?.focus();
    pendingForm = null;
    trigger = null;
  });
})();
</script>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>