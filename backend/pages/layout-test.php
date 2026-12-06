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

// ?game=1 → μπάρα παιχνιδιού με ψεύτικα δεδομένα
if (isset($_GET['game'])) {
    $layout = 'game';
    $game = [
        'title'      => 'Θάνατος στο ατελιέ',
        'found'      => 2, 'total'     => 5,
        'hints_left' => 2, 'hints_max' => 3,
        'seconds'    => 750,
    ];
}

// ?flash=1 → τρία δοκιμαστικά μηνύματα (εμφανίζονται μία φορά)
if (isset($_GET['flash'])) {
    flash('success', 'Το σενάριο αποθηκεύτηκε.');
    flash('error', 'Ο κωδικός συνεδρίας δεν είναι σωστός.');
    flash('info', 'Η υπόθεση συνεχίζει από εκεί που την άφησες.');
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
