<?php

require_once __DIR__ . '/../includes/bootstrap.php';
$layout = 'bare';            // σελίδα χωρίς μπάρα (mockup 04)
$pageTitle = 'Σύνδεση';

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {

        $error = 'Συμπληρώστε όλα τα πεδία.';

    } else {

       $stmt = db()->prepare(
    'SELECT u.id, u.username, u.password_hash, u.status,
            GROUP_CONCAT(r.name) AS roles
       FROM users u
       LEFT JOIN user_roles ur ON ur.user_id = u.id
       LEFT JOIN roles r       ON r.id = ur.role_id
      WHERE u.email = ?
      GROUP BY u.id'
);
$stmt->execute([$email]);
$user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            {
            // Έλεγχος κατάστασης λογαριασμού

            if ($user['status'] !== 'active') {
               $error = 'Ο λογαριασμός σου είναι ανενεργός ή έχει τεθεί σε αναστολή.';
            } else {

            // Εδώ συνεχίζει η υπάρχουσα διαδικασία σύνδεσης

            }
                        // Έλεγχος και αποκωδικοποίηση ρόλων
            $roles = explode(',',$user['roles']??'');

            if ($user['status'] !== 'active') {
               $error = 'Ο λογαριασμός σου είναι ανενεργός ή έχει τεθεί σε αναστολή. Δεν μπορείς να συνδεθείς.';
            } else {
            // Συνέχεια διαδικασίας σύνδεσης
            }
            
            if (!is_array($roles)) {
                $roles = [];
            }

            // Επιτρεπόμενοι ρόλοι
            $allowedRoles = ['player', 'creator', 'admin'];

            $roles = array_values(
                array_intersect($roles, $allowedRoles)
            );

            if (empty($roles)) {

                $error = 'Ο λογαριασμός δεν διαθέτει έγκυρο ρόλο.';

            } else {

                // Ανανέωση session ID μετά την επιτυχή σύνδεση
                session_regenerate_id(true);

                // Αποθήκευση στοιχείων μέσω του μηχανισμού authentication
                $_SESSION['user'] = [
                    'id' => (int)$user['id'],
                    'name' => $user['username'],
                    'roles' => $roles
                ];

                // Αρχική λειτουργία χρήστη
                $_SESSION['mode'] = $roles[0];

                // Ανακατεύθυνση μετά τη σύνδεση
                redirect('backend/pages/catalog.php');

            }

        } else {

            $error = 'Λανθασμένο email ή κωδικός πρόσβασης.';
        }
    }
}

require_once __DIR__ . '/../includes/header.php';

?>

<h1>Σύνδεση</h1>

<?php if ($error): ?>
    <div class="flash flash--error" role="alert">
        <?= e($error) ?>
    </div>
<?php endif; ?>

<form method="POST" action="" class="paper">

    <div class="field">
        <label for="email">Email</label>

        <input
            class="input"
            type="email"
            id="email"
            name="email"
            value="<?= e($email) ?>"
            autocomplete="username"
            required
        >
    </div>

    <div class="field">
        <label for="password">Κωδικός πρόσβασης</label>

        <input
            class="input"
            type="password"
            id="password"
            name="password"
            autocomplete="current-password"
            required
        >
    </div>

    <button type="submit" class="btn btn--primary">
        Σύνδεση
    </button>

    <p>
        Δεν έχεις λογαριασμό;
        <a href="register.php">Εγγραφή</a>
    </p>

</form>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>


