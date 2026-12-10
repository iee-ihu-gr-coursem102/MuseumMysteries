
<?php

// 1. Φόρτωση ρυθμίσεων
$config = require __DIR__ . '/../config.php';

$apiKey = $config['europeana_key'];

if (empty($apiKey)) {
    exit("Δεν έχει οριστεί Europeana API key.");
}

// 2. Europeana ID του αντικειμένου
$recordId = '/2059516/data_foodanddrink_O1254480';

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
function getMetadataValue($field) {
    if (is_string($field) && trim($field) !== '') {
        return $field;
    }

    if (!is_array($field)) {
        return '-';
    }

    // Προτεραιότητα στην προεπιλεγμένη τιμή
    // και στη συνέχεια στα ελληνικά και αγγλικά
    foreach (['def', 'el', 'en'] as $lang) {
        if (!empty($field[$lang][0])) {
            return $field[$lang][0];
        }
    }

    // Αναζήτηση στις υπόλοιπες γλώσσες
    foreach ($field as $values) {
        if (is_array($values) && !empty($values[0])) {
            return $values[0];
        }

        if (is_string($values) && trim($values) !== '') {
            return $values;
        }
    }

    return '-';
}

// Βασικά μεταδεδομένα
$title = getMetadataValue($proxy['dcTitle'] ?? []);
$creator = getMetadataValue($proxy['dcCreator'] ?? []);
$date = getMetadataValue($proxy['dcDate'] ?? []);
$description = getMetadataValue($proxy['dcDescription'] ?? []);
$place = getMetadataValue($proxy['dctermsSpatial'] ?? []);
$type = getMetadataValue($proxy['dcType'] ?? []);

// Εικόνα, πηγή και δικαιώματα
$imageUrl = $aggregation['edmIsShownBy']
    ?? $aggregation['edmObject'] ?? '-';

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
echo "Πηγή: " . $sourceUrl . "\n";
echo "Δικαιώματα: " . $rights . "\n";
echo "IIIF Manifest: " . $iiifUrl . "\n";
