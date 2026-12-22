<?php

require_once __DIR__ . '/../includes/bootstrap.php';

// Αποσύνδεση μόνο με POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
    exit;
}

// Καθαρισμός στοιχείων χρήστη και λειτουργίας
unset($_SESSION['user'], $_SESSION['mode']);

// Αναγέννηση session ID μετά την αποσύνδεση
session_regenerate_id(true);

// Μήνυμα επιτυχούς αποσύνδεσης (θα εμφανιστεί στην επόμενη σελίδα)
flash('success', 'Αποσυνδέθηκες.');

// Επιστροφή στη σελίδα σύνδεσης
redirect('backend/pages/login.php');
exit;



