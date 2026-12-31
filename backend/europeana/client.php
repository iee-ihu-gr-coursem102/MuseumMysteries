<?php

// Κοινός client για την επικοινωνία με το Europeana API.

/**
 * Εκτελεί ένα αίτημα προς το Europeana API.
 */
function europeana_request(string $endpoint, array $params = []): array
{
    $apiKey = config('europeana_key', '');
    if (!is_string($apiKey) || trim($apiKey) === '') {
        throw new RuntimeException(
            'Δεν έχει οριστεί Europeana API key.'
        );
    }

    $url = 'https://api.europeana.eu/record/v2/' . $endpoint;

    if (!empty($params)) {
        $queryParts = [];

        foreach ($params as $name => $values) {
            foreach ((array) $values as $value) {
                $queryParts[] = rawurlencode($name)
                    . '=' . rawurlencode((string) $value);
            }
        }

        $url .= '?' . implode('&', $queryParts);
    }

    // Χωρίς την επέκταση cURL (π.χ. όταν ο Apache δεν τη φορτώνει στα Windows) το αίτημα
    // γίνεται με file_get_contents μέσω https (OpenSSL), με τα ίδια headers και timeout.
    if (!function_exists('curl_init')) {
        [$response, $httpCode] = europeana_stream_get($url, $apiKey);
    } else {
        $ch = curl_init($url);

        if ($ch === false) {
            throw new RuntimeException(
                'Αποτυχία αρχικοποίησης cURL.'
            );
        }
        // Use the Windows certificate store for CLI requests when supported.
        if (PHP_SAPI === 'cli' &&
            PHP_OS_FAMILY === 'Windows' &&
            defined('CURLSSLOPT_NATIVE_CA')) {
            curl_setopt($ch, CURLOPT_SSL_OPTIONS, CURLSSLOPT_NATIVE_CA);
        }
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'X-Api-Key: ' . $apiKey,
                'Accept: application/json',
            ],
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 30,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        curl_close($ch);
    }

    if ($response === false) {
        throw new RuntimeException(
            'Αποτυχία επικοινωνίας με τη Europeana.'
        );
    }

    if ($httpCode !== 200) {
        throw new RuntimeException(
            'Σφάλμα Europeana API (HTTP ' . $httpCode . ').',
            $httpCode
        );
    }

    $data = json_decode($response, true);

    if (json_last_error() !== JSON_ERROR_NONE || !is_array($data)) {
        throw new RuntimeException(
            'Μη έγκυρη απάντηση JSON από τη Europeana.'
        );
    }

    if (empty($data['success'])) {
        throw new RuntimeException(
            'Το αίτημα προς τη Europeana απέτυχε.'
        );
    }

    return $data;
}

/**
 * Αναζήτηση αντικειμένων με προαιρετικά φίλτρα.
 */
function europeana_search(
    string $query,
    string $yearFrom = '',
    string $yearTo = '',
    string $country = '',
    string $type = '',
    int $page = 1,
    bool $completeOnly = false,
    int $rows = 20,
    bool $openOnly = false
): array {
    $query = trim($query);
    $yearFrom = trim($yearFrom);
    $yearTo = trim($yearTo);
    $country = trim($country);
    $type = strtoupper(trim($type));

    if ($query === '') {
        throw new InvalidArgumentException(
            'Η λέξη αναζήτησης είναι κενή.'
        );
    }

    // Η βασική σελιδοποίηση της Europeana
    // περιορίζεται στα πρώτα 1000 αποτελέσματα.
    if ($rows < 1 || $rows > 50) {
        throw new InvalidArgumentException(
            'Μη έγκυρος αριθμός αποτελεσμάτων.'
        );
    }

    if ($page < 1 || $page > intdiv(1000, $rows)) {
        throw new InvalidArgumentException(
            'Μη έγκυρος αριθμός σελίδας.'
        );
    }

    $params = [
        'query' => $query,
        'rows' => $rows,
        'start' => ($page - 1) * $rows + 1,
        'media' => 'true',
    ];

    if ($openOnly) {
        $params['reusability'] = 'open';
    }

    $filters = [];

    // Φίλτρο χρονικής περιόδου.
    if ($yearFrom !== '' || $yearTo !== '') {

        if (
            ($yearFrom !== '' &&
                !preg_match('/^[0-9]{1,4}$/D', $yearFrom))
            ||
            ($yearTo !== '' &&
                !preg_match('/^[0-9]{1,4}$/D', $yearTo))
        ) {
            throw new InvalidArgumentException(
                'Μη έγκυρη χρονολογία.'
            );
        }

        if ($yearFrom !== '' && $yearTo !== '' &&
            (int) $yearFrom > (int) $yearTo) {
            throw new InvalidArgumentException(
                'Το αρχικό έτος είναι μεγαλύτερο από το τελικό.'
            );
        }

        $from = $yearFrom !== '' ? $yearFrom : '*';
        $to = $yearTo !== '' ? $yearTo : '*';

        $filters[] = 'YEAR:[' . $from . ' TO ' . $to . ']';
    }

    // Φίλτρο χώρας.
    if ($country !== '') {

        if (!preg_match("/^[\p{L}\p{M} .'-]+$/uD", $country)) {
            throw new InvalidArgumentException(
                'Μη έγκυρη χώρα.'
            );
        }

        $filters[] = 'COUNTRY:"' . $country . '"';
    }

    // Φίλτρο τύπου αντικειμένου.
    if ($type !== '') {

        $allowedTypes = [
            'IMAGE',
            'TEXT',
            'SOUND',
            'VIDEO',
            '3D',
        ];

        if (!in_array($type, $allowedTypes, true)) {
            throw new InvalidArgumentException(
                'Μη έγκυρος τύπος αντικειμένου.'
            );
        }

        $filters[] = 'TYPE:' . $type;
    }
// Φίλτρο πληρότητας μεταδεδομένων.
    if ($completeOnly) {
        if ($yearFrom === '' && $yearTo === '') {
            $filters[] = 'YEAR:*';
        }

        $filters[] = 'who:*';
    }
    if (!empty($filters)) {
        $params['qf'] = $filters;
    }

    $data = europeana_request('search.json', $params);

    $items = [];

    foreach ($data['items'] ?? [] as $item) {
        $artifact = [
            'europeana_id' => $item['id'] ?? null,
            'title' => $item['title'][0] ?? null,
            'creator' => europeana_metadata_value(
    $item['dcCreatorLangAware'] ?? []
) ?? europeana_metadata_value(
    $item['dcCreator'] ?? []
),
            'date_text' => $item['year'][0] ?? null,
            'image_url' => $item['edmPreview'][0] ?? null,
            'rights' => $item['rights'][0] ?? null,
            'country' => $item['country'][0] ?? null,
            'type' => $item['type'] ?? null,
        ];
        // Έλεγχος πληρότητας μεταδεδομένων μετά την ανάκτηση από τη Europeana.
       // Επειδή ο έλεγχος γίνεται μετά τη σελιδοποίηση, μια σελίδα μπορεί
      // να περιέχει λιγότερα από 20 εκθέματα ή ακόμη και κανένα.
     // Το totalResults αφορά τα αποτελέσματα της Europeana πριν
    // από αυτόν τον πρόσθετο τοπικό έλεγχο.
        if ($completeOnly && (
            empty($artifact['date_text']) ||
            empty($artifact['creator']) ||
            empty($artifact['image_url'])
        )) {
            continue;
        }

        $items[] = $artifact;
    }

    return [
        'success' => true,
        'totalResults' => $data['totalResults'] ?? 0,
        'itemsCount' => count($items),
        'items' => $items,
    ];
}

/**
 * Εξαγωγή μεταδεδομένων ανεξάρτητα από το γλωσσικό κλειδί.
 */
function europeana_metadata_value(
    $field,
    array $object = []
): ?string {
    if (is_string($field)) {
        $field = ['def' => [$field]];
    }

    if (!is_array($field) || $field === []) {
        return null;
    }

    $values = [];

    foreach (['el', 'en', 'def'] as $lang) {
        $values = array_merge(
            $values,
            (array) ($field[$lang] ?? [])
        );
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

        foreach (['agents', 'concepts', 'places', 'timespans', 'organizations'] as $kind) {
            foreach ($object[$kind] ?? [] as $entity) {
                if (($entity['about'] ?? '') === $value) {
                    $label = europeana_metadata_value(
                        $entity['prefLabel'] ?? []
                    );

                    if ($label !== null) {
                        return $label;
                    }
                }
            }
        }
    }

    return null;
}

/**
 * Ανάκτηση και οργάνωση μεταδεδομένων ενός αντικειμένου.
 */
function europeana_record(string $recordId): array
{
    if (!preg_match('~^/[0-9]+/[a-zA-Z0-9_.-]+$~D', $recordId)) {
        throw new InvalidArgumentException(
            'Μη έγκυρο Europeana ID.'
        );
    }

    $data = europeana_request(
        ltrim($recordId, '/') . '.json'
    );

    $object = $data['object'] ?? [];
    $proxy = [];

    // Μεταδεδομένα του αρχικού παρόχου.
    foreach ($object['proxies'] ?? [] as $item) {
        if (empty($item['europeanaProxy'])) {
            $proxy = $item;
            break;
        }
    }

    $aggregation = $object['aggregations'][0] ?? [];

    // Εντοπισμός IIIF Manifest.
    $iiifUrl = null;

    foreach ($aggregation['webResources'] ?? [] as $resource) {
        foreach ((array) ($resource['dctermsIsReferencedBy'] ?? []) as $reference) {
            if (is_string($reference) &&
                str_contains($reference, '/manifest')) {

                $iiifUrl = $reference;
                break 2;
            }
        }
    }

    $artifact = [
        'europeana_id' => $recordId,

        'title' => europeana_metadata_value(
            $proxy['dcTitle'] ?? [], $object
        ),

          'creator' => europeana_metadata_value(
            $proxy['dcCreator'] ?? [], $object
        ),

        'museum' => europeana_metadata_value(
            $aggregation['edmDataProvider'] ?? [], $object
        ),

        'date_text' => europeana_metadata_value(
            $proxy['dcDate'] ?? [], $object
        ) ?? europeana_metadata_value(
            $proxy['dctermsCreated'] ?? [], $object
        ),

        'description' => europeana_metadata_value(
            $proxy['dcDescription'] ?? [], $object
        ),

        'place' => europeana_metadata_value(
            $proxy['dctermsSpatial'] ?? [], $object
        ),

        'object_type' => europeana_metadata_value(
            $proxy['dcType'] ?? [], $object
        ),

        'image_url' => $aggregation['edmIsShownBy']
            ?? $aggregation['edmObject'] ?? null,

        'thumbnail_url' =>
            $object['europeanaAggregation']['edmPreview'] ?? null,

        'source_url' =>
            $aggregation['edmIsShownAt'] ?? null,

        'rights' =>
            $aggregation['edmRights']['def'][0] ?? null,

        'iiif_url' => $iiifUrl,
    ];

    return [
        'success' => true,
        'artifact' => $artifact,
    ];
}

/**
 * GET χωρίς cURL: file_get_contents με stream context (χρειάζεται allow_url_fopen και OpenSSL).
 * Επιστρέφει [σώμα απάντησης ή false, HTTP κωδικός].
 */
function europeana_stream_get(string $url, string $apiKey): array
{
    $ssl = ['verify_peer' => true, 'verify_peer_name' => true];
    $caFile = (string) ini_get('openssl.cafile');
    if ($caFile === '' ) {
        $caFile = (string) ini_get('curl.cainfo');
    }
    if ($caFile !== '' && is_file($caFile)) {
        $ssl['cafile'] = $caFile;
    }

    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'header' => "X-Api-Key: {$apiKey}\r\nAccept: application/json\r\n",
            'timeout' => 30,
            'ignore_errors' => true,             // και σε 4xx/5xx παίρνουμε την απάντηση, για τον κωδικό
        ],
        'ssl' => $ssl,
    ]);

    $response = @file_get_contents($url, false, $context);

    $headers = function_exists('http_get_last_response_headers')
        ? (http_get_last_response_headers() ?? [])
        : ($http_response_header ?? []);

    $httpCode = 0;
    foreach ($headers as $header) {
        if (preg_match('~^HTTP/\S+\s+(\d{3})~', $header, $m)) {
            $httpCode = (int) $m[1];             // ο τελευταίος (μετά από redirects)
        }
    }

    return [$response, $httpCode];
}
