<?php
/**
 * Φορτώνεται πρώτο από κάθε σελίδα:
 *   require __DIR__ . '/../includes/bootstrap.php';   (από backend/pages ή backend/api)
 *
 * Ξεκινά το session, διαβάζει τις ρυθμίσεις και φορτώνει τη βάση και τις βοηθητικές συναρτήσεις.
 */

declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__, 2));   // ο φάκελος του repository

$configFile = APP_ROOT . '/backend/config.php';
if (!is_file($configFile)) {
    http_response_code(500);
    exit('Λείπει το backend/config.php. Αντέγραψε το backend/config.example.php ως backend/config.php και συμπλήρωσε τις ρυθμίσεις.');
}
$GLOBALS['app_config'] = require $configFile;

// Σφάλματα: εμφανίζονται μόνο τοπικά
ini_set('display_errors', config('debug') ? '1' : '0');
error_reporting(E_ALL);

date_default_timezone_set('Europe/Athens');
mb_internal_encoding('UTF-8');

// Session με ασφαλή cookies
if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'use_strict_mode' => true,
    ]);
}

require APP_ROOT . '/backend/includes/helpers.php';
require APP_ROOT . '/backend/includes/db.php';
require APP_ROOT . '/backend/includes/svg.php';      // padlock(), paperclip(), svg_defs()

/** Τιμή από το config.php, π.χ. config('base_url') */
function config(string $key, $default = null)
{
    return $GLOBALS['app_config'][$key] ?? $default;
}
