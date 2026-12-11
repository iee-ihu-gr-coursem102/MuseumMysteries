<?php

// 1. Φόρτωση των ρυθμίσεων
$config = require __DIR__ . '/../config.php';

// 2. Ανάγνωση του API key
$apiKey = $config['europeana_key'] ?? '';

if (trim($apiKey) === '') {
    exit('Σφάλμα: Δεν έχει οριστεί Europeana API key.');
}


// 3. Διεύθυνση του Search API
$url = 'https://api.europeana.eu/record/v2/search.json';

// 4. Παράμετροι αναζήτησης
$query = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : 'painting';

if ($query === '') {
    exit('Σφάλμα: Η λέξη αναζήτησης είναι κενή.');
}

$params = [
    'query' => $query,
    'rows' => 5,
    'media' => 'true',
];

// 5. Δημιουργία του HTTP αιτήματος
$ch = curl_init($url . '?' . http_build_query($params));

curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => [
        'X-Api-Key: ' . $apiKey,
        'Accept: application/json',
    ],
    CURLOPT_TIMEOUT => 30,
]);

// 6. Εκτέλεση του αιτήματος
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

// 7. Έλεγχος σφαλμάτων
if ($response === false) {
    curl_close($ch);
    exit("Αποτυχία επικοινωνίας με τη Europeana.");
}

curl_close($ch);

// 8. Μετατροπή της απάντησης JSON
$data = json_decode($response, true);

// 9. Εμφάνιση αποτελεσμάτων
header('Content-Type: text/plain; charset=utf-8');

echo "HTTP Status: " . $httpCode . "\n\n";

if ($httpCode !== 200 || empty($data['success'])) {
    exit("Αποτυχία αναζήτησης αντικειμένων.");
}
echo "Συνολικά αποτελέσματα: " . ($data['totalResults'] ?? 0) . "\n";
echo "Αντικείμενα που επιστράφηκαν: " . ($data['itemsCount'] ?? 0) . "\n\n";

foreach ($data['items'] ?? [] as $item) {
    echo "Europeana ID: " . ($item['id'] ?? '-') . "\n";
    echo "Τίτλος: " . ($item['title'][0] ?? '-') . "\n";
    echo "Δημιουργός: " . ($item['dcCreator'][0] ?? '-') . "\n";
    echo "Χρονολογία: " . ($item['year'][0] ?? '-') . "\n";
    echo "Εικόνα: " . ($item['edmPreview'][0] ?? '-') . "\n";
    echo "Δικαιώματα: " . ($item['rights'][0] ?? '-') . "\n";
    echo "----------------------------------------\n";
}