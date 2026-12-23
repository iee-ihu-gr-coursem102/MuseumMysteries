<?php

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/client.php';

header('Content-Type: application/json; charset=utf-8');

try {
    // 1. Ανάγνωση και έλεγχος του Europeana ID.
    $recordId = $_GET['id'] ?? '';

    if (!is_string($recordId)) {
        throw new InvalidArgumentException(
            'Μη έγκυρο Europeana ID.'
        );
    }

    // 2. Ανάκτηση αντικειμένου μέσω του κοινού client.
    $result = europeana_record($recordId);

    // 3. Επιστροφή αποτελέσματος JSON.
    echo json_encode(
        $result,
        JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT
    );

} catch (InvalidArgumentException $e) {

    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
    ], JSON_UNESCAPED_UNICODE);

} catch (RuntimeException $e) {

    error_log($e->getMessage());

    if ($e->getCode() === 404) {
        http_response_code(404);
        $message = 'Το αντικείμενο δεν βρέθηκε στη Europeana.';
    } else {
        http_response_code(502);
        $message = 'Αποτυχία επικοινωνίας με τη Europeana.';
    }

    echo json_encode([
        'success' => false,
        'message' => $message,
    ], JSON_UNESCAPED_UNICODE);
}