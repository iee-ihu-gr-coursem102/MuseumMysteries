<?php
declare(strict_types=1);

/**
 * backend/actions/delete-account.php
 *
 * Απενεργοποίηση ('suspended') ή οριστική διαγραφή ('deleted') λογαριασμού,
 * με CSRF, επιβεβαίωση κωδικού, ανωνυμοποίηση για τις κατατάξεις και αποσύνδεση.
 */

require_once __DIR__ . '/../includes/bootstrap.php';

function delete_account_logout_and_redirect(string $flashType, string $message): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            [
                'expires'  => time() - 42000,
                'path'     => $params['path'] ?: '/',
                'domain'   => $params['domain'] ?: '',
                'secure'   => (bool) $params['secure'],
                'httponly' => (bool) $params['httponly'],
                'samesite' => $params['samesite'] ?: 'Lax',
            ]
        );
    }

    session_destroy();

    if (session_status() === PHP_SESSION_NONE) {
        session_start([
            'cookie_httponly' => true,
            'cookie_samesite' => 'Lax',
            'use_strict_mode' => true,
        ]);
    }

    flash($flashType, $message);
    redirect('backend/pages/login.php');
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    flash('error', 'Μη έγκυρη μέθοδος αιτήματος.');
    redirect('backend/pages/delete-account.php');
}

$user = current_user();
if ($user === null || empty($user['id'])) {
    flash('error', 'Πρέπει να είστε συνδεδεμένος.');
    redirect('backend/pages/login.php');
}

$sessionToken = (string) ($_SESSION['csrf_token'] ?? '');
$postedToken  = $_POST['csrf_token'] ?? '';
if (
    $sessionToken === ''
    || !is_string($postedToken)
    || $postedToken === ''
    || !hash_equals($sessionToken, $postedToken)
) {
    flash('error', 'Η συνεδρία της φόρμας έληξε. Ανανέωσε τη σελίδα και δοκίμασε ξανά.');
    redirect('backend/pages/delete-account.php');
}

$action          = strtolower(trim((string) ($_POST['action'] ?? '')));
$password        = (string) ($_POST['current_password'] ?? '');
$confirmCheckbox = !empty($_POST['confirm_anonymized_scores']);

if (!in_array($action, ['deactivate', 'delete'], true)) {
    flash('error', 'Μη έγκυρη ενέργεια λογαριασμού.');
    redirect('backend/pages/delete-account.php');
}

if ($password === '') {
    flash('error', 'Εισάγετε τον κωδικό πρόσβασης για επιβεβαίωση.');
    redirect('backend/pages/delete-account.php');
}

if (!$confirmCheckbox) {
    flash('error', 'Πρέπει να επιβεβαιώσετε ότι κατανοείτε τις συνέπειες.');
    redirect('backend/pages/delete-account.php');
}

$userId = (int) $user['id'];
$pdo = db();

$stmt = $pdo->prepare('SELECT id, username, email, password_hash, status FROM users WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $userId]);
$dbUser = $stmt->fetch();

if (!$dbUser || !password_verify($password, (string) $dbUser['password_hash'])) {
    flash('error', 'Ο κωδικός πρόσβασης δεν είναι σωστός.');
    redirect('backend/pages/delete-account.php');
}

$newStatus = $action === 'delete' ? 'deleted' : 'suspended';
$anonUsername = sprintf('Ανώνυμος #%d', $userId);

try {
    $pdo->beginTransaction();

    if ($newStatus === 'deleted') {
        $anonEmail = sprintf('deleted_%d_%s@invalid.local', $userId, bin2hex(random_bytes(4)));
        $upd = $pdo->prepare(
            'UPDATE users
                SET status = :status,
                    username = :username,
                    email = :email
              WHERE id = :id'
        );
        $upd->execute([
            ':status'   => 'deleted',
            ':username' => $anonUsername,
            ':email'    => $anonEmail,
            ':id'       => $userId,
        ]);
    } else {
        // Στην απενεργοποίηση κρατάμε το email ανέπαφο ώστε να μπορεί να επανέλθει,
        // αλλά ανωνυμοποιούμε την εμφάνιση όπου χρειάζεται ή το χειρίζεται το leaderboard μέσω status.
        $upd = $pdo->prepare(
            'UPDATE users
                SET status = :status
              WHERE id = :id'
        );
        $upd->execute([
            ':status' => 'suspended',
            ':id'     => $userId,
        ]);
    }

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('delete-account error for user ' . $userId . ': ' . $e->getMessage());
    flash('error', 'Παρουσιάστηκε σφάλμα κατά την επεξεργασία του αιτήματος.');
    redirect('backend/pages/delete-account.php');
}

$message = $newStatus === 'deleted'
    ? 'Ο λογαριασμός διαγράφηκε οριστικά και τα στοιχεία σας ανωνυμοποιήθηκαν.'
    : 'Ο λογαριασμός απενεργοποιήθηκε προσωρινά.';

delete_account_logout_and_redirect('success', $message);