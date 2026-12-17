<?php

require_once __DIR__ . '/../includes/bootstrap.php';

// Πρόσβαση μόνο σε χρήστες με ρόλο δημιουργού.
if (!has_role('creator')) {
    json_response([
        'success' => false,
        'message' => 'Δεν έχετε δικαίωμα πρόσβασης.'
    ], 403);
}

require_once __DIR__ . '/client.php';
require_once __DIR__ . '/fallback.php';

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
    // Ανάγνωση και έλεγχος αριθμού σελίδας.
    $page = filter_var(
        $_GET['page'] ?? '1',
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    if ($page === false) {
        throw new InvalidArgumentException(
            'Μη έγκυρος αριθμός σελίδας.'
        );
    }

    // Έλεγχος επιλογής πληρότητας μεταδεδομένων.
    $complete = search_parameter('complete');

    if (!in_array($complete, ['', '0', '1'], true)) {
        throw new InvalidArgumentException(
            'Μη έγκυρη επιλογή πληρότητας μεταδεδομένων.'
        );
    }

    // 1. Αναζήτηση μέσω του κοινού client.
    $result = europeana_search(
        search_parameter('q'),
        search_parameter('year_from'),
        search_parameter('year_to'),
        search_parameter('country'),
        search_parameter('type'),
        $page,
        $complete === '1'
    );

    // Ενημέρωση όταν δεν υπάρχουν αποτελέσματα.
    if ($result['itemsCount'] === 0) {
        $result['message'] = $result['totalResults'] > 0
            ? 'Δεν βρέθηκαν εκθέματα στη συγκεκριμένη σελίδα.'
            : 'Δεν βρέθηκαν εκθέματα που να ταιριάζουν στα κριτήρια αναζήτησης.';
    }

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

    error_log($e->getMessage());

    try {
        // Εναλλακτική αναζήτηση στη βάση δεδομένων.
        $result = europeana_fallback_search(
            search_parameter('q'),
            $page,
            $complete === '1',
            search_parameter('year_from'),
            search_parameter('year_to'),
            search_parameter('country'),
            search_parameter('type')
        );

        // Ειδικό μήνυμα για το όριο αιτημάτων.
        if ($e->getCode() === 429) {
            $result['message'] =
                'Έχει εξαντληθεί το όριο αιτημάτων της Europeana. '
                . 'Βλέπεις τα εκθέματα της βάσης.';
        }

        // Ενημέρωση όταν δεν υπάρχουν εκθέματα στη βάση.
        if ($result['itemsCount'] === 0) {
            $result['message'] .= $result['totalResults'] > 0
                ? ' Δεν βρέθηκαν εκθέματα στη συγκεκριμένη σελίδα.'
                : ' Δεν βρέθηκαν εκθέματα που να ταιριάζουν στα κριτήρια αναζήτησης.';
        }

        json_response($result);

    } catch (PDOException $dbError) {

        error_log($dbError->getMessage());

        json_response([
            'success' => false,
            'message' => 'Αδυναμία ανάκτησης εκθεμάτων.'
        ], 503);
    }
}
