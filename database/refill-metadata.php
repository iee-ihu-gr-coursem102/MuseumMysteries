<?php

declare(strict_types=1);

// MuseumMysteries - Issue #193
// Εκθέματα με λίγα στοιχεία (π.χ. μόνο χρονολογία): συμπληρώνει από την Europeana όσα λείπουν
// (δημιουργός, μουσείο, τόπος, είδος, περιγραφή, άδεια χρήσης, χρονολογία), για το «Τι έμαθες».
// Γράφει ΜΟΝΟ σε κενά πεδία: δεν αλλάζει ό,τι υπάρχει ήδη, ούτε τις εγκεκριμένες διορθώσεις (#100).
// Χρειάζεται το κλειδί της Europeana στο backend/config.php.
//
// Εκτέλεση (από τον φάκελο του project):
//   php database/refill-metadata.php            συμπληρώνει τα κενά
//   php database/refill-metadata.php --dry-run  δείχνει μόνο τι θα συμπλήρωνε

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

$projectRoot = dirname(__DIR__);

require_once $projectRoot . '/backend/includes/bootstrap.php';
require_once $projectRoot . '/backend/europeana/client.php';

$dryRun = in_array('--dry-run', $argv, true);
$pdo    = db();

// Τα πεδία που δείχνει το «Τι έμαθες», με την ετικέτα τους για την έξοδο
$fields = [
    'creator'     => 'δημιουργός',
    'date_text'   => 'χρονολογία',
    'place'       => 'τόπος',
    'object_type' => 'είδος',
    'museum'      => 'μουσείο',
    'description' => 'περιγραφή',
    'rights'      => 'άδεια',
];

$missing = implode(' OR ', array_map(static fn(string $f): string => "($f IS NULL OR TRIM($f) = '')", array_keys($fields)));
$rows = $pdo->query(
    "SELECT id, europeana_id, title, " . implode(', ', array_keys($fields)) . "
       FROM artifacts
      WHERE europeana_id IS NOT NULL AND europeana_id <> '' AND ($missing)
      ORDER BY id"
)->fetchAll(PDO::FETCH_ASSOC);

if ($rows === []) {
    echo "Όλα τα εκθέματα έχουν ήδη όλα τα στοιχεία.\n";
    exit(0);
}

$filled = 0;
foreach ($rows as $row) {
    $label = '#' . $row['id'] . ' ' . $row['title'];
    try {
        $record = europeana_record((string) $row['europeana_id'])['artifact'];
    } catch (Throwable $e) {
        echo "  ✕ $label — " . $e->getMessage() . "\n";
        continue;
    }

    // Μόνο όσα λείπουν στη βάση και η Europeana τα έχει
    $set = [];
    foreach (array_keys($fields) as $field) {
        $current = trim((string) ($row[$field] ?? ''));
        $value   = trim((string) ($record[$field] ?? ''));
        if ($current === '' && $value !== '') {
            $max = ['description' => 5000, 'creator' => 2000, 'rights' => 2000, 'date_text' => 100, 'object_type' => 100][$field] ?? 255;
            $set[$field] = mb_substr($value, 0, $max);   // όσο χωράει η στήλη
        }
    }

    if ($set === []) {
        echo "  – $label — η Europeana δεν έχει κάτι παραπάνω\n";
        continue;
    }

    if (!$dryRun) {
        $sql = 'UPDATE artifacts SET ' . implode(', ', array_map(static fn(string $f): string => "`$f` = ?", array_keys($set))) . ' WHERE id = ?';
        $pdo->prepare($sql)->execute([...array_values($set), (int) $row['id']]);
    }
    $filled++;
    echo "  ✓ $label — " . implode(', ', array_map(static fn(string $f): string => $fields[$f], array_keys($set))) . "\n";
}

echo "\nΕλέγχθηκαν " . count($rows) . " εκθέματα · συμπληρώθηκαν: $filled" . ($dryRun ? ' (dry-run, δεν γράφτηκε τίποτα)' : '') . "\n";
