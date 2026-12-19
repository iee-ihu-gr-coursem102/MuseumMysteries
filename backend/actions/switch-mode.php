<?php
/**
 * Αλλαγή λειτουργίας (Ντετέκτιβ / Συγγραφέας / Διαχείριση).
 * POST mode=player|creator|admin → αρχική της νέας λειτουργίας.
 */
require __DIR__ . '/../includes/bootstrap.php';

if (!current_user()) {
    redirect('backend/pages/login.php');
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    redirect('index.php');
}
