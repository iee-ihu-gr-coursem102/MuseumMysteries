<?php
/**
 * Βοηθητικές συναρτήσεις για όλες τις σελίδες.
 */

/** Ασφαλής εμφάνιση κειμένου σε HTML (προστασία από XSS) */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Πλήρης διαδρομή μέσα στην εφαρμογή, π.χ. url('frontend/js/main.js') */
function url(string $path = ''): string
{
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }

    return rtrim((string) config('base_url', ''), '/') . '/' . ltrim($path, '/');
}

/**
 * Τα αρχεία CSS της εφαρμογής, ΜΕ ΤΗ ΣΕΙΡΑ που φορτώνονται (frontend/css/…).
 * Η σειρά μετράει: πρώτα οι μεταβλητές και τα βασικά, μετά τα υλικά, τα κοινά στοιχεία, η διάταξη και οι οθόνες.
 * Νέο αρχείο CSS → προστίθεται εδώ, στην ομάδα του.
 */
const CSS_FILES = [
    // Βάση
    'base/fonts', 'base/variables', 'base/base', 'base/motion',
    // Υλικά: χαρτί, φελλός
    'materials/paper', 'materials/board',
    // Κοινά στοιχεία
    'components/folder', 'components/polaroid', 'components/stamps', 'components/buttons',
    'components/forms', 'components/chips', 'components/rating',
    // Διάταξη σελίδας
    'layout/navbar', 'layout/game-header', 'layout/footer',
    // Κοινά στοιχεία
    'components/case-card', 'components/stats', 'components/tabs', 'components/modal', 'components/table',
    'components/frame', 'components/padlock', 'components/suspects', 'components/progress', 'components/flash',
    // Οθόνες
<<<<<<< Updated upstream
    'screens/error-page', 'screens/case-file', 'screens/newspaper', 'screens/admin-dashboard', 'screens/scenarios', 'screens/scenario-stats', 'screens/puzzle', 'screens/lineup', 'screens/catalog', 'screens/play', 'screens/accuse', 'screens/learned', 'screens/admin-users', 'screens/leaderboard', 'screens/api-docs', 'screens/scenario-edit', 'screens/scenario-story', 'screens/archive', 'screens/landing', 'screens/auth', 'screens/admin-scenarios', 'screens/reviews', 'screens/profile', 'screens/problem-report', 'screens/sessions', 'screens/collection', 'screens/guest', 'screens/scenario-clues', 'screens/help', 'screens/delete_account', 'screens/my-cases', 'screens/scenario-suspects', 'screens/scenario-locks', 'screens/become-creator',
    
=======
<<<<<<< HEAD
Updated upstream
    'screens/error-page', 'screens/case-file', 'screens/newspaper', 'screens/admin-dashboard', 'screens/scenarios', 'screens/scenario-stats', 'screens/puzzle', 'screens/lineup', 'screens/catalog', 'screens/play', 'screens/accuse', 'screens/learned', 'screens/admin-users', 'screens/leaderboard', 'screens/api-docs', 'screens/scenario-edit', 'screens/scenario-story', 'screens/archive', 'screens/landing', 'screens/auth', 'screens/admin-scenarios', 'screens/reviews', 'screens/profile', 'screens/problem-report', 'screens/sessions', 'screens/collection', 'screens/guest', 'screens/scenario-clues', 'screens/help', 'screens/delete_account', 'screens/become-creator',

HEAD
    'screens/error-page', 'screens/case-file', 'screens/newspaper', 'screens/puzzle', 'screens/lineup', 'screens/catalog', 'screens/play', 'screens/accuse', 'screens/learned', 'screens/admin-users', 'screens/leaderboard', 'screens/api-docs', 'screens/scenario-edit', 'screens/scenario-story', 'screens/archive', 'screens/landing', 'screens/auth', 'screens/admin-scenarios', 'screens/become-creator',

    'screens/error-page', 'screens/case-file', 'screens/newspaper', 'screens/admin-dashboard', 'screens/scenarios', 'screens/scenario-stats', 'screens/puzzle', 'screens/lineup', 'screens/catalog', 'screens/play', 'screens/accuse', 'screens/learned', 'screens/admin-users', 'screens/leaderboard', 'screens/api-docs', 'screens/scenario-edit', 'screens/scenario-story', 'screens/archive', 'screens/landing', 'screens/auth', 'screens/admin-scenarios', 'screens/reviews', 'screens/profile', 'screens/problem-report', 'screens/sessions', 'screens/collection', 'screens/guest', 'screens/scenario-clues', 'screens/help',
main
Stashed changes
=======
    'screens/error-page', 'screens/case-file', 'screens/newspaper', 'screens/admin-dashboard', 'screens/scenarios', 'screens/scenario-stats', 'screens/puzzle', 'screens/lineup', 'screens/catalog', 'screens/play', 'screens/accuse', 'screens/learned', 'screens/admin-users', 'screens/leaderboard', 'screens/api-docs', 'screens/scenario-edit', 'screens/scenario-story', 'screens/archive', 'screens/landing', 'screens/auth', 'screens/admin-scenarios', 'screens/reviews', 'screens/profile', 'screens/problem-report', 'screens/sessions', 'screens/collection', 'screens/guest', 'screens/scenario-clues', 'screens/help', 'screens/delete_account', 'screens/my-cases', 'screens/scenario-suspects', 'screens/scenario-locks', 
    
>>>>>>> main
>>>>>>> Stashed changes
];


/** Τα <link> για όλα τα αρχεία CSS. Μπαίνει στο <head>: <?= css_links() ?> */
function css_links(): string
{
    $html = '';
    foreach (CSS_FILES as $file) {
        // ?v= η ώρα της τελευταίας αλλαγής του αρχείου: όταν αλλάζει το CSS, ο browser το ξανακατεβάζει
        $version = filemtime(APP_ROOT . "/frontend/css/{$file}.css");
        $html .= '  <link rel="stylesheet" href="' . e(url("frontend/css/{$file}.css?v=" . $version)) . "\">\n";
    }
    return $html;
}

/** Ανακατεύθυνση σε άλλη σελίδα της εφαρμογής */
function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

/** Απάντηση JSON (για το REST API και τα AJAX αιτήματα) */
function json_response($data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Ο συνδεδεμένος χρήστης ή null για επισκέπτη */
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

/** Έχει ο χρήστης αυτόν τον ρόλο; */
function has_role(string $role): bool
{
    return in_array($role, current_user()['roles'] ?? [], true);
}

/** Σε ποια λειτουργία είναι: 'visitor', 'player', 'creator' ή 'admin' */
function current_mode(): string
{
    if (!current_user()) {
        return 'visitor';
    }
    return $_SESSION['mode'] ?? current_user()['roles'][0];
}

/** Τα αρχικά του ονόματος για το avatar, π.χ. «Ελένη Τσότσου» → «ΕΤ» */
function initials(string $name): string
{
    $words = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY);
    $letters = '';
    foreach (array_slice($words, 0, 2) as $word) {
        $letters .= mb_substr($word, 0, 1);   // mb_: τα ελληνικά γράμματα πιάνουν 2 bytes
    }
    return mb_strtoupper($letters);
}

/**
 * Φέρνει από τη βάση μόνο τα δημόσια και δημοσιευμένα σενάρια,
 * μαζί με τη μέση βαθμολογία τους (από τον πίνακα ratings).
 *
 * Υποστηρίζει προαιρετικά φίλτρα στον πίνακα $filters:
 * - 'q'    : λέξη αναζήτησης στον τίτλο
 * - 'type' : 'all', 'mystery' ή 'escape_room'
 * - 'era'  : εποχή (π.χ. 'Αρχαιότητα')
 * - 'sort' : 'newest', 'rating_desc', 'title_asc', 'title_desc', 'difficulty_asc'
*/
function fetch_public_scenarios(array $filters = []): array
{
    // Βασικοί όροι WHERE: μόνο δημοσιευμένα ('published') και δημόσια ('public') σενάρια.
    $where  = [
        's.publication_status = :publication_status',
        's.visibility = :visibility',
    ];
    $params = [
        ':publication_status' => 'published',
        ':visibility'         => 'public',
    ];

    // Αναζήτηση με λέξη στον τίτλο (?q=λέξη). Χρησιμοποιούμε :q ως παράμετρο (όχι απευθείας στο SQL).
    $q = trim((string) ($filters['q'] ?? ''));
    if ($q !== '') {
        $where[]      = 's.title LIKE :q';
        $params[':q'] = '%' . $q . '%';
    }

    // Φίλτρο τύπου σεναρίου (μόνο έγκυρες τιμές από το enum του schema).
    $type = (string) ($filters['type'] ?? 'all');
    if (in_array($type, ['mystery', 'escape_room'], true)) {
        $where[]         = 's.type = :type';
        $params[':type'] = $type;
    }

    // Φίλτρο εποχής (era).
    $era = trim((string) ($filters['era'] ?? ''));
    if ($era !== '') {
        $where[]        = 's.era = :era';
        $params[':era'] = $era;
    }

    // Επιτρεπόμενες επιλογές ταξινόμησης (whitelist), ώστε να μη μπαίνει ελεύθερο κείμενο στο ORDER BY.
    $sort = (string) ($filters['sort'] ?? 'newest');
    switch ($sort) {
        case 'title_asc':
            $orderBy = 's.title ASC, s.id DESC';
            break;
        case 'title_desc':
            $orderBy = 's.title DESC, s.id DESC';
            break;
        case 'rating_desc':
            $orderBy = 'rating DESC, ratings_count DESC, s.id DESC';
            break;
        case 'difficulty_asc':
            $orderBy = "FIELD(s.difficulty, 'easy', 'medium', 'hard'), s.title ASC";
            break;
        case 'newest':
        default:
            $orderBy = 's.created_at DESC, s.id DESC';
            break;
    }

    // LEFT JOIN στο ratings ώστε να κρατάμε και σενάρια που δεν έχουν πάρει ακόμη βαθμολογία.
    $sql = '
        SELECT
            s.id,
            s.title,
            s.type,
            s.era,
            s.difficulty,
            s.duration,
            s.place,
            s.short_description,
            s.cover_image,
            s.created_at,
            ROUND(AVG(r.rating), 2) AS rating,
            COUNT(r.id) AS ratings_count
        FROM scenarios AS s
        LEFT JOIN ratings AS r
            ON r.scenario_id = s.id
        WHERE ' . implode(' AND ', $where) . '
        GROUP BY
            s.id,
            s.title,
            s.type,
            s.era,
            s.difficulty,
            s.duration,
            s.place,
            s.short_description,
            s.cover_image,
            s.created_at
        ORDER BY ' . $orderBy;

    // Εκτέλεση με prepared statement σύμφωνα με τους κανόνες του backend.
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    // Μετατρέπουμε κάθε γραμμή σε καθαρό πίνακα με σωστούς τύπους (int, float, string ή null).
    return array_map(static function (array $row): array {
        return [
            'id'                => (int) $row['id'],
            'title'             => (string) $row['title'],
            'type'              => (string) $row['type'],
            'era'               => $row['era'] !== null ? (string) $row['era'] : null,
            'difficulty'        => (string) $row['difficulty'],
            'rating'            => $row['rating'] !== null ? (float) $row['rating'] : null,
            'ratings_count'     => (int) $row['ratings_count'],
            'duration'          => $row['duration'] !== null ? (int) $row['duration'] : null,
            'place'             => $row['place'] !== null ? (string) $row['place'] : null,
            'short_description' => $row['short_description'] !== null ? (string) $row['short_description'] : null,
            'cover_image'       => $row['cover_image'] !== null ? (string) $row['cover_image'] : null,
        ];
    }, $rows);
}

/** Σταματά τη σελίδα με 403 αν ο χρήστης δεν έχει τον ρόλο, π.χ. require_role('creator') */
function require_role(string $role): void
{
    if (!has_role($role)) {                               // ΔΕΝ έχει τον ρόλο
        require APP_ROOT . '/backend/pages/403.php';      // δείχνει τη σελίδα 403
        exit;                                             // και ΔΕΝ συνεχίζει στο υπόλοιπο της σελίδας
    }
}

/** Μήνυμα για την επόμενη σελίδα. $type: 'success', 'error' ή 'info' */
function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];   // [] = πρόσθεσε στο τέλος της λίστας
}

/** Παίρνει τα μηνύματα και τα σβήνει, ώστε να εμφανιστούν μόνο μία φορά */
function flash_messages(): array
{
    $messages = $_SESSION['flash'] ?? [];       // αν δεν υπάρχουν: άδεια λίστα
    unset($_SESSION['flash']);                  // σβήσε τα από το session
    return $messages;
}

/**
 * «Πότε αποθηκεύτηκε» για τους editors: 24ωρη ώρα, με ημέρα μόνο όταν δεν είναι σήμερα.
 *   σήμερα → 12:28 · χθες → χθες 18:40 · φέτος → 21/12 18:40 · άλλη χρονιά → 21/12/2025 18:40
 */
function saved_time(int $ts): string
{
    $day = date('Y-m-d', $ts);
    if ($day === date('Y-m-d')) {
        return date('H:i', $ts);
    }
    if ($day === date('Y-m-d', strtotime('-1 day'))) {
        return 'χθες ' . date('H:i', $ts);
    }
    return date(date('Y', $ts) === date('Y') ? 'd/m H:i' : 'd/m/Y H:i', $ts);
}