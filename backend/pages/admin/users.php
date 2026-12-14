<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';

// ΧΡ-39, ΧΡ-45, ΧΡ-66: Μόνο διαχειριστές έχουν πρόσβαση στη διαχείριση χρηστών.
require_role('admin');

/**
 * Επιστρέφει ενεργό PDO connection ανεξάρτητα από το όνομα του helper στο έργο.
 */
function admin_users_pdo(): PDO
{
    if (function_exists('db')) {
        $pdo = db();
        if ($pdo instanceof PDO) {
            return $pdo;
        }
    }
    if (function_exists('get_db')) {
        $pdo = get_db();
        if ($pdo instanceof PDO) {
            return $pdo;
        }
    }
    if (isset($GLOBALS['pdo']) && $GLOBALS['pdo'] instanceof PDO) {
        return $GLOBALS['pdo'];
    }

    throw new RuntimeException('Δεν βρέθηκε σύνδεση βάσης δεδομένων (PDO).');
}

/**
 * Καταγράφει ενέργεια διαχειριστή στον πίνακα admin_action_log.
 */
function log_admin_user_action(PDO $pdo, int $adminId, ?int $targetUserId, string $action, array $details = []): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO admin_action_log (admin_id, target_user_id, action, details)
         VALUES (:admin_id, :target_user_id, :action, :details)'
    );
    $stmt->execute([
        ':admin_id'       => $adminId,
        ':target_user_id' => $targetUserId,
        ':action'         => $action,
        ':details'        => $details !== [] ? json_encode($details, JSON_UNESCAPED_UNICODE) : null,
    ]);
}

/**
 * Μετράει πόσοι χρήστες έχουν αυτή τη στιγμή τον ρόλο 'admin'.
 */
function count_admins(PDO $pdo): int
{
    $stmt = $pdo->query(
        "SELECT COUNT(DISTINCT ur.user_id)
         FROM user_roles ur
         INNER JOIN roles r ON r.id = ur.role_id
         WHERE r.name = 'admin'"
    );
    return (int) $stmt->fetchColumn();
}

/**
 * Επιστρέφει χάρτη [role_name => role_id] από τον πίνακα roles.
 *
 * @return array<string, int>
 */
function fetch_roles_map(PDO $pdo): array
{
    $stmt = $pdo->query('SELECT id, name FROM roles');
    $map = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $map[(string) $row['name']] = (int) $row['id'];
    }
    return $map;
}

$pdo = admin_users_pdo();
$currentAdmin = current_user();
$currentAdminId = (int) ($currentAdmin['id'] ?? 0);
$rolesMap = fetch_roles_map($pdo);

$search = trim((string) ($_GET['q'] ?? ''));
$filter = (string) ($_GET['filter'] ?? 'all');
$allowedFilters = ['all', 'creator', 'player', 'admin', 'suspended'];
if (!in_array($filter, $allowedFilters, true)) {
    $filter = 'all';
}

// Διαχείριση POST ενεργειών (αλλαγή ρόλων, αναστολή, άρση αναστολής).
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    $targetId = (int) ($_POST['user_id'] ?? 0);

    // Διατηρούμε τα τρέχοντα φίλτρα/αναζήτηση στο redirect.
    $queryParams = [];
    if ($search !== '') {
        $queryParams['q'] = $search;
    }
    if ($filter !== 'all') {
        $queryParams['filter'] = $filter;
    }
    $redirectUrl = 'backend/pages/admin/users.php' . ($queryParams !== [] ? '?' . http_build_query($queryParams) : '');

    if ($targetId <= 0) {
        flash('error', 'Μη έγκυρος χρήστης.');
        redirect($redirectUrl);
    }

    // Επιβεβαιώνουμε ότι ο χρήστης υπάρχει.
    $userStmt = $pdo->prepare('SELECT id, username, email, status FROM users WHERE id = :id LIMIT 1');
    $userStmt->execute([':id' => $targetId]);
    $targetUser = $userStmt->fetch(PDO::FETCH_ASSOC);

    if (!$targetUser) {
        flash('error', 'Ο χρήστης δεν βρέθηκε.');
        redirect($redirectUrl);
    }

    // Τρέχοντες ρόλοι του χρήστη-στόχου.
    $targetRolesStmt = $pdo->prepare(
        'SELECT r.id, r.name
         FROM user_roles ur
         INNER JOIN roles r ON r.id = ur.role_id
         WHERE ur.user_id = :user_id'
    );
    $targetRolesStmt->execute([':user_id' => $targetId]);
    $targetRoleNames = array_column($targetRolesStmt->fetchAll(PDO::FETCH_ASSOC), 'name');
    $targetHadAdmin = in_array('admin', $targetRoleNames, true);

    if ($action === 'update_roles') {
        // ΧΡ-42, ΧΡ-66, ΧΡ-67: Αλλαγή ρόλων, κανόνας ορισμού admin και τελευταίου admin.
        $submittedRoles = $_POST['roles'] ?? [];
        if (!is_array($submittedRoles)) {
            $submittedRoles = [];
        }

        $nextRoleNames = [];
        foreach (['player', 'creator', 'admin'] as $roleName) {
            if (in_array($roleName, $submittedRoles, true) && isset($rolesMap[$roleName])) {
                $nextRoleNames[] = $roleName;
            }
        }

        // Αν ο χρήστης δεν είχε ήδη 'admin', δεν επιτρέπεται να του δοθεί ρόλος 'admin' από αυτή τη φόρμα.
        if (!$targetHadAdmin && in_array('admin', $nextRoleNames, true)) {
            flash('error', 'Μόνο εξουσιοδοτημένος διαχειριστής μπορεί να ορίσει νέο admin.');
            redirect($redirectUrl);
        }

        $targetWantsAdmin = in_array('admin', $nextRoleNames, true);

        // ΧΡ-67: Ο τελευταίος admin δεν μπορεί να αφαιρέσει τον ρόλο admin από τον εαυτό του.
        if ($targetHadAdmin && !$targetWantsAdmin) {
            $adminCount = count_admins($pdo);
            if ($targetId === $currentAdminId && $adminCount <= 1) {
                flash('error', 'Ο τελευταίος admin δεν μπορεί να αφαιρέσει τον ρόλο admin από τον εαυτό του.');
                redirect($redirectUrl);
            }
            if ($adminCount <= 1) {
                flash('error', 'Δεν επιτρέπεται να μείνει το σύστημα χωρίς διαχειριστή.');
                redirect($redirectUrl);
            }
        }

        $pdo->beginTransaction();
        try {
            $delStmt = $pdo->prepare('DELETE FROM user_roles WHERE user_id = :user_id');
            $delStmt->execute([':user_id' => $targetId]);

            if ($nextRoleNames !== []) {
                $insStmt = $pdo->prepare('INSERT INTO user_roles (user_id, role_id) VALUES (:user_id, :role_id)');
                foreach ($nextRoleNames as $roleName) {
                    $insStmt->execute([
                        ':user_id' => $targetId,
                        ':role_id' => $rolesMap[$roleName],
                    ]);
                }
            }

            log_admin_user_action($pdo, $currentAdminId, $targetId, 'update_user_roles', [
                'username' => $targetUser['username'],
                'previous_roles' => $targetRoleNames,
                'new_roles' => $nextRoleNames,
            ]);

            $pdo->commit();

            // Αν ο συνδεδεμένος admin άλλαξε τους δικούς του ρόλους, ενημερώνουμε και το session.
            if ($targetId === $currentAdminId && isset($_SESSION['user']) && is_array($_SESSION['user'])) {
                $_SESSION['user']['roles'] = $nextRoleNames;
            }

            flash('success', 'Οι ρόλοι του χρήστη «' . (string) $targetUser['username'] . '» ενημερώθηκαν.');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            flash('error', 'Παρουσιάστηκε σφάλμα κατά την ενημέρωση των ρόλων.');
        }

        redirect($redirectUrl);
    }

    if ($action === 'suspend_user' || $action === 'unsuspend_user') {
        // ΧΡ-43, ΧΡ-44, ΧΡ-70: Αναστολή και κατάργηση αναστολής λογαριασμού.
        $newStatus = $action === 'suspend_user' ? 'suspended' : 'active';

        // Προστασία: δεν αφήνουμε τον τελευταίο admin να τεθεί σε αναστολή.
        if ($newStatus === 'suspended' && $targetHadAdmin && count_admins($pdo) <= 1) {
            flash('error', 'Δεν επιτρέπεται η αναστολή του τελευταίου διαχειριστή του συστήματος.');
            redirect($redirectUrl);
        }

        $updStmt = $pdo->prepare("UPDATE users SET status = :status WHERE id = :id AND status <> 'deleted'");
        $updStmt->execute([
            ':status' => $newStatus,
            ':id'     => $targetId,
        ]);

        log_admin_user_action($pdo, $currentAdminId, $targetId, $action === 'suspend_user' ? 'suspend_user' : 'unsuspend_user', [
            'username'   => $targetUser['username'],
            'new_status' => $newStatus,
        ]);

        if ($newStatus === 'suspended') {
            flash('success', 'Ο λογαριασμός «' . (string) $targetUser['username'] . '» τέθηκε σε αναστολή.');
        } else {
            flash('success', 'Η αναστολή του λογαριασμού «' . (string) $targetUser['username'] . '» καταργήθηκε.');
        }

        redirect($redirectUrl);
    }
}

// Ανάκτηση λίστας χρηστών με αναζήτηση, φίλτρο (ΧΡ-40, ΧΡ-41) και μετρητές
// δημιουργημένων σεναρίων (scenarios.creator_id) και παιχνιδιών (game_attempts.user_id).
// Χρησιμοποιούμε συσχετισμένα υποερωτήματα ώστε τα JOINs με user_roles
// να μην πολλαπλασιάζουν τα αποτελέσματα του COUNT.
$sql = "
    SELECT
        u.id,
        u.username,
        u.email,
        u.created_at,
        u.status,
        GROUP_CONCAT(DISTINCT r.name ORDER BY r.id SEPARATOR ',') AS roles_csv,
        COALESCE((
            SELECT COUNT(*)
            FROM scenarios s
            WHERE s.creator_id = u.id
        ), 0) AS scenarios_count,
        COALESCE((
            SELECT COUNT(*)
            FROM game_attempts ga
            WHERE ga.user_id = u.id
        ), 0) AS games_count
    FROM users u
    LEFT JOIN user_roles ur ON ur.user_id = u.id
    LEFT JOIN roles r ON r.id = ur.role_id
    WHERE u.status <> 'deleted'
";

$params = [];

if ($search !== '') {
    $sql .= ' AND (u.username LIKE :q_user OR u.email LIKE :q_email)';
    $like = '%' . $search . '%';
    $params[':q_user'] = $like;
    $params[':q_email'] = $like;
}

if ($filter === 'suspended') {
    $sql .= " AND u.status = 'suspended'";
} elseif (in_array($filter, ['creator', 'player', 'admin'], true)) {
    $sql .= ' AND EXISTS (
        SELECT 1
        FROM user_roles ur_f
        INNER JOIN roles r_f ON r_f.id = ur_f.role_id
        WHERE ur_f.user_id = u.id AND r_f.name = :filter_role
    )';
    $params[':filter_role'] = $filter;
}

$sql .= ' GROUP BY u.id, u.username, u.email, u.created_at, u.status ORDER BY u.created_at DESC, u.id DESC';

$listStmt = $pdo->prepare($sql);
$listStmt->execute($params);
$rawUsers = $listStmt->fetchAll(PDO::FETCH_ASSOC);

$totalAdminsCount = count_admins($pdo);

// Μετατροπή των αποτελεσμάτων της βάσης σε ομοιόμορφο πίνακα χρηστών για το view.
$users = [];
foreach ($rawUsers as $row) {
    $rolesList = ($row['roles_csv'] !== null && $row['roles_csv'] !== '')
        ? explode(',', (string) $row['roles_csv'])
        : [];
    $users[] = [
        'id'              => (int) $row['id'],
        'username'        => (string) $row['username'],
        'email'           => (string) $row['email'],
        'created_at'      => (string) $row['created_at'],
        'status'          => (string) $row['status'],
        'roles'           => $rolesList,
        'scenarios_count' => (int) $row['scenarios_count'],
        'games_count'     => (int) $row['games_count'],
    ];
}

$pageTitle = 'Χρήστες — Διαχείριση Admin';
$activeNav = 'admin-users';

require APP_ROOT . '/backend/includes/header.php';
?>

<main class="container admin-users-page">
  <header class="admin-users-header">
    <div>
      <h1>ΧΡΗΣΤΕΣ</h1>
      <p class="admin-users-count"><?= count($users) ?> εγγεγραμμένοι</p>
    </div>
  </header>

  <section class="admin-users-toolbar" aria-label="Αναζήτηση και φίλτρα χρηστών">
    <form method="get" action="<?= e(url('backend/pages/admin/users.php')) ?>" class="admin-users-search-form">
      <label for="user-search" class="sr-only">Αναζήτηση ονόματος ή email</label>
      <input
        id="user-search"
        type="search"
        name="q"
        value="<?= e($search) ?>"
        placeholder="Αναζήτηση ονόματος ή email"
        class="input"
      >
      <?php if ($filter !== 'all'): ?>
        <input type="hidden" name="filter" value="<?= e($filter) ?>">
      <?php endif; ?>
      <button type="submit" class="btn btn--secondary btn--sm">Αναζήτηση</button>
    </form>

    <div class="admin-users-filters" role="group" aria-label="Φίλτρα χρηστών">
      <?php
      $filterLabels = [
          'all'       => 'Όλοι',
          'creator'   => 'Δημιουργοί',
          'player'    => 'Παίκτες',
          'admin'     => 'Admin',
          'suspended' => 'Σε αναστολή',
      ];
      foreach ($filterLabels as $fKey => $fLabel):
          $fUrl = 'backend/pages/admin/users.php';
          $fQuery = [];
          // Όταν πατιέται το «Όλοι» ($fKey === 'all'), καθαρίζουμε και την αναζήτηση $search
          // ώστε να επιστρέφουν όλοι οι εγγεγραμμένοι χρήστες χωρίς φίλτρο κειμένου.
          if ($search !== '' && $fKey !== 'all') {
              $fQuery['q'] = $search;
          }
          if ($fKey !== 'all') {
              $fQuery['filter'] = $fKey;
          }
          if ($fQuery !== []) {
              $fUrl .= '?' . http_build_query($fQuery);
          }
          $isActive = ($filter === $fKey);
      ?>
        <a
          href="<?= e(url($fUrl)) ?>"
          class="chip <?= $isActive ? 'chip--active' : '' ?>"
          aria-current="<?= $isActive ? 'page' : 'false' ?>"
        ><?= e($fLabel) ?></a>
      <?php endforeach; ?>
    </div>
  </section>

  <div class="paper table-wrap">
    <table class="table admin-users-table">
      <thead>
        <tr>
          <th scope="col">Χρήστης</th>
          <th scope="col">Ρόλοι</th>
          <th scope="col">Εγγραφή</th>
          <th scope="col" class="admin-users-col-activity">Σενάρια / Παιχνίδια</th>
          <th scope="col">Κατάσταση</th>
          <th scope="col">Ενέργειες</th>
        </tr>
      </thead>
      <tbody class="motion-stagger">
        <?php if ($users === []): ?>
          <tr>
            <td colspan="6" class="admin-users-empty">Δεν βρέθηκαν χρήστες με τα επιλεγμένα κριτήρια.</td>
          </tr>
        <?php else: ?>
          <?php foreach ($users as $u):
              $isSuspended = ($u['status'] === 'suspended');
              $userHasAdmin = in_array('admin', $u['roles'], true);
              $isLastAdminSelf = ($userHasAdmin && $u['id'] === $currentAdminId && $totalAdminsCount <= 1);
              $scenariosDisplay = $u['scenarios_count'] > 0 ? (string) $u['scenarios_count'] : '—';
              $gamesDisplay     = $u['games_count'] > 0 ? (string) $u['games_count'] : '—';
          ?>
            <tr class="<?= $isSuspended ? 'table__row--alert' : '' ?>">
              <td>
                <div class="user-cell">
                  <div>
                    <div class="user-cell__name"><?= e($u['username']) ?></div>
                    <div class="user-cell__email"><?= e($u['email']) ?></div>
                  </div>
                </div>
              </td>
              <td>
                <div class="admin-users-roles">
                  <?php if ($u['roles'] === []): ?>
                    <span class="badge">Χωρίς ρόλο</span>
                  <?php else: ?>
                    <?php foreach ($u['roles'] as $rName): ?>
                      <span class="badge badge--<?= e($rName) ?>"><?= e(strtoupper($rName)) ?></span>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </div>
              </td>
              <td class="table__num"><?= e(substr($u['created_at'], 0, 10)) ?></td>
              <td class="admin-users-col-activity" title="Δημιουργημένα σενάρια / Παιχνίδια">
                <?= e($scenariosDisplay . ' / ' . $gamesDisplay) ?>
              </td>
              <td>
                <?php if ($isSuspended): ?>
                  <span class="status status--warn">αναστολή</span>
                <?php else: ?>
                  <span class="status status--ok">ενεργός</span>
                <?php endif; ?>
              </td>
              <td>
                <div class="table__actions">
                  <details class="admin-roles-popover">
                    <summary class="btn btn--secondary btn--sm">Ρόλοι</summary>
                    <form method="post" action="<?= e(url('backend/pages/admin/users.php?' . http_build_query(array_filter(['q' => $search, 'filter' => $filter !== 'all' ? $filter : null])))) ?>" class="admin-roles-form">
                      <input type="hidden" name="action" value="update_roles">
                      <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                      <p class="admin-roles-form__title">Ρόλοι: <?= e($u['username']) ?></p>

                      <label class="admin-roles-form__option">
                        <input type="checkbox" name="roles[]" value="player" <?= in_array('player', $u['roles'], true) ? 'checked' : '' ?>>
                        <span>Παίκτης</span>
                      </label>

                      <label class="admin-roles-form__option">
                        <input type="checkbox" name="roles[]" value="creator" <?= in_array('creator', $u['roles'], true) ? 'checked' : '' ?>>
                        <span>Δημιουργός</span>
                      </label>

                      <label class="admin-roles-form__option">
                        <input
                          type="checkbox"
                          name="roles[]"
                          value="admin"
                          <?= $userHasAdmin ? 'checked' : '' ?>
                          <?= (!$userHasAdmin || $isLastAdminSelf) ? 'disabled' : '' ?>
                        >
                        <span>Admin</span>
                      </label>

                      <?php if (!$userHasAdmin): ?>
                        <p class="admin-roles-form__note">Μόνο εξουσιοδοτημένος admin μπορεί να ορίσει νέο admin.</p>
                      <?php elseif ($isLastAdminSelf): ?>
                        <p class="admin-roles-form__note">Ο τελευταίος admin δεν μπορεί να αφαιρέσει τον ρόλο από τον εαυτό του.</p>
                      <?php endif; ?>

                      <button type="submit" class="btn btn--primary btn--sm">Αποθήκευση</button>
                    </form>
                  </details>

                  <?php if ($isSuspended): ?>
                    <form method="post" action="<?= e(url('backend/pages/admin/users.php?' . http_build_query(array_filter(['q' => $search, 'filter' => $filter !== 'all' ? $filter : null])))) ?>" class="inline-form">
                      <input type="hidden" name="action" value="unsuspend_user">
                      <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                      <button type="submit" class="btn btn--success btn--sm">Άρση αναστολής</button>
                    </form>
                  <?php else: ?>
                    <form method="post" action="<?= e(url('backend/pages/admin/users.php?' . http_build_query(array_filter(['q' => $search, 'filter' => $filter !== 'all' ? $filter : null])))) ?>" class="inline-form">
                      <input type="hidden" name="action" value="suspend_user">
                      <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                      <button
                        type="submit"
                        class="btn btn--outline-red btn--sm"
                        <?= ($userHasAdmin && $totalAdminsCount <= 1) ? 'disabled' : '' ?>
                      >Αναστολή</button>
                    </form>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</main>

<script>
// Κλείνει αυτόματα οποιοδήποτε άλλο ανοιχτό μενού ρόλων (<details>) όταν ο χρήστης
// ανοίξει ένα νέο, ώστε να μην επικαλύπτονται πολλαπλά popovers στον πίνακα.
document.addEventListener('toggle', function (event) {
  const target = event.target;
  if (!(target instanceof HTMLDetailsElement)) return;
  if (!target.classList.contains('admin-roles-popover')) return;
  if (!target.open) return;

  document.querySelectorAll('details.admin-roles-popover[open]').forEach(function (other) {
    if (other !== target) {
      other.open = false;
    }
  });
}, true);
</script>

<script>
// Κλείνει αυτόματα οποιοδήποτε άλλο ανοιχτό μενού ρόλων (<details>) όταν ο χρήστης
// ανοίξει ένα νέο, ώστε να μην επικαλύπτονται πολλαπλά popovers στον πίνακα.
document.addEventListener('toggle', function (event) {
  const target = event.target;
  if (!(target instanceof HTMLDetailsElement)) return;
  if (!target.classList.contains('admin-roles-popover')) return;
  if (!target.open) return;

  document.querySelectorAll('details.admin-roles-popover[open]').forEach(function (other) {
    if (other !== target) {
      other.open = false;
    }
  });

  // Φέρνει ομαλά μέσα στο οπτικό πεδίο το ανοιχτό μενού ρόλων αν βρίσκεται χαμηλά
  requestAnimationFrame(function () {
    const formEl = target.querySelector('.admin-roles-form');
    if (!formEl) return;
    const rect = formEl.getBoundingClientRect();
    if (rect.bottom > window.innerHeight - 16) {
      formEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
  });
}, true);
</script>

<?php require APP_ROOT . '/backend/includes/footer.php'; ?>