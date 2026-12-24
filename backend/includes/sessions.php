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
 * τα δικά του δημοσιευμένα + τα δημόσια δημοσιευμένα των άλλων (π.χ. μια τάξη παίζει σενάριο άλλου εκπαιδευτικού).
 * Τα πρόχειρα και τα ιδιωτικά των άλλων δεν εμφανίζονται. Πρώτα τα δικά του.
 */
function session_scenarios(int $creatorId): array
{
    $stmt = db()->prepare(
        "SELECT id, title, type, (creator_id = ?) AS mine
           FROM scenarios
          WHERE publication_status = 'published'
            AND (visibility = 'public' OR creator_id = ?)
          ORDER BY mine DESC, title ASC"
    );
    $stmt->execute([$creatorId, $creatorId]);

    return array_map(static fn(array $row): array => [
        'id'    => (int) $row['id'],
        'title' => $row['title'],
        'type'  => $row['type'],
        'mine'  => (bool) $row['mine'],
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
 * και στο μυστήριο φόνου στο τέλος η «Κατηγορία». Η ίδια η πρόοδος ανά παίκτη έρχεται με το #96.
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

/** Η ανοιχτή προσπάθεια του παίκτη της συνεδρίας, αλλιώς νέα (ίδια λογική με το game-start για λογαριασμούς) */
function guest_attempt(int $scenarioId, int $participantId): int
{
    $stmt = db()->prepare(
        "SELECT id FROM game_attempts
          WHERE scenario_id = ? AND participant_id = ? AND status = 'in_progress'
          ORDER BY id DESC LIMIT 1"
    );
    $stmt->execute([$scenarioId, $participantId]);
    $id = $stmt->fetchColumn();
    if ($id !== false) {
        return (int) $id;
    }

    $stmt = db()->prepare('INSERT INTO game_attempts (scenario_id, participant_id, resumed_at) VALUES (?, ?, NOW())');
    $stmt->execute([$scenarioId, $participantId]);

    return (int) db()->lastInsertId();
}
