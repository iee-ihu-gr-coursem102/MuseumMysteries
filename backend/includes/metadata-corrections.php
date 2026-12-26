<?php
declare(strict_types=1);

require_once __DIR__ . '/../europeana/client.php';

/**
 * Επιτρεπόμενα πεδία διόρθωσης μεταδεδομένων.
 */
function metadata_correction_fields(): array
{
    return [
        'title'       => ['label' => 'Τίτλος', 'max' => 255],
        'creator'     => ['label' => 'Δημιουργός', 'max' => 2000],
        'date_text'   => ['label' => 'Χρονολογία', 'max' => 100],
        'place'       => ['label' => 'Τόπος', 'max' => 255],
        'museum'      => ['label' => 'Μουσείο / Φορέας', 'max' => 255],
        'object_type' => ['label' => 'Τύπος αντικειμένου', 'max' => 100],
        'description' => ['label' => 'Περιγραφή', 'max' => 5000],
    ];
}

/**
 * Έλεγχος του πεδίου και της προτεινόμενης τιμής.
 */
function metadata_validate_correction(
    string $field,
    string $value
): string {
    $fields = metadata_correction_fields();

    if (!isset($fields[$field])) {
        throw new InvalidArgumentException(
            'Μη επιτρεπόμενο πεδίο διόρθωσης.'
        );
    }

    $value = trim($value);

    if ($value === '') {
        throw new InvalidArgumentException(
            'Συμπλήρωσε την προτεινόμενη τιμή.'
        );
    }

    if (mb_strlen($value) > $fields[$field]['max']) {
        throw new InvalidArgumentException(
            'Η προτεινόμενη τιμή είναι πολύ μεγάλη.'
        );
    }

    return $value;
}

/**
 * Πεδία αντικειμένου που έχουν εγκεκριμένη διόρθωση.
 */
function metadata_approved_fields(PDO $pdo, int $artifactId): array
{
    $stmt = $pdo->prepare(
        "SELECT DISTINCT field_name
         FROM metadata_corrections
         WHERE artifact_id = ?
           AND status = 'approved'"
    );

    $stmt->execute([$artifactId]);

    return array_values(array_intersect(
        $stmt->fetchAll(PDO::FETCH_COLUMN),
        array_keys(metadata_correction_fields())
    ));
}

/**
 * Υποβολή νέας πρότασης διόρθωσης.
 */
function metadata_submit_correction(
    int $creatorId,
    string $europeanaId,
    string $field,
    string $value
): int {
    $value = metadata_validate_correction($field, $value);
    $europeanaId = trim($europeanaId);

    if ($creatorId <= 0 ||
        $europeanaId === '' ||
        strlen($europeanaId) > 512) {
        throw new InvalidArgumentException(
            'Μη έγκυρα στοιχεία αντικειμένου.'
        );
    }

    $pdo = db();

    $stmt = $pdo->prepare(
        'SELECT id FROM artifacts WHERE europeana_id = ?'
    );
    $stmt->execute([$europeanaId]);

    $cachedId = $stmt->fetchColumn();
    $artifact = null;

    // Αν δεν υπάρχει στην cache, ανακτάται από τη Europeana.
    if (!$cachedId) {
        $result = europeana_record($europeanaId);
        $artifact = $result['artifact'];
    }

    try {
        $pdo->beginTransaction();

        // Αποθήκευση χωρίς αντικατάσταση υπάρχοντος αντικειμένου.
        if ($artifact !== null) {
            $stmt = $pdo->prepare(
                'INSERT INTO artifacts (
                    europeana_id, title, creator, museum,
                    date_text, description, image_url, iiif_url,
                    source_url, rights, place, object_type
                 ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)'
            );

            $stmt->execute([
                $europeanaId,
                mb_substr($artifact['title'] ?: 'Χωρίς τίτλο', 0, 255),
                $artifact['creator'] ?? null,
                isset($artifact['museum'])
                    ? mb_substr($artifact['museum'], 0, 255) : null,
                isset($artifact['date_text'])
                    ? mb_substr($artifact['date_text'], 0, 100) : null,
                $artifact['description'] ?? null,
                ($artifact['image_url'] ?? null)
                    ?: ($artifact['thumbnail_url'] ?? null),
                $artifact['iiif_url'] ?? null,
                $artifact['source_url'] ?? null,
                $artifact['rights'] ?? null,
                isset($artifact['place'])
                    ? mb_substr($artifact['place'], 0, 255) : null,
                isset($artifact['object_type'])
                    ? mb_substr($artifact['object_type'], 0, 100) : null
            ]);

            $cacheInserted = $stmt->rowCount() === 1;
            $artifactId = (int) $pdo->lastInsertId();

            if ($cacheInserted) {
                $stmt = $pdo->prepare(
                    'INSERT INTO artifact_cache_log
                     (artifact_id, europeana_id, action, status, message)
                     VALUES (?, ?, ?, ?, ?)'
                );

                $stmt->execute([
                    $artifactId,
                    $europeanaId,
                    'save',
                    'success',
                    'Αποθήκευση αντικειμένου για διόρθωση μεταδεδομένων.'
                ]);
            }
        }

        $stmt = $pdo->prepare(
            'SELECT * FROM artifacts
             WHERE europeana_id = ?
             FOR UPDATE'
        );
        $stmt->execute([$europeanaId]);

        $current = $stmt->fetch();

        if (!$current) {
            throw new InvalidArgumentException(
                'Το αντικείμενο δεν βρέθηκε.'
            );
        }

        $artifactId = (int) $current['id'];

        if (trim((string) $current[$field]) === $value) {
            throw new InvalidArgumentException(
                'Η προτεινόμενη τιμή είναι ίδια με την υπάρχουσα.'
            );
        }

        // Αποφυγή διπλής εκκρεμούς πρότασης.
        $stmt = $pdo->prepare(
            "SELECT id FROM metadata_corrections
             WHERE artifact_id = ?
               AND proposed_by = ?
               AND field_name = ?
               AND proposed_value = ?
               AND status = 'pending'"
        );

        $stmt->execute([
            $artifactId, $creatorId, $field, $value
        ]);

        if ($stmt->fetchColumn()) {
            throw new InvalidArgumentException(
                'Η ίδια πρόταση βρίσκεται ήδη σε αναμονή.'
            );
        }

        $stmt = $pdo->prepare(
            "INSERT INTO metadata_corrections
             (artifact_id, proposed_by, field_name,
              proposed_value, status)
             VALUES (?, ?, ?, ?, 'pending')"
        );

        $stmt->execute([
            $artifactId, $creatorId, $field, $value
        ]);

        $correctionId = (int) $pdo->lastInsertId();

        $pdo->commit();

        return $correctionId;

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $e;
    }
}

/**
 * Έγκριση ή απόρριψη πρότασης από διαχειριστή.
 */
function metadata_review_correction(
    int $correctionId,
    int $adminId,
    string $decision
): void {
    if ($correctionId <= 0 || $adminId <= 0 ||
        !in_array($decision, ['approve', 'reject'], true)) {
        throw new InvalidArgumentException(
            'Μη έγκυρη απόφαση.'
        );
    }

    $pdo = db();

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare(
            'SELECT artifact_id
             FROM metadata_corrections WHERE id = ?'
        );
        $stmt->execute([$correctionId]);

        $artifactId = (int) $stmt->fetchColumn();

        if ($artifactId <= 0) {
            throw new InvalidArgumentException(
                'Η πρόταση δεν βρέθηκε.'
            );
        }

        $stmt = $pdo->prepare(
            'SELECT id FROM artifacts WHERE id = ? FOR UPDATE'
        );
        $stmt->execute([$artifactId]);

        if (!$stmt->fetchColumn()) {
            throw new InvalidArgumentException(
                'Το αντικείμενο δεν βρέθηκε.'
            );
        }

        $stmt = $pdo->prepare(
            'SELECT * FROM metadata_corrections
             WHERE id = ?
             FOR UPDATE'
        );
        $stmt->execute([$correctionId]);

        $correction = $stmt->fetch();

        if (!$correction || $correction['status'] !== 'pending') {
            throw new InvalidArgumentException(
                'Η πρόταση έχει ήδη ελεγχθεί.'
            );
        }

        $field = (string) $correction['field_name'];

        $value = metadata_validate_correction(
            $field,
            (string) $correction['proposed_value']
        );

        $status = $decision === 'approve'
            ? 'approved'
            : 'rejected';

        if ($status === 'approved') {
            // Το όνομα στήλης έχει ελεγχθεί βάσει allowlist.
            $stmt = $pdo->prepare(
                "UPDATE artifacts
                 SET `$field` = ?
                 WHERE id = ?"
            );

            $stmt->execute([$value, $artifactId]);
        }

        $stmt = $pdo->prepare(
            'UPDATE metadata_corrections
             SET status = ?,
                 reviewed_by = ?,
                 reviewed_at = CURRENT_TIMESTAMP
             WHERE id = ?'
        );

        $stmt->execute([
            $status, $adminId, $correctionId
        ]);

        $details = json_encode([
            'correction_id' => $correctionId,
            'artifact_id' => $artifactId,
            'field' => $field,
            'status' => $status
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        $stmt = $pdo->prepare(
            'INSERT INTO admin_action_log
             (admin_id, target_user_id, action, details)
             VALUES (?, ?, ?, ?)'
        );

        $stmt->execute([
            $adminId,
            (int) $correction['proposed_by'],
            'metadata_' . $status,
            $details
        ]);

        $pdo->commit();

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $e;
    }
}