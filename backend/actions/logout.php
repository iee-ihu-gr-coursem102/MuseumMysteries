<?php

require_once __DIR__ . '/../includes/bootstrap.php';

// Αποσύνδεση μόνο με POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

// Καθαρισμός στοιχείων χρήστη και λειτουργίας
unset($_SESSION['user']);
unset($_SESSION['mode']);

// Αναγέννηση session ID
session_regenerate_id(true);

// Μήνυμα επιτυχούς αποσύνδεσης
flash('success', 'Αποσυνδέθηκες.');

// Επιστροφή στη σελίδα σύνδεσης
redirect('backend/pages/login.php');

exit;



