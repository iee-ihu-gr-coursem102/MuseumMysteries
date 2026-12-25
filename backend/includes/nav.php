<?php
/**
 * Τα στοιχεία του μενού για κάθε λειτουργία.
 * κλειδί => [κείμενο, διαδρομή]
 * Το κλειδί είναι αυτό που βάζει η σελίδα στο $activeNav.
 */
return [
    'visitor' => [],
    'player' => [
        'my-cases'    => ['Οι υποθέσεις μου', 'backend/pages/my-cases.php'],
    ],
    'creator' => [
        'archive'     => ['Αρχείο μουσείου', 'backend/pages/archive.php'],
        'collection'  => ['Η συλλογή μου', 'backend/pages/collection.php'],
        'scenarios'   => ['Τα σενάριά μου', 'backend/pages/scenarios.php'],
        'sessions'    => ['Οι συνεδρίες μου', 'backend/pages/sessions.php'],
    ],
    'admin' => [
        'dashboard' => ['Πίνακας ελέγχου', 'backend/pages/dashboard.php'],
        'review' => ['Έλεγχος σεναρίων', 'backend/pages/admin/scenarios.php'],
		'import' => ['Εισαγωγή JSON', 'backend/pages/admin/import.php'],
        'users'         => ['Χρήστες', 'backend/pages/admin/users.php'],
        'reports'       => ['Αναφορές', 'backend/pages/admin/reports.php'],
    ],
];

