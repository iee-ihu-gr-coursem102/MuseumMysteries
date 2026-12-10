-- MuseumMysteries | Issue #28
-- Έλεγχοι δοκιμαστικών δεδομένων: Θάνατος στο ατελιέ
-- Εκτέλεση μετά το schema.sql και το seed.sql, στην επιλεγμένη βάση.
-- Μόνο SELECT: δεν τροποποιούνται δεδομένα.
-- Τα αναμενόμενα πλήθη αφορούν καθαρή βάση με το συγκεκριμένο seed.
-- Τα αυτόματα IDs μπορεί να διαφέρουν μεταξύ εγκαταστάσεων.

-- 1. Πλήθος εγγραφών (αναμενόμενο σύνολο: 65)
SELECT 'users' AS table_name, COUNT(*) AS total FROM users
UNION ALL SELECT 'user_roles', COUNT(*) FROM user_roles
UNION ALL SELECT 'creator_profiles', COUNT(*) FROM creator_profiles
UNION ALL SELECT 'scenarios', COUNT(*) FROM scenarios
UNION ALL SELECT 'artifacts', COUNT(*) FROM artifacts
UNION ALL SELECT 'scenario_artifacts', COUNT(*) FROM scenario_artifacts
UNION ALL SELECT 'puzzles', COUNT(*) FROM puzzles
UNION ALL SELECT 'puzzle_answers', COUNT(*) FROM puzzle_answers
UNION ALL SELECT 'hints', COUNT(*) FROM hints
UNION ALL SELECT 'puzzle_artifacts', COUNT(*) FROM puzzle_artifacts
UNION ALL SELECT 'suspects', COUNT(*) FROM suspects
UNION ALL SELECT 'evidence', COUNT(*) FROM evidence
UNION ALL SELECT 'suspect_evidence', COUNT(*) FROM suspect_evidence
UNION ALL SELECT 'puzzle_unlocks', COUNT(*) FROM puzzle_unlocks;

-- 2. Χρήστες και ρόλοι (6 γραμμές)
SELECT u.id, u.username, r.name AS role
FROM users AS u
JOIN user_roles AS ur ON u.id = ur.user_id
JOIN roles AS r ON ur.role_id = r.id
ORDER BY u.username, r.id;

-- 3. Σενάριο, δημιουργός και διαχειριστής (1 γραμμή)
SELECT s.id AS scenario_id, s.title, s.type, s.difficulty,
       s.duration, s.publication_status, u.username AS creator,
       a.username AS reviewed_by
FROM scenarios AS s
JOIN users AS u ON s.creator_id = u.id
LEFT JOIN users AS a ON s.reviewed_by = a.id;

-- 4. Σενάριο και αντικείμενα Europeana (4 γραμμές)
SELECT s.id AS scenario_id, s.title AS scenario_title,
       a.id AS artifact_id, a.title AS artifact_title,
       a.europeana_id, sa.in_mystery
FROM scenarios AS s
JOIN scenario_artifacts AS sa ON s.id = sa.scenario_id
JOIN artifacts AS a ON sa.artifact_id = a.id
ORDER BY a.id;

-- 5. Γρίφοι και αντικείμενα (4 γραμμές, correct_position NULL)
SELECT p.id AS puzzle_id, p.scenario_id, p.position AS puzzle_position,
       p.type AS puzzle_type, a.id AS artifact_id,
       a.title AS artifact_title, pa.correct_position
FROM puzzles AS p
JOIN puzzle_artifacts AS pa ON p.id = pa.puzzle_id
JOIN artifacts AS a ON pa.artifact_id = a.id
ORDER BY p.position;

-- 6. Γρίφοι και απαντήσεις (14 γραμμές, μία κύρια ανά γρίφο)
SELECT p.id AS puzzle_id, p.position AS puzzle_position,
       pa.answer_value, pa.is_primary
FROM puzzles AS p
JOIN puzzle_answers AS pa ON p.id = pa.puzzle_id
ORDER BY p.position, pa.is_primary DESC, pa.id;

-- 7. Γρίφοι και βοηθήματα (9 γραμμές, προσωρινό κόστος 10)
SELECT p.id AS puzzle_id, p.position AS puzzle_position,
       h.id AS hint_id, h.hint_text, h.point_cost,
       h.position AS hint_position
FROM puzzles AS p
JOIN hints AS h ON p.id = h.puzzle_id
ORDER BY p.position, h.position;

-- 8. Ύποπτοι και αποδεικτικά στοιχεία (4 γραμμές)
SELECT s.id AS suspect_id, s.name AS suspect_name, s.occupation,
       s.is_culprit, e.position AS evidence_position,
       a.title AS artifact_title, e.description AS evidence_description
FROM suspects AS s
LEFT JOIN suspect_evidence AS se ON s.id = se.suspect_id
LEFT JOIN evidence AS e ON se.evidence_id = e.id
LEFT JOIN artifacts AS a ON e.artifact_id = a.id
ORDER BY s.id, e.position;

-- 9. Κανόνες ξεκλειδώματος (4 γραμμές, αντίστοιχες θέσεις 1–4)
SELECT p.id AS puzzle_id, p.position AS puzzle_position,
       e.id AS evidence_id, e.position AS evidence_position,
       a.title AS artifact_title, e.description AS unlocked_evidence
FROM puzzles AS p
JOIN puzzle_unlocks AS pu ON p.id = pu.puzzle_id
JOIN evidence AS e ON pu.evidence_id = e.id
JOIN artifacts AS a ON e.artifact_id = a.id
ORDER BY p.position;
