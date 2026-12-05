<?php
require __DIR__ . '/../includes/bootstrap.php';

// ΜΟΝΟ για δοκιμή: ψεύτικος χρήστης από το URL (?as=visitor|player|creator|admin)
if (config('debug') && isset($_GET['as'])) {
    $as = $_GET['as'];
    if ($as === 'visitor') {
        unset($_SESSION['user'], $_SESSION['mode']);
    } else {
        $_SESSION['user'] = ['id' => 1, 'name' => 'Ελένη Τσότσου', 'roles' => ['player', 'creator', 'admin']];
        $_SESSION['mode'] = $as;
    }
}

$pageTitle = 'Δοκιμή layout';
$activeNav = 'my-cases';
require APP_ROOT . '/backend/includes/header.php';
?>
  <div class="paper" style="margin: 40px auto; max-width: 600px;">
    <h2>Λειτουργία: <?= e(current_mode()) ?></h2>
    <p>Δοκίμασε: ?as=visitor · ?as=player · ?as=creator · ?as=admin</p>
  </div>
<?php require APP_ROOT . '/backend/includes/footer.php'; ?>