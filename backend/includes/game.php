<?php
/**
 * Μηχανή παιχνιδιού (#65): φόρτωση σεναρίου από τη βάση.
 * Η load_case() επιστρέφει τον ΙΔΙΟ πίνακα με το demo-case.php,
 * ώστε οι σελίδες του backend/pages/game/ να μην αλλάζουν.
 */

/**
 * Ένα σενάριο για παιχνίδι, ή null αν δεν υπάρχει.
 * Δημοσιευμένο: για όλους. «Σε έλεγχο»: μόνο για τον δημιουργό του και τους παίκτες
 * μιας δικής του συνεδρίας (ΕΔ-20 · #106), ώστε να το παίξει με την ομάδα του πριν την έγκριση.
 * Πρόχειρο / Επιστράφηκε: μόνο ο δημιουργός, για δοκιμή πριν την υποβολή (ΕΔ-16 · #106).
 * Ο δημιουργός παίζει πάντα σε «Δοκιμή»: χωρίς πόντους, κατάταξη και στατιστικά (ΚΟ-05).
 */
function load_case(int $id): ?array
{
    // 1. Το σενάριο και το όνομα του δημιουργού του
    $stmt = db()->prepare(
        "SELECT s.*, u.username AS author
           FROM scenarios s
           JOIN users u ON u.id = s.creator_id
          WHERE s.id = ?"
    );
    $stmt->execute([$id]);
    $s = $stmt->fetch();
    if (!$s) {
        return null;
    }
    $isOwner = current_user() && (int) current_user()['id'] === (int) $s['creator_id'];
    $allowed = match ($s['publication_status']) {
        'published' => true,
        'in_review' => may_play_in_review($id, (int) $s['creator_id']),
        default     => $isOwner,   // draft, returned
    };
    if (!$allowed) {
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
        'cover'        => $s['cover_image'] ?: 'frontend/img/no-image.svg',
        'author'       => $s['author'],
        'creator_id'   => (int) $s['creator_id'],      // ΚΟ-05: ο δημιουργός παίζει χωρίς πόντους/κατάταξη
        'question'     => $s['question'] ?? null,     // η στήλη έρχεται με το #118
        'summary'      => $s['short_description'],
        'story'        => preg_split('/\R\s*\R/u', trim($s['story'])),   // μία παράγραφος ανά κενή γραμμή
        'solution'     => $s['solution'],
        'did_you_know' => $s['did_you_know'],
        'escape'     => $s['type'] === 'escape_room',

        // Μέχρι να γίνουν τα #89 (βαθμολογίες) και #88 (κατάταξη)
        'rating'       => null,
        'ratings'      => 0,
        'plays'        => 0,
        // Φορτώνουμε τους κορυφαίους του σεναρίου (χωρίς τον δημιουργό, ΚΟ-05)
        'leaders'      => load_scenario_leaders($id, 5),
    ];

    
    // 2. Τα στοιχεία, με το αντικείμενο Europeana και τον γρίφο που τα ξεκλειδώνει
    $stmt = db()->prepare(
        'SELECT e.id, e.description, e.position,
                a.title AS object, a.image_url, a.source_url, a.europeana_id,
                a.id AS artifact_id, a.creator, a.date_text, a.place, a.museum, a.object_type,
                a.description AS artifact_description, a.rights,
                sa.in_mystery, p.id AS puzzle_id, p.prompt, p.points, l.clue
           FROM evidence e
           JOIN artifacts a           ON a.id = e.artifact_id
           JOIN scenario_artifacts sa ON sa.scenario_id = e.scenario_id AND sa.artifact_id = e.artifact_id
           JOIN puzzle_unlocks pu     ON pu.evidence_id = e.id
           JOIN puzzles p             ON p.id = pu.puzzle_id
           LEFT JOIN locks l          ON l.puzzle_id = p.id
          WHERE e.scenario_id = ?
          ORDER BY e.position'
    );
    $stmt->execute([$id]);
    $rows = $stmt->fetchAll();

    // Δύο έτοιμα ερωτήματα, που τρέχουν μία φορά για κάθε γρίφο
    $answers = db()->prepare('SELECT answer_value FROM puzzle_answers WHERE puzzle_id = ? ORDER BY is_primary DESC, id');
    $hints   = db()->prepare('SELECT id, hint_text, point_cost FROM hints WHERE puzzle_id = ? ORDER BY position');

    // Ποια πεδία κάθε εκθέματος έχουν εγκεκριμένη διόρθωση της κοινότητας (#100)
    $corrected = db()->prepare(
        "SELECT DISTINCT field_name FROM metadata_corrections WHERE artifact_id = ? AND status = 'approved'"
    );

    $case['evidence'] = [];
    foreach ($rows as $r) {
        $corrected->execute([$r['artifact_id']]);
        $fixedFields = $corrected->fetchAll(PDO::FETCH_COLUMN);

        $answers->execute([$r['puzzle_id']]);
        $list = $answers->fetchAll(PDO::FETCH_COLUMN);    // [σωστή, παραλλαγή, παραλλαγή…]
        $hints->execute([$r['puzzle_id']]);
        $hintRows = $hints->fetchAll(); 

        $case['evidence'][] = [
            'id'        => (int) $r['id'],               // χρειάζεται για τα «απόδειξη» (βήμα 3)
            'puzzle_id' => (int) $r['puzzle_id'],        // χρειάζεται για τον έλεγχο απάντησης
            'title'     => $r['description'],                    // ο τίτλος κάτω από την πολαρόιντ
            'image'     => $r['image_url'] ?: 'frontend/img/no-image.svg',
            'europeana' => $r['source_url'] ?: 'https://www.europeana.eu/item' . $r['europeana_id'],
            'object'    => $r['object'],
            'puzzle'    => $r['prompt'],                    // η ερώτηση του γρίφου
            'answer'    => $list[0] ?? '',               // η πρώτη είναι η σωστή (is_primary DESC)
            'variants'  => array_slice($list, 1),      // όλες εκτός από την πρώτη
            'hints'      => array_column($hintRows, 'hint_text'),                         // τα κείμενα, όπως πριν
            'hint_ids'   => array_map('intval', array_column($hintRows, 'id')),     // για το used_hints
            'hint_costs' => array_map('intval', array_column($hintRows, 'point_cost')),    // 20, 30, 50
            'points'     => (int) $r['points'],                                        // πόντοι γρίφου (+100)
            'meaning'   => $r['in_mystery'],                    // «Στο μυστήριο»
            // Τα πραγματικά μεταδεδομένα του εκθέματος (Europeana) για το «Τι έμαθες»,
            // με σημάδι όσα διόρθωσε η κοινότητα (εγκεκριμένη διόρθωση)
            'facts'       => evidence_facts($r, $fixedFields),
            'about'       => trim((string) ($r['artifact_description'] ?? '')),
            'about_fixed' => in_array('description', $fixedFields, true),
            'rights'      => trim((string) ($r['rights'] ?? '')),
            'rebuttal'  => $r['rebuttal'] ?? null,       // στήλη του #127
            'clue'      => $r['clue'],                    // escape room: τι πρέπει να βρει ο παίκτης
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
 * Επιστρέφει τους κορυφαίους παίκτες ενός σεναρίου για τον φάκελο της υπόθεσης (intro.php).
 * Εφαρμόζει τον κανόνα ΚΟ-05: κρατά μόνο ολοκληρωμένες προσπάθειες ('completed')
 * και εξαιρεί τον δημιουργό του σεναρίου (ga.user_id <> s.creator_id).
 *
 * @param int $scenarioId Το ID του σεναρίου
 * @param int $limit      Μέγιστος αριθμός κορυφαίων που θα επιστραφούν
 * @return array<int, array{name: string, seconds: int, score: int}>
 */
function load_scenario_leaders(int $scenarioId, int $limit = 5): array
{
    // Διασφαλίζουμε θετικό όριο εγγραφών (τουλάχιστον 1)
    $limit = max(1, $limit);

    // ΚΟ-05: Κάθε παίκτης εμφανίζεται μία φορά με την καλύτερη ολοκληρωμένη προσπάθειά του
    // (υψηλότερο score DESC, και σε ισοβαθμία μικρότερος χρόνος elapsed_seconds ASC).
    // Εξαιρείται ο δημιουργός (εκτός αν creator_id είναι NULL, οπότε δεν αποκλείονται όλοι).
    $sql = "
        SELECT u.username AS name,
               ranked.elapsed_seconds AS seconds,
               ranked.score AS score
          FROM (
                SELECT ga.user_id,
                       ga.score,
                       ga.elapsed_seconds,
                       ROW_NUMBER() OVER (
                           PARTITION BY ga.user_id
                           ORDER BY ga.score DESC, ga.elapsed_seconds ASC
                       ) AS rn
                  FROM game_attempts ga
                  JOIN scenarios s ON s.id = ga.scenario_id
                 WHERE ga.scenario_id = ?
                   AND ga.status = 'completed'
                   AND ga.user_id IS NOT NULL
                   AND (s.creator_id IS NULL OR ga.user_id <> s.creator_id)
               ) ranked
          JOIN users u ON u.id = ranked.user_id
         WHERE ranked.rn = 1
         ORDER BY ranked.score DESC, ranked.elapsed_seconds ASC
         LIMIT " . $limit;

    $stmt = db()->prepare($sql);
    $stmt->execute([$scenarioId]);
    $rows = $stmt->fetchAll();

    $leaders = [];
    foreach ($rows as $row) {
        $leaders[] = [
            'name'    => (string) $row['name'],
            'seconds' => (int) $row['seconds'],
            'score'   => (int) $row['score'],
        ];
    }

    return $leaders;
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

/**
 * ΕΔ-20: σενάριο «σε έλεγχο» το βλέπει μόνο ο δημιουργός του (λογαριασμός)
 * ή όποιος μπήκε με κωδικό σε συνεδρία του ίδιου δημιουργού με αυτό το σενάριο.
 */
function may_play_in_review(int $scenarioId, int $creatorId): bool
{
    if (current_user() && (int) current_user()['id'] === $creatorId) {
        return true;
    }

    $participantId = (int) ($_SESSION['guest']['participant_id'] ?? 0);
    if ($participantId === 0) {
        return false;
    }
    $stmt = db()->prepare(
        'SELECT 1 FROM participants p
           JOIN game_sessions gs ON gs.id = p.session_id
          WHERE p.id = ? AND gs.scenario_id = ? AND gs.creator_id = ?'
    );
    $stmt->execute([$participantId, $scenarioId, $creatorId]);

    return (bool) $stmt->fetchColumn();
}

/**
 * Νέα προσπάθεια για την υπόθεση. Επιστρέφει το id της.
 * (started_at, status = 'in_progress' και τα μηδενικά μπαίνουν από τα DEFAULT του πίνακα)
 */
function start_attempt(int $scenarioId, int $userId): int
{
    $stmt = db()->prepare('INSERT INTO game_attempts (scenario_id, user_id, resumed_at) VALUES (?, ?, NOW())');
    $stmt->execute([$scenarioId, $userId]);

    return (int) db()->lastInsertId();          // το id της γραμμής που μόλις μπήκε
}

/**
 * Απάντηση σε «καθαρή» μορφή: μικρά, χωρίς τόνους (ελληνικά και λατινικά),
 * χωρίς σημεία στίξης, ένα κενό ανάμεσα στις λέξεις.
 * « Ποτήρι  ΑΨΕΝΤΙΟΥ! » → «ποτηρι αψεντιου» · «Café» → «cafe» · «Toulouse-Lautrec» → «toulouse lautrec»
 */
function normalize_answer(string $text): string
{
    $text = mb_strtolower($text, 'UTF-8');                 // μικρά

    // Τόνοι σε οποιοδήποτε αλφάβητο (é → e, ü → u, ά → α): χωρίζουμε γράμμα και τόνο και πετάμε τον τόνο.
    // Θέλει την επέκταση intl· αν λείπει, μένει ο ελληνικός πίνακας από κάτω.
    if (class_exists('Normalizer')) {
        $text = preg_replace('/\p{Mn}+/u', '', Normalizer::normalize($text, Normalizer::FORM_D));
    }

    $text = strtr($text, [
        'ά' => 'α', 'έ' => 'ε', 'ή' => 'η', 'ί' => 'ι', 'ϊ' => 'ι', 'ΐ' => 'ι',
        'ό' => 'ο', 'ύ' => 'υ', 'ϋ' => 'υ', 'ΰ' => 'υ', 'ώ' => 'ω',
        'ς' => 'σ',                                     // τελικό σίγμα = σίγμα
    ]);

    $text = preg_replace('/\p{P}+/u', ' ', $text);       // σημεία στίξης (. , ! ? - ' « ») → κενό

    return trim(preg_replace('/\s+/u', ' ', $text));   // πολλά κενά → ένα, και έξω από τις άκρες
}

/** Είναι σωστή η απάντηση για αυτό το στοιχείο; (κύρια απάντηση ή κάποια παραλλαγή) */
function check_answer(array $evidence, string $given): bool
{
    $accepted = array_merge([$evidence['answer']], $evidence['variants']);   // κύρια + παραλλαγές

    foreach ($accepted as $answer) {
        if (normalize_answer($answer) === normalize_answer($given)) {
            return true;
        }
    }
    return false;
}

/**
 * Η κατάσταση μιας προσπάθειας, στη μορφή του $case['play'] του demo.
 * Ενεργός γρίφος = ο πρώτος (με τη σειρά των στοιχείων) που δεν έχει λυθεί· null αν λύθηκαν όλοι.
 */
function load_play(array $case, int $attemptId): array
{
    $stmt = db()->prepare('SELECT puzzle_id FROM puzzle_progress WHERE attempt_id = ? AND status = ?');
    $stmt->execute([$attemptId, 'solved']);
    $solvedPuzzles = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));

    $solved  = [];       // θέσεις των λυμένων στοιχείων, π.χ. [0, 1]
    $current = null;     // θέση του ενεργού γρίφου
    foreach ($case['evidence'] as $i => $ev) {
        if (in_array($ev['puzzle_id'], $solvedPuzzles, true)) {
            $solved[] = $i;
        } elseif ($current === null) {
            $current = $i;                                // ο πρώτος άλυτος
        }
    }

    // Πόσα hints του ενεργού γρίφου έχουν ανοίξει (τα used_hints είναι ανά hint, γι' αυτό το JOIN)
    $hintsOpen = 0;
    if ($current !== null) {
        $stmt = db()->prepare(
            'SELECT COUNT(*) FROM used_hints uh
            JOIN hints h ON h.id = uh.hint_id
            WHERE uh.attempt_id = ? AND h.puzzle_id = ?'
        );
        $stmt->execute([$attemptId, $case['evidence'][$current]['puzzle_id']]);
        $hintsOpen = (int) $stmt->fetchColumn();
    }

    // ΚΟ-05: ο δημιουργός παίζει χωρίς πόντους · #196: και όποιος ξαναπαίζει υπόθεση που έχει ολοκληρώσει
    $replay = attempt_is_replay($attemptId);

    return [
        'solved'     => $solved,
        'current'    => $current,
        'hints_open' => $hintsOpen,                                
        'seconds'    => attempt_seconds($attemptId),
        'limit'      => ($case['duration'] + attempt_extra_minutes($attemptId)) * 60,   // λεπτά → δευτερόλεπτα (+ «+2 λεπτά» της συνεδρίας, #96)
        'points'     => current_points($case, $solved, $attemptId),
        'replay'     => $replay,
        'practice'   => $replay || (int) (current_user()['id'] ?? 0) === $case['creator_id'],
        'session'    => attempt_session($attemptId) !== null,   // παίκτης συνεδρίας (#96): η μπάρα ρωτά για «+2 λεπτά» και τέλος
    ];
}

/**
 * Ελέγχει και καταγράφει μια απάντηση. Αν είναι σωστή: ο γρίφος λύθηκε, το στοιχείο ξεκλειδώνει.
 * Επιστρέφει αν ήταν σωστή.
 */
function save_answer(int $attemptId, array $evidence, string $given): bool
{
    $ok = check_answer($evidence, $given);

    // Κάθε απάντηση (σωστή ή λάθος) με την ώρα της: έτσι μετράμε και τον χρόνο ανά στοιχείο
    $stmt = db()->prepare(
        'INSERT INTO player_answers (attempt_id, puzzle_id, answer_value, is_correct) VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([$attemptId, $evidence['puzzle_id'], $given, (int) $ok]);

    if ($ok) {
        // Αν υπάρχει ήδη γραμμή για τον γρίφο, την ενημερώνει αντί να βγάλει σφάλμα
        $stmt = db()->prepare(
            'INSERT INTO puzzle_progress (attempt_id, puzzle_id, status, solved_at) VALUES (?, ?, ?, NOW())
             ON DUPLICATE KEY UPDATE status = VALUES(status), solved_at = VALUES(solved_at)'
        );
        $stmt->execute([$attemptId, $evidence['puzzle_id'], 'solved']);

        // IGNORE: αν έχει ήδη ξεκλειδώσει, δεν κάνει τίποτα
        $stmt = db()->prepare('INSERT IGNORE INTO unlocked_evidence (attempt_id, evidence_id) VALUES (?, ?)');
        $stmt->execute([$attemptId, $evidence['id']]);
    }

    if (!$ok) {
        $stmt = db()->prepare('UPDATE game_attempts SET mistake_count = mistake_count + 1 WHERE id = ?');
        $stmt->execute([$attemptId]);
    }

    return $ok;
}

/**
 * Ανοίγει το επόμενο hint του ενεργού γρίφου και το καταγράφει με το κόστος του.
 * $hintsOpen: πόσα έχουν ήδη ανοίξει (άρα το επόμενο είναι στη θέση $hintsOpen)
 */
function use_hint(int $attemptId, array $evidence, int $hintsOpen): void
{
    if ($hintsOpen >= count($evidence['hints'])) {
        return;                                          // δεν έμειναν άλλα
    }

    // IGNORE: αν πατηθεί δύο φορές γρήγορα, δεν χρεώνει το ίδιο hint δεύτερη φορά
    $stmt = db()->prepare('INSERT IGNORE INTO used_hints (attempt_id, hint_id, points_charged) VALUES (?, ?, ?)');
    $stmt->execute([$attemptId, $evidence['hint_ids'][$hintsOpen], $evidence['hint_costs'][$hintsOpen]]);
}

/**
 * Πόντοι της προσπάθειας μέχρι στιγμής: γρίφοι − hints − λάθος απαντήσεις (7-pontoi.md). Μπορεί να είναι < 0.
 * Μπόνους χρόνου, κατηγορία και δυσκολία μπαίνουν στο τέλος (#67).
 */
function current_points(array $case, array $solved, int $attemptId): int
{
    // + οι πόντοι κάθε λυμένου γρίφου (puzzles.points, συνήθως 100)
    $points = 0;
    foreach ($solved as $i) {
        $points += $case['evidence'][$i]['points'];
    }

    // − ό,τι χρεώθηκε για hints (20 / 30 / 50)
    $stmt = db()->prepare('SELECT COALESCE(SUM(points_charged), 0) FROM used_hints WHERE attempt_id = ?');
    $stmt->execute([$attemptId]);
    $points -= (int) $stmt->fetchColumn();

    // − 10 για κάθε λάθος απάντηση
    $stmt = db()->prepare('SELECT COUNT(*) FROM player_answers WHERE attempt_id = ? AND is_correct = 0');
    $stmt->execute([$attemptId]);
    $points -= ($case['escape'] ? 20 : 10) * (int) $stmt->fetchColumn();

    // − 100 για κάθε λάθος κατηγορία
    $stmt = db()->prepare('SELECT COUNT(*) FROM accusations WHERE attempt_id = ? AND is_correct = 0');
    $stmt->execute([$attemptId]);
    $points -= 100 * (int) $stmt->fetchColumn();

    // Κατά τη διάρκεια μπορεί να είναι αρνητικό (π.χ. hint πριν από τον πρώτο γρίφο).

    return $points;
}

/** Δευτερόλεπτα παιχνιδιού: ό,τι μαζεύτηκε + το τρέχον κομμάτι (αν δεν είναι σε παύση) */
function attempt_seconds(int $attemptId): int
{
    $stmt = db()->prepare(
        'SELECT elapsed_seconds + COALESCE(TIMESTAMPDIFF(SECOND, resumed_at, NOW()), 0)
           FROM game_attempts WHERE id = ?'
    );
    $stmt->execute([$attemptId]);
    return (int) $stmt->fetchColumn();
}

/**
 * Η συνεδρία της προσπάθειας (#96), για παίκτη που μπήκε με κωδικό: status και extra_minutes. Αλλιώς null.
 * Μία φορά ανά φόρτωση σελίδας (static), γιατί τη ζητάνε και το load_play και το enter_game.
 */
function attempt_session(int $attemptId): ?array
{
    static $cache = [];
    if (!array_key_exists($attemptId, $cache)) {
        $stmt = db()->prepare(
            'SELECT gs.id, gs.status, gs.extra_minutes
               FROM game_attempts ga
               JOIN participants p   ON p.id = ga.participant_id
               JOIN game_sessions gs ON gs.id = p.session_id
              WHERE ga.id = ?'
        );
        $stmt->execute([$attemptId]);
        $cache[$attemptId] = $stmt->fetch() ?: null;
    }
    return $cache[$attemptId];
}

/** Τα έξτρα λεπτά που έδωσε ο Συγγραφέας στη συνεδρία (0 εκτός συνεδρίας) */
function attempt_extra_minutes(int $attemptId): int
{
    return (int) (attempt_session($attemptId)['extra_minutes'] ?? 0);
}

/** Τέλος χρόνου: η προσπάθεια λήγει ως «Ανεξιχνίαστη», με 0 πόντους (7-pontoi.md) */
function fail_attempt(int $attemptId, int $seconds): void
{
    $stmt = db()->prepare(
        "UPDATE game_attempts
            SET status = 'failed', ended_at = NOW(), elapsed_seconds = ?, resumed_at = NULL, score = 0
          WHERE id = ? AND status = 'in_progress'"
    );
    $stmt->execute([$seconds, $attemptId]);
}

/** Παύση: ό,τι παίχτηκε στο τρέχον κομμάτι μπαίνει στο elapsed_seconds και ο χρόνος σταματά */
function pause_attempt(int $attemptId): void
{
    $stmt = db()->prepare(
        "UPDATE game_attempts
            SET elapsed_seconds = elapsed_seconds + TIMESTAMPDIFF(SECOND, resumed_at, NOW()),
                resumed_at = NULL
          WHERE id = ? AND resumed_at IS NOT NULL AND status = 'in_progress'"
    );
    $stmt->execute([$attemptId]);
}

/** Συνέχεια: νέο κομμάτι παιχνιδιού από τώρα (μόνο αν ήταν σε παύση) */
function resume_attempt(int $attemptId): void
{
    $stmt = db()->prepare(
        "UPDATE game_attempts SET resumed_at = NOW()
          WHERE id = ? AND resumed_at IS NULL AND status = 'in_progress'"
    );
    $stmt->execute([$attemptId]);
}

/**
 * Ξαναπαίξιμο (ΠΑ-18 · #102): τι έχει κάνει ο χρήστης σε αυτή την υπόθεση.
 * 'played': πόσες προσπάθειες έκλεισαν · 'best': η καλύτερη λυμένη (score, seconds) ή null.
 * Στην κατάταξη μετράει μόνο η καλύτερη (load_scenario_leaders, leaderboard.php), άρα το ξαναπαίξιμο δεν τη «γεμίζει».
 */
function case_history(int $scenarioId, int $userId): array
{
    $stmt = db()->prepare(
        "SELECT COUNT(*) AS played,
                MAX(status = 'completed') AS solved
           FROM game_attempts
          WHERE scenario_id = ? AND user_id = ? AND status <> 'in_progress'"
    );
    $stmt->execute([$scenarioId, $userId]);
    $row = $stmt->fetch();

    $best = null;
    if ((int) $row['solved'] === 1) {
        $stmt = db()->prepare(
            "SELECT score, elapsed_seconds AS seconds
               FROM game_attempts
              WHERE scenario_id = ? AND user_id = ? AND status = 'completed'
              ORDER BY score DESC, elapsed_seconds ASC
              LIMIT 1"
        );
        $stmt->execute([$scenarioId, $userId]);
        $b    = $stmt->fetch();
        $best = ['score' => (int) $b['score'], 'seconds' => (int) $b['seconds']];
    }
    return ['played' => (int) $row['played'], 'best' => $best];
}

/**
 * Επανάληψη (#196): ο παίκτης έχει ήδη ολοκληρώσει (λύσει ή όχι) αυτή την υπόθεση σε προηγούμενη
 * προσπάθεια, άρα ξέρει τις απαντήσεις. Μετράει μόνο η πρώτη φορά· η επανάληψη παίζεται χωρίς πόντους
 * και χωρίς θέση στην κατάταξη, όπως η «Δοκιμή» του δημιουργού (ΚΟ-05).
 * Οι παίκτες συνεδρίας (χωρίς λογαριασμό) δεν επηρεάζονται.
 */
function attempt_is_replay(int $attemptId): bool
{
    $stmt = db()->prepare(
        "SELECT 1
           FROM game_attempts cur
           JOIN game_attempts prev
             ON prev.user_id = cur.user_id
            AND prev.scenario_id = cur.scenario_id
            AND prev.id < cur.id
            AND prev.status IN ('completed', 'failed')
          WHERE cur.id = ? AND cur.user_id IS NOT NULL
          LIMIT 1"
    );
    $stmt->execute([$attemptId]);

    return (bool) $stmt->fetchColumn();
}

/**
 * «Ξεκίνα από την αρχή» (ΠΑ-18): η ανοιχτή προσπάθεια κλείνει ως εγκαταλειμμένη ('abandoned'),
 * με όσο χρόνο έπαιξε. Δεν μετράει πουθενά (ούτε στην κατάταξη ούτε ως «ανεξιχνίαστη»).
 */
function abandon_attempt(int $attemptId): void
{
    $stmt = db()->prepare(
        "UPDATE game_attempts
            SET elapsed_seconds = elapsed_seconds + COALESCE(TIMESTAMPDIFF(SECOND, resumed_at, NOW()), 0),
                resumed_at = NULL, status = 'abandoned', ended_at = NOW()
          WHERE id = ? AND status = 'in_progress'"
    );
    $stmt->execute([$attemptId]);
}

/* ---------- Σημειωματάριο (ΠΑ-21 · #102): μία σελίδα σημειώσεων ανά προσπάθεια ---------- */

/** Πόσοι χαρακτήρες χωράνε στο σημειωματάριο */
const NOTES_MAX = 5000;

/** Οι σημειώσεις της προσπάθειας ('' αν δεν έγραψε ακόμα) */
function load_notes(int $attemptId): string
{
    $stmt = db()->prepare('SELECT note_text FROM player_notes WHERE attempt_id = ? ORDER BY id DESC LIMIT 1');
    $stmt->execute([$attemptId]);
    return (string) ($stmt->fetchColumn() ?: '');
}

/** Αποθήκευση: ενημερώνει τη σελίδα της προσπάθειας, ή τη φτιάχνει την πρώτη φορά */
function save_notes(int $attemptId, string $text): void
{
    $text = mb_substr($text, 0, NOTES_MAX);
    $stmt = db()->prepare('UPDATE player_notes SET note_text = ? WHERE attempt_id = ?');
    $stmt->execute([$text, $attemptId]);
    if ($stmt->rowCount() === 0) {
        // 0 γραμμές: ή δεν υπάρχει ακόμα, ή το κείμενο είναι ίδιο (η MySQL δεν μετράει «αλλαγή» χωρίς διαφορά)
        $exists = db()->prepare('SELECT 1 FROM player_notes WHERE attempt_id = ?');
        $exists->execute([$attemptId]);
        if (!$exists->fetchColumn()) {
            $stmt = db()->prepare('INSERT INTO player_notes (attempt_id, note_text) VALUES (?, ?)');
            $stmt->execute([$attemptId, $text]);
        }
    }
}

/** Η ανοιχτή (in_progress) προσπάθεια του χρήστη για την υπόθεση, ή null (ΠΑ-05) */
function find_open_attempt(int $scenarioId, int $userId): ?int
{
    $stmt = db()->prepare(
        "SELECT id FROM game_attempts
          WHERE scenario_id = ? AND user_id = ? AND status = 'in_progress'
          ORDER BY id DESC LIMIT 1"
    );
    $stmt->execute([$scenarioId, $userId]);
    $id = $stmt->fetchColumn();
    return $id === false ? null : (int) $id;
}

/** Τα στοιχεία της μπάρας του παιχνιδιού (game-header.php), από την κατάσταση της προσπάθειας */
function game_bar(array $case): array
{
    $play     = $case['play'];
    // Τα hints είναι του ενεργού γρίφου· αν λύθηκαν όλοι (π.χ. στην κατηγορία), δεν υπάρχουν
    $current  = $play['current'] !== null ? $case['evidence'][$play['current']] : null;
    $hintsMax = $current ? count($current['hints']) : 0;

    return [
        'title'      => $case['title'],
        'found'      => count($play['solved']),
        'total'      => count($case['evidence']),
        'hints_left' => $hintsMax - $play['hints_open'],
        'hints_max'  => $hintsMax,
        'seconds'    => $play['seconds'],
        'limit'      => $play['limit'],
        'points'     => $play['points'],
        'practice'   => $play['practice'],
        'practice_label' => $play['replay'] ? 'Επανάληψη' : 'Δοκιμή',   // #196
        'session'    => $play['session'],
        'page'       => $_SESSION['game_page'] ?? '',     // ο κωδικός αυτού του ανοίγματος σελίδας (game-timer.js)
    ];
}

/**
 * Κοινή αρχή για τις οθόνες του παιχνιδιού (play, accuse): βρίσκει την προσπάθεια, χειρίζεται
 * παύση/συνέχεια, φορτώνει την κατάσταση στο $case['play'] και κλείνει την προσπάθεια αν τελείωσε ο χρόνος.
 * &$case: η συνάρτηση αλλάζει τον πίνακα της σελίδας (βάζει το 'play'). Επιστρέφει το id της προσπάθειας.
 */
function enter_game(array &$case): int
{
    // Από το session, αλλιώς από τη βάση (ΠΑ-05: γύρισε άλλη μέρα, με νέο session)
    $attemptId = $_SESSION['attempts'][$case['id']]
        ?? (current_user() ? find_open_attempt($case['id'], (int) current_user()['id']) : null);

    // Χωρίς ανοιχτή προσπάθεια (π.χ. άνοιξε τη σελίδα κατευθείαν) → πίσω στον φάκελο
    if ($attemptId === null) {
        redirect('backend/pages/game/intro.php?id=' . $case['id']);
    }
    $attemptId = (int) $attemptId;
    $_SESSION['attempts'][$case['id']] = $attemptId;

    // Παύση / Συνέχεια από το κουμπί ❚❚ (game-timer.js), ή παύση όταν ο παίκτης φεύγει από τη σελίδα.
    // Το 'page' λέει από ποιο άνοιγμα σελίδας ήρθε. Όταν πάει από το play στην κατηγορία (ή F5), η «παύση»
    // της παλιάς σελίδας μπορεί να φτάσει ΜΕΤΑ το άνοιγμα της νέας· τότε την αγνοούμε, αλλιώς ο χρόνος
    // θα σταματούσε ενώ ο παίκτης παίζει
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && (isset($_POST['pause']) || isset($_POST['resume']))) {
        $samePage = ($_POST['page'] ?? '') === ($_SESSION['game_page'] ?? null);
        if ($samePage) {
            isset($_POST['pause']) ? pause_attempt($attemptId) : resume_attempt($attemptId);
        }

        if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch') {
            json_response(['seconds' => attempt_seconds($attemptId)]);
        }
        redirect('backend/pages/catalog.php');
    }

    // Ο παίκτης είναι στη σελίδα: ο χρόνος τρέχει (αν ήταν σε παύση, συνεχίζει από εκεί)
    // Κάθε άνοιγμα σελίδας παίρνει δικό του κωδικό (βλ. παραπάνω)
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') {
        resume_attempt($attemptId);
        $_SESSION['game_page'] = bin2hex(random_bytes(8));
    }

    // Η κατάσταση από τη βάση
    $case['play'] = load_play($case, $attemptId);

    // Ο Συγγραφέας τερμάτισε τη συνεδρία (#96): η προσπάθεια έκλεισε ήδη (end_session) → στο αποτέλεσμα
    if ((attempt_session($attemptId)['status'] ?? '') === 'finished') {
        fail_attempt($attemptId, min($case['play']['seconds'], $case['play']['limit']));   // αν πρόλαβε να μείνει ανοιχτή
        unset($_SESSION['attempts'][$case['id']]);
        $_SESSION['last_attempt'][$case['id']] = $attemptId;
        redirect('backend/pages/game/unsolved.php?id=' . $case['id']);
    }

    // Τελείωσε ο χρόνος (ΠΑ-03) → η υπόθεση μένει ανεξιχνίαστη
    if ($case['play']['seconds'] >= $case['play']['limit']) {
        fail_attempt($attemptId, $case['play']['limit']);
        unset($_SESSION['attempts'][$case['id']]);          // η προσπάθεια έκλεισε
        $_SESSION['last_attempt'][$case['id']] = $attemptId;   // για την οθόνη «Ανεξιχνίαστη»
        redirect('backend/pages/game/unsolved.php?id=' . $case['id']);
    }

    return $attemptId;
}

/** Πόσες κατηγορίες έχει κάνει ο παίκτης σε αυτή την προσπάθεια */
function accusations_used(int $attemptId): int
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM accusations WHERE attempt_id = ?');
    $stmt->execute([$attemptId]);
    return (int) $stmt->fetchColumn();
}

/**
 * Καταγράφει μια κατηγορία και επιστρέφει αν ήταν σωστή.
 * Σωστή = σωστός ύποπτος ΚΑΙ ακριβώς τα στοιχεία-απόδειξη (7-pontoi.md).
 * $suspectIndex: θέση στο $case['suspects'] · $picked: θέσεις στο $case['evidence']
 */
function save_accusation(int $attemptId, array $case, int $suspectIndex, array $picked): bool
{
    $suspect = $case['suspects'][$suspectIndex];
    $proof   = $case['proof'];
    sort($picked);                                       // ίδια σειρά, για να συγκρίνονται
    sort($proof);
    $ok = $suspect['guilty'] && $picked === $proof;

    // Η κατηγορία (ύποπτος με το id του στη βάση, όχι τη θέση του)
    $stmt = db()->prepare('INSERT INTO accusations (attempt_id, suspect_id, is_correct) VALUES (?, ?, ?)');
    $stmt->execute([$attemptId, $suspect['id'], (int) $ok]);
    $accusationId = (int) db()->lastInsertId();

    // Τα στοιχεία που διάλεξε (κι αυτά με το id τους)
    $stmt = db()->prepare('INSERT INTO accusation_evidence (accusation_id, evidence_id) VALUES (?, ?)');
    foreach ($picked as $j) {
        $stmt->execute([$accusationId, $case['evidence'][$j]['id']]);
    }

    // Λάθος κατηγορία = ένα λάθος (game_attempts.mistake_count, 7-pontoi.md)
    if (!$ok) {
        $stmt = db()->prepare('UPDATE game_attempts SET mistake_count = mistake_count + 1 WHERE id = ?');
        $stmt->execute([$attemptId]);
    }
    return $ok;
}

/**
 * Τελικό σκορ μιας σωστής κατηγορίας (7-pontoi.md).
 * $case['play']['points']: οι πόντοι της μπάρας (γρίφοι − hints − λάθη − λάθος κατηγορίες).
 */
function final_score(array $case, int $seconds): int
{
    $points  = $case['play']['points'];
    if ($case['escape']) {
        $points += 300;                                  // απόδραση: άνοιξαν όλα τα λουκέτα
    } else {
        $points += 50 * count($case['proof']);           // στοιχεία απόδειξης
        $points += 400;                                  // σωστή κατηγορία
    }

    // Μπόνους χρόνου: έως 300, όσο πιο γρήγορα τόσο περισσότερο· ποτέ αρνητικό
    $limit   = $case['play']['limit'];                 // με τα έξτρα λεπτά της συνεδρίας (#96)
    $points += max(0, (int) round(300 * (1 - $seconds / $limit)));

    // Δυσκολία: εύκολη ×1 · μέτρια ×1,2 · δύσκολη ×1,5 (το $case['difficulty'] είναι 1, 2 ή 3)
    $multiplier = [1 => 1.0, 2 => 1.2, 3 => 1.5][$case['difficulty']] ?? 1.0;

    // Στη δεκάδα (1.006,8 → 1010) και όχι κάτω από 0
    $total = (int) round($points * $multiplier / 10) * 10;
    return max(0, $total);
}

/** Η υπόθεση λύθηκε: η προσπάθεια κλείνει με το σκορ και τον χρόνο της */
function finish_attempt(int $attemptId, int $score, int $seconds): void
{
    $stmt = db()->prepare(
        "UPDATE game_attempts
            SET status = 'completed', ended_at = NOW(), elapsed_seconds = ?, resumed_at = NULL, score = ?
          WHERE id = ? AND status = 'in_progress'"
    );
    $stmt->execute([$seconds, $score, $attemptId]);
}

/**
 * Τα αποτελέσματα μιας προσπάθειας που έκλεισε (οθόνες «Λύθηκε» / «Ανεξιχνίαστη»), στη μορφή του
 * 'result' του demo. Θέση: πόντοι ↓, χρόνος ↑, ένας ανά παίκτη, χωρίς τον δημιουργό (7-pontoi.md, ΚΟ-05).
 */
function load_result(array $case, int $attemptId): ?array
{
    $stmt = db()->prepare(
        'SELECT status, score, elapsed_seconds, mistake_count, user_id
           FROM game_attempts WHERE id = ? AND scenario_id = ?'
    );
    $stmt->execute([$attemptId, $case['id']]);
    $a = $stmt->fetch();
    if (!$a) {
        return null;
    }

    // Πόσα hints άνοιξε σε όλη την προσπάθεια
    $stmt = db()->prepare('SELECT COUNT(*) FROM used_hints WHERE attempt_id = ?');
    $stmt->execute([$attemptId]);
    $hints = (int) $stmt->fetchColumn();

    // Πόσοι γρίφοι (στο escape room: λουκέτα) λύθηκαν
    $stmt = db()->prepare("SELECT COUNT(*) FROM puzzle_progress WHERE attempt_id = ? AND status = 'solved'");
    $stmt->execute([$attemptId]);
    $solved = (int) $stmt->fetchColumn();

    $replay   = attempt_is_replay($attemptId);                // #196: ξαναπαίζει υπόθεση που έχει ολοκληρώσει
    $practice = $replay || (int) $a['user_id'] === $case['creator_id'];
    $guest    = $a['user_id'] === null;                   // παίκτης συνεδρίας (#87): η θέση του είναι στην κατάταξη της ομάδας (#96)

    // Πόσοι παίκτες έχουν λύσει την υπόθεση (χωρίς τον δημιουργό)
    $stmt = db()->prepare(
        "SELECT COUNT(DISTINCT ga.user_id)
           FROM game_attempts ga JOIN scenarios s ON s.id = ga.scenario_id
          WHERE ga.scenario_id = ? AND ga.status = 'completed' AND ga.user_id <> s.creator_id"
    );
    $stmt->execute([$case['id']]);
    $players = (int) $stmt->fetchColumn();

    // Θέση: πόσοι ΑΛΛΟΙ παίκτες έχουν καλύτερη λυμένη προσπάθεια (+1)
    $stmt = db()->prepare(
        "SELECT COUNT(DISTINCT ga.user_id)
           FROM game_attempts ga JOIN scenarios s ON s.id = ga.scenario_id
          WHERE ga.scenario_id = ? AND ga.status = 'completed' AND ga.user_id <> s.creator_id
            AND ga.user_id <> ?
            AND (ga.score > ? OR (ga.score = ? AND ga.elapsed_seconds < ?))"
    );
    $stmt->execute([$case['id'], $a['user_id'], $a['score'], $a['score'], $a['elapsed_seconds']]);
    $rank = (int) $stmt->fetchColumn() + 1;

    // Παίκτης συνεδρίας (#96): η θέση του στην ομάδα του, μόνο αν έλυσε (πόντοι ↓, χρόνος ↑)
    $session = $guest ? attempt_session($attemptId) : null;
    if ($session !== null) {
        $stmt = db()->prepare(
            "SELECT COUNT(*) AS players,
                    SUM(ga.id <> ? AND (ga.score > ? OR (ga.score = ? AND ga.elapsed_seconds < ?))) AS better
               FROM game_attempts ga
               JOIN participants p ON p.id = ga.participant_id
              WHERE p.session_id = ? AND ga.status = 'completed'"
        );
        $stmt->execute([$attemptId, $a['score'], $a['score'], $a['elapsed_seconds'], $session['id']]);
        $team    = $stmt->fetch();
        $players = (int) $team['players'];
        $rank    = $a['status'] === 'completed' ? (int) $team['better'] + 1 : null;
    }

    return [
        'status'   => $a['status'],
        'seconds'  => (int) $a['elapsed_seconds'],
        'points'   => (int) $a['score'],
        'hints'    => $hints,
        'mistakes' => (int) $a['mistake_count'],
        'rank'     => ($practice || ($guest && $session === null)) ? null : $rank,   // ο δημιουργός δεν έχει θέση· ο παίκτης συνεδρίας έχει στην ομάδα του
        'session'  => $session['id'] ?? null,            // #96: για το κουμπί «Κατάταξη συνεδρίας»
        'players'  => $players,
        'practice' => $practice,
        'practice_label' => $replay ? 'Επανάληψη' : 'Δοκιμή',   // #196
        'accusations' => accusations_used($attemptId),   // πόσες κατηγορίες έκανε
        'solved'   => $solved,                           // πόσοι γρίφοι / λουκέτα λύθηκαν
    ];
}

/**
 * Τα αποτελέσματα της προσπάθειας που μόλις έκλεισε, για την οθόνη με αυτό το $status.
 * Χωρίς προσπάθεια → στον φάκελο· με άλλο αποτέλεσμα → στη σωστή οθόνη.
 */
function require_result(array $case, string $status): array
{
    $attemptId = $_SESSION['last_attempt'][$case['id']] ?? null;
    $isEscape = $case['escape'];
    $result    = $attemptId !== null ? load_result($case, (int) $attemptId) : null;

    if ($result === null) {
        redirect('backend/pages/game/intro.php?id=' . $case['id']);
    }
    if ($result['status'] !== $status) {
        $page = $result['status'] === 'completed' ? ($case['escape'] ? 'escaped' : 'solved') : 'unsolved';
        redirect('backend/pages/game/' . $page . '.php?id=' . $case['id']);
    }
    return $result;
}

/**
 * Τα πραγματικά στοιχεία ενός εκθέματος για την οθόνη «Τι έμαθες»:
 * [ετικέτα, τιμή, διορθώθηκε;], μόνο όσα έχουν τιμή.
 */
function evidence_facts(array $row, array $fixedFields): array
{
    $labels = [
        'creator'     => 'Δημιουργός',
        'date_text'   => 'Χρονολογία',
        'place'       => 'Τόπος',
        'object_type' => 'Είδος',
        'museum'      => 'Μουσείο / Φορέας',
    ];
    $facts = [];
    foreach ($labels as $field => $label) {
        $value = trim((string) ($row[$field] ?? ''));
        if ($value !== '') {
            $facts[] = ['label' => $label, 'value' => $value, 'fixed' => in_array($field, $fixedFields, true)];
        }
    }
    return $facts;
}
