<?php

declare(strict_types=1);

// MuseumMysteries - Issue #184
// Εκθέματα χωρίς εικόνα: ξαναζητά την εικόνα από την Europeana με το europeana_id τους.
// Χρειάζεται το κλειδί της Europeana στο backend/config.php.
//
// Εκτέλεση (από τον φάκελο του project):  php database/refill-images.php
// Με --dry-run δείχνει μόνο τι θα άλλαζε, χωρίς να γράψει στη βάση.

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

$projectRoot = dirname(__DIR__);

require_once $projectRoot . '/backend/includes/bootstrap.php';
require_once $projectRoot . '/backend/europeana/client.php';

$dryRun = in_array('--dry-run', $argv, true);
$pdo    = db();

// Εκθέματα με europeana_id αλλά χωρίς (ή με τη δοκιμαστική) εικόνα
$rows = $pdo->query(
    "SELECT id, europeana_id, title
       FROM artifacts
      WHERE europeana_id IS NOT NULL AND europeana_id <> ''
        AND (image_url IS NULL OR TRIM(image_url) = '' OR image_url LIKE '%sample.jpg')
      ORDER BY id"
)->fetchAll(PDO::FETCH_ASSOC);

echo count($rows) . " εκθέματα χωρίς εικόνα" . ($dryRun ? " (dry run)" : '') . PHP_EOL . PHP_EOL;

$update  = $pdo->prepare('UPDATE artifacts SET image_url = ? WHERE id = ?');
$fixed   = 0;
$missing = 0;

foreach ($rows as $row) {
    $label = '#' . $row['id'] . ' ' . mb_strimwidth((string) $row['title'], 0, 50, '…');

    try {
        $artifact = europeana_record((string) $row['europeana_id'])['artifact'] ?? [];
    } catch (Throwable $e) {
        echo '  ✕ ' . $label . ' — ' . $e->getMessage() . PHP_EOL;
        $missing++;
        continue;
    }

    // Η εικόνα του φορέα, αλλιώς η μικρογραφία της Europeana
    $image = (string) ($artifact['image_url'] ?? '');
    if ($image === '') {
        $image = (string) ($artifact['thumbnail_url'] ?? '');
    }

    if ($image === '') {
        echo '  – ' . $label . ' — η Europeana δεν δίνει εικόνα' . PHP_EOL;
        $missing++;
        continue;
    }

    if (!$dryRun) {
        $update->execute([$image, (int) $row['id']]);
    }
    echo '  ✓ ' . $label . PHP_EOL;
    $fixed++;
}

echo PHP_EOL . "Με εικόνα: {$fixed} · Χωρίς: {$missing}" . PHP_EOL;
echo "Όσα μείνουν χωρίς εικόνα δείχνουν το frontend/img/no-image.svg." . PHP_EOL;
