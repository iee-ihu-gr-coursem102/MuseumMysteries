<?php
declare(strict_types=1);

require_once __DIR__ . '/../europeana/client.php';
require_once __DIR__ . '/metadata-corrections.php';

// Καταγραφή ενεργειών αποθήκευσης αντικειμένων.
function collection_cache_log(
    ?int $artifactId,
    string $europeanaId,
    string $action,
    string $status,
    ?string $message = null
): void {
    $stmt = db()->prepare(
        'INSERT INTO artifact_cache_log
        (artifact_id, europeana_id, action, status, message)
        VALUES (?, ?, ?, ?, ?)'
    );

    $stmt->execute([
        $artifactId,
        $europeanaId,
        $action,
        $status,
        $message
    ]);
}

// Αποθήκευση αντικειμένου στην προσωπική συλλογή.
function save_collection_artifact(
    int $creatorId,
    string $europeanaId
): int {
    $pdo = db();

    $action = 'save';

    try {
        // Ανάκτηση μεταδεδομένων από τη Europeana.
        $result = europeana_record($europeanaId);
        $artifact = $result['artifact'];

        $pdo->beginTransaction();
		// Διατήρηση εγκεκριμένων διορθώσεων μεταδεδομένων.
        $stmt = $pdo->prepare(
            'SELECT * FROM artifacts WHERE europeana_id = ? FOR UPDATE'
        );

        $stmt->execute([$europeanaId]);
        $cachedArtifact = $stmt->fetch();

        if ($cachedArtifact) {
            $approvedFields = metadata_approved_fields(
                $pdo,
                (int) $cachedArtifact['id']
            );

            foreach ($approvedFields as $field) {
                $artifact[$field] = $cachedArtifact[$field];
            }
        }

        // Αποθήκευση ή ενημέρωση υπάρχοντος αντικειμένου.
        $stmt = $pdo->prepare(
            'INSERT INTO artifacts (
                europeana_id,
                title,
                creator,
                museum,
                date_text,
                description,
                image_url,
                iiif_url,
                source_url,
                rights,
                place,
                object_type
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                id = LAST_INSERT_ID(id),
                title = VALUES(title),
                creator = COALESCE(VALUES(creator), creator),
                museum = COALESCE(VALUES(museum), museum),
                date_text = COALESCE(VALUES(date_text), date_text),
                description = COALESCE(VALUES(description), description),
                image_url = COALESCE(VALUES(image_url), image_url),
                iiif_url = COALESCE(VALUES(iiif_url), iiif_url),
                source_url = COALESCE(VALUES(source_url), source_url),
                rights = COALESCE(VALUES(rights), rights),
                place = COALESCE(VALUES(place), place),
                object_type = COALESCE(VALUES(object_type), object_type),
                cached_at = CURRENT_TIMESTAMP'
        );

        $stmt->execute([
            $europeanaId,
            mb_substr($artifact['title'] ?? 'Χωρίς τίτλο', 0, 255),
            $artifact['creator'] ?? null,
            isset($artifact['museum'])
                ? mb_substr($artifact['museum'], 0, 255)
                : null,
            isset($artifact['date_text'])
                ? mb_substr($artifact['date_text'], 0, 100)
                : null,
            $artifact['description'] ?? null,
            ($artifact['image_url'] ?? null)
            ?: ($artifact['thumbnail_url'] ?? null),
            $artifact['iiif_url'] ?? null,
            $artifact['source_url'] ?? null,
            $artifact['rights'] ?? null,
            isset($artifact['place'])
                ? mb_substr($artifact['place'], 0, 255)
                : null,
            isset($artifact['object_type'])
                ? mb_substr($artifact['object_type'], 0, 100)
                : null
        ]);

        if ($stmt->rowCount() !== 1) {
            $action = 'update';
        }

        $artifactId = (int) $pdo->lastInsertId();

        // Σύνδεση αντικειμένου με τον δημιουργό.
        // Αποφυγή διπλοεγγραφών στην προσωπική συλλογή.
        $stmt = $pdo->prepare(
            'INSERT INTO collection_artifacts
                (creator_id, artifact_id)
            VALUES (?, ?)
            ON DUPLICATE KEY UPDATE
                added_at = added_at'
        );

        $stmt->execute([
            $creatorId,
            $artifactId
        ]);

        collection_cache_log(
            $artifactId,
            $europeanaId,
            $action,
            'success',
            'Επιτυχής αποθήκευση στη συλλογή.'
        );

        $pdo->commit();

        return $artifactId;

    } catch (Throwable $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        try {
            collection_cache_log(
                null,
                $europeanaId,
                $action,
                'failure',
                $e->getMessage()
            );
        } catch (Throwable $logError) {
            error_log($logError->getMessage());
        }

        throw $e;
    }
}

// Ανάκτηση προσωπικής συλλογής δημιουργού.
// Η συνάρτηση μπορεί να χρησιμοποιηθεί και από τον editor.
function fetch_creator_collection(int $creatorId): array
{
    $stmt = db()->prepare(
        'SELECT
            a.*,
            ca.added_at
        FROM collection_artifacts AS ca
        INNER JOIN artifacts AS a
            ON a.id = ca.artifact_id
        WHERE ca.creator_id = ?
        ORDER BY ca.added_at DESC, a.id DESC'
    );

    $stmt->execute([$creatorId]);

    return $stmt->fetchAll();
}

// Ανάκτηση σεναρίων του δημιουργού για τα φίλτρα.
function fetch_collection_scenarios(int $creatorId): array
{
    $stmt = db()->prepare(
        'SELECT id, title
         FROM scenarios
         WHERE creator_id = ?
         ORDER BY title ASC'
    );

    $stmt->execute([$creatorId]);

    return $stmt->fetchAll();
}

// Ανάκτηση συνδέσεων αντικειμένων με σενάρια.
function fetch_collection_scenario_links(int $creatorId): array
{
    $stmt = db()->prepare(
        'SELECT sa.artifact_id, sa.scenario_id
         FROM scenario_artifacts AS sa
         INNER JOIN scenarios AS s
             ON s.id = sa.scenario_id
         INNER JOIN collection_artifacts AS ca
             ON ca.artifact_id = sa.artifact_id
             AND ca.creator_id = s.creator_id
         WHERE s.creator_id = ?'
    );

    $stmt->execute([$creatorId]);

    return $stmt->fetchAll();
}
