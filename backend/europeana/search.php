<?php

require_once __DIR__ . '/client.php';

header('Content-Type: application/json; charset=utf-8');

// Ανάγνωση και έλεγχος παραμέτρων.
function search_parameter(string $name): string
{
    $value = $_GET[$name] ?? '';

    if (!is_string($value)) {
        throw new InvalidArgumentException(
            'Μη έγκυρη παράμετρος: ' . $name
        );
    }

    return trim($value);
}

try {
    // 1. Αναζήτηση μέσω του κοινού client.
    $result = europeana_search(
        search_parameter('q'),
        search_parameter('year_from'),
        search_parameter('year_to'),
        search_parameter('country'),
        search_parameter('type')
    );

    // 2. Επιστροφή αποτελεσμάτων JSON.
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

    http_response_code(502);

    error_log($e->getMessage());

    echo json_encode([
        'success' => false,
        'message' => 'Αποτυχία επικοινωνίας με τη Europeana.',
    ], JSON_UNESCAPED_UNICODE);
}