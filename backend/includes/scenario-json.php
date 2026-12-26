<?php
declare(strict_types=1);

/**
 * Εξαγωγή σεναρίου σε μορφή JSON.
 * Issue #129
 */
function export_scenario_data(int $scenarioId): ?array
{
    $pdo = db();

    $stmt = $pdo->prepare(
        'SELECT * FROM scenarios WHERE id = ?'
    );
    $stmt->execute([$scenarioId]);

    $scenario = $stmt->fetch();

    if (!$scenario) {
        return null;
    }

    $data = [
        'title' => $scenario['title'],
        'type' => $scenario['type'],
        'language' => $scenario['language'],
        'era' => $scenario['era'],
        'place' => $scenario['place'],
        'age_min' => $scenario['age_min'],
        'age_max' => $scenario['age_max'],
        'difficulty' => [
            'easy' => 1,
            'medium' => 2,
            'hard' => 3
        ][$scenario['difficulty']],
        'duration' => $scenario['duration'],
        'attempts' => $scenario['max_accusations'],
        'cover' => $scenario['cover_image'],
        'summary' => $scenario['short_description'],
        'story' => preg_split(
            '/\R\s*\R/u',
            trim($scenario['story'])
        ),
        'question' => $scenario['question'],
        'solution' => $scenario['solution'],
        'did_you_know' => $scenario['did_you_know'],
        'visibility' => $scenario['visibility'],
        'escape' => $scenario['type'] === 'escape_room',
        'evidence' => [],
        'suspects' => [],
        'proof' => [],
        'artifacts' => [],
        'puzzles' => [],
        'locks' => []
    ];

        // Εκτέλεση ερωτημάτων με prepared statements.
    $fetchRows = static function (
        string $sql,
        array $params
    ) use ($pdo): array {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    };

    // Εκθέματα και μεταδεδομένα.
    $data['artifacts'] = $fetchRows(
        'SELECT a.*, sa.in_mystery,
                (sa.artifact_id IS NOT NULL) AS in_scenario
         FROM artifacts AS a
         LEFT JOIN scenario_artifacts AS sa
             ON sa.artifact_id = a.id
             AND sa.scenario_id = ?
         WHERE sa.artifact_id IS NOT NULL
            OR EXISTS (
                SELECT 1
                FROM puzzle_artifacts AS pa
                INNER JOIN puzzles AS p
                    ON p.id = pa.puzzle_id
                WHERE p.scenario_id = ?
                  AND pa.artifact_id = a.id
            )',
        [$scenarioId, $scenarioId]
    );

    $artifactMap = [];

    foreach ($data['artifacts'] as $artifact) {
        $artifactMap[(int) $artifact['id']] = $artifact;
    }

    // Γρίφοι, απαντήσεις και hints.
    $puzzles = $fetchRows(
        'SELECT * FROM puzzles
         WHERE scenario_id = ?
         ORDER BY position',
        [$scenarioId]
    );

    $puzzleMap = [];

    foreach ($puzzles as $puzzle) {
        $puzzleId = (int) $puzzle['id'];

        $puzzle['answers'] = $fetchRows(
            'SELECT answer_value, is_primary
             FROM puzzle_answers
             WHERE puzzle_id = ?
             ORDER BY is_primary DESC, id',
            [$puzzleId]
        );

        $puzzle['hints'] = $fetchRows(
            'SELECT hint_text, point_cost, position
             FROM hints
             WHERE puzzle_id = ?
             ORDER BY position',
            [$puzzleId]
        );

        $puzzle['unlocks'] = array_map(
            'intval',
            array_column(
                $fetchRows(
                    'SELECT evidence_id
                     FROM puzzle_unlocks
                     WHERE puzzle_id = ?
                     ORDER BY evidence_id',
                    [$puzzleId]
                ),
                'evidence_id'
            )
        );

        $puzzle['artifact_order'] = $fetchRows(
            'SELECT artifact_id, correct_position
             FROM puzzle_artifacts
             WHERE puzzle_id = ?
             ORDER BY correct_position',
            [$puzzleId]
        );

        $data['puzzles'][] = $puzzle;

        foreach ($puzzle['unlocks'] as $evidenceId) {
            $puzzleMap[$evidenceId][] = $puzzle;
        }
    }

    // Λουκέτα escape room.
    $data['locks'] = $fetchRows(
        'SELECT id, puzzle_id, clue, correct_code
         FROM locks
         WHERE scenario_id = ?
         ORDER BY id',
        [$scenarioId]
    );

    // Στοιχεία του σεναρίου.
    $evidenceRows = $fetchRows(
        'SELECT * FROM evidence
         WHERE scenario_id = ?
         ORDER BY position',
        [$scenarioId]
    );

    $evidenceMap = [];

    foreach ($evidenceRows as $row) {
        $evidenceId = (int) $row['id'];

        $artifact =
            $artifactMap[(int) $row['artifact_id']] ?? [];

        $linkedPuzzles = $puzzleMap[$evidenceId] ?? [];
        $puzzle = $linkedPuzzles[0] ?? [];

        $answers = $puzzle['answers'] ?? [];

        $answer = '';
        $variants = [];

        foreach ($answers as $item) {
            if ((int) $item['is_primary'] === 1) {
                $answer = $item['answer_value'];
            } else {
                $variants[] = $item['answer_value'];
            }
        }

        $evidenceMap[$evidenceId] =
            count($data['evidence']);

        $data['evidence'][] = [
            'id' => $evidenceId,
            'artifact_id' => (int) $row['artifact_id'],
            'position' => (int) $row['position'],
            'puzzle_id' => $puzzle['id'] ?? null,
            'title' => $row['description'],
            'object' => $artifact['title'] ?? null,
            'image' => $artifact['image_url'] ?? null,
            'europeana_id' => $artifact['europeana_id'] ?? null,
            'europeana' => $artifact['source_url']
                ?? (!empty($artifact['europeana_id'])
                    ? 'https://www.europeana.eu/item'
                        . $artifact['europeana_id']
                    : null),
            'puzzle' => $puzzle['prompt'] ?? '',
            'answer' => $answer,
            'variants' => $variants,
            'hints' => array_column(
                $puzzle['hints'] ?? [],
                'hint_text'
            ),
            'hint_costs' => array_column(
                $puzzle['hints'] ?? [],
                'point_cost'
            ),
            'points' => (int) ($puzzle['points'] ?? 0),
            'meaning' => $artifact['in_mystery'] ?? null,
            'rebuttal' => $row['rebuttal']
        ];
    }

    // Ύποπτοι και στοιχεία απόδειξης.
    $suspects = $fetchRows(
        'SELECT * FROM suspects
         WHERE scenario_id = ?
         ORDER BY id',
        [$scenarioId]
    );

    foreach ($suspects as $suspect) {
        $data['suspects'][] = [
            'name' => $suspect['name'],
            'role' => $suspect['occupation'],
            'portrait' => $suspect['image_ref'],
            'height' => $suspect['height_cm'],
            'statement' => $suspect['statement'],
            'alibi' => $suspect['alibi'],
            'guilty' => (bool) $suspect['is_culprit']
        ];

        if ((int) $suspect['is_culprit'] === 1) {
            $proofRows = $fetchRows(
                'SELECT evidence_id
                 FROM suspect_evidence
                 WHERE suspect_id = ?',
                [$suspect['id']]
            );

            foreach ($proofRows as $proof) {
                $id = (int) $proof['evidence_id'];

                if (isset($evidenceMap[$id])) {
                    $data['proof'][] = $evidenceMap[$id];
                }
            }
        }
    }

    return $data;
}

/**
 * Έλεγχος υποχρεωτικών πεδίων εισαγωγής.
 * Επιστρέφει λίστα με τα σφάλματα επικύρωσης.
 */
function validate_scenario_json(array $data): array
{
    $errors = [];

    $hasText = static function ($value): bool {
        return is_string($value) && trim($value) !== '';
    };

    foreach ([
        'title' => 'Τίτλος',
        'solution' => 'Λύση'
    ] as $key => $label) {
        if (!$hasText($data[$key] ?? null)) {
            $errors[] = 'Λείπει το πεδίο: ' . $label;
        }
    }

    $story = $data['story'] ?? null;

    if (is_array($story)) {
        if (!array_is_list($story) ||
            array_filter($story, fn($part) => !is_string($part))) {
            $story = '';
        } else {
            $story = implode("\n\n", $story);
        }
    }

    if (!$hasText($story)) {
        $errors[] = 'Λείπει η ιστορία του σεναρίου.';
    }

    $type = $data['type'] ?? null;

    if (!in_array($type, ['mystery', 'escape_room'], true)) {
        $errors[] = 'Μη έγκυρος τύπος σεναρίου.';
    }

    // Έλεγχος στοιχείων και γρίφων.
    $evidence = $data['evidence'] ?? [];

    if (!is_array($evidence) || !array_is_list($evidence)
        || empty($evidence)) {
        $errors[] = 'Απαιτείται τουλάχιστον ένα στοιχείο.';
        $evidence = [];
    }

    foreach ($evidence as $index => $item) {
        $number = $index + 1;

        if (!is_array($item)) {
            $errors[] = "Μη έγκυρο στοιχείο {$number}.";
            continue;
        }

        if (!$hasText($item['title'] ?? null)) {
            $errors[] = "Λείπει ο τίτλος του στοιχείου {$number}.";
        }

        if (!$hasText($item['puzzle'] ?? null)) {
            $errors[] = "Λείπει ο γρίφος του στοιχείου {$number}.";
        }

        if (!$hasText($item['answer'] ?? null)) {
            $errors[] = "Λείπει η απάντηση του στοιχείου {$number}.";
        }

        foreach (['variants', 'hints'] as $field) {
            $values = $item[$field] ?? [];

            if (!is_array($values) || !array_is_list($values)) {
                $errors[] = "Μη έγκυρο {$field} στο στοιχείο {$number}.";
                continue;
            }

            foreach ($values as $value) {
                if (!$hasText($value)) {
                    $errors[] = "Κενό {$field} στο στοιχείο {$number}.";
                }
            }

            if ($field === 'hints' && count($values) > 3) {
                $errors[] = "Το στοιχείο {$number} έχει πάνω από 3 hints.";
            }
        }
    }

    // Έλεγχος υπόπτων και δράστη σε μυστήριο.
    if ($type === 'mystery') {
        $suspects = $data['suspects'] ?? [];

        if (!is_array($suspects) || !array_is_list($suspects)
            || count($suspects) < 2) {
            $errors[] = 'Απαιτούνται τουλάχιστον δύο ύποπτοι.';
            $suspects = [];
        }

        $culprits = 0;

        foreach ($suspects as $suspect) {
            if (!is_array($suspect)) {
                $errors[] = 'Μη έγκυρος ύποπτος.';
                continue;
            }

            if (!$hasText($suspect['name'] ?? null)) {
                $errors[] = 'Υπάρχει ύποπτος χωρίς όνομα.';
            }

            if (!is_bool($suspect['guilty'] ?? null)) {
                $errors[] = 'Μη έγκυρη ένδειξη δράστη.';
            }

            if (($suspect['guilty'] ?? false) === true) {
                $culprits++;
            }
        }

        if ($culprits !== 1) {
            $errors[] = 'Πρέπει να υπάρχει ακριβώς ένας δράστης.';
        }

        // Έλεγχος στοιχείων απόδειξης.
        $proof = $data['proof'] ?? [];

        if (!is_array($proof) || !array_is_list($proof)
            || empty($proof)) {
            $errors[] = 'Απαιτείται τουλάχιστον ένα στοιχείο απόδειξης.';
        } else {
            $seen = [];

            foreach ($proof as $index) {
                if (!is_int($index) ||
                    !array_key_exists($index, $evidence)) {
                    $errors[] = 'Μη έγκυρο στοιχείο απόδειξης.';
                    continue;
                }

                if (isset($seen[$index])) {
                    $errors[] = 'Διπλό στοιχείο απόδειξης.';
                }

                $seen[$index] = true;
            }
        }
    }

    return $errors;
}

/**
 * Προετοιμασία και έλεγχος συσχετίσεων του JSON.
 * Υποστηρίζει και τη βασική μορφή της load_case().
 */
function prepare_scenario_json(array $data): array
{
    $errors = validate_scenario_json($data);

    if ($errors) {
        throw new InvalidArgumentException(implode("\n", $errors));
    }

    // Υποστήριξη JSON χωρίς τους αναλυτικούς πίνακες.
    if (!isset($data['artifacts']) && !isset($data['puzzles'])) {
        $data['artifacts'] = [];
        $data['puzzles'] = [];
        $data['locks'] = [];

        $artifactIds = [];

        foreach ($data['evidence'] as $index => &$item) {
            $id = $index + 1;
            $europeanaId = $item['europeana_id'] ?? null;

            if (!$europeanaId && is_string($item['europeana'] ?? null)) {
                $path = parse_url($item['europeana'], PHP_URL_PATH);

                if (is_string($path) &&
                    preg_match('~(?:/item)(/[^/]+/.+)$~', $path, $match)) {
                    $europeanaId = $match[1];
                }
            }

            if (!is_string($europeanaId) || trim($europeanaId) === '') {
                throw new InvalidArgumentException(
                    "Λείπει το Europeana ID του στοιχείου {$id}."
                );
            }

            if (!isset($artifactIds[$europeanaId])) {
                $artifactIds[$europeanaId] = $id;

                $data['artifacts'][] = [
                    'id' => $id,
                    'europeana_id' => $europeanaId,
                    'title' => $item['object'] ?? $item['title'],
                    'image_url' => $item['image'] ?? null,
                    'source_url' => $item['europeana'] ?? null,
                    'in_mystery' => $item['meaning'] ?? null,
                    'in_scenario' => 1
                ];
            }

            $artifactId = $artifactIds[$europeanaId];

            $item['id'] = $id;
            $item['artifact_id'] = $artifactId;
            $item['puzzle_id'] = $id;
            $item['position'] = $id;

            $answers = [[
                'answer_value' => $item['answer'],
                'is_primary' => 1
            ]];

            foreach ($item['variants'] ?? [] as $variant) {
                $answers[] = [
                    'answer_value' => $variant,
                    'is_primary' => 0
                ];
            }

            $hints = [];

            foreach ($item['hints'] ?? [] as $i => $hint) {
                $hints[] = [
                    'hint_text' => $hint,
                    'point_cost' => $item['hint_costs'][$i]
                        ?? [20, 30, 50][$i],
                    'position' => $i + 1
                ];
            }

            $isLock = $data['type'] === 'escape_room'
                && !empty($item['clue']);

            $data['puzzles'][] = [
                'id' => $id,
                'type' => $isLock ? 'code' : 'text',
                'prompt' => $item['puzzle'],
                'position' => $id,
                'points' => $item['points'] ?? ($isLock ? 150 : 100),
                'answers' => $answers,
                'hints' => $hints,
                'unlocks' => [$id],
                'artifact_order' => [[
                    'artifact_id' => $artifactId,
                    'correct_position' => null
                ]]
            ];

            if ($isLock) {
                $data['locks'][] = [
                    'puzzle_id' => $id,
                    'clue' => $item['clue'],
                    'correct_code' => $item['answer']
                ];
            }
        }

        unset($item);
    }

    // Έλεγχος της δομής των αναλυτικών πινάκων.
    foreach (['artifacts', 'puzzles', 'locks'] as $key) {
        if (!isset($data[$key]) ||
            !is_array($data[$key]) ||
            !array_is_list($data[$key])) {
            throw new InvalidArgumentException(
                "Μη έγκυρη λίστα: {$key}."
            );
        }
    }

    $artifactMap = [];
    $evidenceMap = [];
    $puzzleMap = [];

    foreach ($data['artifacts'] as $artifact) {
        if (!is_array($artifact) ||
            !is_int($artifact['id'] ?? null) ||
            $artifact['id'] <= 0 ||
            isset($artifactMap[$artifact['id']]) ||
            !is_string($artifact['europeana_id'] ?? null) ||
            trim($artifact['europeana_id']) === '' ||
            !is_string($artifact['title'] ?? null) ||
            trim($artifact['title']) === '') {
            throw new InvalidArgumentException(
                'Μη έγκυρα μεταδεδομένα εκθέματος.'
            );
        }

        $artifactMap[$artifact['id']] = $artifact;
    }

    foreach ($data['evidence'] as $item) {
        if (!is_int($item['id'] ?? null) ||
            $item['id'] <= 0 ||
            isset($evidenceMap[$item['id']]) ||
            !is_int($item['artifact_id'] ?? null) ||
            !isset($artifactMap[$item['artifact_id']]) ||
            empty($artifactMap[$item['artifact_id']]['in_scenario'])) {
            throw new InvalidArgumentException(
                'Μη έγκυρη σύνδεση στοιχείου με έκθεμα.'
            );
        }

        $evidenceMap[$item['id']] = $item;
    }

    foreach ($data['puzzles'] as $puzzle) {
        if (!is_array($puzzle) ||
            !is_int($puzzle['id'] ?? null) ||
            $puzzle['id'] <= 0 ||
            isset($puzzleMap[$puzzle['id']]) ||
            !is_string($puzzle['prompt'] ?? null) ||
            trim($puzzle['prompt']) === '') {
            throw new InvalidArgumentException(
                'Μη έγκυρος γρίφος.'
            );
        }

        $puzzleMap[$puzzle['id']] = $puzzle;
    }

    foreach ($data['evidence'] as $item) {
        $puzzleId = $item['puzzle_id'] ?? null;

        if (!is_int($puzzleId) ||
            !isset($puzzleMap[$puzzleId])) {
            throw new InvalidArgumentException(
                'Στοιχείο χωρίς έγκυρο γρίφο.'
            );
        }
    }

    if ($data['type'] === 'escape_room' && !$data['locks']) {
        throw new InvalidArgumentException(
            'Το escape room απαιτεί τουλάχιστον ένα λουκέτο.'
        );
    }

    foreach ($data['locks'] as $lock) {
        if (!is_array($lock) ||
            !is_int($lock['puzzle_id'] ?? null) ||
            !isset($puzzleMap[$lock['puzzle_id']]) ||
            !is_string($lock['correct_code'] ?? null) ||
            trim($lock['correct_code']) === '') {
            throw new InvalidArgumentException(
                'Λουκέτο χωρίς έγκυρο γρίφο ή κωδικό.'
            );
        }
    }

    return $data;
}

/**
 * Εισαγωγή σεναρίου ως πρόχειρο.
 * Όλες οι εγγραφές γίνονται μέσα σε transaction.
 */
function import_scenario_data(array $data, int $creatorId): int
{
    $data = prepare_scenario_json($data);

    if ($creatorId <= 0) {
        throw new InvalidArgumentException('Μη έγκυρος δημιουργός.');
    }

    $pdo = db();

    // Βοηθητική συνάρτηση για INSERT με prepared statements.
    $insert = static function (
        string $table,
        array $values
    ) use ($pdo): int {
        $columns = implode(', ', array_keys($values));

        $placeholders = implode(
            ', ',
            array_fill(0, count($values), '?')
        );

        $stmt = $pdo->prepare(
            "INSERT INTO {$table} ({$columns})
             VALUES ({$placeholders})"
        );

        $stmt->execute(array_values($values));

        return (int) $pdo->lastInsertId();
    };

    // Έλεγχος των αναλυτικών γρίφων.
    foreach ($data['puzzles'] as $puzzle) {
        $answers = $puzzle['answers'] ?? [];

        if (!is_array($answers) ||
            !array_is_list($answers) ||
            !$answers) {
            throw new InvalidArgumentException(
                'Γρίφος χωρίς απαντήσεις.'
            );
        }

        $primary = 0;

        foreach ($answers as $answer) {
            if (!is_array($answer) ||
                !is_string($answer['answer_value'] ?? null) ||
                trim($answer['answer_value']) === '' ||
                !in_array($answer['is_primary'] ?? null,
                    [0, 1, false, true], true)) {
                throw new InvalidArgumentException(
                    'Μη έγκυρη απάντηση γρίφου.'
                );
            }

            if ($answer['is_primary']) {
                $primary++;
            }
        }

        if ($primary !== 1) {
            throw new InvalidArgumentException(
                'Κάθε γρίφος χρειάζεται μία κύρια απάντηση.'
            );
        }
    }

    $difficulty = match ($data['difficulty'] ?? 2) {
        1, 'easy' => 'easy',
        2, 'medium' => 'medium',
        3, 'hard' => 'hard',
        default => throw new InvalidArgumentException(
            'Μη έγκυρη δυσκολία.'
        )
    };

    $story = is_array($data['story'])
        ? implode("\n\n", $data['story'])
        : $data['story'];

    $pdo->beginTransaction();

    try {
        // Δημιουργία νέου σεναρίου.
        $scenarioId = $insert('scenarios', [
            'creator_id' => $creatorId,
            'title' => $data['title'],
            'type' => $data['type'],
            'language' => $data['language'] ?? 'el',
            'era' => $data['era'] ?? null,
            'place' => $data['place'] ?? null,
            'age_min' => $data['age_min'] ?? null,
            'age_max' => $data['age_max'] ?? null,
            'difficulty' => $difficulty,
            'duration' => $data['duration'] ?? null,
            'max_accusations' => $data['attempts'] ?? null,
            'cover_image' => $data['cover'] ?? null,
            'short_description' => $data['summary'] ?? null,
            'story' => $story,
            'question' => $data['question'] ?? null,
            'solution' => $data['solution'],
            'did_you_know' => $data['did_you_know'] ?? null,
            'visibility' => $data['visibility'] ?? 'public',
            'publication_status' => 'in_review'
        ]);

        $artifactMap = [];
        $evidenceMap = [];
        $puzzleMap = [];

        // Εκθέματα: επαναχρησιμοποίηση υπάρχοντος Europeana ID.
        foreach ($data['artifacts'] as $artifact) {
            $stmt = $pdo->prepare(
                'INSERT INTO artifacts (
                    europeana_id, title, creator, museum,
                    date_text, description, image_url, iiif_url,
                    source_url, rights, place, object_type
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    id = LAST_INSERT_ID(id)'
            );

            $stmt->execute([
                $artifact['europeana_id'],
                $artifact['title'],
                $artifact['creator'] ?? null,
                $artifact['museum'] ?? null,
                $artifact['date_text'] ?? null,
                $artifact['description'] ?? null,
                $artifact['image_url'] ?? null,
                $artifact['iiif_url'] ?? null,
                $artifact['source_url'] ?? null,
                $artifact['rights'] ?? null,
                $artifact['place'] ?? null,
                $artifact['object_type'] ?? null
            ]);

            $artifactId = (int) $pdo->lastInsertId();

            $artifactMap[$artifact['id']] = $artifactId;

            if (!empty($artifact['in_scenario'])) {
                $insert('scenario_artifacts', [
                    'scenario_id' => $scenarioId,
                    'artifact_id' => $artifactId,
                    'in_mystery' => $artifact['in_mystery'] ?? null
                ]);
            }
        }

        // Στοιχεία μυστηρίου.
        foreach ($data['evidence'] as $index => $item) {
            $evidenceMap[$item['id']] = $insert('evidence', [
                'scenario_id' => $scenarioId,
                'artifact_id' => $artifactMap[$item['artifact_id']],
                'description' => $item['title'],
                'rebuttal' => $item['rebuttal'] ?? null,
                'position' => $item['position'] ?? ($index + 1)
            ]);
        }

        // Γρίφοι, απαντήσεις και hints.
        foreach ($data['puzzles'] as $index => $puzzle) {
            $puzzleId = $insert('puzzles', [
                'scenario_id' => $scenarioId,
                'type' => $puzzle['type'] ?? 'text',
                'prompt' => $puzzle['prompt'],
                'position' => $puzzle['position'] ?? ($index + 1),
                'max_attempts' => $puzzle['max_attempts'] ?? null,
                'points' => $puzzle['points'] ?? 100
            ]);

            $puzzleMap[$puzzle['id']] = $puzzleId;

            foreach ($puzzle['answers'] as $answer) {
                $insert('puzzle_answers', [
                    'puzzle_id' => $puzzleId,
                    'answer_value' => $answer['answer_value'],
                    'is_primary' => (int) $answer['is_primary']
                ]);
            }

            $hints = $puzzle['hints'] ?? [];

            if (!is_array($hints) ||
                !array_is_list($hints) ||
                count($hints) > 3) {
                throw new InvalidArgumentException(
                    'Μη έγκυρα hints.'
                );
            }

            foreach ($hints as $i => $hint) {
                if (!is_array($hint) ||
                    !is_string($hint['hint_text'] ?? null) ||
                    trim($hint['hint_text']) === '') {
                    throw new InvalidArgumentException(
                        'Κενό ή μη έγκυρο hint.'
                    );
                }

                $insert('hints', [
                    'puzzle_id' => $puzzleId,
                    'hint_text' => $hint['hint_text'],
                    'point_cost' => $hint['point_cost']
                        ?? [20, 30, 50][$i],
                    'position' => $hint['position'] ?? ($i + 1)
                ]);
            }

            // Σύνδεση γρίφων με στοιχεία.
            $unlocks = $puzzle['unlocks'] ?? [];

            if (!is_array($unlocks) || !array_is_list($unlocks)) {
                throw new InvalidArgumentException(
                    'Μη έγκυρη λίστα στοιχείων γρίφου.'
                );
            }

            foreach ($unlocks as $oldEvidenceId) {
                if (!is_int($oldEvidenceId) ||
                    !isset($evidenceMap[$oldEvidenceId])) {
                    throw new InvalidArgumentException(
                        'Γρίφος συνδέεται με ανύπαρκτο στοιχείο.'
                    );
                }

                $insert('puzzle_unlocks', [
                    'puzzle_id' => $puzzleId,
                    'evidence_id' => $evidenceMap[$oldEvidenceId]
                ]);
            }

            // Εκθέματα γρίφου και χρονολογική σειρά.
            $order = $puzzle['artifact_order'] ?? [];

            if (!is_array($order) || !array_is_list($order)) {
                throw new InvalidArgumentException(
                    'Μη έγκυρη λίστα εκθεμάτων γρίφου.'
                );
            }

            foreach ($order as $link) {
                if (!is_array($link) ||
                    !is_int($link['artifact_id'] ?? null) ||
                    !isset($artifactMap[$link['artifact_id']])) {
                    throw new InvalidArgumentException(
                        'Μη έγκυρο έκθεμα γρίφου.'
                    );
                }

                $insert('puzzle_artifacts', [
                    'puzzle_id' => $puzzleId,
                    'artifact_id' => $artifactMap[$link['artifact_id']],
                    'correct_position' => $link['correct_position'] ?? null
                ]);
            }
        }

        // Επιβεβαίωση ότι κάθε στοιχείο ξεκλειδώνεται.
        $stmt = $pdo->prepare(
            'SELECT 1 FROM puzzle_unlocks
             WHERE puzzle_id = ? AND evidence_id = ?'
        );

        foreach ($data['evidence'] as $item) {
            $stmt->execute([
                $puzzleMap[$item['puzzle_id']],
                $evidenceMap[$item['id']]
            ]);

            if (!$stmt->fetchColumn()) {
                throw new InvalidArgumentException(
                    'Λείπει η σύνδεση γρίφου με στοιχείο.'
                );
            }
        }

        // Ύποπτοι και αποδείξεις ενοχής.
        if ($data['type'] === 'mystery') {
            foreach ($data['suspects'] as $suspect) {
                $suspectId = $insert('suspects', [
                    'scenario_id' => $scenarioId,
                    'name' => $suspect['name'],
                    'occupation' => $suspect['role'] ?? null,
                    'image_ref' => $suspect['portrait'] ?? null,
                    'height_cm' => $suspect['height'] ?? null,
                    'statement' => $suspect['statement'] ?? null,
                    'alibi' => $suspect['alibi'] ?? null,
                    'is_culprit' => (int) $suspect['guilty']
                ]);

                if ($suspect['guilty']) {
                    foreach ($data['proof'] as $index) {
                        $oldEvidenceId = $data['evidence'][$index]['id'];

                        $insert('suspect_evidence', [
                            'suspect_id' => $suspectId,
                            'evidence_id' => $evidenceMap[$oldEvidenceId]
                        ]);
                    }
                }
            }
        }

        // Λουκέτα escape room.
        foreach ($data['locks'] as $lock) {
            $insert('locks', [
                'scenario_id' => $scenarioId,
                'puzzle_id' => $puzzleMap[$lock['puzzle_id']],
                'clue' => $lock['clue'] ?? null,
                'correct_code' => $lock['correct_code']
            ]);
        }

        $pdo->commit();

        return $scenarioId;

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $e;
    }
}