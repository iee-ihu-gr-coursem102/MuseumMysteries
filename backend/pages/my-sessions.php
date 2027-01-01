<?php
/**
 * Οι συνεδρίες μου — συμμετοχή συνδεδεμένου παίκτη με κωδικό (ΧΡ-32 – ΧΡ-38).
 * Εξαρτάται από: #85 (game_sessions, participants, sessions.php) · Σχετίζεται με: #96 (session-live.php).
 */

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/sessions.php';
require_once __DIR__ . '/../includes/session-live.php';

require_role('player');

$user     = current_user();
$userId   = (int) $user['id'];
$nickname = trim((string) ($user['nickname'] ?? $user['name'] ?? $user['username'] ?? ('Παίκτης #' . $userId)));

$enteredCode = '';

// ---------------------------------------------------------------------------
// POST: Έλεγχος κωδικού, προσθήκη χωρίς διπλή εγγραφή (ΧΡ-33 – ΧΡ-37)
// ---------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!session_csrf_ok()) {
        flash('error', 'Μη έγκυρο αίτημα ασφαλείας (CSRF). Δοκιμάστε ξανά.');
        redirect('backend/pages/my-sessions.php');
    }

    // «Συνέχεια» / «Κατάταξη» από τη λίστα: μόνο για δική του συμμετοχή
    if (isset($_POST['continue'])) {
        $stmt = db()->prepare(
            'SELECT p.id, p.nickname, gs.status FROM participants p
               JOIN game_sessions gs ON gs.id = p.session_id
              WHERE p.id = ? AND p.user_id = ? LIMIT 1'
        );
        $stmt->execute([(int) $_POST['continue'], $userId]);
        $row = $stmt->fetch();
        if (!$row) {
            flash('error', 'Δεν βρέθηκε η συμμετοχή.');
            redirect('backend/pages/my-sessions.php');
        }
        $_SESSION['guest'] = ['participant_id' => (int) $row['id'], 'nickname' => $row['nickname']];
        redirect($row['status'] === 'finished' ? 'backend/pages/session-ranking.php' : 'index.php');
    }

    $enteredCode = trim((string) ($_POST['join_code'] ?? ''));
    $code        = normalize_join_code($enteredCode);

    // [ΧΡ-34 & ΧΡ-36] Έλεγχος εγκυρότητας μορφής κωδικού
    if (strlen($code) !== JOIN_CODE_LENGTH) {
        flash('error', 'Λανθασμένος κωδικός. Ο κωδικός συνεδρίας πρέπει να έχει ' . JOIN_CODE_LENGTH . ' χαρακτήρες.');
        redirect('backend/pages/my_sessions.php');
    }

    // [ΧΡ-34 & ΧΡ-36] Έλεγχος ύπαρξης συνεδρίας
    $session = find_session_by_code($code);
    if (!$session) {
        flash('error', 'Δεν βρέθηκε συνεδρία με αυτόν τον κωδικό.');
        redirect('backend/pages/my_sessions.php');
    }

    $sessionId = (int) $session['id'];

    // [ΧΡ-37] Έλεγχος αν ο παίκτης είναι ήδη εγγεγραμμένος στη συνεδρία
    $checkStmt = db()->prepare(
        'SELECT id FROM participants WHERE session_id = ? AND user_id = ? LIMIT 1'
    );
    $checkStmt->execute([$sessionId, $userId]);
    $checkStmt = db()->prepare(
        'SELECT id, nickname FROM participants WHERE session_id = ? AND user_id = ? LIMIT 1'
    );
    $checkStmt->execute([$sessionId, $userId]);
    $existing = $checkStmt->fetch();
    if ($existing) {
        $_SESSION['guest'] = ['participant_id' => (int) $existing['id'], 'nickname' => $existing['nickname']];
        redirect('index.php');
    }
    // Έλεγχος κατάστασης συνεδρίας
    if ($session['status'] === 'locked') {
        flash('error', 'Η είσοδος σε αυτή τη συνεδρία είναι κλειδωμένη.');
        redirect('backend/pages/my_sessions.php');
    }

    if (!session_is_open($session)) {
        flash('error', 'Η συνεδρία έχει ολοκληρωθεί.');
        redirect('backend/pages/my_sessions.php');
    }

    // [ΧΡ-35 & ΧΡ-37] Προσθήκη στη συνεδρία χωρίς διπλή εγγραφή
    try {
        $participantId = join_session($sessionId, $nickname, $userId);
    } catch (InvalidArgumentException $e) {
        flash('error', 'Υπάρχει ήδη συμμετέχων με το ίδιο ψευδώνυμο σε αυτή τη συνεδρία.');
        redirect('backend/pages/my-sessions.php');
    }

    session_regenerate_id(true);
    $_SESSION['guest'] = ['participant_id' => $participantId, 'nickname' => $nickname];
    redirect('index.php');
}
}

// ---------------------------------------------------------------------------
// [ΧΡ-38] Λίστα «Οι συνεδρίες μου» (με participant_id για το $me στο #96)
// ---------------------------------------------------------------------------
$stmt = db()->prepare(
    'SELECT gs.id, gs.name, gs.join_code, gs.status, gs.started_at,
            s.id AS scenario_id, s.title AS scenario_title, s.type AS scenario_type,
            p.id AS participant_id, p.joined_at,
            (SELECT COUNT(*) FROM participants p2 WHERE p2.session_id = gs.id) AS participants_count
       FROM participants p
       JOIN game_sessions gs ON gs.id = p.session_id
       JOIN scenarios s      ON s.id = gs.scenario_id
      WHERE p.user_id = ?
      ORDER BY p.joined_at DESC, gs.id DESC'
);
$stmt->execute([$userId]);
$mySessions = $stmt->fetchAll();

$pageTitle = 'Οι συνεδρίες μου';
$activeNav = 'profile';
$statusLabels = ['waiting' => 'Σε αναμονή', 'active' => 'Σε εξέλιξη', 'locked' => 'Σε εξέλιξη', 'finished' => 'Ολοκληρώθηκε'];
require APP_ROOT . '/backend/includes/header.php';
?>
<section class="sessions">
  <header class="sessions__head">
    <h1><?= e($pageTitle) ?></h1>
    <p class="sessions__intro">Μπες σε συνεδρία με τον κωδικό που σου έδωσε ο δημιουργός και συνέχισε όποτε θέλεις από εδώ.</p>
  </header>

  <div class="sessions__layout">
    <form class="sessions__new paper paper--white" method="post" autocomplete="off">
      <h2>Μπες σε συνεδρία</h2>
      <input type="hidden" name="csrf_token" value="<?= e(session_csrf_token()) ?>">
      <div class="field">
        <label for="join_code">Κωδικός συνεδρίας</label>
        <input class="input" id="join_code" name="join_code" type="text" maxlength="7"
               placeholder="π.χ. K7M 42Q" value="<?= e($enteredCode) ?>" required>
      </div>
      <p class="sessions__hint">Ο κωδικός έχει 6 χαρακτήρες.</p>
      <button class="btn btn--primary btn--block" type="submit">Συμμετοχή</button>
    </form>

    <div class="sessions__list paper paper--kraft">
      <h2>Οι συνεδρίες μου</h2>
      <?php if (!$mySessions): ?>
        <p class="sessions__empty">Δεν συμμετέχεις ακόμα σε καμία συνεδρία.</p>
      <?php else: ?>
        <div class="table-wrap">
          <table class="table sessions__table">
            <thead>
              <tr><th>Όνομα</th><th>Σενάριο</th><th>Κωδικός</th><th class="table__num">Ντετέκτιβ</th><th>Κατάσταση</th><th></th></tr>
            </thead>
            <tbody>
              <?php foreach ($mySessions as $s): ?>
                <tr>
                  <td data-label="Όνομα"><strong><?= e($s['name']) ?></strong></td>
                  <td data-label="Σενάριο"><?= e($s['scenario_title']) ?></td>
                  <td data-label="Κωδικός"><code class="sessions__code"><?= e(format_join_code((string) $s['join_code'])) ?></code></td>
                  <td data-label="Ντετέκτιβ" class="table__num"><?= (int) $s['participants_count'] ?></td>
                  <td data-label="Κατάσταση"><?= e($statusLabels[$s['status']] ?? $s['status']) ?></td>
                  <td class="sessions__actions">
                    <form method="post">
                      <input type="hidden" name="csrf_token" value="<?= e(session_csrf_token()) ?>">
                      <input type="hidden" name="continue" value="<?= (int) $s['participant_id'] ?>">
                      <button class="btn btn--secondary btn--sm" type="submit">
                        <?= $s['status'] === 'finished' ? 'Κατάταξη' : 'Συνέχεια' ?>
                      </button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php require APP_ROOT . '/backend/includes/footer.php'; ?>