<?php
/**
 * Συνεδρίες παιχνιδιού (#85 · ΧΡ-24 – ΧΡ-31 · mockup 23).
 * Ο Συγγραφέας ανοίγει συνεδρία με ένα σενάριο, μοιράζεται τον κωδικό,
 * βλέπει τους συμμετέχοντες και αφαιρεί όποιον χρειάζεται.
 * Ο έλεγχος «ποιος είναι συνδεδεμένος» γίνεται στις σελίδες, πριν καλέσουν αυτές τις συναρτήσεις.
 */

/** Χαρακτήρες του κωδικού: χωρίς 0/O και 1/I, που μπερδεύονται όταν γράφονται από τον πίνακα */
const JOIN_CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
const JOIN_CODE_LENGTH   = 6;

/**
 * Τα σενάρια που μπορεί να διαλέξει ο Συγγραφέας για νέα συνεδρία:
 * τα δικά του δημοσιευμένα + τα δημόσια δημοσιευμένα των άλλων (π.χ. μια τάξη παίζει σενάριο άλλου εκπαιδευτικού)
 * + τα δικά του «σε έλεγχο», για να τα παίξει με την ομάδα του πριν την έγκριση (ΕΔ-20 · #106).
 * Τα πρόχειρα και τα ιδιωτικά των άλλων δεν εμφανίζονται. Πρώτα τα δικά του.
 */
function session_scenarios(int $creatorId): array
{
    $stmt = db()->prepare(
        "SELECT id, title, type, publication_status, (creator_id = ?) AS mine
           FROM scenarios
          WHERE (publication_status = 'published' AND (visibility = 'public' OR creator_id = ?))
             OR (publication_status = 'in_review' AND creator_id = ?)
          ORDER BY mine DESC, title ASC"
    );
    $stmt->execute([$creatorId, $creatorId, $creatorId]);

    return array_map(static fn(array $row): array => [
        'id'        => (int) $row['id'],
        'title'     => $row['title'],
        'type'      => $row['type'],
        'mine'      => (bool) $row['mine'],
        'in_review' => $row['publication_status'] === 'in_review',
    ], $stmt->fetchAll());
}

/** Νέος μοναδικός κωδικός συνεδρίας, π.χ. K7M42Q (αποθηκεύεται χωρίς κενό) */
function generate_join_code(): string
{
    $check = db()->prepare('SELECT 1 FROM game_sessions WHERE join_code = ?');
    $last  = strlen(JOIN_CODE_ALPHABET) - 1;

    do {
        $code = '';
        for ($i = 0; $i < JOIN_CODE_LENGTH; $i++) {
            $code .= JOIN_CODE_ALPHABET[random_int(0, $last)];   // random_int: κρυπτογραφικά τυχαίο
        }
        $check->execute([$code]);
    } while ($check->fetchColumn());                              // σπάνιο: υπάρχει ήδη → ξανά

    return $code;
}

/** Ο κωδικός για εμφάνιση, με κενό στη μέση: K7M42Q → K7M 42Q */
function format_join_code(string $code): string
{
    return substr($code, 0, 3) . ' ' . substr($code, 3);
}

/**
 * Νέα συνεδρία (ΧΡ-24 – ΧΡ-26). Επιστρέφει το id της.
 * Το σενάριο πρέπει να είναι ένα από τα επιτρεπτά (session_scenarios), ώστε κανείς
 * να μη στείλει με το χέρι το id ενός πρόχειρου ή ιδιωτικού σεναρίου άλλου.
 */
function create_session(int $creatorId, int $scenarioId, string $name): int
{
    $allowed = array_column(session_scenarios($creatorId), 'id');
    if (!in_array($scenarioId, $allowed, true)) {
        throw new InvalidArgumentException('Το σενάριο δεν είναι διαθέσιμο για συνεδρία.');
    }

    $stmt = db()->prepare(
        'INSERT INTO game_sessions (scenario_id, creator_id, name, join_code) VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([$scenarioId, $creatorId, $name, generate_join_code()]);

    return (int) db()->lastInsertId();
}

/** Οι συνεδρίες του Συγγραφέα (ΧΡ-27), με τον τίτλο του σεναρίου και το πλήθος των συμμετεχόντων. Πρώτα οι νεότερες. */
function creator_sessions(int $creatorId): array
{
    $stmt = db()->prepare(
        'SELECT gs.id, gs.name, gs.join_code, gs.status, gs.created_at,
                s.id AS scenario_id, s.title AS scenario_title, s.type AS scenario_type,
                COUNT(p.id) AS participants
           FROM game_sessions gs
           JOIN scenarios s          ON s.id = gs.scenario_id
           LEFT JOIN participants p  ON p.session_id = gs.id
          WHERE gs.creator_id = ?
          GROUP BY gs.id
          ORDER BY gs.created_at DESC, gs.id DESC'
    );
    $stmt->execute([$creatorId]);

    return $stmt->fetchAll();
}

/** Μία συνεδρία, ΜΟΝΟ αν ανήκει στον Συγγραφέα (ΧΡ-31: διαχειρίζεται μόνο τις δικές του). Αλλιώς null. */
function load_own_session(int $sessionId, int $creatorId): ?array
{
    $stmt = db()->prepare(
        'SELECT gs.id, gs.name, gs.join_code, gs.status, gs.created_at, gs.started_at, UNIX_TIMESTAMP(gs.started_at) AS started_ts, gs.extra_minutes,
                s.id AS scenario_id, s.title AS scenario_title, s.type AS scenario_type, s.duration
           FROM game_sessions gs
           JOIN scenarios s ON s.id = gs.scenario_id
          WHERE gs.id = ? AND gs.creator_id = ?'
    );
    $stmt->execute([$sessionId, $creatorId]);

    return $stmt->fetch() ?: null;
}

/** Οι συμμετέχοντες μιας συνεδρίας (ΧΡ-28), με τη σειρά που μπήκαν */
function session_participants(int $sessionId): array
{
    $stmt = db()->prepare(
        'SELECT id, nickname, joined_at
           FROM participants
          WHERE session_id = ?
          ORDER BY joined_at ASC, id ASC'
    );
    $stmt->execute([$sessionId]);

    return $stmt->fetchAll();
}

/**
 * Αφαίρεση συμμετέχοντα (ΧΡ-29). Το session_id στο WHERE εξασφαλίζει ότι ο συμμετέχων
 * ανήκει όντως σε αυτή τη συνεδρία. Οι προσπάθειές του σβήνονται μαζί του (ON DELETE CASCADE).
 */
function remove_participant(int $sessionId, int $participantId): bool
{
    $stmt = db()->prepare('DELETE FROM participants WHERE id = ? AND session_id = ?');
    $stmt->execute([$participantId, $sessionId]);

    return $stmt->rowCount() === 1;
}

/** Το CSRF token της φόρμας (ένα ανά session χρήστη) */
function session_csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Ελέγχει το CSRF token που ήρθε με τη φόρμα */
function session_csrf_ok(): bool
{
    $posted = $_POST['csrf_token'] ?? '';
    return is_string($posted) && $posted !== '' && hash_equals(session_csrf_token(), $posted);
}

/**
 * Οι στήλες του πίνακα «Πρόοδος ομάδας» (mockup 23): ένα στοιχείο ανά στήλη, με τη σειρά του παιχνιδιού,
 * και στο μυστήριο φόνου στο τέλος η «Κατηγορία». Η πρόοδος ανά παίκτη: session_progress() (#96).
 */
function session_columns(int $scenarioId, string $type): array
{
    $stmt = db()->prepare('SELECT description FROM evidence WHERE scenario_id = ? ORDER BY position ASC, id ASC');
    $stmt->execute([$scenarioId]);

    $columns = array_map(
        static fn(string $label): string => mb_strimwidth($label, 0, 18, '…'),   // σύντομος τίτλος για την επικεφαλίδα
        $stmt->fetchAll(PDO::FETCH_COLUMN)
    );
    if ($type !== 'escape_room') {
        $columns[] = 'Κατηγορία';
    }
    return $columns;
}

/**
 * Έναρξη συνεδρίας: από «αναμονή» σε «ζωντανά». Από εδώ μετράει ο χρόνος για όλους.
 * Μόνο μία φορά (status = 'waiting') και μόνο ο Συγγραφέας της.
 */
function start_session(int $sessionId, int $creatorId): bool
{
    $stmt = db()->prepare(
        "UPDATE game_sessions SET status = 'active', started_at = NOW()
          WHERE id = ? AND creator_id = ? AND status = 'waiting'"
    );
    $stmt->execute([$sessionId, $creatorId]);

    return $stmt->rowCount() === 1;
}

/* =========================================================
   Είσοδος επισκέπτη με κωδικό (#87 · ΧΡ-53 – ΧΡ-55 · mockups 02, 03)
   ========================================================= */

/** Ο κωδικός όπως τον γράφει ο παίκτης («k7m 42q», «K7M-42Q») → όπως είναι στη βάση («K7M42Q») */
function normalize_join_code(string $code): string
{
    return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code));
}

/** Η συνεδρία με αυτόν τον κωδικό, μαζί με το σενάριο, ή null */
function find_session_by_code(string $code): ?array
{
    $code = normalize_join_code($code);
    if ($code === '') {
        return null;
    }
    $stmt = db()->prepare(
        'SELECT gs.id, gs.name, gs.join_code, gs.status, gs.scenario_id,
                s.title AS scenario_title,
                (SELECT COUNT(*) FROM participants p WHERE p.session_id = gs.id) AS participants
           FROM game_sessions gs
           JOIN scenarios s ON s.id = gs.scenario_id
          WHERE gs.join_code = ?'
    );
    $stmt->execute([$code]);

    return $stmt->fetch() ?: null;
}

/** Δέχεται ακόμα παίκτες; Όχι όταν ο Συγγραφέας κλείδωσε την είσοδο ή τελείωσε (#96) */
function session_is_open(array $session): bool
{
    return in_array($session['status'], ['waiting', 'active'], true);
}

/**
 * Ο παίκτης μπαίνει στη συνεδρία με ψευδώνυμο (ΧΡ-53, ΧΡ-54). Επιστρέφει το id του συμμετέχοντα.
 * Αν το ψευδώνυμο υπάρχει ήδη στη συνεδρία, InvalidArgumentException (το UNIQUE(session_id, nickname) της βάσης).
 */
function join_session(int $sessionId, string $nickname, ?int $userId): int
{
    try {
        $stmt = db()->prepare('INSERT INTO participants (session_id, user_id, nickname) VALUES (?, ?, ?)');
        $stmt->execute([$sessionId, $userId, $nickname]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {                    // διπλή εγγραφή: το ψευδώνυμο είναι πιασμένο
            throw new InvalidArgumentException('nickname_taken');
        }
        throw $e;
    }
    return (int) db()->lastInsertId();
}

/**
 * Ο παίκτης που μπήκε με κωδικό σε αυτό το session του browser, ή null.
 * Ξαναδιαβάζεται από τη βάση: αν ο Συγγραφέας τον αφαίρεσε (ΧΡ-29), δεν υπάρχει πια.
 */
function current_guest(): ?array
{
    $participantId = (int) ($_SESSION['guest']['participant_id'] ?? 0);
    if ($participantId === 0) {
        return null;
    }
    $stmt = db()->prepare(
        'SELECT p.id AS participant_id, p.nickname, gs.id AS session_id, gs.name AS session_name,
                gs.status, gs.scenario_id,
                (SELECT COUNT(*) FROM participants p2 WHERE p2.session_id = gs.id) AS participants
           FROM participants p
           JOIN game_sessions gs ON gs.id = p.session_id
          WHERE p.id = ?'
    );
    $stmt->execute([$participantId]);
    $guest = $stmt->fetch();

    if (!$guest) {
        unset($_SESSION['guest']);
        return null;
    }
    return $guest;
}

/**
 * Η προσπάθεια του παίκτη της συνεδρίας: η υπάρχουσα (ανοιχτή ή κλεισμένη), αλλιώς νέα.
 * Σε συνεδρία ο παίκτης παίζει ΜΙΑ φορά (#96): αλλιώς θα ξανάπαιζε για καλύτερη θέση στην κατάταξη.
 */
function guest_attempt(int $scenarioId, int $participantId): int
{
    $existing = participant_attempt($participantId);
    if ($existing !== null) {
        return (int) $existing['id'];
    }

    $stmt = db()->prepare('INSERT INTO game_attempts (scenario_id, participant_id, resumed_at) VALUES (?, ?, NOW())');
    $stmt->execute([$scenarioId, $participantId]);

    return (int) db()->lastInsertId();
}

/** Η προσπάθεια (id, status) του συμμετέχοντα, ή null αν δεν έχει ξεκινήσει */
function participant_attempt(int $participantId): ?array
{
    $stmt = db()->prepare('SELECT id, status FROM game_attempts WHERE participant_id = ? ORDER BY id DESC LIMIT 1');
    $stmt->execute([$participantId]);

    return $stmt->fetch() ?: null;
}

/* =========================================================
   Ζωντανή συνεδρία (#96 · ΧΡ-57, ΧΡ-58, ΧΡ-69, ΠΑ-20 · mockups 23, 15)
   ========================================================= */

/** Η κατάσταση της συνεδρίας όπως γράφεται στη μπάρα */
const SESSION_STATUS_LABELS = ['waiting' => 'ΑΝΑΜΟΝΗ', 'active' => 'ΖΩΝΤΑΝΑ', 'locked' => 'ΖΩΝΤΑΝΑ · ΚΛΕΙΣΤΗ ΕΙΣΟΔΟΣ', 'finished' => 'ΤΕΛΟΣ'];

/**
 * Πότε λήγει ο χρόνος (σε ms για τη JS): έναρξη + διάρκεια σεναρίου + έξτρα λεπτά. null αν δεν τρέχει.
 * Το UNIX_TIMESTAMP το δίνει η MySQL (load_own_session), για να μη μετράει η διαφορά ζώνης ώρας PHP/MySQL.
 */
function session_ends_at(array $session): ?int
{
    if (!in_array($session['status'], ['active', 'locked'], true) || !$session['started_ts']) {
        return null;
    }
    return ((int) $session['started_ts'] + ((int) $session['duration'] + (int) $session['extra_minutes']) * 60) * 1000;
}

/** Μετά από τόσα δευτερόλεπτα στον ίδιο γρίφο, ο παίκτης φαίνεται «κολλημένος» (πορτοκαλί) */
const SESSION_STUCK_SECONDS = 180;

/**
 * Κλείδωμα / ξεκλείδωμα της εισόδου (ΧΡ-57). Κλειδωμένη: δεν μπαίνουν νέοι παίκτες,
 * όσοι είναι ήδη μέσα συνεχίζουν κανονικά (και μπορούν ακόμα να ξεκινήσουν).
 * Μόνο σε ζωντανή συνεδρία (active ↔ locked).
 */
function lock_session(int $sessionId, int $creatorId, bool $lock): bool
{
    [$from, $to] = $lock ? ['active', 'locked'] : ['locked', 'active'];
    $stmt = db()->prepare('UPDATE game_sessions SET status = ? WHERE id = ? AND creator_id = ? AND status = ?');
    $stmt->execute([$to, $sessionId, $creatorId, $from]);

    return $stmt->rowCount() === 1;
}

/** Επιπλέον λεπτά σε όλους (ΧΡ-58): μετράνε στη μπάρα του Συγγραφέα και στο όριο κάθε παίκτη */
function add_session_minutes(int $sessionId, int $creatorId, int $minutes): bool
{
    $stmt = db()->prepare(
        "UPDATE game_sessions SET extra_minutes = extra_minutes + ?
          WHERE id = ? AND creator_id = ? AND status IN ('active', 'locked')"
    );
    $stmt->execute([$minutes, $sessionId, $creatorId]);

    return $stmt->rowCount() === 1;
}

/**
 * Τέλος συνεδρίας (ΧΡ-69). Όσοι παίζουν ακόμα σταματούν: η προσπάθειά τους κλείνει ως «Ανεξιχνίαστη»,
 * με τον χρόνο που έπαιξαν και 0 πόντους (όπως όταν τελειώνει ο χρόνος, 7-pontoi.md).
 */
function end_session(int $sessionId, int $creatorId): bool
{
    $pdo = db();
    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        "UPDATE game_sessions SET status = 'finished', ended_at = NOW()
          WHERE id = ? AND creator_id = ? AND status IN ('active', 'locked')"
    );
    $stmt->execute([$sessionId, $creatorId]);
    if ($stmt->rowCount() !== 1) {
        $pdo->rollBack();
        return false;
    }

    $stmt = $pdo->prepare(
        "UPDATE game_attempts ga
           JOIN participants p ON p.id = ga.participant_id
            SET ga.elapsed_seconds = ga.elapsed_seconds + COALESCE(TIMESTAMPDIFF(SECOND, ga.resumed_at, NOW()), 0),
                ga.resumed_at = NULL, ga.status = 'failed', ga.ended_at = NOW(), ga.score = 0
          WHERE p.session_id = ? AND ga.status = 'in_progress'"
    );
    $stmt->execute([$sessionId]);

    $pdo->commit();
    return true;
}

/**
 * Διαγραφή συνεδρίας από τον Συγγραφέα της. Μόνο όταν δεν παίζεται: σε αναμονή ή ολοκληρωμένη.
 * Μια ζωντανή (active/locked) πρέπει πρώτα να τερματιστεί. Μαζί σβήνονται οι συμμετοχές και οι
 * προσπάθειές τους (ON DELETE CASCADE), οπότε φεύγουν και από τις κατατάξεις.
 */
function delete_session(int $sessionId, int $creatorId): bool
{
    $stmt = db()->prepare(
        "DELETE FROM game_sessions WHERE id = ? AND creator_id = ? AND status IN ('waiting', 'finished')"
    );
    $stmt->execute([$sessionId, $creatorId]);

    return $stmt->rowCount() === 1;
}

/**
 * Η πρόοδος κάθε παίκτη για τον πίνακα «Πρόοδος ομάδας» (mockup 23).
 * Για κάθε συμμετέχοντα: ένα κελί ανά στοιχείο (+ «Κατηγορία» στο μυστήριο) και η κατάσταση στο τέλος.
 *   κελί:  'done' ✓ · 'current' ο γρίφος που λύνει τώρα · 'stuck' ίδιος, πάνω από 3' · 'wrong' ✕ · 'todo'
 *   misses: [θέση στήλης => λάθος απαντήσεις] για τον γρίφο που λύνει τώρα (ο εκπαιδευτικός βλέπει ποιος δυσκολεύεται)
 *   state: ['label' => 'ΛΥΘΗΚΕ', 'tone' => 'solved'] κ.λπ.
 */
function session_progress(array $session): array
{
    $scenarioId = (int) $session['scenario_id'];
    $mystery    = $session['scenario_type'] !== 'escape_room';

    // Ο γρίφος κάθε στοιχείου, με τη σειρά του παιχνιδιού (όπως στο load_case)
    $stmt = db()->prepare(
        'SELECT e.id, pu.puzzle_id
           FROM evidence e
           JOIN puzzle_unlocks pu ON pu.evidence_id = e.id
          WHERE e.scenario_id = ?
          ORDER BY e.position ASC, e.id ASC'
    );
    $stmt->execute([$scenarioId]);
    $puzzles = array_map('intval', array_column($stmt->fetchAll(), 'puzzle_id'));

    // Μία γραμμή ανά συμμετέχοντα, με την προσπάθειά του (αν ξεκίνησε) και τον τελευταίο λυμένο γρίφο
    $stmt = db()->prepare(
        "SELECT p.id, p.nickname, ga.id AS attempt_id, ga.status,
                TIMESTAMPDIFF(SECOND,
                    COALESCE((SELECT MAX(pp.solved_at) FROM puzzle_progress pp
                               WHERE pp.attempt_id = ga.id AND pp.status = 'solved'), ga.started_at),
                    NOW()) AS idle_seconds,
                (SELECT ac.is_correct FROM accusations ac WHERE ac.attempt_id = ga.id
                  ORDER BY ac.id DESC LIMIT 1) AS last_accusation
           FROM participants p
           LEFT JOIN game_attempts ga ON ga.id = (SELECT MAX(g2.id) FROM game_attempts g2 WHERE g2.participant_id = p.id)
          WHERE p.session_id = ?
          ORDER BY p.joined_at ASC, p.id ASC"
    );
    $stmt->execute([(int) $session['id']]);
    $players = $stmt->fetchAll();

    // Οι λυμένοι γρίφοι όλων, με ένα ερώτημα: [attempt_id => [puzzle_id, …]]
    $solved = [];
    $stmt = db()->prepare(
        "SELECT pp.attempt_id, pp.puzzle_id
           FROM puzzle_progress pp
           JOIN game_attempts ga ON ga.id = pp.attempt_id
           JOIN participants p   ON p.id = ga.participant_id
          WHERE p.session_id = ? AND pp.status = 'solved'"
    );
    $stmt->execute([(int) $session['id']]);
    foreach ($stmt->fetchAll() as $r) {
        $solved[(int) $r['attempt_id']][] = (int) $r['puzzle_id'];
    }

    // Οι λάθος απαντήσεις ανά γρίφο: [attempt_id => [puzzle_id => πόσες]] (για το κόκκινο ② στον κύκλο)
    $misses = [];
    $stmt = db()->prepare(
        "SELECT pa.attempt_id, pa.puzzle_id, COUNT(*) AS wrong
           FROM player_answers pa
           JOIN game_attempts ga ON ga.id = pa.attempt_id
           JOIN participants p   ON p.id = ga.participant_id
          WHERE p.session_id = ? AND pa.is_correct = 0
          GROUP BY pa.attempt_id, pa.puzzle_id"
    );
    $stmt->execute([(int) $session['id']]);
    foreach ($stmt->fetchAll() as $r) {
        $misses[(int) $r['attempt_id']][(int) $r['puzzle_id']] = (int) $r['wrong'];
    }

    $rows = [];
    foreach ($players as $pl) {
        $attemptId = $pl['attempt_id'] !== null ? (int) $pl['attempt_id'] : null;
        $done      = $solved[$attemptId] ?? [];
        $playing   = $pl['status'] === 'in_progress';
        $stuck     = $playing && (int) $pl['idle_seconds'] >= SESSION_STUCK_SECONDS;

        $cells   = [];
        $wrong   = [];                                     // θέση στήλης => λάθος απαντήσεις στον γρίφο που λύνει τώρα
        $current = true;                                   // ο πρώτος άλυτος είναι αυτός που λύνει τώρα
        foreach ($puzzles as $puzzleId) {
            if (in_array($puzzleId, $done, true)) {
                $cells[] = 'done';
            } elseif ($playing && $current) {
                $cells[] = $stuck ? 'stuck' : 'current';
                $wrong[count($cells) - 1] = $misses[$attemptId][$puzzleId] ?? 0;
                $current = false;
            } else {
                $cells[] = 'todo';
                $current = false;
            }
        }
        if ($mystery) {
            if ($pl['status'] === 'completed') {
                $cells[] = 'done';                         // σωστή κατηγορία
            } elseif ($pl['last_accusation'] !== null && !(int) $pl['last_accusation']) {
                $cells[] = 'wrong';                        // η τελευταία κατηγορία ήταν λάθος
            } elseif ($playing && $current) {
                $cells[] = $stuck ? 'stuck' : 'current';   // έλυσε όλους τους γρίφους: διαλέγει δράστη
            } else {
                $cells[] = 'todo';
            }
        }

        // Η κατάσταση στο τέλος της γραμμής
        if ($attemptId === null) {
            $state = ['label' => 'δεν ξεκίνησε', 'tone' => 'idle'];
        } elseif ($pl['status'] === 'completed') {
            $state = ['label' => $mystery ? 'ΛΥΘΗΚΕ' : 'ΑΠΕΔΡΑΣΕ', 'tone' => 'solved'];
        } elseif (!$playing) {
            $state = ['label' => 'ΑΝΕΞΙΧΝ.', 'tone' => 'failed'];
        } elseif ($mystery && in_array('wrong', $cells, true)) {
            $state = ['label' => 'ΛΑΘΟΣ', 'tone' => 'failed'];
        } elseif ($stuck) {
            $state = ['label' => 'κολλημένος ' . intdiv((int) $pl['idle_seconds'], 60) . "'", 'tone' => 'stuck'];
        } else {
            $state = ['label' => '', 'tone' => ''];
        }

        $rows[] = [
            'id'       => (int) $pl['id'],
            'nickname' => $pl['nickname'],
            'cells'    => $cells,
            'misses'   => $wrong,
            'state'    => $state,
        ];
    }
    return $rows;
}

/**
 * Η κατάταξη της συνεδρίας (ΠΑ-20 · mockup 15, «Αυτή η συνεδρία»).
 * Πρώτα όσοι έλυσαν (πόντοι ↓, χρόνος ↑), μετά όσοι δεν έλυσαν (πόσους γρίφους έλυσαν ↓, χρόνος ↑),
 * μετά όσοι παίζουν ή δεν ξεκίνησαν.
 * 'rank' μόνο για όσους έλυσαν· οι άλλοι δεν έχουν θέση.
 */
function session_ranking(int $sessionId): array
{
    $stmt = db()->prepare(
        "SELECT p.id, p.nickname, ga.status, ga.score,
                ga.elapsed_seconds + COALESCE(TIMESTAMPDIFF(SECOND, ga.resumed_at, NOW()), 0) AS seconds,
                (SELECT COUNT(*) FROM puzzle_progress pp WHERE pp.attempt_id = ga.id AND pp.status = 'solved') AS solved
           FROM participants p
           LEFT JOIN game_attempts ga ON ga.id = (SELECT MAX(g2.id) FROM game_attempts g2 WHERE g2.participant_id = p.id)
          WHERE p.session_id = ?
          ORDER BY CASE ga.status WHEN 'completed' THEN 0 WHEN 'failed' THEN 1 WHEN 'abandoned' THEN 1
                                  WHEN 'in_progress' THEN 2 ELSE 3 END,
                   ga.score DESC, solved DESC, seconds ASC, p.joined_at ASC"
    );
    $stmt->execute([$sessionId]);

    $rows = [];
    $rank = 0;
    foreach ($stmt->fetchAll() as $r) {
        $solved = $r['status'] === 'completed';
        $rows[] = [
            'participant_id' => (int) $r['id'],
            'nickname'       => $r['nickname'],
            'status'         => $r['status'],                  // null: δεν ξεκίνησε
            'rank'           => $solved ? ++$rank : null,
            'score'          => $solved ? (int) $r['score'] : null,
            'seconds'        => $r['status'] !== null && $r['status'] !== 'in_progress' ? (int) $r['seconds'] : null,
        ];
    }
    return $rows;
}

/** Χρόνος ΜΜ:ΔΔ, π.χ. 527 → 08:47 */
function format_seconds(int $seconds): string
{
    $seconds = max(0, $seconds);
    return sprintf('%02d:%02d', intdiv($seconds, 60), $seconds % 60);
}

/** Η συνεδρία ενός παίκτη (για την οθόνη κατάταξης): id, όνομα, κωδικός, κατάσταση, σενάριο */
function load_session_for_ranking(int $sessionId): ?array
{
    $stmt = db()->prepare(
        'SELECT gs.id, gs.name, gs.join_code, gs.status, gs.scenario_id, gs.creator_id,
                s.title AS scenario_title, s.type AS scenario_type
           FROM game_sessions gs
           JOIN scenarios s ON s.id = gs.scenario_id
          WHERE gs.id = ?'
    );
    $stmt->execute([$sessionId]);

    return $stmt->fetch() ?: null;
}
