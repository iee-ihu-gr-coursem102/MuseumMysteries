<?php

$config = require __DIR__ . '/../config.php';

require_once __DIR__ . '/../includes/auth.php';

// Έλεγχος ότι υπάρχει συνδεδεμένος χρήστης
if (current_user() !== null) {

    // Καθαρισμός στοιχείων χρήστη και λειτουργίας
    unset($_SESSION['user']);
    unset($_SESSION['mode']);

    // Αναγέννηση session ID
    session_regenerate_id(true);
}

// Επιστροφή στη σελίδα σύνδεσης
header('Location: ' . $config['base_url'] . '/backend/pages/login.php');
exit;

