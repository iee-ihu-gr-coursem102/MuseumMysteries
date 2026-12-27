-- MuseumMysteries | Καθαρισμός δοκιμαστικής κοινότητας | Issue #112
-- Μόνο σε ανάπτυξη/δοκιμές, στη βάση που επιλέχθηκε στο phpMyAdmin.
-- Αφαιρεί τους 20 λογαριασμούς του seed_community.sql μαζί με τη
-- δραστηριότητά τους (μέσω foreign keys), όχι άλλους χρήστες ή σενάρια.
-- Μην χρησιμοποιείτε τους demo λογαριασμούς για πραγματικά δεδομένα.
-- Οι δύο demo συνεδρίες και ομάδες αφαιρούνται μόνο αν δεν έχουν
-- πλέον συμμετέχοντες/μέλη ή άλλες συνδεδεμένες συνεδρίες.
-- Κρατήστε αντίγραφο ασφαλείας πριν την εκτέλεση.

SET NAMES utf8mb4;
START TRANSACTION;

DROP TEMPORARY TABLE IF EXISTS tmp_mc112_cleanup_users;
CREATE TEMPORARY TABLE tmp_mc112_cleanup_users AS
SELECT id FROM users
WHERE username IN (
        'demo_community_anna', 'demo_community_nikos', 'demo_community_maria', 'demo_community_giorgos',
        'demo_community_sofia', 'demo_community_dimitris', 'demo_community_eva', 'demo_community_petros',
        'demo_community_eleni', 'demo_community_manos', 'demo_community_irini', 'demo_community_kostas',
        'demo_community_lena', 'demo_community_andreas', 'demo_community_zoe', 'demo_community_alexis',
        'demo_community_nadia', 'demo_community_thanos', 'demo_community_myrto', 'demo_community_stavros'
    )
    AND email = CONCAT(username, '@example.invalid');

-- Οι συμμετοχές έχουν ON DELETE SET NULL για user_id, οπότε
-- αφαιρούμε πρώτα τις συμμετοχές των demo λογαριασμών.
-- Τα αποτελέσματα συνεδριών και τα στοιχεία τους αφαιρούνται με CASCADE.
DELETE p FROM participants p
JOIN tmp_mc112_cleanup_users d ON d.id = p.user_id;

-- CASCADE για ατομικές προσπάθειες, βαθμολογίες, σχόλια και μέλη ομάδων.
DELETE u FROM users u
JOIN tmp_mc112_cleanup_users d ON d.id = u.id;

-- Μόνο οι δύο συγκεκριμένες συνεδρίες του δοκιμαστικού συγγραφέα.
-- Αν κάποιος μη demo παίκτης έχει συμμετάσχει, η συνεδρία διατηρείται.
DELETE gs FROM game_sessions gs
JOIN users u ON u.id = gs.creator_id AND u.username = 'creator'
WHERE ((gs.name = 'demo_community_Συνεδρία Α' AND gs.join_code = 'DMY22A')
    OR (gs.name = 'demo_community_Συνεδρία Β' AND gs.join_code = 'DMY22B'))
  AND NOT EXISTS (SELECT 1 FROM participants p WHERE p.session_id = gs.id);

-- Μόνο οι δύο συγκεκριμένες ομάδες, εφόσον δεν συνδέονται με μέλη
-- ή συνεδρίες που πρέπει να διατηρηθούν.
DELETE t FROM teams t
JOIN users u ON u.id = t.creator_id AND u.username = 'creator'
WHERE ((t.name = 'demo_community_Ομάδα Α' AND t.join_code = 'demo_community_team_a')
    OR (t.name = 'demo_community_Ομάδα Β' AND t.join_code = 'demo_community_team_b'))
  AND NOT EXISTS (SELECT 1 FROM team_members tm WHERE tm.team_id = t.id)
  AND NOT EXISTS (SELECT 1 FROM game_sessions gs WHERE gs.team_id = t.id);

COMMIT;
DROP TEMPORARY TABLE IF EXISTS tmp_mc112_cleanup_users;

-- Σε καθαρό seed, περιμένουμε 0 σε όλες τις στήλες.
SELECT
    (SELECT COUNT(*) FROM users
     WHERE LEFT(username, 15) = 'demo_community_'
       AND email = CONCAT(username, '@example.invalid')) AS remaining_demo_players,
    (SELECT COUNT(*) FROM game_sessions
     WHERE LEFT(name, 15) = 'demo_community_' AND join_code IN ('DMY22A', 'DMY22B')) AS remaining_demo_sessions,
    (SELECT COUNT(*) FROM teams
     WHERE LEFT(name, 15) = 'demo_community_'
       AND join_code IN ('demo_community_team_a', 'demo_community_team_b')) AS remaining_demo_teams;
