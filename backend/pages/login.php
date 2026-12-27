<?php

require_once __DIR__ . '/../includes/bootstrap.php';

if (current_user()) {
    redirect('backend/pages/catalog.php');
}

$layout = 'bare';            // σελίδα χωρίς μπάρα (mockup 04)
$pageTitle = 'Σύνδεση';

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Συμπληρώστε όλα τα πεδία.';
    } else {
        $stmt = db()->prepare(
            'SELECT u.id, u.username, u.password_hash, u.status,
                    GROUP_CONCAT(r.name ORDER BY r.id) AS roles
             FROM users u
             LEFT JOIN user_roles ur ON ur.user_id = u.id
             LEFT JOIN roles r       ON r.id = ur.role_id
             WHERE u.email = ?
             GROUP BY u.id'
        );
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        $validPassword = $user && password_verify($password, $user['password_hash']);

        if (!$validPassword) {
            $error = 'Λανθασμένο email ή κωδικός πρόσβασης.';
        } elseif ($user['status'] !== 'active') {
            // Σωστός κωδικός, αλλά ο λογαριασμός είναι σε αναστολή ή διαγραμμένος
            $error = 'Ο λογαριασμός σου είναι ανενεργός ή σε αναστολή.';
        } else {
            // Έλεγχος και αποκωδικοποίηση ρόλων
            $rawRoles = $user['roles'] ? explode(',', $user['roles']) : [];
            $allowedRoles = ['player', 'creator', 'admin'];
            $roles = array_values(array_intersect($rawRoles, $allowedRoles));

            if (empty($roles)) {
                $error = 'Ο λογαριασμός δεν διαθέτει έγκυρο ρόλο.';
            } else {
                // Ανανέωση session ID μετά την επιτυχή σύνδεση
                session_regenerate_id(true);

                // Αποθήκευση στοιχείων μέσω του μηχανισμού authentication
                $_SESSION['user'] = [
                    'id'    => (int) $user['id'],
                    'name'  => $user['username'],
                    'roles' => $roles,
                ];

                // Αρχική λειτουργία χρήστη
                $_SESSION['mode'] = $roles[0];

                 // Αρχική της λειτουργίας του χρήστη (πρώτο στοιχείο του μενού του, όπως στο switch-mode)
                $menu = (require APP_ROOT . '/backend/includes/nav.php')[$roles[0]] ?? [];
                redirect($menu ? reset($menu)[1] : 'backend/pages/catalog.php');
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
        <h1 class="auth__title">Σύνδεση</h1>

        <?php if ($error !== ''): ?>
            <div class="flash flash--error" role="alert">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="" class="auth__form" novalidate>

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

            <button type="submit" class="btn btn--primary auth__submit">Σύνδεση</button>
        </form>
      </div>

      <p class="auth__caption">Είσαι ντετέκτιβ;</p>
      <p class="auth__footer">
        Νέος στην ομάδα; <a href="<?= e(url('backend/pages/register.php')) ?>">Εγγραφή →</a>
      </p>
      <p class="auth__footer auth__help"><a href="<?= e(url('backend/pages/help.php')) ?>">Χρειάζεσαι βοήθεια;</a></p>
    </div>
  </div>
</section>

<?php

require_once __DIR__ . '/../includes/footer.php';


