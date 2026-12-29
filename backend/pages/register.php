<?php

require_once __DIR__ . '/../includes/bootstrap.php';

if (current_user()) {
    redirect('backend/pages/catalog.php');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

// Διάταξη χωρίς μπάρα πλοήγησης
$layout = 'bare';            // σελίδα χωρίς μπάρα (mockup 05)
$pageTitle = 'Εγγραφή';

$error = '';
$username = '';
$email = '';
$role = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postedToken = $_POST['csrf_token'] ?? '';

    // Λήψη στοιχείων
    $username = trim($_POST['username'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';
    $role = $_POST['role'] ?? '';

    if (
        !is_string($postedToken) ||
        $postedToken === '' ||
        !hash_equals($csrfToken, $postedToken)
    ) {
        $error = 'Η συνεδρία της φόρμας έληξε. Ανανέωσε τη σελίδα και δοκίμασε ξανά.';
    } elseif (
        // Έλεγχος υποχρεωτικών πεδίων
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
            'SELECT id FROM users WHERE LOWER(email) = ? OR username = ? LIMIT 1'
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
                if ($userId <= 0) {
                    throw new RuntimeException('Invalid inserted user ID.');
                }

                // Ο χρήστης αποκτά πάντα player, και creator αν επέλεξε συγγραφέα
                $roles = $role === 'writer' ? ['player', 'creator'] : ['player'];
                $placeholders = implode(',', array_fill(0, count($roles), '?'));

                $stmt = $db->prepare(
                    "INSERT INTO user_roles (user_id, role_id)
                     SELECT ?, id FROM roles WHERE name IN ($placeholders)"
                );
                $stmt->execute([$userId, ...$roles]);

                if ($stmt->rowCount() !== count($roles)) {
                    throw new RuntimeException('Missing expected roles in roles table.');
                }

                $db->commit();

                // Ανανέωση CSRF token μετά από επιτυχή εγγραφή
                unset($_SESSION['csrf_token']);

                // Μήνυμα επιτυχούς εγγραφής (εμφανίζεται στο login.php μέσω flash_messages())
                flash('success', 'Η εγγραφή σου ολοκληρώθηκε με επιτυχία.');

                redirect('backend/pages/login.php');
            } catch (PDOException $exception) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }

                $message = $exception->getMessage();
                $isDuplicateUser = (string) $exception->getCode() === '23000'
                    && (
                        stripos($message, 'users.email') !== false
                        || stripos($message, 'users.username') !== false
                        || stripos($message, 'email') !== false
                        || stripos($message, 'username') !== false
                    );

                if ($isDuplicateUser) {
                    $error = 'Το email ή το όνομα χρήστη χρησιμοποιείται ήδη.';
                } else {
                    throw $exception;
                }
            } catch (Throwable $exception) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                throw $exception;
            }
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>
<!-- Η αρχική από πίσω, σκοτεινιασμένη (mockups 04/05). inert: δεν πατιέται · aria-hidden: δεν τη διαβάζει ο screen reader -->
<div class="auth__backdrop" aria-hidden="true" inert>
  <?php require APP_ROOT . '/backend/includes/landing-board.php'; ?>
</div>

<section class="auth">
  <div class="auth__wrap">
    <?= paperclip() ?>
    <div class="auth__polaroid polaroid paper paper--white">
      <div class="auth__screen">
        <a class="auth__close" href="<?= e(url('index.php')) ?>" aria-label="Κλείσιμο">✕</a>
        <h1 class="auth__title">Εγγραφή</h1>

        <?php if ($error !== ''): ?>
            <div class="flash flash--error" role="alert">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="" class="auth__form" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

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
            <fieldset class="auth__roles">
                <legend>Θέλω να γίνω:</legend>
                <label class="auth__role">
                    <input type="radio" name="role" value="detective" <?= $role !== 'writer' ? 'checked' : '' ?>>
                    <strong>Ντετέκτιβ</strong>
                    <small>Λύνω μυστήρια</small>
                </label>
                <label class="auth__role">
                    <input type="radio" name="role" value="writer" <?= $role === 'writer' ? 'checked' : '' ?>>
                    <strong>Συγγραφέας μυστηρίων</strong>
                    <small>Φτιάχνω μυστήρια για άλλους</small>
                </label>
            </fieldset>
            <button type="submit" class="btn btn--primary auth__submit">Εγγραφή</button>
        </form>
      </div>

      <p class="auth__caption">Νέος στην ομάδα;</p>
      <p class="auth__footer">
        Έχεις ήδη λογαριασμό; <a href="<?= e(url('backend/pages/login.php')) ?>">Σύνδεση →</a>
      </p>
      <p class="auth__footer auth__help"><a href="<?= e(url('backend/pages/help.php')) ?>">Χρειάζεσαι βοήθεια;</a></p>
    </div>
  </div>
</section>

<?php

require_once __DIR__ . '/../includes/footer.php';
