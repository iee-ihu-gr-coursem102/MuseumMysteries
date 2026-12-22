<?php
/**
 * Πρότυπο ρυθμίσεων.
 *
 * 1. Αντέγραψε αυτό το αρχείο ως backend/config.php
 * 2. Βάλε τις δικές σου τιμές
 *
 * Το config.php ΔΕΝ ανεβαίνει στο GitHub (είναι στο .gitignore),
 * γιατί περιέχει κωδικούς και το Europeana API key.
 */
return [
    // Βάση δεδομένων (XAMPP: χρήστης root χωρίς κωδικό)
    'db' => [
        'host'    => 'localhost',
        'port'    => 3306,
        'name'    => 'museum_mysteries',
        'user'    => 'root',
        'pass'    => '',
        'charset' => 'utf8mb4',
        // users.iee.ihu.gr: η διαδρομή του socket από το ~/.my.cnf (π.χ. '/home/.../mysql/run/mysqld.sock'). Τοπικά: κενό
        'socket'  => '',
    ],

    // Europeana API key: https://pro.europeana.eu/page/get-api
    'europeana_key' => '',

    // Η διαδρομή της εφαρμογής στον server, χωρίς / στο τέλος
    // XAMPP: '/MuseumMysteries'   ·   users.iee.ihu.gr: '/~<username>/MuseumMysteries'
    'base_url' => '/MuseumMysteries',

    // true τοπικά (εμφανίζει τα σφάλματα), false στον server
    'debug' => true,
];
