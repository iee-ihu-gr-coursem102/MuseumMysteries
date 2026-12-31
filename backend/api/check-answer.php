<?php
declare(strict_types=1);

/**
 * Endpoint δοκιμής απάντησης γρίφου για τον editor (#186).
 * Διαδρομή: backend/api/check-answer.php
 * Χρησιμοποιεί την check_answer(array $evidence, string $given) του game.php
 * ώστε ο έλεγχος στο Βήμα 3 να ταυτίζεται με το παιχνίδι.
 */

// Φορτώνουμε το περιβάλλον (session, helpers, db, json_response αν υπάρχει)
require_once __DIR__ . '/../includes/bootstrap.php';
// Φορτώνουμε τον κανόνα ελέγχου απάντησης του παιχνιδιού
require_once __DIR__ . '/../includes/game.php';

// Βοηθητική απάντηση JSON ώστε να μη σκάει αν δεν υπάρχει json_response()
$sendJson = static function (array $payload, int $status = 200): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
};

// Επιτρέπουμε μόνο POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $sendJson(['ok' => false, 'message' => 'Μη επιτρεπτή μέθοδος.'], 405);
}

// Έλεγχος σύνδεσης χρήστη (όπως στα υπόλοιπα endpoints)
if (function_exists('current_user') && current_user() === null) {
    $sendJson(['ok' => false, 'message' => 'Απαιτείται σύνδεση.'], 401);
}

// Διαβάζουμε είτε JSON body είτε κλασικό $_POST / FormData
$rawBody = file_get_contents('php://input');
$decoded = is_string($rawBody) && $rawBody !== '' ? json_decode($rawBody, true) : null;
$input   = is_array($decoded) ? $decoded : $_POST;

$answer      = trim((string) ($input['answer'] ?? ''));
$given       = trim((string) ($input['given'] ?? ''));
$variantsRaw = $input['variants'] ?? [];

// Μετατρέπουμε τις παραλλαγές σε καθαρό πίνακα strings
if (is_string($variantsRaw)) {
    $variants = preg_split('/[\r\n,;]+/u', $variantsRaw) ?: [];
} elseif (is_array($variantsRaw)) {
    $variants = array_map('strval', $variantsRaw);
} else {
    $variants = [];
}
$variants = array_values(array_filter(array_map('trim', $variants), static fn($v) => $v !== ''));

if (!function_exists('check_answer')) {
    $sendJson(['ok' => false, 'message' => 'Δεν βρέθηκε η check_answer().'], 500);
}

// Χτίζουμε τη δομή $evidence που περιμένει η check_answer() του game.php
$evidence = [
    'answer'   => $answer,
    'variants' => $variants,
];

$matched = (bool) check_answer($evidence, $given);

$sendJson([
    'ok'      => true,
    'matched' => $matched,
    'message' => $matched
        ? '✓ Ταιριάζει με τον κανόνα του παιχνιδιού.'
        : '✕ Δεν ταιριάζει.',
]);