<?php

declare(strict_types=1);

/**
 * Ενέργεια υποβολής αναφοράς προβλήματος σε σενάριο (Issue #99 · ΚΟ-08, ΚΟ-14).
 * Διαδρομή: backend/actions/report-scenario.php
 * Λειτουργίες:
 * - Έλεγχος σύνδεσης χρήστη, μεθόδου POST και CSRF (όπου υπάρχει).
 * - Επικύρωση scenario_id, ύπαρξης σεναρίου και μήκους περιγραφής (5–1.000 χαρακτήρες).
 * - Καταχώριση νέας αναφοράς σε κατάσταση 'pending' στον πίνακα reports με PRG / JSON.
 */

// Φόρτωση αρχικοποίησης, helpers (require_login, db, flash, redirect, url) και session
require_once __DIR__ . '/../includes/bootstrap.php';

// Το παράθυρο στέλνει με fetch και περιμένει JSON (η σελίδα δεν ξαναφορτώνει). Χωρίς JavaScript: flash + redirect.
$wantsJson = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');

function report_reply(bool $ok, string $message, string $to, bool $json): void
{
    if ($json) {
        http_response_code($ok ? 200 : 422);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => $ok, 'message' => $message], JSON_UNESCAPED_UNICODE);
        exit;
    }
    flash($ok ? 'success' : 'error', $message);
    redirect($to);
}

// Έλεγχος σύνδεσης χρήστη με τα helpers του repository
$currentUser = current_user();
$isGuest     = !empty($_SESSION['is_guest']) || (($currentUser['role'] ?? '') === 'guest');
$userId      = (int) ($currentUser['id'] ?? ($_SESSION['user_id'] ?? 0));

if ($userId <= 0 || $isGuest) {
    report_reply(false, 'Πρέπει να είσαι συνδεδεμένος για να υποβάλεις αναφορά προβλήματος.', 'backend/pages/login.php', $wantsJson);
}

// Το endpoint δέχεται αποκλειστικά αιτήματα POST (όχι απευθείας GET)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    report_reply(false, 'Μη έγκυρη μέθοδος αιτήματος.', 'backend/pages/catalog.php', $wantsJson);
}

// Έλεγχος CSRF token αν υπάρχει ο αντίστοιχος helper στο repository
if (function_exists('verify_csrf')) {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        report_reply(false, 'Μη έγκυρο αίτημα ασφαλείας (CSRF).', 'backend/pages/catalog.php', $wantsJson);
    }
}

// Ανάγνωση και βασική κανονικοποίηση παραμέτρων φόρμας
$scenarioId = filter_input(INPUT_POST, 'scenario_id', FILTER_VALIDATE_INT);
$reason     = trim((string) ($_POST['reason'] ?? ''));
$returnTo   = (string) ($_POST['return_to'] ?? '');
$categoryMap = [
    'puzzle_answer'  => 'Λάθος απάντηση σε γρίφο',
    'evidence_image' => 'Λάθος στοιχείο ή εικόνα',
    'solution'       => 'Λάθος στη λύση',
    'other'          => 'Άλλο',
];
$categoryKey   = (string) ($_POST['category'] ?? '');
$categoryLabel = $categoryMap[$categoryKey] ?? '';

// Ασφαλής προεπιλεγμένη διαδρομή επιστροφής (PRG)
$fallbackRedirect = ($scenarioId && $scenarioId > 0)
    ? 'backend/pages/game/learned.php?id=' . $scenarioId
    : 'backend/pages/catalog.php';

// Επιτρέπουμε επιστροφή μόνο σε σχετική διαδρομή μέσα στο backend/pages/ (αποφυγή open redirect)
$safeRedirect = $fallbackRedirect;
if ($returnTo !== '' && !str_contains($returnTo, '://') && !str_contains($returnTo, '..')) {
    $normalizedPath = parse_url($returnTo, PHP_URL_PATH) ?? '';
    $normalizedPath = ltrim($normalizedPath, '/');

    // Αν υπάρχει base folder (π.χ. MuseumMysteries/backend/pages/...), κράτα από backend/pages/ και μετά
    $pos = strpos($normalizedPath, 'backend/pages/');
    if ($pos !== false) {
        $candidate = substr($normalizedPath, $pos);
        $query     = parse_url($returnTo, PHP_URL_QUERY);
        $safeRedirect = $candidate . ($query ? '?' . $query : '');
    }
}

// Έλεγχος εγκυρότητας ID σεναρίου
if (!$scenarioId || $scenarioId <= 0) {
    report_reply(false, 'Μη έγκυρο σενάριο.', $safeRedirect, $wantsJson);
}

if ($categoryLabel !== '' && !preg_match('/^\[[^\]]+\]\s*/u', $reason)) {
    $prefix = '[' . $categoryLabel . '] ';
    $maxBodyLen = max(0, 1000 - mb_strlen($prefix));
    $reason = $prefix . mb_substr($reason, 0, $maxBodyLen);
}

// Έλεγχος μήκους περιγραφής προβλήματος (5 έως 1.000 χαρακτήρες)
if (mb_strlen($reason) < 5 || mb_strlen($reason) > 1000) {
    report_reply(false, 'Γράψε περιγραφή προβλήματος (5 έως 1.000 χαρακτήρες).', $safeRedirect, $wantsJson);
}

try {
    $pdo = db();

    // Επιβεβαίωση ότι το σενάριο υπάρχει όντως στη βάση πριν την εισαγωγή
    $checkStmt = $pdo->prepare('SELECT id FROM scenarios WHERE id = :id LIMIT 1');
    $checkStmt->execute([':id' => $scenarioId]);
    if (!$checkStmt->fetchColumn()) {
        report_reply(false, 'Το σενάριο δεν βρέθηκε.', 'backend/pages/catalog.php', $wantsJson);
    }

    // Καταχώριση νέας αναφοράς σε κατάσταση 'pending' με prepared statement
    $insertStmt = $pdo->prepare(
        'INSERT INTO reports (user_id, scenario_id, reason, status)
         VALUES (:user_id, :scenario_id, :reason, :status)'
    );
    $insertStmt->execute([
        ':user_id'     => $userId,
        ':scenario_id' => $scenarioId,
        ':reason'      => $reason,
        ':status'      => 'pending',
    ]);
} catch (Throwable $e) {
    // Καταγραφή σφάλματος στο server log χωρίς έκθεση τεχνικών λεπτομερειών στον χρήστη
    error_log('Report scenario error: ' . $e->getMessage());
    report_reply(false, 'Παρουσιάστηκε σφάλμα κατά την αποστολή της αναφοράς.', $safeRedirect, $wantsJson);
}

report_reply(true, 'Ευχαριστούμε! Η αναφορά στάλθηκε στον διαχειριστή.', $safeRedirect, $wantsJson);