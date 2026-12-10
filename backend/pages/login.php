<?php

$config = require __DIR__ . '/../config.php';

$layout = 'bare';

require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/auth.php';

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {

        $error = 'Συμπληρώστε όλα τα πεδία.';

    } else {

        $stmt = $pdo->prepare(
            "SELECT id, name, password, roles
             FROM users
             WHERE email = :email
             LIMIT 1"
        );

        $stmt->execute(['email' => $email]);

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {

            // Έλεγχος και αποκωδικοποίηση ρόλων
            $roles = json_decode($user['roles'], true);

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
                    'name' => $user['name'],
                    'roles' => $roles
                ];

                // Αρχική λειτουργία χρήστη
                $_SESSION['mode'] = in_array('player', $roles, true)
                    ? 'player'
                    : (in_array('creator', $roles, true) ? 'creator' : null);

                // Ανακατεύθυνση μετά τη σύνδεση
                header(
                    'Location: ' . $config['base_url'] . '/backend/index.php'
                );
                exit;

            }

        } else {

            $error = 'Λανθασμένο email ή κωδικός πρόσβασης.';
        }
    }
}

require_once __DIR__ . '/../includes/header.php';

?>

<main class="login-container">

    <h1>Σύνδεση</h1>

    <?php if ($error): ?>
        <div class="error-message" role="alert">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">

        <div class="form-group">
            <label for="email">Email</label>

            <input
                type="email"
                id="email"
                name="email"
                value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
                autocomplete="username"
                required
            >
        </div>

        <div class="form-group">
            <label for="password">Κωδικός πρόσβασης</label>

            <input
                type="password"
                id="password"
                name="password"
                autocomplete="current-password"
                required
            >
        </div>

        <button type="submit">Σύνδεση</button>

    </form>

</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>


