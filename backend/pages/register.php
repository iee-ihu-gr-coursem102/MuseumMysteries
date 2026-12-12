<?php

require __DIR__ . '/../../includes/bootstrap.php';

// Διάταξη χωρίς μπάρα πλοήγησης
$layout = 'bare';

$error = '';
$email = '';
$role = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Λήψη στοιχείων
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? '';

    // Έλεγχος υποχρεωτικών πεδίων
    if ($email === '' || $password === '' || $role === '') {

        $error = 'Συμπλήρωσε όλα τα υποχρεωτικά πεδία.';

    }

    // Έλεγχος μορφής email
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = 'Πληκτρολόγησε μια έγκυρη διεύθυνση email.';

    }

    // Έλεγχος μήκους κωδικού
    elseif (strlen($password) < 8) {

        $error = 'Ο κωδικός πρόσβασης πρέπει να έχει τουλάχιστον 8 χαρακτήρες.';

    }

    // Έλεγχος επιτρεπόμενου ρόλου
    elseif (!in_array($role, ['detective', 'writer'], true)) {

        $error = 'Επίλεξε έναν έγκυρο ρόλο.';

    }

    else {

        // Έλεγχος μοναδικότητας email
        $stmt = db()->prepare(
            'SELECT id FROM users WHERE email = ? LIMIT 1'
        );

        $stmt->execute([$email]);

        if ($stmt->fetch()) {

            $error = 'Το συγκεκριμένο email χρησιμοποιείται ήδη.';

        } else {

            // Δημιουργία ασφαλούς hash κωδικού
            $hashedPassword = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            // Αποθήκευση νέου χρήστη
            try {

                $stmt = db()->prepare(
                    'INSERT INTO users (email, password, role, status)
                     VALUES (?, ?, ?, ?)'
                );

                $stmt->execute([
                    $email,
                    $hashedPassword,
                    $role,
                    'active'
                ]);

                // Μήνυμα επιτυχούς εγγραφής
                flash('success', 'Η εγγραφή σου ολοκληρώθηκε με επιτυχία.');

                // Μετάβαση στη σύνδεση
                redirect('backend/pages/login.php');

            } catch (PDOException $exception) {

                // Αν το email καταχωρήθηκε ταυτόχρονα από άλλη εγγραφή
                if ($exception->getCode() === '23000') {

                    $error = 'Το συγκεκριμένο email χρησιμοποιείται ήδη.';

                } else {

                    throw $exception;

                }
            }
        }
    }
}

// Κοινό header
require __DIR__ . '/../../includes/header.php';

?>

<h1>Δημιουργία λογαριασμού</h1>

<?php if ($error !== ''): ?>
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

    <p>
        Έχεις ήδη λογαριασμό;
        <a href="<?= e(url('backend/pages/login.php')) ?>">
            Σύνδεση
        </a>
    </p>

</form>

<?php

// Κοινό footer
require __DIR__ . '/../../includes/footer.php';

?>
