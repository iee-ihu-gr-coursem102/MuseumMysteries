<?php
/**
 * Είσοδος με κωδικό (#87 · ΧΡ-53, ΧΡ-54, ΠΑ-07): POST κωδικός + ψευδώνυμο από το παράθυρο της αρχικής.
 * Επιτυχία → ο παίκτης μπαίνει στη συνεδρία και η αρχική δείχνει τη μικρή εισαγωγή.
 * Λάθος → πίσω στην αρχική με τον ίδιο κωδικό, το ψευδώνυμο και το μήνυμα στο παράθυρο.
 */
require __DIR__ . '/../includes/bootstrap.php';
require_once APP_ROOT . '/backend/includes/sessions.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    redirect('index.php');
}

$code     = normalize_join_code((string) ($_POST['code'] ?? ''));
$nickname = trim((string) ($_POST['nickname'] ?? ''));
$session  = find_session_by_code($code);

/** Πίσω στο παράθυρο της αρχικής με μήνυμα λάθους (κρατά ό,τι έγραψε ο παίκτης) */
$back = static function (string $error) use ($code, $nickname): void {
    $_SESSION['guest_join'] = ['error' => $error, 'nickname' => $nickname];
    redirect('index.php?code=' . urlencode($code));
};

if (!session_csrf_ok()) {
    $back('Η φόρμα έληξε. Δοκίμασε ξανά.');
}
if (!$session) {
    $back('Δεν βρέθηκε υπόθεση με αυτόν τον κωδικό. Έλεγξέ τον και δοκίμασε ξανά.');
}
if (!session_is_open($session)) {
    $back('Η είσοδος σε αυτή την υπόθεση έχει κλείσει.');
}
if (!preg_match('/^[\p{L}\p{N}_. -]{2,30}$/u', $nickname)) {
    $back('Το όνομα θέλει 2–30 χαρακτήρες: γράμματα, αριθμούς, κενό, _ . -');
}

try {
    $participantId = join_session((int) $session['id'], $nickname, current_user() ? (int) current_user()['id'] : null);
} catch (InvalidArgumentException $e) {
    $back('Το όνομα «' . $nickname . '» το έχει ήδη άλλος ντετέκτιβ σε αυτή την υπόθεση. Διάλεξε άλλο.');
}

session_regenerate_id(true);
$_SESSION['guest'] = ['participant_id' => $participantId, 'nickname' => $nickname];

redirect('index.php');      // η αρχική δείχνει τώρα τη μικρή εισαγωγή (mockup 03)
