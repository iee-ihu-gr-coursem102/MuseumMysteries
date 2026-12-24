<?php
declare(strict_types=1);

/**
 * Βοηθητικές συναρτήσεις για το προφίλ ντετέκτιβ (ΚΟ-19, ΚΟ-20 · Mockup 07).
 *
 * Υπολογίζει:
 * - Στατιστικά από game_attempts + scenarios (λυμένες υποθέσεις, πόντους, καλύτερο χρόνο)
 * - Βαθμό ντετέκτιβ και πρόοδο προς τον επόμενο βαθμό
 * - Διακρίσεις (achievements LEFT JOIN user_achievements) + ασφαλή απονομή βασικών badges
 * - Πρόσφατες υποθέσεις του χρήστη
 */

/**
 * Επιστρέφει τις βαθμίδες ντετέκτιβ με βάση τους συνολικούς πόντους.
 *
 * @return array<int, array{min_points: int, title: string}>
 */
function detective_ranks(): array
{
    return [
        ['min_points' => 0,     'title' => 'Δόκιμος Ντετέκτιβ'],
        ['min_points' => 500,   'title' => 'Βοηθός Ντετέκτιβ'],
        ['min_points' => 1500,  'title' => 'Ερευνητής'],
        ['min_points' => 3000,  'title' => 'Ντετέκτιβ'],
        ['min_points' => 5000,  'title' => 'Επιθεωρητής'],
        ['min_points' => 12000, 'title' => 'Αρχιεπιθεωρητής'],
        ['min_points' => 20000, 'title' => 'Θρύλος του Μουσείου'],
    ];
}

/**
 * Υπολογίζει τον τρέχοντα βαθμό, τον επόμενο βαθμό και το ποσοστό προόδου (0-100).
 *
 * @return array{
 *     current_title: string,
 *     next_title: ?string,
 *     current_min: int,
 *     next_min: ?int,
 *     progress_pct: int
 * }
 */
function calculate_detective_rank(int $totalPoints): array
{
    // Προστασία από αρνητικούς πόντους σε πιθανά edge cases
    $points = max(0, $totalPoints);
    $ranks  = detective_ranks();

    $currentIndex = 0;
    foreach ($ranks as $index => $rank) {
        if ($points >= $rank['min_points']) {
            $currentIndex = $index;
        }
    }

    $current = $ranks[$currentIndex];
    $next    = $ranks[$currentIndex + 1] ?? null;

    // Αν ο χρήστης είναι ήδη στον ανώτατο βαθμό, η μπάρα γεμίζει στο 100%
    if ($next === null) {
        return [
            'current_title' => $current['title'],
            'next_title'    => null,
            'current_min'   => $current['min_points'],
            'next_min'      => null,
            'progress_pct'  => 100,
        ];
    }

    $span      = max(1, $next['min_points'] - $current['min_points']);
    $progressed = max(0, $points - $current['min_points']);
    $pct       = (int) min(100, round(($progressed / $span) * 100));

    return [
        'current_title' => $current['title'],
        'next_title'    => $next['title'],
        'current_min'   => $current['min_points'],
        'next_min'      => $next['min_points'],
        'progress_pct'  => $pct,
    ];
}

/**
 * Μορφοποιεί δευτερόλεπτα σε ΜΜ:ΛΛ (ή «—» αν δεν υπάρχει έγκυρη τιμή).
 */
function format_duration_mmss(?int $seconds): string
{
    if ($seconds === null || $seconds < 0) {
        return '—';
    }

    $minutes = intdiv($seconds, 60);
    $remSec  = $seconds % 60;

    return sprintf('%02d:%02d', $minutes, $remSec);
}

/**
 * Φέρνει τα συγκεντρωτικά στατιστικά του χρήστη (ΚΟ-19).
 * Χρησιμοποιεί SUM(CASE WHEN ...) για συμβατότητα με MySQL/MariaDB στο XAMPP.
 *
 * @return array{
 *     total_completed: int,
 *     mysteries_solved: int,
 *     escapes_solved: int,
 *     total_points: int,
 *     best_seconds: ?int
 * }
 */
function get_user_profile_stats(PDO $pdo, int $userId): array
{
    $sql = "
        SELECT
            COALESCE(SUM(CASE WHEN ga.status = 'completed' THEN 1 ELSE 0 END), 0) AS total_completed,
            COALESCE(SUM(CASE WHEN ga.status = 'completed' AND s.type = 'mystery' THEN 1 ELSE 0 END), 0) AS mysteries_solved,
            COALESCE(SUM(CASE WHEN ga.status = 'completed' AND s.type = 'escape_room' THEN 1 ELSE 0 END), 0) AS escapes_solved,
            COALESCE(SUM(CASE WHEN ga.status = 'completed' THEN ga.score ELSE 0 END), 0) AS total_points,
            MIN(CASE WHEN ga.status = 'completed' AND ga.elapsed_seconds > 0 THEN ga.elapsed_seconds END) AS best_seconds
        FROM game_attempts ga
        LEFT JOIN scenarios s ON s.id = ga.scenario_id
        WHERE ga.user_id = :user_id
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':user_id' => $userId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

    $bestSeconds = isset($row['best_seconds']) && $row['best_seconds'] !== null
        ? (int) $row['best_seconds']
        : null;

    return [
        'total_completed'  => (int) ($row['total_completed'] ?? 0),
        'mysteries_solved' => (int) ($row['mysteries_solved'] ?? 0),
        'escapes_solved'   => (int) ($row['escapes_solved'] ?? 0),
        'total_points'     => (int) ($row['total_points'] ?? 0),
        'best_seconds'     => $bestSeconds,
    ];
}

/**
 * Αποδίδει με ασφάλεια (idempotent) βασικές διακρίσεις αν πληρούνται τα κριτήρια.
 * Δεν σκάει αν ο πίνακας achievements είναι άδειος ή δεν έχει τους συγκεκριμένους κωδικούς.
 */
function sync_user_achievements(PDO $pdo, int $userId): void
{
    if ($userId <= 0) {
        return;
    }

    $earnedCodes = [];

    // 1. Έλεγχος ολοκληρωμένων προσπαθειών & χρήσης hints
    $stmt = $pdo->prepare("
        SELECT
            ga.id,
            ga.scenario_id,
            ga.elapsed_seconds,
            ga.mistake_count,
            s.type AS scenario_type,
            COUNT(uh.attempt_id) AS hints_used
        FROM game_attempts ga
        INNER JOIN scenarios s ON s.id = ga.scenario_id
        LEFT JOIN used_hints uh ON uh.attempt_id = ga.id
        WHERE ga.user_id = :user_id
          AND ga.status = 'completed'
        GROUP BY ga.id, ga.scenario_id, ga.elapsed_seconds, ga.mistake_count, s.type
    ");
    $stmt->execute([':user_id' => $userId]);
    $completedAttempts = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($completedAttempts !== []) {
        $earnedCodes['first_case'] = true; // «Πρώτη υπόθεση»

        foreach ($completedAttempts as $attempt) {
            if ((int) ($attempt['hints_used'] ?? 0) === 0) {
                $earnedCodes['no_hints'] = true; // «Χωρίς hints»
            }
            $elapsed = (int) ($attempt['elapsed_seconds'] ?? 0);
            if ($elapsed > 0 && $elapsed < 420) {
                $earnedCodes['lightning'] = true; // «Αστραπή < 7 λεπτά»
            }
            if (($attempt['scenario_type'] ?? '') === 'escape_room') {
                $earnedCodes['great_escape'] = true; // «Μεγάλη απόδραση»
            }
        }
    }

    // 2. Επίμονος: έλυσες υπόθεση που είχες χάσει πριν (failed -> completed)
    $stmtPersistent = $pdo->prepare("
        SELECT 1
        FROM game_attempts ga_win
        WHERE ga_win.user_id = :user_id
          AND ga_win.status = 'completed'
          AND EXISTS (
              SELECT 1
              FROM game_attempts ga_fail
              WHERE ga_fail.user_id = ga_win.user_id
                AND ga_fail.scenario_id = ga_win.scenario_id
                AND ga_fail.status = 'failed'
          )
        LIMIT 1
    ");
    $stmtPersistent->execute([':user_id' => $userId]);
    if ($stmtPersistent->fetchColumn()) {
        $earnedCodes['persistent'] = true;
    }

    // 3. Με την πρώτη: λύση με 0 λάθη / πρώτη κατηγορία (με ασφαλές fallback αν δεν υπάρχει accusations)
    try {
        $stmtFirstTry = $pdo->prepare("
            SELECT 1
            FROM accusations a
            INNER JOIN game_attempts ga ON ga.id = a.attempt_id
            WHERE ga.user_id = :user_id
              AND ga.status = 'completed'
            GROUP BY ga.id
            HAVING COUNT(*) = 1
               AND SUM(CASE WHEN a.is_correct = 1 THEN 1 ELSE 0 END) = 1
            LIMIT 1
        ");
        $stmtFirstTry->execute([':user_id' => $userId]);
        if ($stmtFirstTry->fetchColumn()) {
            $earnedCodes['first_try'] = true;
        }
    } catch (Throwable $e) {
        foreach ($completedAttempts as $attempt) {
            if ((int) ($attempt['mistake_count'] ?? 0) === 0) {
                $earnedCodes['first_try'] = true;
                break;
            }
        }
    }

    // 4. Ταξιδιώτης στον χρόνο: λύσεις σε >= 3 διαφορετικές εποχές (scenarios.era)
    $stmtEras = $pdo->prepare("
        SELECT COUNT(DISTINCT TRIM(s.era))
        FROM game_attempts ga
        INNER JOIN scenarios s ON s.id = ga.scenario_id
        WHERE ga.user_id = :user_id
          AND ga.status = 'completed'
          AND s.era IS NOT NULL
          AND TRIM(s.era) <> ''
    ");
    $stmtEras->execute([':user_id' => $userId]);
    if ((int) $stmtEras->fetchColumn() >= 3) {
        $earnedCodes['time_traveler'] = true;
    }

    // 5. Κοσμοπολίτης: λύσεις σε >= 3 διαφορετικές πόλεις (scenarios.place)
    $stmtPlaces = $pdo->prepare("
        SELECT COUNT(DISTINCT TRIM(s.place))
        FROM game_attempts ga
        INNER JOIN scenarios s ON s.id = ga.scenario_id
        WHERE ga.user_id = :user_id
          AND ga.status = 'completed'
          AND s.place IS NOT NULL
          AND TRIM(s.place) <> ''
    ");
    $stmtPlaces->execute([':user_id' => $userId]);
    if ((int) $stmtPlaces->fetchColumn() >= 3) {
        $earnedCodes['globetrotter'] = true;
    }

    // 6. Πρώτη θέση: 1ος στο leaderboard σεναρίου (εξαιρώντας τον δημιουργό, ΚΟ-05)
    $stmtTopSpot = $pdo->prepare("
        SELECT 1
        FROM game_attempts ga_me
        INNER JOIN scenarios s ON s.id = ga_me.scenario_id
        WHERE ga_me.user_id = :user_id
          AND ga_me.status = 'completed'
          AND (s.creator_id IS NULL OR ga_me.user_id <> s.creator_id)
          AND NOT EXISTS (
              SELECT 1
              FROM game_attempts ga_other
              WHERE ga_other.scenario_id = ga_me.scenario_id
                AND ga_other.status = 'completed'
                AND (s.creator_id IS NULL OR ga_other.user_id <> s.creator_id)
                AND (
                    ga_other.score > ga_me.score
                    OR (ga_other.score = ga_me.score AND ga_other.elapsed_seconds < ga_me.elapsed_seconds)
                )
          )
        LIMIT 1
    ");
    $stmtTopSpot->execute([':user_id' => $userId]);
    if ($stmtTopSpot->fetchColumn()) {
        $earnedCodes['top_spot'] = true;
    }

    // 7. Θρύλος: συνολικοί πόντοι >= 20000 (βαθμός «Θρύλος του Μουσείου»)
    $stmtPoints = $pdo->prepare("
        SELECT COALESCE(SUM(score), 0)
        FROM game_attempts
        WHERE user_id = :user_id
          AND status = 'completed'
    ");
    $stmtPoints->execute([':user_id' => $userId]);
    if ((int) $stmtPoints->fetchColumn() >= 20000) {
        $earnedCodes['legend'] = true;
    }

    // 8. Κριτικός: αξιολόγησες >= 3 υποθέσεις (μετά το #171)
    try {
        $stmtCritic = $pdo->prepare("
            SELECT COUNT(DISTINCT scenario_id)
            FROM ratings
            WHERE user_id = :user_id
        ");
        $stmtCritic->execute([':user_id' => $userId]);
        if ((int) $stmtCritic->fetchColumn() >= 3) {
            $earnedCodes['critic'] = true;
        }
    } catch (Throwable $e) {
        // Αγνοείται με ασφάλεια αν δεν υπάρχει ακόμη το σχετικό σχήμα
    }

    // 9. Ομαδικός παίκτης: συμμετοχή σε συνεδρία τάξης (μετά το #96)
    try {
        $stmtTeam = $pdo->prepare("
            SELECT 1
            FROM participants
            WHERE user_id = :user_id
            LIMIT 1
        ");
        $stmtTeam->execute([':user_id' => $userId]);
        if ($stmtTeam->fetchColumn()) {
            $earnedCodes['team_player'] = true;
        }
    } catch (Throwable $e) {
        // Αγνοείται με ασφάλεια αν ο πίνακας συνεδριών δεν υπάρχει ακόμη τοπικά
    }

    if ($earnedCodes === []) {
        return;
    }

    // 10. Εύρεση IDs από achievements μόνο για όσους κωδικούς υπάρχουν πράγματι στη βάση
    $codes = array_keys($earnedCodes);
    $placeholders = implode(',', array_fill(0, count($codes), '?'));
    $stmtAch = $pdo->prepare("SELECT id FROM achievements WHERE code IN ($placeholders)");
    $stmtAch->execute($codes);
    $achievementIds = $stmtAch->fetchAll(PDO::FETCH_COLUMN);

    if ($achievementIds === []) {
        return;
    }

    // 11. INSERT IGNORE ώστε να μην προκύψει duplicate key στο composite PK (user_id, achievement_id)
    $stmtInsert = $pdo->prepare("
        INSERT IGNORE INTO user_achievements (user_id, achievement_id)
        VALUES (:user_id, :achievement_id)
    ");

    foreach ($achievementIds as $achievementId) {
        $stmtInsert->execute([
            ':user_id'        => $userId,
            ':achievement_id' => (int) $achievementId,
        ]);
    }
}

/**
 * Επιστρέφει όλες τις διακρίσεις με ένδειξη αν έχει ξεκλειδωθεί από τον χρήστη (ΚΟ-20).
 *
 * @return array<int, array{id: int, code: string, name: string, description: string, unlocked: bool, awarded_at: ?string}>
 */
function get_user_achievements(PDO $pdo, int $userId): array
{
    $sql = "
        SELECT
            a.id,
            a.code,
            a.name,
            a.description,
            ua.awarded_at
        FROM achievements a
        LEFT JOIN user_achievements ua
            ON ua.achievement_id = a.id
           AND ua.user_id = :user_id
        ORDER BY a.id ASC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':user_id' => $userId]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $result = [];
    foreach ($rows as $row) {
        $result[] = [
            'id'          => (int) $row['id'],
            'code'        => (string) $row['code'],
            'name'        => (string) $row['name'],
            'description' => (string) ($row['description'] ?? ''),
            'unlocked'    => $row['awarded_at'] !== null,
            'awarded_at'  => $row['awarded_at'] !== null ? (string) $row['awarded_at'] : null,
        ];
    }

    return $result;
}

/**
 * Επιστρέφει τις πρόσφατες υποθέσεις του χρήστη για το μπλοκ «Πρόσφατες υποθέσεις».
 *
 * @return array<int, array<string, mixed>>
 */
function get_user_recent_attempts(PDO $pdo, int $userId, int $limit = 5): array
{
    $safeLimit = max(1, min(50, $limit));

    $sql = "
        SELECT
            ga.id,
            ga.scenario_id,
            ga.status,
            ga.score,
            ga.elapsed_seconds,
            COALESCE(ga.ended_at, ga.started_at) AS activity_at,
            s.title,
            s.type
        FROM game_attempts ga
        INNER JOIN scenarios s ON s.id = ga.scenario_id
        WHERE ga.user_id = :user_id
        ORDER BY activity_at DESC
        LIMIT {$safeLimit}
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':user_id' => $userId]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}