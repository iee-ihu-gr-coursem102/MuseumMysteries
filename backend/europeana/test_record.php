<?php

// 1. Φόρτωση ρυθμίσεων
$config = require __DIR__ . '/../config.php';

$apiKey = $config['europeana_key'];

if (empty($apiKey)) {
    exit("Δεν έχει οριστεί Europeana API key.");
}

// 2. Europeana ID του αντικειμένου
$recordId = $_GET['id'] ?? '';

if (!is_string($recordId) ||
    !preg_match('~^/[0-9]+/[a-zA-Z0-9_.-]+$~D', $recordId)) {
    exit('Σφάλμα: Μη έγκυρο Europeana ID.');
}

// 3. Διεύθυνση του Record API
$url = 'https://api.europeana.eu/record/v2'
     . $recordId . '.json';

// 4. Προετοιμασία αιτήματος
$ch = curl_init($url);

curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => [
        'X-Api-Key: ' . $apiKey,
        'Accept: application/json',
    ],
    CURLOPT_TIMEOUT => 30,
]);

// 5. Εκτέλεση αιτήματος
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

if ($response === false) {
    curl_close($ch);
    exit("Αποτυχία επικοινωνίας με τη Europeana.");
}

curl_close($ch);

// 6. Αποκωδικοποίηση JSON
$data = json_decode($response, true);

// 7. Εμφάνιση αποτελεσμάτων
header('Content-Type: text/plain; charset=utf-8');

echo "HTTP Status: " . $httpCode . "\n\n";

if ($httpCode !== 200 || empty($data['success'])) {
    exit("Αποτυχία ανάκτησης αντικειμένου.");
}

echo "Europeana ID: " . $recordId . "\n\n";

// 8. Εξαγωγή μεταδεδομένων
$object = $data['object'] ?? [];
$proxy = [];

// Εντοπισμός μεταδεδομένων του αρχικού παρόχου
foreach ($object['proxies'] ?? [] as $item) {
    if (empty($item['europeanaProxy'])) {
        $proxy = $item;
        break;
    }
}

$aggregation = $object['aggregations'][0] ?? [];

// Βοηθητική συνάρτηση εξαγωγής μεταδεδομένων
// ανεξάρτητα από το γλωσσικό κλειδί
function getMetadataValue($field, array $object = [])
{
    if (is_string($field)) {
        $field = ['def' => [$field]];
    }

    if (!is_array($field) || $field === []) {
        return '-';
    }

    $values = [];

    foreach (['el', 'en', 'def'] as $lang) {
        $values = array_merge($values, $field[$lang] ?? []);
    }

    foreach ($field as $list) {
        $values = array_merge($values, (array) $list);
    }

    foreach ($values as $value) {
        if (!is_string($value) || trim($value) === '') {
            continue;
        }

        if (!str_starts_with($value, 'http') &&
            !str_starts_with($value, '#')) {
            return $value;
        }

        foreach (['agents', 'concepts', 'places', 'timespans'] as $kind) {
            foreach ($object[$kind] ?? [] as $entity) {
                if (($entity['about'] ?? '') === $value) {
                    return getMetadataValue($entity['prefLabel'] ?? []);
                }
            }
        }
    }

    return '-';
}
// Βασικά μεταδεδομένα
$title = getMetadataValue($proxy['dcTitle'] ?? [], $object);
$creator = getMetadataValue($proxy['dcCreator'] ?? [], $object);
$date = getMetadataValue($proxy['dcDate'] ?? $proxy['dctermsCreated'] ?? [], $object);
$description = getMetadataValue($proxy['dcDescription'] ?? [], $object);
$place = getMetadataValue($proxy['dctermsSpatial'] ?? [], $object);
$type = getMetadataValue($proxy['dcType'] ?? [], $object);

// Εικόνα, πηγή και δικαιώματα
$imageUrl = $aggregation['edmIsShownBy']
    ?? $aggregation['edmObject'] ?? '-';
$thumbnailUrl = $object['europeanaAggregation']['edmPreview'] ?? '-';

$sourceUrl = $aggregation['edmIsShownAt'] ?? '-';
$rights = $aggregation['edmRights']['def'][0] ?? '-';

// Εντοπισμός IIIF Manifest
$iiifUrl = '-';

foreach ($aggregation['webResources'] ?? [] as $resource) {
    foreach ($resource['dctermsIsReferencedBy'] ?? [] as $reference) {
        if (str_contains($reference, '/manifest')) {
            $iiifUrl = $reference;
            break 2;
        }
    }
}

// 9. Εμφάνιση οργανωμένων μεταδεδομένων
echo "Τίτλος: " . $title . "\n";
echo "Δημιουργός: " . $creator . "\n";
echo "Χρονολογία: " . $date . "\n";
echo "Περιγραφή: " . $description . "\n";
echo "Τόπος: " . $place . "\n";
echo "Τύπος αντικειμένου: " . $type . "\n";
echo "Εικόνα: " . $imageUrl . "\n";
echo "Μικρογραφία: " . $thumbnailUrl . "\n";
echo "Πηγή: " . $sourceUrl . "\n";
echo "Δικαιώματα: " . $rights . "\n";
echo "IIIF Manifest: " . $iiifUrl . "\n";
