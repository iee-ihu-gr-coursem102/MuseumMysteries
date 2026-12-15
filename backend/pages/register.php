<?php

require_once __DIR__ . '/../includes/bootstrap.php';

if (current_user()) {
    redirect('backend/pages/catalog.php');
}

// Διάταξη χωρίς μπάρα πλοήγησης
$layout = 'bare';            // σελίδα χωρίς μπάρα (mockup 05)
$pageTitle = 'Εγγραφή';

$error = '';
$username = '';
$email = '';
$role = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Λήψη στοιχείων
    $username = trim($_POST['username'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';
    $role = $_POST['role'] ?? '';

    // Έλεγχος υποχρεωτικών πεδίων
    if (
        $username === '' ||
        $email === '' ||
        $password === '' ||
        $passwordConfirm === '' ||
        $role === ''
    ) {
        $error = 'Συμπλήρωσε όλα τα υποχρεωτικά πεδία.';
    } elseif (!preg_match('/^[\p{L}\p{N}_.-]{3,50}$/u', $username)) {
        // Έλεγχος μορφής και μήκους ονόματος χρήστη
        $error = 'Το όνομα χρήστη θέλει 3–50 χαρακτήρες (γράμματα, αριθμούς, _ . -).';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        // Έλεγχος μορφής email
        $error = 'Πληκτρολόγησε μια έγκυρη διεύθυνση email.';
    } elseif (mb_strlen($password, 'UTF-8') < 8) {
        // Έλεγχος μήκους κωδικού
        $error = 'Ο κωδικός πρόσβασης πρέπει να έχει τουλάχιστον 8 χαρακτήρες.';
    } elseif ($password !== $passwordConfirm) {
        // Έλεγχος επιβεβαίωσης κωδικού
        $error = 'Η επιβεβαίωση κωδικού δεν ταιριάζει με τον κωδικό πρόσβασης.';
    } elseif (!in_array($role, ['detective', 'writer'], true)) {
        // Έλεγχος επιτρεπόμενου ρόλου
        $error = 'Επίλεξε έναν έγκυρο ρόλο.';
    } else {
        $db = db();

        // Έλεγχος μοναδικότητας email και username
        $stmt = $db->prepare(
            'SELECT id FROM users WHERE email = ? OR username = ? LIMIT 1'
        );
        $stmt->execute([$email, $username]);

        if ($stmt->fetch()) {
            $error = 'Το email ή το όνομα χρήστη χρησιμοποιείται ήδη.';
        } else {
            // Δημιουργία ασφαλούς hash κωδικού
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            // Αποθήκευση νέου χρήστη και ρόλων σε transaction
            try {
                $db->beginTransaction();

                $stmt = $db->prepare(
                    'INSERT INTO users (username, email, password_hash)
                     VALUES (?, ?, ?)'
                );
                $stmt->execute([
                    $username,
                    $email,
                    $hashedPassword,
                ]);

                $userId = (int) $db->lastInsertId();

                // Ο χρήστης αποκτά πάντα player, και creator αν επέλεξε συγγραφέα
                $roles = $role === 'writer' ? ['player', 'creator'] : ['player'];
                $placeholders = implode(',', array_fill(0, count($roles), '?'));

                $stmt = $db->prepare(
                    "INSERT INTO user_roles (user_id, role_id)
                     SELECT ?, id FROM roles WHERE name IN ($placeholders)"
                );
                $stmt->execute([$userId, ...$roles]);

                $db->commit();

                // Μήνυμα επιτυχούς εγγραφής
                flash('success', 'Η εγγραφή σου ολοκληρώθηκε με επιτυχία.');

                // Μετάβαση στη σύνδεση (επιβεβαίωσε το path ανάλογα με τη redirect())
                redirect('backend/pages/login.php');
            } catch (PDOException $exception) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }

                // Αν το email ή το username καταχωρήθηκε ταυτόχρονα από άλλη εγγραφή
                if ((string) $exception->getCode() === '23000') {
                    $error = 'Το email ή το όνομα χρήστη χρησιμοποιείται ήδη.';
                } else {
                    throw $exception;
                }
            }
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<section class="auth">
    <div class="auth__card">
        <h1 class="auth__title">Δημιουργία λογαριασμού</h1>

        <?php if ($error !== ''): ?>
            <div class="flash flash--error" role="alert">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="" class="auth__form">

            <div class="field">
                <label for="username">Όνομα χρήστη</label>

                <input
                    class="input"
                    type="text"
                    id="username"
                    name="username"
                    value="<?= e($username) ?>"
                    minlength="3"
                    maxlength="50"
                    autocomplete="username"
                    required
                >

                <small>3–50 χαρακτήρες (γράμματα, αριθμούς, _, ., -).</small>
            </div>

            <div class="field">
                <label for="email">Email</label>

                <input
                    class="input"
                    type="email"
                    id="email"
                    name="email"
                    value="<?= e($email) ?>"
                    autocomplete="email"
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
                    minlength="8"
                    autocomplete="new-password"
                    required
                >

                <small>Τουλάχιστον 8 χαρακτήρες.</small>
            </div>

            <div class="field">
                <label for="password_confirm">Επιβεβαίωση κωδικού πρόσβασης</label>

                <input
                    class="input"
                    type="password"
                    id="password_confirm"
                    name="password_confirm"
                    minlength="8"
                    autocomplete="new-password"
                    required
                >
            </div>

            <div class="field">
                <label for="role">Επιλογή ρόλου</label>

                <select
                    class="input"
                    id="role"
                    name="role"
                    required
                >
                    <option value="">Επίλεξε ρόλο</option>

                    <option
                        value="detective"
                        <?= $role === 'detective' ? 'selected' : '' ?>
                    >
                        Ντετέκτιβ
                    </option>

                    <option
                        value="writer"
                        <?= $role === 'writer' ? 'selected' : '' ?>
                    >
                        Συγγραφέας
                    </option>

                </select>
            </div>

            <button type="submit" class="btn btn--primary">
                Εγγραφή
            </button>

            <p class="auth__footer">
                Έχεις ήδη λογαριασμό;
                <a href="<?= e(url('backend/pages/login.php')) ?>">
                    Σύνδεση
                </a>
            </p>

        </form>
    </div>
</section>

<?php

require_once __DIR__ . '/../includes/footer.php';
