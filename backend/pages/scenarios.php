<?php
declare(strict_types=1);

/**
 * Τα σενάριά μου — Λίστα & διαχείριση σεναρίων Συγγραφέα (#79)
 *
 * Περιλαμβάνει:
 * - Έλεγχο ρόλου συγγραφέα (require_role('creator'))
 * - Ασφαλείς POST ενέργειες (CSRF + έλεγχος ιδιοκτησίας + PRG) για διαγραφή πρόχειρου
 *   και απόσυρση σεναρίου από τον έλεγχο
 * - Φίλτρα κατάστασης/ορατότητας & συγκεντρωτικά KPIs συγγραφέα
 * - Συνδέσεις προς επεξεργασία (#45), συνεδρίες (#85) και κριτικές παικτών (#171)
 * - Επιβεβαίωση διαγραφής πρόχειρου με <dialog class="modal paper paper--aged"> (styleguide 11)
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/sessions.php';
require_once __DIR__ . '/../includes/scenario-copy.php';

// Επιτρέπεται η πρόσβαση μόνο σε συνδεδεμένους συγγραφείς
require_role('creator');
$user = current_user();
$authorId = (int) $user['id'];

$pdo = db();

/**
 * Αποδίδει hidden input CSRF συμβατό με τους helpers του repository.
 */
$renderCsrfField = static function (): string {
    return '<input type="hidden" name="csrf_token" value="' . e(session_csrf_token()) . '">';
};

/**
 * Επαληθεύει το CSRF token του αιτήματος POST με ασφαλές fallback.
 */
$verifyCsrfToken = static fn (): bool => session_csrf_ok();

// =========================================================================
// POST actions (CSRF + έλεγχος ιδιοκτησίας + Post/Redirect/Get)
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Διατηρούμε το ενεργό φίλτρο στο redirect ώστε να μην χάνεται η προβολή του χρήστη
    $currentFilter = (string) ($_POST['filter'] ?? 'all');
    $allowedFiltersPost = ['all', 'published', 'teams_only', 'in_review', 'draft', 'returned'];
    if (!in_array($currentFilter, $allowedFiltersPost, true)) {
        $currentFilter = 'all';
    }
    $redirectUrl = 'backend/pages/scenarios.php'
        . ($currentFilter !== 'all' ? '?filter=' . urlencode($currentFilter) : '');

    // Έλεγχος CSRF πριν από οποιαδήποτε μεταβολή δεδομένων
    if (!$verifyCsrfToken()) {
        flash('error', 'Μη έγκυρο αίτημα ασφαλείας (CSRF). Δοκιμάστε ξανά.');
        redirect($redirectUrl);
    }

    $action = (string) ($_POST['action'] ?? '');
    $scenarioId = isset($_POST['scenario_id']) ? (int) $_POST['scenario_id'] : 0;

    if ($scenarioId <= 0) {
        flash('error', 'Μη έγκυρο σενάριο.');
        redirect($redirectUrl);
    }

    // Επιβεβαιώνουμε ότι το σενάριο υπάρχει και ανήκει στον τρέχοντα συγγραφέα
    $stmt = $pdo->prepare(
        'SELECT id, publication_status FROM scenarios WHERE id = :id AND creator_id = :uid LIMIT 1'
    );
    $stmt->execute([':id' => $scenarioId, ':uid' => $authorId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        flash('error', 'Δεν βρέθηκε το σενάριο ή δεν έχετε δικαίωμα πρόσβασης.');
        redirect($redirectUrl);
    }

    // Αντίγραφο (ΕΔ-21 · #106): νέο πρόχειρο με όλο το περιεχόμενο → κατευθείαν στον editor του
    if ($action === 'duplicate') {
        try {
            $copyId = duplicate_scenario($pdo, $scenarioId, $authorId);
        } catch (Throwable $e) {
            flash('error', 'Το αντίγραφο δεν δημιουργήθηκε. Δοκιμάστε ξανά.');
            redirect($redirectUrl);
        }
        flash('success', 'Δημιουργήθηκε αντίγραφο ως πρόχειρο. Άλλαξε ό,τι θέλεις και υπόβαλέ το όταν είναι έτοιμο.');
        redirect('backend/pages/scenario-edit.php?id=' . $copyId);
    }

    // Διαγραφή πρόχειρου (επιτρέπεται μόνο σε κατάσταση draft)
    if ($action === 'delete_draft') {
        if ($row['publication_status'] !== 'draft') {
            flash('error', 'Μπορείτε να διαγράψετε μόνο πρόχειρα σενάρια.');
            redirect($redirectUrl);
        }

        $del = $pdo->prepare(
            "DELETE FROM scenarios WHERE id = :id AND creator_id = :uid AND publication_status = 'draft'"
        );
        $del->execute([':id' => $scenarioId, ':uid' => $authorId]);
        flash('success', 'Το πρόχειρο σενάριο διαγράφηκε.');
        redirect($redirectUrl);
    }

    // Απόσυρση από τον έλεγχο (επαναφορά από in_review σε draft)
    if ($action === 'withdraw_review') {
        if ($row['publication_status'] !== 'in_review') {
            flash('error', 'Το σενάριο δεν βρίσκεται σε έλεγχο.');
            redirect($redirectUrl);
        }

        $upd = $pdo->prepare(
            "UPDATE scenarios SET publication_status = 'draft' WHERE id = :id AND creator_id = :uid AND publication_status = 'in_review'"
        );
        $upd->execute([':id' => $scenarioId, ':uid' => $authorId]);
        flash('success', 'Το σενάριο αποσύρθηκε από τον έλεγχο και επέστρεψε στα πρόχειρα.');
        redirect($redirectUrl);
    }

    flash('error', 'Μη υποστηριζόμενη ενέργεια.');
    redirect($redirectUrl);
}

// =========================================================================
// Ανάκτηση δεδομένων & φίλτρα (GET)
// =========================================================================
$allowedFilters = ['all', 'published', 'teams_only', 'in_review', 'draft', 'returned'];
$filter = (string) ($_GET['filter'] ?? 'all');
if (!in_array($filter, $allowedFilters, true)) {
    $filter = 'all';
}

// LEFT JOIN ώστε να παραμένουν στη λίστα και σενάρια χωρίς κριτικές ή προσπάθειες παιχνιδιού
$sql = "
    SELECT
        s.id,
        s.title,
        s.type,
        s.era,
        s.place,
        s.duration,
        s.publication_status,
        s.visibility,
        s.admin_feedback,
        s.cover_image,
        s.updated_at,
        COALESCE(r.rating_avg, 0) AS rating_avg,
        COALESCE(r.rating_count, 0) AS rating_count,
        COALESCE(a.plays_count, 0) AS plays_count,
        COALESCE(a.solved_count, 0) AS solved_count
    FROM scenarios s
    LEFT JOIN (
        SELECT scenario_id, AVG(rating) AS rating_avg, COUNT(*) AS rating_count
        FROM ratings
        GROUP BY scenario_id
    ) r ON r.scenario_id = s.id
    LEFT JOIN (
        SELECT
            scenario_id,
            COUNT(*) AS plays_count,
            SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS solved_count
        FROM game_attempts
        GROUP BY scenario_id
    ) a ON a.scenario_id = s.id
    WHERE s.creator_id = :uid
    ORDER BY s.updated_at DESC
";
$stmt = $pdo->prepare($sql);
$stmt->execute([':uid' => $authorId]);
$allScenarios = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Μετρητές ανά φίλτρο & συγκεντρωτικά KPIs συγγραφέα
$counts = [
    'all'        => count($allScenarios),
    'published'  => 0,
    'teams_only' => 0,
    'in_review'  => 0,
    'draft'      => 0,
    'returned'   => 0,
];
$totalPlays = 0;
$totalSolved = 0;
$weightedRatingSum = 0.0;
$totalRatingCount = 0;

foreach ($allScenarios as $sc) {
    $status = (string) $sc['publication_status'];
    $vis = (string) $sc['visibility'];

    if ($status === 'published' && $vis === 'public') {
        $counts['published']++;
    }
    if ($vis === 'teams_only') {
        $counts['teams_only']++;
    }
    if ($status !== 'published' && isset($counts[$status])) {
        $counts[$status]++;
    }

    $plays = (int) $sc['plays_count'];
    $solved = (int) $sc['solved_count'];
    $rCount = (int) $sc['rating_count'];
    $rAvg = (float) $sc['rating_avg'];

    $totalPlays += $plays;
    $totalSolved += $solved;
    $weightedRatingSum += ($rAvg * $rCount);
    $totalRatingCount += $rCount;
}

// Αποφυγή διαίρεσης με το μηδέν όταν δεν υπάρχουν προσπάθειες ή κριτικές
$solveRate = $totalPlays > 0 ? (int) round(($totalSolved / $totalPlays) * 100) : 0;
$overallRating = $totalRatingCount > 0 ? round($weightedRatingSum / $totalRatingCount, 1) : null;

// Εφαρμογή επιλεγμένου φίλτρου στη λίστα καρτών
$scenarios = array_values(array_filter($allScenarios, static function (array $sc) use ($filter): bool {
    return match ($filter) {
        'all'        => true,
        'published'  => $sc['publication_status'] === 'published' && $sc['visibility'] === 'public',
        'teams_only' => $sc['visibility'] === 'teams_only',
        'in_review'  => $sc['publication_status'] === 'in_review',
        'draft'      => $sc['publication_status'] === 'draft',
        'returned'   => $sc['publication_status'] === 'returned',
        default      => true,
    };
}));

$pageTitle = 'Τα σενάριά μου';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="my-scenarios paper paper--kraft folder folder--labeled" aria-label="Τα σενάριά μου">
  <h1 class="folder__tab">ΤΑ ΣΕΝΑΡΙΑ ΜΟΥ</h1>

  <!-- Επικεφαλίδα σελίδας & δημιουργία νέου σεναρίου -->
  <header class="my-scenarios__header">
    <div>
      <p class="my-scenarios__count"><?= (int) $counts['all'] ?> υποθέσεις</p>
    </div>
    <a class="btn btn--primary" href="<?= e(url('backend/pages/scenario-edit.php')) ?>">+ Νέο σενάριο</a>
  </header>

  <!-- Μπάρα φίλτρων και συγκεντρωτικών KPIs -->
  <section class="my-scenarios__toolbar" aria-label="Φίλτρα και συγκεντρωτικά στατιστικά">
    <nav class="my-scenarios__filters" aria-label="Φίλτρα κατάστασης">
      <?php
      $filterDefs = [
          'all'        => 'Όλα',
          'published'  => 'Δημόσια',
          'teams_only' => 'Ομάδες μου',
          'in_review'  => 'Σε έλεγχο',
          'draft'      => 'Πρόχειρα',
          'returned'   => 'Επιστράφηκε',
      ];
      foreach ($filterDefs as $key => $label):
          $href = 'backend/pages/scenarios.php' . ($key !== 'all' ? '?filter=' . urlencode($key) : '');
      ?>
        <a class="chip chip--kraft <?= $filter === $key ? 'is-active' : '' ?>"
           aria-pressed="<?= $filter === $key ? 'true' : 'false' ?>"
           href="<?= e(url($href)) ?>">
          <?= e($label) ?> (<?= (int) $counts[$key] ?>)
        </a>
      <?php endforeach; ?>
    </nav>

    <div class="my-scenarios__kpis">
      <div class="kpi"><strong><?= (int) $totalPlays ?></strong><span>παιχνίδια</span></div>
      <div class="kpi"><strong><?= (int) $solveRate ?>%</strong><span>λύθηκαν</span></div>
      <div class="kpi">
        <strong><?= $overallRating !== null ? e(number_format($overallRating, 1, ',', '.')) : '—' ?></strong>
        <span>βαθμολογία</span>
      </div>
    </div>
  </section>

  <?php
  // Τα flash μηνύματα αποδίδονται ήδη από το header.php μέσω flash_messages(),
  // οπότε δεν επαναλαμβάνουμε εδώ το loop για να μην εμφανίζονται διπλά.
  ?>

  <?php if ($scenarios === []): ?>
    <p class="my-scenarios__empty">Δεν υπάρχουν σενάρια σε αυτό το φίλτρο.</p>
  <?php else: ?>
    <ul class="scenario-cards">
      <?php foreach ($scenarios as $sc): ?>
        <?php
        $id = (int) $sc['id'];
        $status = (string) $sc['publication_status'];
        $vis = (string) $sc['visibility'];
        $plays = (int) $sc['plays_count'];
        $solved = (int) $sc['solved_count'];
        $pct = $plays > 0 ? (int) round(($solved / $plays) * 100) : 0;
        $rCount = (int) $sc['rating_count'];
        $ratingText = $rCount > 0 ? number_format((float) $sc['rating_avg'], 1, ',', '.') : '—';

        // Αντιστοίχιση κατάστασης/ορατότητας σε σφραγίδα κάρτας
        if ($status === 'published' && $vis === 'teams_only') {
            $stampText = 'ΜΟΝΟ ΓΙΑ ΤΙΣ ΟΜΑΔΕΣ ΜΟΥ';
            $stampClass = 'stamp--teams';
        } elseif ($status === 'published') {
            $stampText = 'ΔΗΜΟΣΙΕΥΜΕΝΟ';
            $stampClass = 'stamp--published';
        } elseif ($status === 'in_review') {
            $stampText = 'ΣΕ ΕΛΕΓΧΟ';
            $stampClass = 'stamp--review';
        } elseif ($status === 'returned') {
            $stampText = 'ΕΠΙΣΤΡΑΦΗΚΕ';
            $stampClass = 'stamp--returned';
        } else {
            $stampText = 'ΠΡΟΧΕΙΡΟ';
            $stampClass = 'stamp--draft';
        }
        ?>
        <li class="scenario-card">
          <!-- Μικρογραφία / polaroid εξωφύλλου -->
          <?php
          $coverRaw = trim((string) ($sc['cover_image'] ?? ''));
          if ($coverRaw === '') {
              $coverSrc = '';
          } elseif (preg_match('#^https?://#i', $coverRaw)) {
              $coverSrc = $coverRaw;
          } else {
              $normalized = ltrim($coverRaw, '/');
              if (!str_starts_with($normalized, 'frontend/') && str_starts_with($normalized, 'img/')) {
                  $normalized = 'frontend/' . $normalized;
              }
              $coverSrc = url($normalized);
          }
          ?>
          <div class="scenario-card__thumb">
            <?php if ($coverSrc !== ''): ?>
              <img src="<?= e($coverSrc) ?>" alt="<?= e((string) $sc['title']) ?>">
            <?php else: ?>
              <div class="scenario-card__thumb-placeholder">
                <span class="scenario-card__thumb-label">Χωρίς εικόνα</span>
              </div>
            <?php endif; ?>
          </div>

          <!-- Βασικά στοιχεία, σχόλιο ελέγχου & μετρικές -->
          <div class="scenario-card__body">
            <div class="scenario-card__top">
              <h2><?= e((string) $sc['title']) ?></h2>
              <span class="type-badge"><?= $sc['type'] === 'escape_room' ? 'ESCAPE' : 'ΦΟΝΟΣ' ?></span>
            </div>

            <p class="scenario-card__meta">
              <?= e((string) ($sc['place'] ?: '—')) ?>
              <?php if (!empty($sc['era'])): ?> · <?= e((string) $sc['era']) ?><?php endif; ?>
              <?php if (!empty($sc['duration'])): ?> · <?= (int) $sc['duration'] ?>'<?php endif; ?>
            </p>

            <?php if (in_array($status, ['returned', 'draft'], true) && !empty($sc['admin_feedback'])): ?>
              <p class="scenario-card__feedback">Σχόλιο ελέγχου: <?= e((string) $sc['admin_feedback']) ?></p>
            <?php endif; ?>

            <div class="scenario-card__stats">
              <span><strong><?= $plays ?></strong> παιχνίδια</span>
              <span><strong><?= $pct ?>%</strong> λύθηκαν</span>
              <!-- Σύνδεσμος προς τις κριτικές παικτών (#171) -->
              <a class="rating-link" href="<?= e(url('backend/pages/scenario-reviews.php?id=' . $id)) ?>">
                ★ <?= e($ratingText) ?> βαθμολογία
              </a>
            </div>
          </div>

          <!-- Σφραγίδα κατάστασης -->
          <div class="scenario-card__status">
            <span class="stamp <?= e($stampClass) ?>"><?= e($stampText) ?></span>
          </div>

          <!-- Ενέργειες ανά κατάσταση σεναρίου -->
          <div class="scenario-card__actions">
            <?php if ($status === 'draft'): ?>
              <a class="btn btn--primary" href="<?= e(url('backend/pages/scenario-edit.php?id=' . $id)) ?>">
                Συνέχεια επεξεργασίας
              </a>
              <!-- ΕΔ-16 (#106): ο δημιουργός δοκιμάζει το σενάριο όπως ο παίκτης, χωρίς πόντους -->
              <a class="btn btn--secondary" href="<?= e(url('backend/pages/game/intro.php?id=' . $id)) ?>">Δοκιμή</a>
              <!-- Ανοίγει το modal επιβεβαίωσης διαγραφής (styleguide 11) -->
              <button class="btn btn--danger js-delete-draft"
                      type="button"
                      data-scenario-id="<?= $id ?>"
                      data-scenario-title="<?= e((string) $sc['title']) ?>">
                Διαγραφή
              </button>
            <?php elseif ($status === 'in_review'): ?>
              <a class="btn btn--primary" href="<?= e(url('backend/pages/scenario-edit.php?id=' . $id)) ?>">
                Επεξεργασία
              </a>
              <a class="btn btn--secondary" href="<?= e(url('backend/pages/game/intro.php?id=' . $id)) ?>">Δοκιμή</a>
              <!-- ΕΔ-20 (#106): παιχνίδι με την ομάδα πριν την έγκριση -->
              <a class="btn btn--secondary" href="<?= e(url('backend/pages/sessions.php?scenario=' . $id)) ?>">
                Συνεδρία με την ομάδα
              </a>
              <form method="post" action="<?= e(url('backend/pages/scenarios.php')) ?>">
                <?= $renderCsrfField() ?>
                <input type="hidden" name="action" value="withdraw_review">
                <input type="hidden" name="scenario_id" value="<?= $id ?>">
                <input type="hidden" name="filter" value="<?= e($filter) ?>">
                <button class="btn btn--secondary" type="submit">Απόσυρση</button>
              </form>
            <?php elseif ($status === 'returned'): ?>
              <a class="btn btn--primary" href="<?= e(url('backend/pages/scenario-edit.php?id=' . $id)) ?>">
                Διόρθωση
              </a>
              <a class="btn btn--secondary" href="<?= e(url('backend/pages/game/intro.php?id=' . $id)) ?>">Δοκιμή</a>
            <?php else: ?>
              <a class="btn btn--primary" href="<?= e(url('backend/pages/sessions.php?scenario=' . $id)) ?>">
                Έναρξη συνεδρίας
              </a>
              <div class="btn-row">
                <a class="btn btn--secondary" href="<?= e(url('backend/pages/scenario-edit.php?id=' . $id)) ?>">
                  Επεξεργασία
                </a>
                <?php if (file_exists(APP_ROOT . '/backend/pages/scenario-stats.php')): ?>
                  <a class="btn btn--secondary" href="<?= e(url('backend/pages/scenario-stats.php?id=' . $id)) ?>">
                    Στατιστικά
                  </a>
                <?php endif; ?>
              </div>
            <?php endif; ?>

            <!-- ΕΔ-21 (#106): αντίγραφο ως νέο πρόχειρο, σε κάθε κατάσταση -->
            <form method="post" action="<?= e(url('backend/pages/scenarios.php')) ?>">
              <?= $renderCsrfField() ?>
              <input type="hidden" name="action" value="duplicate">
              <input type="hidden" name="scenario_id" value="<?= $id ?>">
              <input type="hidden" name="filter" value="<?= e($filter) ?>">
              <button class="btn btn--secondary scenario-card__copy" type="submit">Αντίγραφο</button>
            </form>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>

  <!-- Κοινό modal επιβεβαίωσης διαγραφής πρόχειρου (styleguide 11: <dialog> .modal) -->
  <dialog class="modal paper paper--aged" id="delete-draft-modal" aria-labelledby="delete-draft-title">
    <h2 id="delete-draft-title">Διαγραφή πρόχειρου</h2>
    <p id="delete-draft-desc">Να διαγραφεί οριστικά το πρόχειρο σενάριο;</p>

    <form method="post" action="<?= e(url('backend/pages/scenarios.php')) ?>" class="modal__actions">
      <?= $renderCsrfField() ?>
      <input type="hidden" name="action" value="delete_draft">
      <input type="hidden" name="scenario_id" id="delete-draft-id" value="">
      <input type="hidden" name="filter" value="<?= e($filter) ?>">

      <button class="btn btn--secondary" type="button" id="delete-draft-cancel" autofocus>Ακύρωση</button>
      <button class="btn btn--danger" type="submit">Οριστική διαγραφή</button>
    </form>
  </dialog>
</section>

<script>
(() => {
  const modal = document.getElementById('delete-draft-modal');
  const idInput = document.getElementById('delete-draft-id');
  const desc = document.getElementById('delete-draft-desc');
  const cancelBtn = document.getElementById('delete-draft-cancel');

  // Επιστρέφει νωρίς αν λείπει το <dialog> ή δεν υποστηρίζεται το showModal()
  if (!modal || typeof modal.showModal !== 'function') return;

  // Γεμίζει δυναμικά το modal με το ID και τον τίτλο του επιλεγμένου πρόχειρου
  document.querySelectorAll('.js-delete-draft').forEach((btn) => {
    btn.addEventListener('click', () => {
      const id = btn.dataset.scenarioId || '';
      const title = btn.dataset.scenarioTitle || '';
      idInput.value = id;
      desc.textContent = title
        ? `Να διαγραφεί οριστικά το πρόχειρο «${title}»;`
        : 'Να διαγραφεί οριστικά το πρόχειρο σενάριο;';
      modal.showModal();
    });
  });

  // Κλείσιμο του modal από το κουμπί Ακύρωση (το Escape κλείνει αυτόματα το <dialog>)
  cancelBtn?.addEventListener('click', () => modal.close());
})();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>