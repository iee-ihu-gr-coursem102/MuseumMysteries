<?php

// Εναλλακτική αναζήτηση αποθηκευμένων εκθεμάτων στη MySQL.

function europeana_fallback_search(
    string $query,
    int $page = 1,
    bool $completeOnly = false,
    string $yearFrom = '',
    string $yearTo = '',
    string $country = '',
    string $type = ''
): array {

    $where = [];
    $params = [];

    $query = trim($query);

    // Αναζήτηση σε τίτλο, δημιουργό και περιγραφή.
    if ($query !== '') {
        $where[] = '(title LIKE :title
            OR creator LIKE :creator
            OR description LIKE :description)';

        $params[':title'] = '%' . $query . '%';
        $params[':creator'] = '%' . $query . '%';
        $params[':description'] = '%' . $query . '%';
    }

    // Φιλτράρισμα βάσει αποθηκευμένου τόπου.
    if ($country !== '') {
        $where[] = 'place LIKE :place';
        $params[':place'] = '%' . $country . '%';
    }
    // Φιλτράρισμα βάσει αποθηκευμένου τύπου.
    if ($type !== '') {
        $where[] = 'UPPER(object_type) = :type';
        $params[':type'] = strtoupper($type);
    }
    // Φιλτράρισμα βάσει αριθμητικής χρονολογίας.
    if ($yearFrom !== '' || $yearTo !== '') {

        $where[] = "TRIM(date_text) REGEXP '^[0-9]{1,4}$'";

        if ($yearFrom !== '') {
            $where[] = 'CAST(date_text AS UNSIGNED) >= :yearFrom';
            $params[':yearFrom'] = (int) $yearFrom;
        }

        if ($yearTo !== '') {
            $where[] = 'CAST(date_text AS UNSIGNED) <= :yearTo';
            $params[':yearTo'] = (int) $yearTo;
        }
    }
    // Προαιρετικός έλεγχος πληρότητας μεταδεδομένων.
    if ($completeOnly) {
        $where[] = "TRIM(COALESCE(creator, '')) <> ''";
        $where[] = "TRIM(COALESCE(date_text, '')) <> ''";
        $where[] = "TRIM(COALESCE(image_url, '')) <> ''";
    }

    $whereSql = $where
        ? ' WHERE ' . implode(' AND ', $where)
        : '';

    // Συνολικός αριθμός αποτελεσμάτων.
    $stmt = db()->prepare(
        'SELECT COUNT(*) FROM artifacts' . $whereSql
    );

    $stmt->execute($params);
    $total = (int) $stmt->fetchColumn();

    // Σελιδοποίηση.
    $limit = 20;
    $offset = ($page - 1) * $limit;

    $sql = 'SELECT
                europeana_id,
                title,
                creator,
                date_text,
                image_url,
                rights,
                place AS country,
                object_type AS type
            FROM artifacts'
            . $whereSql .
            ' ORDER BY id ASC
              LIMIT :limit OFFSET :offset';

    $stmt = db()->prepare($sql);

    foreach ($params as $name => $value) {
        $stmt->bindValue($name, $value, PDO::PARAM_STR);
    }

    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

    $stmt->execute();

    $items = $stmt->fetchAll();

    return [
        'success' => true,
        'source' => 'database',
        'fallback' => true,
        'message' => 'Η Europeana δεν είναι διαθέσιμη· βλέπεις τα εκθέματα της βάσης',
        'totalResults' => $total,
        'itemsCount' => count($items),
        'items' => $items,
    ];
}