<?php
declare(strict_types=1);

/**
 * Αντίγραφο σεναρίου (ΕΔ-21 · #106).
 * Νέο πρόχειρο του ίδιου δημιουργού με ιστορία, υπόπτους, εκθέματα, στοιχεία,
 * γρίφους (απαντήσεις, hints, λουκέτα) και τις μεταξύ τους συνδέσεις.
 * ΔΕΝ αντιγράφονται: παιχνίδια, βαθμολογίες, σχόλια, αναφορές, συνεδρίες, σχόλια ελέγχου.
 *
 * Οι στήλες διαβάζονται από τη βάση (SHOW COLUMNS), ώστε να αντιγράφονται
 * και όσες προστεθούν αργότερα με migration, χωρίς αλλαγή εδώ.
 */

/** Οι στήλες ενός πίνακα, χωρίς όσες δίνουμε εμείς ή φτιάχνει η βάση */
function scenario_copy_columns(PDO $pdo, string $table, array $skip): array
{
    $columns = [];
    foreach ($pdo->query('SHOW COLUMNS FROM `' . $table . '`') as $col) {
        if (!in_array($col['Field'], $skip, true)) {
            $columns[] = $col['Field'];
        }
    }
    return $columns;
}

/**
 * Αντιγράφει τις γραμμές ενός πίνακα: $set = στήλες με νέα τιμή (π.χ. scenario_id του αντιγράφου),
 * $map = στήλες που δείχνουν σε γραμμές που αντιγράφηκαν ήδη (παλιό id → νέο id).
 * Επιστρέφει [παλιό id → νέο id] όταν ο πίνακας έχει δικό του id.
 */
function scenario_copy_rows(PDO $pdo, string $table, string $where, array $params, array $set = [], array $map = []): array
{
    $hasId   = in_array('id', array_column($pdo->query('SHOW COLUMNS FROM `' . $table . '`')->fetchAll(), 'Field'), true);
    $columns = scenario_copy_columns($pdo, $table, ['id']);

    $select = $pdo->prepare('SELECT * FROM `' . $table . '` WHERE ' . $where . ($hasId ? ' ORDER BY id' : ''));
    $select->execute($params);

    $insert = $pdo->prepare(
        'INSERT INTO `' . $table . '` (`' . implode('`, `', $columns) . '`) VALUES (' . rtrim(str_repeat('?, ', count($columns)), ', ') . ')'
    );

    $ids = [];
    foreach ($select->fetchAll(PDO::FETCH_ASSOC) as $row) {
        foreach ($set as $column => $value) {
            $row[$column] = $value;
        }
        foreach ($map as $column => $idMap) {
            if ($row[$column] !== null) {
                $row[$column] = $idMap[(int) $row[$column]];
            }
        }
        $insert->execute(array_map(static fn(string $c) => $row[$c], $columns));
        if ($hasId) {
            $ids[(int) $row['id']] = (int) $pdo->lastInsertId();
        }
    }
    return $ids;
}

/**
 * Φτιάχνει το αντίγραφο και επιστρέφει το id του.
 * Ο έλεγχος ότι το σενάριο ανήκει στον $creatorId γίνεται στη σελίδα, πριν από εδώ.
 */
function duplicate_scenario(PDO $pdo, int $scenarioId, int $creatorId): int
{
    $pdo->beginTransaction();
    try {
        // 1. Το σενάριο: νέο πρόχειρο με «(αντίγραφο)» στον τίτλο, χωρίς τα στοιχεία του ελέγχου
        $stmt = $pdo->prepare('SELECT title FROM scenarios WHERE id = ? AND creator_id = ?');
        $stmt->execute([$scenarioId, $creatorId]);
        $title = $stmt->fetchColumn();
        if ($title === false) {
            throw new InvalidArgumentException('Το σενάριο δεν βρέθηκε.');
        }
        $newTitle = mb_substr($title . ' (αντίγραφο)', 0, 255);

        $scenarioMap = scenario_copy_rows($pdo, 'scenarios', 'id = ?', [$scenarioId], [
            'creator_id'         => $creatorId,
            'title'              => $newTitle,
            'publication_status' => 'draft',
            'admin_feedback'     => null,
            'reviewed_by'        => null,
            'created_at'         => date('Y-m-d H:i:s'),
            'updated_at'         => date('Y-m-d H:i:s'),
        ]);
        $newId = $scenarioMap[$scenarioId];
        $sid   = ['scenario_id' => $newId];

        // 2. Ό,τι κρέμεται από το σενάριο (τα εκθέματα πριν από τα στοιχεία: evidence → scenario_artifacts)
        scenario_copy_rows($pdo, 'scenario_artifacts', 'scenario_id = ?', [$scenarioId], $sid);
        $suspects = scenario_copy_rows($pdo, 'suspects', 'scenario_id = ?', [$scenarioId], $sid);
        $evidence = scenario_copy_rows($pdo, 'evidence', 'scenario_id = ?', [$scenarioId], $sid);
        $puzzles  = scenario_copy_rows($pdo, 'puzzles', 'scenario_id = ?', [$scenarioId], $sid);

        // 3. Ό,τι κρέμεται από γρίφους, υπόπτους και στοιχεία, με τα νέα τους id
        $inPuzzles  = 'puzzle_id IN (SELECT id FROM puzzles WHERE scenario_id = ?)';
        $inSuspects = 'suspect_id IN (SELECT id FROM suspects WHERE scenario_id = ?)';
        scenario_copy_rows($pdo, 'puzzle_answers', $inPuzzles, [$scenarioId], [], ['puzzle_id' => $puzzles]);
        scenario_copy_rows($pdo, 'hints', $inPuzzles, [$scenarioId], [], ['puzzle_id' => $puzzles]);
        scenario_copy_rows($pdo, 'puzzle_artifacts', $inPuzzles, [$scenarioId], [], ['puzzle_id' => $puzzles]);
        scenario_copy_rows($pdo, 'puzzle_unlocks', $inPuzzles, [$scenarioId], [], ['puzzle_id' => $puzzles, 'evidence_id' => $evidence]);
        scenario_copy_rows($pdo, 'suspect_evidence', $inSuspects, [$scenarioId], [], ['suspect_id' => $suspects, 'evidence_id' => $evidence]);
        scenario_copy_rows($pdo, 'locks', 'scenario_id = ?', [$scenarioId], $sid, ['puzzle_id' => $puzzles]);

        $pdo->commit();
        return $newId;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}
