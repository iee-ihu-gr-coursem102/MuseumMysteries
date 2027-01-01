<?php
/**
 * Οι συνεδρίες μου — συμμετοχή συνδεδεμένου παίκτη με κωδικό (ΧΡ-32 – ΧΡ-38).
 * Εξαρτάται από: #85 (game_sessions, participants, sessions.php) · Σχετίζεται με: #96 (session-live.php).
 */

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/sessions.php';
require_once __DIR__ . '/../includes/session-live.php';

$user = current_user();
if (!$user) {
    flash('info', 'Πρέπει να συνδεθείτε για να δείτε τις συνεδρίες σας.');
    redirect('backend/pages/login.php');
}

// [ΧΡ-32] Μόνο χρήστες με ρόλο παίκτη
require_role('player');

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
    $existingId = (int) $checkStmt->fetchColumn();
    if ($existingId > 0) {
        $_SESSION['guest'] = ['participant_id' => $existingId, 'nickname' => $nickname];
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
?>
<!DOCTYPE html>
<html lang="el">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <?= css_links() ?>
</head>
<body class="screen-sessions">
    <main class="container">
        <h1><?= e($pageTitle) ?></h1>

        <?php foreach (flash_messages() as $msg): ?>
            <div class="flash flash--<?= e($msg['type']) ?>" role="alert">
                <?= e($msg['msg']) ?>
            </div>
        <?php endforeach; ?>

        <!-- [ΧΡ-33] Πεδίο εισαγωγής κωδικού -->
        <form method="post" class="session-join-form" autocomplete="off">
            <input type="hidden" name="csrf_token" value="<?= e(session_csrf_token()) ?>">
            <label for="join_code">Κωδικός συνεδρίας</label>
            <input
                id="join_code"
                name="join_code"
                type="text"
                maxlength="7"
                placeholder="π.χ. K7M 42Q"
                value="<?= e($enteredCode) ?>"
                required
            >
            <button type="submit" class="btn btn--primary">Συμμετοχή</button>
        </form>

        <!-- [ΧΡ-38] Συνεδρίες στις οποίες συμμετέχει ο παίκτης -->
        <?php if (!$mySessions): ?>
            <p>Δεν συμμετέχετε σε καμία συνεδρία ακόμη.</p>
        <?php else: ?>
            <table class="table">
                <thead>
                    <tr>
                        <th>Συνεδρία</th>
                        <th>Σενάριο</th>
                        <th>Κωδικός</th>
                        <th>Κατάσταση</th>
                        <th>Συμμετέχοντες</th>
                        <th>Ενέργεια</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($mySessions as $s): ?>
                        <?php $status = (string) $s['status']; ?>
                        <tr>
                            <td><?= e($s['name']) ?></td>
                            <td><?= e($s['scenario_title']) ?></td>
                            <td><code><?= e(format_join_code((string) $s['join_code'])) ?></code></td>
                            <td><?= e(SESSION_STATUS_LABELS[$status] ?? $status) ?></td>
                            <td><?= (int) $s['participants_count'] ?></td>
                            <td>
                                <?php if (in_array($status, ['active', 'locked'], true)): ?>
                                    <a href="<?= e(url('backend/pages/session.php?id=' . (int) $s['id'] . '&me=' . (int) $s['participant_id'])) ?>">
                                        Παρακολούθηση
                                    </a>
                                <?php elseif ($status === 'waiting'): ?>
                                    <span>Αναμονή έναρξης</span>
                                <?php else: ?>
                                    <a href="<?= e(url('backend/pages/session.php?id=' . (int) $s['id'] . '&me=' . (int) $s['participant_id'])) ?>">
                                        Κατάταξη
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </main>
</body>
</html>