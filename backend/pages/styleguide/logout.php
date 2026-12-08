

<?php

$config = require __DIR__ . '/../config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Αφαίρεση στοιχείων χρήστη
unset($_SESSION['user']);
unset($_SESSION['mode']);

// Αναγέννηση session ID
session_regenerate_id(true);

// Επιστροφή στη σελίδα σύνδεσης
header('Location: ' . $config['base_url'] . '/backend/pages/login.php');
exit;


