-- MuseumMysteries | Δοκιμαστικά δεδομένα κοινότητας
-- Issue #112
-- Μόνο για βάση ανάπτυξης/δοκιμών, μετά το schema.sql και το seed.sql.
-- Προαιρετικά: μετά και το seed_escape.sql για αποτελέσματα escape room.
-- Σε υπάρχουσα βάση απαιτείται η migration 004_add_session_name.sql.
-- Επιλέξτε τη σωστή βάση στο phpMyAdmin πριν την εκτέλεση.
-- Οι λογαριασμοί demo_community_* έχουν δοκιμαστικό κωδικό Museum123!
-- Δεν αλλάζουμε σενάρια, κανονικούς χρήστες ή το schema.
-- Επαναληπτική εκτέλεση: δεν δημιουργεί δεύτερες ίδιες εγγραφές.

SET NAMES utf8mb4;
START TRANSACTION;

DROP TEMPORARY TABLE IF EXISTS tmp_mc112_users, tmp_mc112_scenarios,
    tmp_mc112_puzzles, tmp_mc112_groups, tmp_mc112_plan;

-- 1. Αρχικά δημοσιευμένα σενάρια: όχι πρόχειρα, όχι σταθερά IDs.
-- Σε περίπτωση διπλού τίτλου επιλέγεται το παλαιότερο δημοσιευμένο
-- σενάριο του δοκιμαστικού συγγραφέα.
CREATE TEMPORARY TABLE tmp_mc112_scenarios AS
SELECT s.id, s.creator_id, s.title, s.type, s.difficulty, s.duration,
       (SELECT COUNT(*) FROM puzzles p WHERE p.scenario_id = s.id) AS puzzle_count
FROM scenarios s
JOIN users u ON u.id = s.creator_id AND u.username = 'creator'
WHERE s.publication_status = 'published'
  AND s.visibility = 'public'
  AND s.duration > 0
  AND ((s.title = 'Θάνατος στο ατελιέ' AND s.type = 'mystery')
       OR (s.title = 'Κλειδωμένοι στο αρχείο' AND s.type = 'escape_room'))
  AND s.id = (
      SELECT MIN(s2.id) FROM scenarios s2
      WHERE s2.creator_id = s.creator_id AND s2.title = s.title
        AND s2.type = s.type AND s2.publication_status = 'published'
        AND s2.visibility = 'public' AND s2.duration > 0
  )
  AND EXISTS (SELECT 1 FROM puzzles p WHERE p.scenario_id = s.id)
  AND NOT EXISTS (
      SELECT 1 FROM puzzles p
      WHERE p.scenario_id = s.id
        AND NOT EXISTS (SELECT 1 FROM puzzle_answers pa WHERE pa.puzzle_id = p.id)
  )
  AND (s.type = 'escape_room' OR (
      (SELECT COUNT(*) FROM suspects su
       WHERE su.scenario_id = s.id AND su.is_culprit = 1) = 1
      AND EXISTS (
          SELECT 1 FROM suspects su
          JOIN suspect_evidence se ON se.suspect_id = su.id
          JOIN evidence e ON e.id = se.evidence_id AND e.scenario_id = s.id
          WHERE su.scenario_id = s.id AND su.is_culprit = 1
      )
  ));

SET @mc112_case = (
    SELECT MIN(id) FROM tmp_mc112_scenarios WHERE type = 'mystery'
);
SET @mc112_creator = (
    SELECT creator_id FROM tmp_mc112_scenarios WHERE id = @mc112_case
);
SET @mc112_role = (SELECT id FROM roles WHERE name = 'player');
SET @mc112_ready = IF(@mc112_case IS NOT NULL AND @mc112_role IS NOT NULL, 1, 0);

SELECT CASE WHEN @mc112_ready = 1 THEN 'OK: αρχικοποίηση δοκιμαστικής κοινότητας'
            ELSE 'Δεν βρέθηκε το δημοσιευμένο αρχικό σενάριο ή ο ρόλος player. Δεν εισάγονται δεδομένα.'
       END AS seed_status;

-- 2. Είκοσι διακριτοί δοκιμαστικοί παίκτες και βαθμολογίες 1–5.
CREATE TEMPORARY TABLE tmp_mc112_users (
    n INT NOT NULL PRIMARY KEY,
    username VARCHAR(50) NOT NULL,
    rating TINYINT UNSIGNED NOT NULL,
    comment_text VARCHAR(250) NOT NULL,
    user_id INT UNSIGNED NULL
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO tmp_mc112_users (n, username, rating, comment_text) VALUES
(1,  'demo_community_anna',     5, 'Πολύ ενδιαφέρουσα ιστορία και όμορφα εκθέματα!'),
(2,  'demo_community_nikos',    4, 'Μου άρεσε η σύνδεση των στοιχείων με την ιστορία.'),
(3,  'demo_community_maria',    5, 'Οι γρίφοι είχαν ωραία ποικιλία.'),
(4,  'demo_community_giorgos',  3, 'Χρειάστηκα λίγη περισσότερη καθοδήγηση.'),
(5,  'demo_community_sofia',    4, 'Δεν πρόλαβα τη λύση, αλλά θα ξαναπαίξω.'),
(6,  'demo_community_dimitris', 5, 'Πολύ καλή εμπειρία εξερεύνησης.'),
(7,  'demo_community_eva',      4, 'Ωραίες πληροφορίες για τα αντικείμενα.'),
(8,  'demo_community_petros',   3, 'Ορισμένοι γρίφοι με δυσκόλεψαν.'),
(9,  'demo_community_eleni',    5, 'Μου άρεσε ιδιαίτερα η ατμόσφαιρα.'),
(10, 'demo_community_manos',    2, 'Θα ήθελα περισσότερο χρόνο για την υπόθεση.'),
(11, 'demo_community_irini',    4, 'Ενδιαφέρον σενάριο με καλή ροή.'),
(12, 'demo_community_kostas',   5, 'Πολύ ευχάριστο και εκπαιδευτικό.'),
(13, 'demo_community_lena',     4, 'Τα βοηθήματα ήταν χρήσιμα.'),
(14, 'demo_community_andreas',  4, 'Όμορφη παρουσίαση των τεκμηρίων.'),
(15, 'demo_community_zoe',      3, 'Δεν τα κατάφερα αυτή τη φορά.'),
(16, 'demo_community_alexis',   5, 'Θα πρότεινα το σενάριο και σε φίλους.'),
(17, 'demo_community_nadia',    4, 'Μου άρεσε που έμαθα κάτι καινούριο.'),
(18, 'demo_community_thanos',   5, 'Εξαιρετική ιδέα για παιχνίδι στο μουσείο.'),
(19, 'demo_community_myrto',    1, 'Δυσκολεύτηκα με τις εκφωνήσεις.'),
(20, 'demo_community_stavros',  3, 'Θα δοκιμάσω ξανά με λιγότερα βοηθήματα.');

-- Ίδιος bcrypt hash με τον δοκιμαστικό detective του seed.sql.
INSERT INTO users (username, email, password_hash, created_at)
SELECT d.username, CONCAT(d.username, '@example.invalid'),
       '$2y$10$6So6jlldn/.bVgutb43RfehHwji0rY26pt8blXfbo1aQflRETKA62',
       DATE_SUB(NOW(), INTERVAL 14 DAY)
FROM tmp_mc112_users d
WHERE @mc112_ready = 1
  AND NOT EXISTS (
      SELECT 1 FROM users u
      WHERE u.username = d.username OR u.email = CONCAT(d.username, '@example.invalid')
  );

UPDATE tmp_mc112_users d
JOIN users u ON u.username = d.username
    AND u.email = CONCAT(d.username, '@example.invalid')
SET d.user_id = u.id
WHERE @mc112_ready = 1;

INSERT INTO user_roles (user_id, role_id)
SELECT d.user_id, @mc112_role
FROM tmp_mc112_users d
WHERE d.user_id IS NOT NULL
  AND NOT EXISTS (
      SELECT 1 FROM user_roles ur
      WHERE ur.user_id = d.user_id AND ur.role_id = @mc112_role
  );

SET @mc112_epoch = (
    SELECT MIN(u.created_at) FROM users u JOIN tmp_mc112_users d ON d.user_id = u.id
);

-- 3. Δύο ομάδες και συνεδρίες του δοκιμαστικού συγγραφέα.
-- Οι κωδικοί συνεδρίας είναι έγκυροι εξαψήφιοι κωδικοί της εφαρμογής.
-- Το όνομα και τα ψευδώνυμα έχουν το πρόθεμα demo_community_.
CREATE TEMPORARY TABLE tmp_mc112_groups (
    n INT NOT NULL PRIMARY KEY,
    team_name VARCHAR(255) NOT NULL,
    team_code VARCHAR(32) NOT NULL,
    session_name VARCHAR(100) NOT NULL,
    session_code VARCHAR(32) NOT NULL,
    team_id INT UNSIGNED NULL,
    session_id INT UNSIGNED NULL
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO tmp_mc112_groups (n, team_name, team_code, session_name, session_code) VALUES
(1, 'demo_community_Ομάδα Α', 'demo_community_team_a', 'demo_community_Συνεδρία Α', 'DMY22A'),
(2, 'demo_community_Ομάδα Β', 'demo_community_team_b', 'demo_community_Συνεδρία Β', 'DMY22B');

INSERT INTO teams (creator_id, name, join_code, created_at)
SELECT @mc112_creator, g.team_name, g.team_code, DATE_ADD(@mc112_epoch, INTERVAL 2 DAY)
FROM tmp_mc112_groups g
WHERE @mc112_ready = 1 AND @mc112_epoch IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM teams t WHERE t.join_code = g.team_code);

UPDATE tmp_mc112_groups g
JOIN teams t ON t.join_code = g.team_code AND t.name = g.team_name
    AND t.creator_id = @mc112_creator
SET g.team_id = t.id
WHERE @mc112_ready = 1;

INSERT INTO team_members (team_id, user_id, joined_at)
SELECT g.team_id, d.user_id, DATE_ADD(@mc112_epoch, INTERVAL 3 DAY)
FROM tmp_mc112_groups g
JOIN tmp_mc112_users d ON g.n = IF(d.n <= 10, 1, 2)
WHERE g.team_id IS NOT NULL AND d.user_id IS NOT NULL
  AND NOT EXISTS (
      SELECT 1 FROM team_members tm WHERE tm.team_id = g.team_id AND tm.user_id = d.user_id
  );

INSERT INTO game_sessions
    (scenario_id, creator_id, name, join_code, status, created_at, team_id, started_at, ended_at)
SELECT s.id, s.creator_id, g.session_name, g.session_code,
       IF(g.n = 1, 'finished', 'waiting'),
       DATE_ADD(@mc112_epoch, INTERVAL 4 DAY), g.team_id,
       IF(g.n = 1, DATE_ADD(@mc112_epoch, INTERVAL 5 DAY), NULL),
       IF(g.n = 1, DATE_ADD(DATE_ADD(@mc112_epoch, INTERVAL 5 DAY), INTERVAL s.duration MINUTE), NULL)
FROM tmp_mc112_groups g
JOIN tmp_mc112_scenarios s ON s.id = @mc112_case
WHERE g.team_id IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM game_sessions gs WHERE gs.join_code = g.session_code);

UPDATE tmp_mc112_groups g
JOIN game_sessions gs ON gs.join_code = g.session_code AND gs.name = g.session_name
    AND gs.creator_id = @mc112_creator AND gs.scenario_id = @mc112_case
    AND gs.team_id = g.team_id
SET g.session_id = gs.id;

INSERT INTO participants (session_id, user_id, nickname, joined_at)
SELECT g.session_id, d.user_id, d.username, DATE_ADD(@mc112_epoch, INTERVAL 4 DAY)
FROM tmp_mc112_groups g
JOIN tmp_mc112_users d ON g.n = IF(d.n <= 10, 1, 2)
WHERE g.session_id IS NOT NULL AND d.user_id IS NOT NULL
  AND NOT EXISTS (
      SELECT 1 FROM participants p WHERE p.session_id = g.session_id AND p.nickname = d.username
  );

-- 4. Προσπάθειες: 20 για το μυστήριο, 12 για το escape room αν έχει
-- εισαχθεί, και 10 επιπλέον στη συνεδρία Α. Η Β περιμένει να ξεκινήσει.
-- Κάθε πέμπτος παίκτης αποτυγχάνει λόγω λήξης χρόνου (0 πόντοι).
-- Για συνεδρίες χρησιμοποιείται participant_id αντί user_id, όπως στη μηχανή.
CREATE TEMPORARY TABLE tmp_mc112_plan (
    n INT NOT NULL,
    scenario_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NULL,
    participant_id INT UNSIGNED NULL,
    status VARCHAR(16) NOT NULL,
    started_at DATETIME NOT NULL,
    elapsed_seconds INT UNSIGNED NOT NULL,
    solved_count INT UNSIGNED NOT NULL,
    hint_count INT UNSIGNED NOT NULL,
    mistakes INT UNSIGNED NOT NULL,
    attempt_id INT UNSIGNED NULL
);

INSERT INTO tmp_mc112_plan
    (n, scenario_id, user_id, participant_id, status, started_at, elapsed_seconds, solved_count, hint_count, mistakes)
SELECT d.n, s.id, d.user_id, NULL,
       IF(MOD(d.n, 5) = 0, 'failed', 'completed'),
       DATE_ADD(DATE_ADD(u.created_at, INTERVAL 1 DAY), INTERVAL (d.n * 7 + IF(s.type = 'escape_room', 1440, 0)) MINUTE),
       IF(MOD(d.n, 5) = 0, s.duration * 60, FLOOR(s.duration * 60 * (0.32 + d.n * 0.024))),
       IF(MOD(d.n, 5) = 0, GREATEST(CAST(s.puzzle_count AS SIGNED) - 1 - MOD(d.n, 2), 0), s.puzzle_count),
       MOD(d.n, 3), IF(MOD(d.n, 3) = 0, 1, 0)
FROM tmp_mc112_users d
JOIN users u ON u.id = d.user_id
CROSS JOIN tmp_mc112_scenarios s
WHERE s.type = 'mystery' OR d.n <= 12;

INSERT INTO tmp_mc112_plan
    (n, scenario_id, user_id, participant_id, status, started_at, elapsed_seconds, solved_count, hint_count, mistakes)
SELECT d.n, s.id, NULL, p.id, IF(MOD(d.n, 5) = 0, 'failed', 'completed'),
       gs.started_at,
       IF(MOD(d.n, 5) = 0, s.duration * 60, FLOOR(s.duration * 60 * (0.40 + d.n * 0.035))),
       IF(MOD(d.n, 5) = 0, GREATEST(CAST(s.puzzle_count AS SIGNED) - 1, 0), s.puzzle_count),
       MOD(d.n + 1, 3), IF(MOD(d.n, 4) = 0, 1, 0)
FROM tmp_mc112_groups g
JOIN game_sessions gs ON gs.id = g.session_id AND gs.status = 'finished'
JOIN tmp_mc112_scenarios s ON s.id = gs.scenario_id
JOIN participants p ON p.session_id = gs.id
JOIN tmp_mc112_users d ON d.user_id = p.user_id AND d.username = p.nickname
WHERE g.n = 1 AND gs.started_at IS NOT NULL;

INSERT INTO game_attempts
    (scenario_id, user_id, participant_id, started_at, ended_at, status, elapsed_seconds)
SELECT d.scenario_id, d.user_id, d.participant_id, d.started_at,
       DATE_ADD(d.started_at, INTERVAL d.elapsed_seconds SECOND), d.status, d.elapsed_seconds
FROM tmp_mc112_plan d
WHERE NOT EXISTS (
    SELECT 1 FROM game_attempts ga
    WHERE ga.scenario_id = d.scenario_id AND ga.started_at = d.started_at
      AND ga.user_id <=> d.user_id AND ga.participant_id <=> d.participant_id
);

UPDATE tmp_mc112_plan d
JOIN game_attempts ga ON ga.scenario_id = d.scenario_id AND ga.started_at = d.started_at
    AND (ga.user_id <=> d.user_id) AND (ga.participant_id <=> d.participant_id)
SET d.attempt_id = ga.id;

-- 5. Αναλυτική πρόοδος, απαντήσεις, πραγματικά hints και αποδεικτικά.
-- Επιλέγουμε υπαρκτές αποδεκτές απαντήσεις και χρησιμοποιούμε points/point_cost.
CREATE TEMPORARY TABLE tmp_mc112_puzzles AS
SELECT p.id, p.scenario_id, p.points,
       ROW_NUMBER() OVER (PARTITION BY p.scenario_id ORDER BY p.position, p.id) AS puzzle_no,
       (SELECT pa.answer_value FROM puzzle_answers pa
        WHERE pa.puzzle_id = p.id ORDER BY pa.is_primary DESC, pa.id LIMIT 1) AS correct_answer
FROM puzzles p
JOIN tmp_mc112_scenarios s ON s.id = p.scenario_id;

INSERT INTO puzzle_progress (attempt_id, puzzle_id, status, solved_at)
SELECT d.attempt_id, p.id, 'solved',
       DATE_ADD(d.started_at, INTERVAL FLOOR(d.elapsed_seconds * p.puzzle_no / (d.solved_count + 1)) SECOND)
FROM tmp_mc112_plan d
JOIN tmp_mc112_puzzles p ON p.scenario_id = d.scenario_id AND p.puzzle_no <= d.solved_count
WHERE d.attempt_id IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM puzzle_progress pp WHERE pp.attempt_id = d.attempt_id AND pp.puzzle_id = p.id);

INSERT INTO player_answers (attempt_id, puzzle_id, answer_value, is_correct, answered_at)
SELECT d.attempt_id, p.id, 'demo_community_λάθος', 0,
       DATE_ADD(d.started_at, INTERVAL 5 SECOND)
FROM tmp_mc112_plan d
JOIN tmp_mc112_puzzles p ON p.scenario_id = d.scenario_id AND p.puzzle_no = 1
WHERE d.attempt_id IS NOT NULL AND d.mistakes > 0
  AND NOT EXISTS (
      SELECT 1 FROM player_answers pa WHERE pa.attempt_id = d.attempt_id AND pa.puzzle_id = p.id AND pa.is_correct = 0
  );

INSERT INTO player_answers (attempt_id, puzzle_id, answer_value, is_correct, answered_at)
SELECT d.attempt_id, p.id, p.correct_answer, 1, pp.solved_at
FROM tmp_mc112_plan d
JOIN tmp_mc112_puzzles p ON p.scenario_id = d.scenario_id AND p.puzzle_no <= d.solved_count
JOIN puzzle_progress pp ON pp.attempt_id = d.attempt_id AND pp.puzzle_id = p.id
WHERE NOT EXISTS (
    SELECT 1 FROM player_answers pa WHERE pa.attempt_id = d.attempt_id AND pa.puzzle_id = p.id AND pa.is_correct = 1
);

INSERT INTO used_hints (attempt_id, hint_id, used_at, points_charged)
SELECT d.attempt_id, h.id, DATE_ADD(d.started_at, INTERVAL (10 + 5 * h.position) SECOND), h.point_cost
FROM tmp_mc112_plan d
JOIN tmp_mc112_puzzles p ON p.scenario_id = d.scenario_id AND p.puzzle_no = 1
JOIN hints h ON h.puzzle_id = p.id AND h.position <= d.hint_count
WHERE d.attempt_id IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM used_hints uh WHERE uh.attempt_id = d.attempt_id AND uh.hint_id = h.id);

INSERT INTO unlocked_evidence (attempt_id, evidence_id, unlocked_at)
SELECT d.attempt_id, pu.evidence_id, MIN(pp.solved_at)
FROM tmp_mc112_plan d
JOIN puzzle_progress pp ON pp.attempt_id = d.attempt_id AND pp.status = 'solved'
JOIN puzzle_unlocks pu ON pu.puzzle_id = pp.puzzle_id
WHERE NOT EXISTS (
    SELECT 1 FROM unlocked_evidence ue WHERE ue.attempt_id = d.attempt_id AND ue.evidence_id = pu.evidence_id
)
GROUP BY d.attempt_id, pu.evidence_id;

INSERT INTO accusations (attempt_id, suspect_id, is_correct, created_at)
SELECT d.attempt_id, su.id, 1, DATE_ADD(d.started_at, INTERVAL d.elapsed_seconds SECOND)
FROM tmp_mc112_plan d
JOIN tmp_mc112_scenarios s ON s.id = d.scenario_id AND s.type = 'mystery'
JOIN suspects su ON su.scenario_id = s.id AND su.is_culprit = 1
WHERE d.status = 'completed' AND d.attempt_id IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM accusations a WHERE a.attempt_id = d.attempt_id AND a.is_correct = 1);

INSERT INTO accusation_evidence (accusation_id, evidence_id)
SELECT a.id, se.evidence_id
FROM tmp_mc112_plan d
JOIN accusations a ON a.attempt_id = d.attempt_id AND a.is_correct = 1
JOIN suspect_evidence se ON se.suspect_id = a.suspect_id
JOIN evidence e ON e.id = se.evidence_id AND e.scenario_id = d.scenario_id
WHERE NOT EXISTS (
    SELECT 1 FROM accusation_evidence ae WHERE ae.accusation_id = a.id AND ae.evidence_id = se.evidence_id
);

-- 6. Πόντοι σύμφωνα με docs/requirements/7-pontoi.md.
-- Λυμένοι γρίφοι - κόστος hints - λάθη + απόδειξη/κατηγορία ή απόδραση
-- + μπόνους χρόνου, πολλαπλασιαστής δυσκολίας, στρογγυλοποίηση στη δεκάδα.
UPDATE game_attempts ga
JOIN tmp_mc112_plan d ON d.attempt_id = ga.id
JOIN tmp_mc112_scenarios s ON s.id = d.scenario_id
SET ga.mistake_count = (
        SELECT COUNT(*) FROM player_answers pa WHERE pa.attempt_id = ga.id AND pa.is_correct = 0
    ),
    ga.score = CASE WHEN d.status = 'failed' THEN 0
    ELSE GREATEST(0, ROUND((
        (SELECT COALESCE(SUM(p.points), 0) FROM puzzle_progress pp
         JOIN puzzles p ON p.id = pp.puzzle_id WHERE pp.attempt_id = ga.id AND pp.status = 'solved')
        - (SELECT COALESCE(SUM(uh.points_charged), 0) FROM used_hints uh WHERE uh.attempt_id = ga.id)
        - IF(s.type = 'escape_room', 20, 10) *
          (SELECT COUNT(*) FROM player_answers pa WHERE pa.attempt_id = ga.id AND pa.is_correct = 0)
        + CASE WHEN s.type = 'escape_room' THEN 300 ELSE
            400 + 50 * (SELECT COUNT(*) FROM accusations a
                        JOIN accusation_evidence ae ON ae.accusation_id = a.id
                        WHERE a.attempt_id = ga.id AND a.is_correct = 1)
          END
        + GREATEST(0, ROUND(300 * (1 - ga.elapsed_seconds / (s.duration * 60))))
    ) * CASE s.difficulty WHEN 'medium' THEN 1.2 WHEN 'hard' THEN 1.5 ELSE 1.0 END / 10) * 10)
    END;

-- 7. Αξιολογήσεις και σχόλια μόνο για λογαριασμούς με ολοκληρωμένη
-- ή αποτυχημένη ατομική προσπάθεια. Μία αξιολόγηση ανά παίκτη/σενάριο.
INSERT INTO ratings (user_id, scenario_id, rating, created_at)
SELECT d.user_id, d.scenario_id, u.rating, DATE_ADD(d.started_at, INTERVAL (d.elapsed_seconds + 60) SECOND)
FROM tmp_mc112_plan d
JOIN tmp_mc112_users u ON u.user_id = d.user_id
WHERE d.attempt_id IS NOT NULL AND d.status IN ('completed', 'failed')
  AND NOT EXISTS (SELECT 1 FROM ratings r WHERE r.user_id = d.user_id AND r.scenario_id = d.scenario_id);

INSERT INTO comments (user_id, scenario_id, body, created_at)
SELECT d.user_id, d.scenario_id, CONCAT('[demo_community] ', u.comment_text),
       DATE_ADD(d.started_at, INTERVAL (d.elapsed_seconds + 60) SECOND)
FROM tmp_mc112_plan d
JOIN tmp_mc112_users u ON u.user_id = d.user_id
WHERE d.attempt_id IS NOT NULL AND d.status IN ('completed', 'failed')
  AND NOT EXISTS (
      SELECT 1 FROM comments c WHERE c.user_id = d.user_id AND c.scenario_id = d.scenario_id
  );

COMMIT;

-- 8. Γρήγορος έλεγχος: 20 παίκτες, 30 (ή 42 με escape room) προσπάθειες,
-- 2 ομάδες και 2 συνεδρίες, σε καθαρό seed χωρίς συγκρούσεις ονομάτων.
SELECT COUNT(*) AS demo_players
FROM tmp_mc112_users WHERE user_id IS NOT NULL;

SELECT COUNT(*) AS demo_attempts,
       COALESCE(SUM(status = 'completed'), 0) AS completed,
       COALESCE(SUM(status = 'failed'), 0) AS failed
FROM tmp_mc112_plan WHERE attempt_id IS NOT NULL;

SELECT COUNT(team_id) AS demo_teams, COUNT(session_id) AS demo_sessions
FROM tmp_mc112_groups;

DROP TEMPORARY TABLE IF EXISTS tmp_mc112_users, tmp_mc112_scenarios,
    tmp_mc112_puzzles, tmp_mc112_groups, tmp_mc112_plan;
