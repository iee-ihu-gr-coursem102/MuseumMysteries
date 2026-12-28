<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/scenario-json.php';

require_role('admin');

$scenarioId = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if (!$scenarioId) {
    http_response_code(400);
    exit('Μη έγκυρο αναγνωριστικό σεναρίου.');
}

try {
    $data = export_scenario_data($scenarioId);

    if ($data === null) {
        http_response_code(404);
        exit('Το σενάριο δεν βρέθηκε.');
    }

    $json = json_encode(
        $data,
        JSON_PRETTY_PRINT
        | JSON_UNESCAPED_UNICODE
        | JSON_UNESCAPED_SLASHES
        | JSON_THROW_ON_ERROR
    );

    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="scenario-'
        . $scenarioId . '.json"');
    header('Cache-Control: no-store');

    echo $json;

} catch (Throwable $e) {
    error_log($e->getMessage());

    http_response_code(500);
    exit('Δεν ήταν δυνατή η εξαγωγή του σεναρίου.');
}