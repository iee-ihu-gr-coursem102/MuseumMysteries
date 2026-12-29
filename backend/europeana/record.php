<?php

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/client.php';
require_once __DIR__ . '/../includes/metadata-corrections.php';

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
	    // Εμφάνιση εγκεκριμένων διορθώσεων μεταδεδομένων.
    $stmt = db()->prepare(
        "SELECT a.*, mc.field_name AS corrected_field
         FROM artifacts a
         JOIN metadata_corrections mc ON mc.artifact_id = a.id
         WHERE a.europeana_id = ?
           AND mc.status = 'approved'"
    );

    $stmt->execute([$recordId]);

    $allowedFields = metadata_correction_fields();
    $result['corrected_fields'] = [];            // ποια πεδία έχουν εγκεκριμένη διόρθωση: ετικέτα «✎ Διόρθωση» στον φάκελο

    while ($row = $stmt->fetch()) {
        $field = $row['corrected_field'];

        if (isset($allowedFields[$field])) {
            $result['artifact'][$field] = $row[$field];
            $result['corrected_fields'][] = $field;
        }
    }
    $result['corrected_fields'] = array_values(array_unique($result['corrected_fields']));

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

    // Χωρίς Europeana (π.χ. χωρίς κλειδί ή χωρίς σύνδεση): αν το έκθεμα είναι ήδη στη βάση
    // (συλλογή, σενάρια), δείχνουμε τα αποθηκευμένα στοιχεία του, μαζί με τις εγκεκριμένες διορθώσεις.
    $cached = $e->getCode() === 404 ? null : record_from_database((string) $recordId);

    if ($cached !== null) {
        echo json_encode($cached, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }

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

/** Το έκθεμα όπως είναι αποθηκευμένο στον πίνακα artifacts (ίδια μορφή με την europeana_record), ή null. */
function record_from_database(string $recordId): ?array
{
    try {
        $stmt = db()->prepare('SELECT * FROM artifacts WHERE europeana_id = ? LIMIT 1');
        $stmt->execute([$recordId]);
        $row = $stmt->fetch();
    } catch (PDOException $e) {
        error_log($e->getMessage());
        return null;
    }

    if (!$row) {
        return null;
    }

    $artifact = ['europeana_id' => $recordId];
    foreach (['title', 'creator', 'museum', 'date_text', 'description', 'place', 'object_type',
              'image_url', 'source_url', 'rights', 'iiif_url'] as $field) {
        $artifact[$field] = $row[$field] ?? null;          // ?? : χωρίς το migration 003 δεν υπάρχει museum
    }
    $artifact['thumbnail_url'] = null;

    // Οι εγκεκριμένες διορθώσεις είναι ήδη γραμμένες στον πίνακα· εδώ μόνο ποια πεδία είναι
    $corrected = [];
    try {
        $fix = db()->prepare("SELECT DISTINCT field_name FROM metadata_corrections WHERE artifact_id = ? AND status = 'approved'");
        $fix->execute([(int) $row['id']]);
        $corrected = array_values(array_intersect(
            $fix->fetchAll(PDO::FETCH_COLUMN),
            array_keys(metadata_correction_fields())
        ));
    } catch (PDOException $e) {
        error_log($e->getMessage());
    }

    return [
        'success' => true,
        'artifact' => $artifact,
        'corrected_fields' => $corrected,
        'cached' => true,
        'message' => 'Η Europeana δεν είναι διαθέσιμη· βλέπεις τα αποθηκευμένα στοιχεία.',
    ];
}