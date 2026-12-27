<?php

declare(strict_types=1);

// MuseumMysteries - Issue #184
// Εκθέματα χωρίς εικόνα (ή με εικόνα που δεν φορτώνει): ξαναζητά την εικόνα από την Europeana.
// Χρειάζεται το κλειδί της Europeana στο backend/config.php.
//
// Εκτέλεση (από τον φάκελο του project):
//   php database/refill-images.php             όσα δεν έχουν εικόνα
//   php database/refill-images.php --broken    και όσα έχουν εικόνα που δεν φορτώνει (π.χ. ο φορέας δεν τη δίνει)
//   ... --dry-run                               δείχνει μόνο τι θα άλλαζε, χωρίς να γράψει στη βάση

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

$projectRoot = dirname(__DIR__);

require_once $projectRoot . '/backend/includes/bootstrap.php';
require_once $projectRoot . '/backend/europeana/client.php';

$dryRun = in_array('--dry-run', $argv, true);
$broken = in_array('--broken', $argv, true);
$pdo    = db();

/** Φορτώνει η εικόνα; (HTTP 200 και τύπος εικόνας, μέσα σε 10") */
function image_loads(string $url): bool
{
    if (!preg_match('~^https?://~i', $url)) {
        return false;
    }
    $context = stream_context_create(['http' => [
        'method'          => 'GET',
        'timeout'         => 10,
        'follow_location' => 1,
        'ignore_errors'   => true,
        'header'          => "User-Agent: MuseumMysteries/1.0\r\nRange: bytes=0-1023\r\n",
    ]]);
    $data = @file_get_contents($url, false, $context, 0, 1024);
    if ($data === false || !isset($http_response_header)) {
        return false;
    }
    $status = 0;
    $type   = '';
    foreach ($http_response_header as $line) {
        if (preg_match('~^HTTP/\S+\s+(\d+)~', $line, $m)) {
            $status = (int) $m[1];                          // το τελευταίο, μετά από redirects
        } elseif (stripos($line, 'Content-Type:') === 0) {
            $type = strtolower(trim(substr($line, 13)));
        }
    }
    return in_array($status, [200, 206], true) && str_starts_with($type, 'image/');
}

$rows = $pdo->query(
    "SELECT id, europeana_id, title, image_url
       FROM artifacts
      WHERE europeana_id IS NOT NULL AND europeana_id <> ''
      ORDER BY id"
)->fetchAll(PDO::FETCH_ASSOC);

$update  = $pdo->prepare('UPDATE artifacts SET image_url = ? WHERE id = ?');
$fixed   = 0;
$missing = 0;
$checked = 0;

foreach ($rows as $row) {
    $current = trim((string) $row['image_url']);
    $empty   = $current === '' || str_contains($current, 'sample.jpg');

    if (!$empty) {
        if (!$broken) {
            continue;                                      // έχει εικόνα και δεν ζητήθηκε έλεγχος
        }
        $checked++;
        if (image_loads($current)) {
            continue;                                      // φορτώνει κανονικά
        }
    }

    $label = '#' . $row['id'] . ' ' . mb_strimwidth((string) $row['title'], 0, 50, '…')
           . ($empty ? ' (χωρίς εικόνα)' : ' (δεν φορτώνει)');

    try {
        $artifact = europeana_record((string) $row['europeana_id'])['artifact'] ?? [];
    } catch (Throwable $e) {
        echo '  ✕ ' . $label . ' — ' . $e->getMessage() . PHP_EOL;
        $missing++;
        continue;
    }

    // Πρώτα η εικόνα του φορέα, αλλιώς η μικρογραφία της Europeana: κρατάμε την πρώτη που φορτώνει
    $image = '';
    foreach ([(string) ($artifact['image_url'] ?? ''), (string) ($artifact['thumbnail_url'] ?? '')] as $candidate) {
        if ($candidate !== '' && $candidate !== $current && image_loads($candidate)) {
            $image = $candidate;
            break;
        }
    }

    if ($image === '') {
        echo '  – ' . $label . ' — η Europeana δεν δίνει εικόνα που να φορτώνει' . PHP_EOL;
        $missing++;
        continue;
    }

    if (!$dryRun) {
        $update->execute([$image, (int) $row['id']]);
    }
    echo '  ✓ ' . $label . ' → ' . mb_strimwidth($image, 0, 70, '…') . PHP_EOL;
    $fixed++;
}

echo PHP_EOL . ($broken ? "Ελέγχθηκαν {$checked} εικόνες. " : '')
   . "Διορθώθηκαν: {$fixed} · Χωρίς εικόνα: {$missing}" . ($dryRun ? ' (dry run, δεν γράφτηκε τίποτα)' : '') . PHP_EOL;
echo "Όσα μείνουν χωρίς εικόνα δείχνουν το frontend/img/no-image.svg." . PHP_EOL;
