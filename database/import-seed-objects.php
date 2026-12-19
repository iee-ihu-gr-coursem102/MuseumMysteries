<?php

declare(strict_types=1);

// MuseumMysteries - Issue #110
// Import cultural heritage objects from Europeana.

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}
$projectRoot = dirname(__DIR__);

require_once $projectRoot . '/backend/includes/bootstrap.php';
require_once $projectRoot . '/backend/europeana/client.php';

// Read all scenario Markdown files.
$scenarioFiles = glob($projectRoot . '/docs/scenarios/*.md');
$scenarioObjects = [];

foreach ($scenarioFiles as $file) {
    $content = file_get_contents($file);

    if ($content === false) {
        throw new RuntimeException(
            'Cannot read scenario: ' . basename($file)
        );
    }

    preg_match_all(
        '~https://www\.europeana\.eu/(?:[a-z]{2}/)?item(/[0-9]+/[a-zA-Z0-9_.-]+)~',
        $content,
        $matches
    );

    $recordIds = array_values(array_unique($matches[1]));

    $scenarioObjects[basename($file)] = $recordIds;
}

// Display the detected objects.
$total = 0;

foreach ($scenarioObjects as $scenario => $recordIds) {
    echo PHP_EOL . $scenario . PHP_EOL;

    foreach ($recordIds as $recordId) {
        echo '  ' . $recordId . PHP_EOL;
        $total++;
    }
}

echo PHP_EOL . 'Total scenario objects: ' . $total . PHP_EOL;

// Fetch real metadata from Europeana.
$artifacts = [];

foreach ($scenarioObjects as $scenario => $recordIds) {
    foreach ($recordIds as $recordId) {

        if (isset($artifacts[$recordId])) {
            continue;
        }

        try {
            $result = europeana_record($recordId);
            $artifact = $result['artifact'];

			if (preg_match('/(?:^|;\s*)name=([^;]+)/', $artifact['date_text'] ?? '', $matches)) {
                $artifact['date_text'] = trim($matches[1]);
            }

            if (
                preg_match('~^http://~i', $artifact['image_url'] ?? '') &&
                preg_match('~^https://~i', $artifact['thumbnail_url'] ?? '')
            ) {
                $artifact['image_url'] = $artifact['thumbnail_url'];
            }
            
			$artifacts[$recordId] = $artifact;
			echo PHP_EOL . 'ID: ' . $recordId . PHP_EOL;
            echo 'Title: ' . ($artifact['title'] ?? '-') . PHP_EOL;
            echo 'Creator: ' . ($artifact['creator'] ?? '-') . PHP_EOL;
            echo 'Museum: ' . ($artifact['museum'] ?? '-') . PHP_EOL;
            echo 'Date: ' . ($artifact['date_text'] ?? '-') . PHP_EOL;
            echo 'Image: ' . ($artifact['image_url'] ?? '-') . PHP_EOL;
            echo 'Source: ' . ($artifact['source_url'] ?? '-') . PHP_EOL;
            echo 'Rights: ' . ($artifact['rights'] ?? '-') . PHP_EOL;

        } catch (Exception $e) {
            echo 'ERROR: ' . $recordId . ' - '
                . $e->getMessage() . PHP_EOL;

            if ((int) $e->getCode() === 429) {
                exit(1);
            }
        }
    }
}

echo PHP_EOL . 'Successfully fetched: '
    . count($artifacts) . PHP_EOL;
	
	// Stop if any scenario object could not be fetched.
if (count($artifacts) !== $total) {
    exit("Import stopped: missing objects." . PHP_EOL);
}

// Import additional exhibits from thematic searches.
$queryFile = $projectRoot . '/database/seed-queries.txt';

$queries = file(
    $queryFile,
    FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES
);

if ($queries === false) {
    exit("Cannot read seed-queries.txt" . PHP_EOL);
}

$extraCount = 0;
$targetPerQuery = 8;

foreach ($queries as $query) {
    $query = trim($query);

    if ($query === '' || str_starts_with($query, '#')) {
        continue;
    }

    echo PHP_EOL . 'Searching: ' . $query . PHP_EOL;

    $themeCount = 0;

    for ($page = 1; $page <= 10; $page++) {

        $result = europeana_search(
    $query, '', '', '', 'IMAGE', $page,
    false, 50, true
);

        if (empty($result['items'])) {
            break;
        }

        foreach ($result['items'] as $item) {
            $id = $item['europeana_id'] ?? null;

            if (!$id || isset($artifacts[$id])) {
                continue;
            }

            try {
                $record = europeana_record($id);
                $artifact = $record['artifact'];
				if (preg_match('/(?:^|;\s*)name=([^;]+)/', $artifact['date_text'] ?? '', $matches)) {
                    $artifact['date_text'] = trim($matches[1]);
                }

                if (
                    preg_match('~^http://~i', $artifact['image_url'] ?? '') &&
                    preg_match('~^https://~i', $artifact['thumbnail_url'] ?? '')
                ) {
                    $artifact['image_url'] = $artifact['thumbnail_url'];
                }
				if (stripos($artifact['date_text'] ?? '', 'ajoittamaton') !== false) {
                    continue;
                }

                $rights = preg_replace(
                    '~^http://~',
                    'https://',
                    trim($artifact['rights'] ?? '')
                );

                $freeRights = preg_match(
                    '~^https://creativecommons\.org/(?:publicdomain/(?:mark|zero)/1\.0|licenses/(?:by|by-sa)/(?:1\.0|2\.0|2\.5|3\.0|4\.0))/?$~D',
                    $rights
                );

                if (
                    empty($artifact['title']) ||
                    empty($artifact['image_url']) ||
                    empty($artifact['date_text']) ||
                    (
                        empty($artifact['creator']) &&
                        empty($artifact['museum'])
                    ) ||
                    !$freeRights
                ) {
                    continue;
                }

                $artifacts[$id] = $artifact;

                $themeCount++;
                $extraCount++;

                echo 'Accepted: '
    . $artifact['title'] . PHP_EOL;

                echo 'Rights: '
    . $artifact['rights'] . PHP_EOL;
                if ($themeCount >= $targetPerQuery) {
                    break 2;
                }

            } catch (Exception $e) {
                echo 'ERROR: ' . $e->getMessage() . PHP_EOL;

                if ((int) $e->getCode() === 429) {
                    exit(1);
                }
            }
        }
    }

    echo 'Theme total: ' . $themeCount . PHP_EOL;
}

echo PHP_EOL . 'Additional artifacts: '
    . $extraCount . PHP_EOL;

if ($extraCount < 50 || $extraCount > 80) {
    exit("Import stopped: additional artifact target not met."
        . PHP_EOL);
}

// Save artifacts without changing existing IDs.
$pdo = db();
$databaseName = $pdo->query('SELECT DATABASE()')->fetchColumn();

echo 'Target database: ' . $databaseName . PHP_EOL;
echo 'Continue with import? (yes/no): ';

$confirmation = trim(fgets(STDIN));

if ($confirmation !== 'yes') {
    exit("Import cancelled." . PHP_EOL);
}

$sql = "
    INSERT INTO artifacts (
        europeana_id, title, creator, museum,
        date_text, description, image_url,
        iiif_url, source_url, rights, place,
        object_type
    ) VALUES (
        :europeana_id, :title, :creator, :museum,
        :date_text, :description, :image_url,
        :iiif_url, :source_url, :rights, :place,
        :object_type
    )
    ON DUPLICATE KEY UPDATE
        title = VALUES(title),
        creator = VALUES(creator),
        museum = VALUES(museum),
        date_text = VALUES(date_text),
        description = VALUES(description),
        image_url = VALUES(image_url),
        iiif_url = VALUES(iiif_url),
        source_url = VALUES(source_url),
        rights = VALUES(rights),
        place = VALUES(place),
        object_type = VALUES(object_type),
        cached_at = CURRENT_TIMESTAMP
";

$stmt = $pdo->prepare($sql);
$saved = 0;

try {
    $pdo->beginTransaction();

        foreach ($artifacts as $artifact) {
if ($artifact['europeana_id'] === '/15508/https___id_kulturpool_at_c3a9980a_1d32_4b15_b0d3_f062a31046cc_cho') {
    $artifact['creator'] = 'Privat-Livemont';
}

        if ($artifact['europeana_id'] === '/719/_zk528806m'
            && empty($artifact['title'])) {
            $artifact['title'] = 'Dublin City Council Minutes Volume 42';
        }

        $stmt->execute([
            'europeana_id' => $artifact['europeana_id'],
            'title' => mb_substr(
                $artifact['title'] ?? 'Untitled', 0, 255
            ),
            'creator' => $artifact['creator'] ?? null,
            'museum' => isset($artifact['museum'])
                ? mb_substr($artifact['museum'], 0, 255)
                : null,
            'date_text' => isset($artifact['date_text'])
                ? mb_substr($artifact['date_text'], 0, 100)
                : null,
            'description' => $artifact['description'] ?? null,
            'image_url' => $artifact['image_url'] ?? null,
            'iiif_url' => $artifact['iiif_url'] ?? null,
            'source_url' => $artifact['source_url'] ?? null,
            'rights' => $artifact['rights'] ?? null,
            'place' => isset($artifact['place'])
                ? mb_substr($artifact['place'], 0, 255)
                : null,
            'object_type' => isset($artifact['object_type'])
                ? mb_substr($artifact['object_type'], 0, 100)
                : null,
        ]);

        $saved++;
    }

    $pdo->commit();

    echo PHP_EOL . 'Successfully saved: '
        . $saved . PHP_EOL;

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    echo 'DATABASE ERROR: '
        . $e->getMessage() . PHP_EOL;


    exit(1);
}
