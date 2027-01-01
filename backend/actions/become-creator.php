<?php
declare(strict_types=1);

/**
 * backend/actions/become-creator.php
 *
 * Απόκτηση ρόλου 'creator' από συνδεδεμένο χρήστη (ΧΡ-60 έως ΧΡ-63),
 * προσαρμοσμένο στο schema.sql (roles, user_roles, creator_profiles).
 */

require_once __DIR__ . '/../includes/bootstrap.php';

function wants_json_response(): bool
{
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    $requestedWith = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';

    return stripos($accept, 'application/json') !== false
        || strcasecmp($requestedWith, 'XMLHttpRequest') === 0;
}

function respond_error(
    string $message,
    int $status = 400,
    string $redirectTo = 'backend/pages/become-creator.php',
    array $errors = []
): void {
    if (wants_json_response()) {
        $payload = ['ok' => false, 'error' => $message];
        if ($errors !== []) {
            $payload['errors'] = $errors;
        }
        json_response($payload, $status);
    }

    flash('error', $message);
    http_response_code($status);
    redirect($redirectTo);
}

// 1. Επιτρέπεται μόνο POST
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    respond_error('Μη έγκυρη μέθοδος αιτήματος.', 405, 'backend/pages/become-creator.php');
}

// 2. Έλεγχος σύνδεσης χρήστη
$user = current_user();
if ($user === null || empty($user['id'])) {
    respond_error('Πρέπει να είστε συνδεδεμένος για να αποκτήσετε ρόλο Συγγραφέα.', 401, 'backend/pages/login.php');
}

// 3. Έλεγχος CSRF token
$csrfToken = (string) ($_POST['csrf_token'] ?? '');
if (empty($_SESSION['csrf_token']) || !hash_equals((string) $_SESSION['csrf_token'], $csrfToken)) {
    respond_error('Μη έγκυρο token ασφαλείας. Ανανεώστε τη σελίδα και δοκιμάστε ξανά.', 419, 'backend/pages/become-creator.php');
}

// 4. Ανάγνωση & επικύρωση στοιχείων φόρμας (αντιστοιχία με creator_profiles)
$profession   = trim((string) ($_POST['profession'] ?? $_POST['specialty'] ?? ''));
$organization = trim((string) ($_POST['organization'] ?? $_POST['affiliation'] ?? ''));
$bio          = trim((string) ($_POST['bio'] ?? $_POST['short_bio'] ?? ''));

$errors = [];
if ($profession === '' || mb_strlen($profession) > 100) {
    $errors['profession'] = 'Η ιδιότητα είναι υποχρεωτική (έως 100 χαρακτήρες).';
}
if ($organization === '' || mb_strlen($organization) > 150) {
    $errors['organization'] = 'Ο φορέας είναι υποχρεωτικός (έως 150 χαρακτήρες).';
}
if (mb_strlen($bio) > 2000) {
    $errors['bio'] = 'Το σύντομο βιογραφικό δεν μπορεί να υπερβαίνει τους 2000 χαρακτήρες.';
}

if ($errors !== []) {
    $_SESSION['old_creator_form'] = [
        'profession'   => $profession,
        'organization' => $organization,
        'bio'          => $bio,
    ];
    $_SESSION['creator_form_errors'] = $errors;
    respond_error('Ελέγξτε τα στοιχεία που συμπληρώσατε.', 422, 'backend/pages/become-creator.php', $errors);
}

$userId = (int) $user['id'];
$pdo = db();

try {
    $pdo->beginTransaction();

    // 5. Εύρεση role_id για τον ρόλο 'creator'
    $roleIdStmt = $pdo->prepare('SELECT id FROM roles WHERE name = :name LIMIT 1');
    $roleIdStmt->execute([':name' => 'creator']);
    $creatorRoleId = $roleIdStmt->fetchColumn();

    if ($creatorRoleId === false) {
        throw new RuntimeException("Role 'creator' is missing from roles table.");
    }
    $creatorRoleId = (int) $creatorRoleId;

    // 6. Αποθήκευση / ενημέρωση στοιχείων στο creator_profiles
    $profileSql = '
        INSERT INTO creator_profiles (user_id, profession, organization, bio)
        VALUES (:user_id, :profession, :organization, :bio)
        ON DUPLICATE KEY UPDATE
            profession   = VALUES(profession),
            organization = VALUES(organization),
            bio          = VALUES(bio)
    ';
    $profileStmt = $pdo->prepare($profileSql);
    $profileStmt->execute([
        ':user_id'      => $userId,
        ':profession'   => $profession,
        ':organization' => $organization,
        ':bio'          => $bio !== '' ? $bio : null,
    ]);

    // 7. Προσθήκη ρόλου 'creator' στο user_roles (χωρίς νέο λογαριασμό)
    $userRoleSql = '
        INSERT IGNORE INTO user_roles (user_id, role_id)
        VALUES (:user_id, :role_id)
    ';
    $userRoleStmt = $pdo->prepare($userRoleSql);
    $userRoleStmt->execute([
        ':user_id' => $userId,
        ':role_id' => $creatorRoleId,
    ]);

    // 8. Φόρτωση ενημερωμένων ρόλων από τη βάση
    $rolesSql = '
        SELECT r.name
        FROM user_roles AS ur
        INNER JOIN roles AS r ON r.id = ur.role_id
        WHERE ur.user_id = :user_id
        ORDER BY r.id ASC
    ';
    $rolesStmt = $pdo->prepare($rolesSql);
    $rolesStmt->execute([':user_id' => $userId]);
    $roles = array_map(static fn(array $row): string => (string) $row['name'], $rolesStmt->fetchAll());

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('become-creator error for user ' . $userId . ': ' . $e->getMessage());
    respond_error('Παρουσιάστηκε σφάλμα κατά την ενεργοποίηση του ρόλου Συγγραφέα.', 500, 'backend/pages/become-creator.php');
}

// 9. Ενημέρωση session & άμεση εναλλαγή σε λειτουργία 'creator'
$_SESSION['user']['roles'] = $roles;
$_SESSION['user']['creator_profile'] = [
    'profession'   => $profession,
    'organization' => $organization,
    'bio'          => $bio !== '' ? $bio : null,
];
$_SESSION['mode'] = 'creator';
unset($_SESSION['old_creator_form'], $_SESSION['creator_form_errors']);

// Αρχική σελίδα λειτουργίας Συγγραφέα από το nav.php
$menu = (require APP_ROOT . '/backend/includes/nav.php')['creator'] ?? [];
$redirectTarget = $menu ? reset($menu)[1] : 'backend/pages/catalog.php';

// 10. Απάντηση
if (wants_json_response()) {
    json_response([
        'ok'              => true,
        'message'         => 'Ο ρόλος Συγγραφέα ενεργοποιήθηκε επιτυχώς.',
        'roles'           => $roles,
        'mode'            => current_mode(),
        'creator_profile' => $_SESSION['user']['creator_profile'],
        'redirect_url'    => url($redirectTarget),
    ]);
}

flash('success', 'Ο ρόλος Συγγραφέα ενεργοποιήθηκε! Τα νέα μενού είναι πλέον διαθέσιμα.');
redirect($redirectTarget);