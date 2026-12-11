<?php
/**
 * Μηχανή παιχνιδιού (#65): φόρτωση σεναρίου από τη βάση.
 * Η load_case() επιστρέφει τον ΙΔΙΟ πίνακα με το demo-case.php,
 * ώστε οι σελίδες του backend/pages/game/ να μην αλλάζουν.
 */

/** Ένα δημοσιευμένο σενάριο για παιχνίδι, ή null αν δεν υπάρχει */
function load_case(int $id): ?array
{
    // 1. Το σενάριο και το όνομα του δημιουργού του
    $stmt = db()->prepare(
        'SELECT s.*, u.username AS author
           FROM scenarios s
           JOIN users u ON u.id = s.creator_id
          WHERE s.id = ? AND s.publication_status = ?'
    );
    $stmt->execute([$id, 'published']);
    $s = $stmt->fetch();
    if (!$s) {
        return null;
    }

    // Η βάση γράφει τη δυσκολία με λέξη, οι οθόνες θέλουν αριθμό (φακοί)
    $levels = ['easy' => 1, 'medium' => 2, 'hard' => 3];

    $case = [
        'id'           => (int) $s['id'],
        'title'        => $s['title'],
        'type'         => $s['type'],
        'era'          => $s['era'],
        'place'        => $s['place'],
        'ages'         => $s['age_min'] ? $s['age_min'] . '+' : '',
        'difficulty'   => $levels[$s['difficulty']] ?? 2,
        'duration'     => (int) $s['duration'],
        'attempts'     => (int) ($s['max_accusations'] ?? 3),
        'cover'        => $s['cover_image'] ?: 'frontend/img/sample.jpg',
        'author'       => $s['author'],
        'question'     => $s['question'] ?? null,     // η στήλη έρχεται με το #118
        'summary'      => $s['short_description'],
        'story'        => preg_split('/\R\s*\R/u', trim($s['story'])),   // μία παράγραφος ανά κενή γραμμή
        'solution'     => $s['solution'],
        'did_you_know' => $s['did_you_know'],

        // Μέχρι να γίνουν τα #89 (βαθμολογίες) και #88 (κατάταξη)
        'rating'       => null,
        'ratings'      => 0,
        'plays'        => 0,
        'leaders'      => [],
    ];

    
    // 2. Τα στοιχεία, με το αντικείμενο Europeana και τον γρίφο που τα ξεκλειδώνει
    $stmt = db()->prepare(
        'SELECT e.id, e.description, e.position,
                a.title AS object, a.image_url, a.source_url, a.europeana_id,
                sa.in_mystery, p.id AS puzzle_id, p.prompt
           FROM evidence e
           JOIN artifacts a           ON a.id = e.artifact_id
           JOIN scenario_artifacts sa ON sa.scenario_id = e.scenario_id AND sa.artifact_id = e.artifact_id
           JOIN puzzle_unlocks pu     ON pu.evidence_id = e.id
           JOIN puzzles p             ON p.id = pu.puzzle_id
          WHERE e.scenario_id = ?
          ORDER BY e.position'
    );
    $stmt->execute([$id]);
    $rows = $stmt->fetchAll();

    // Δύο έτοιμα ερωτήματα, που τρέχουν μία φορά για κάθε γρίφο
    $answers = db()->prepare('SELECT answer_value FROM puzzle_answers WHERE puzzle_id = ? ORDER BY is_primary DESC, id');
    $hints   = db()->prepare('SELECT hint_text FROM hints WHERE puzzle_id = ? ORDER BY position');

    $case['evidence'] = [];
    foreach ($rows as $r) {
        $answers->execute([$r['puzzle_id']]);
        $list = $answers->fetchAll(PDO::FETCH_COLUMN);    // [σωστή, παραλλαγή, παραλλαγή…]
        $hints->execute([$r['puzzle_id']]);

        $case['evidence'][] = [
            'id'        => (int) $r['id'],               // χρειάζεται για τα «απόδειξη» (βήμα 3)
            'puzzle_id' => (int) $r['puzzle_id'],        // χρειάζεται για τον έλεγχο απάντησης
            'title'     => $r['description'],                    // ο τίτλος κάτω από την πολαρόιντ
            'image'     => $r['image_url'] ?: 'frontend/img/sample.jpg',
            'europeana' => $r['source_url'] ?: 'https://www.europeana.eu/item' . $r['europeana_id'],
            'object'    => $r['object'],
            'puzzle'    => $r['prompt'],                    // η ερώτηση του γρίφου
            'answer'    => $list[0] ?? '',               // η πρώτη είναι η σωστή (is_primary DESC)
            'variants'  => array_slice($list, 1),      // όλες εκτός από την πρώτη
            'hints'     => $hints->fetchAll(PDO::FETCH_COLUMN),
            'meaning'   => $r['in_mystery'],                    // «Στο μυστήριο»
            'rebuttal'  => $r['rebuttal'] ?? null,       // στήλη του #127
        ];
    }

    // 3. Οι ύποπτοι
    $stmt = db()->prepare('SELECT * FROM suspects WHERE scenario_id = ? ORDER BY id');
    $stmt->execute([$id]);

    $case['suspects'] = [];
    foreach ($stmt->fetchAll() as $r) {
        $case['suspects'][] = [
            'id'        => (int) $r['id'],
            'name'      => $r['name'],
            'role'      => $r['occupation'],                               // το επάγγελμα
            'portrait'  => $r['image_ref'] ?: 'suspect-01',               // π.χ. suspect-08
            'height'    => (int) ($r['height_cm'] ?? 175),          // στήλη του #127
            'statement' => $r['statement'],
            'alibi'     => $r['is_culprit'] ? null : $r['alibi'],    // ο δράστης δεν έχει άλλοθι
            'guilty'    => (bool) $r['is_culprit'],
        ];
    }

    // 4. Τα στοιχεία που αποδεικνύουν την ενοχή του δράστη
    $stmt = db()->prepare(
        'SELECT se.evidence_id
           FROM suspect_evidence se
           JOIN suspects su ON su.id = se.suspect_id
          WHERE su.scenario_id = ? AND su.is_culprit = 1'
    );
    $stmt->execute([$id]);
    $proofIds = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));   // π.χ. [3, 4]

    // Οι οθόνες θέλουν ΘΕΣΕΙΣ στη λίστα $case['evidence'] (από 0), όχι id
    $case['proof'] = [];
    foreach ($case['evidence'] as $i => $ev) {
        if (in_array($ev['id'], $proofIds, true)) {
            $case['proof'][] = $i;
        }
    }

    return $case;
}

/**
 * Η υπόθεση της σελίδας, από το ?id= της διεύθυνσης.
 * Αν δεν υπάρχει (ή δεν είναι δημοσιευμένη): σελίδα 404 και τέλος.
 */
function require_case(): array
{
    $id   = (int) ($_GET['id'] ?? 0);
    $case = load_case($id);

    if ($case === null) {
        require APP_ROOT . '/backend/pages/404.php';
        exit;
    }
    return $case;
}