-- MuseumMysteries | Δεδομένα δοκιμής
-- Issue #28
-- Εκτελείται μετά το schema.sql.
-- Χρήση αποκλειστικά σε βάση ανάπτυξης/δοκιμών.
-- Δοκιμαστικός κωδικός χρηστών: Museum123!

SET NAMES utf8mb4;

START TRANSACTION;

-- ==========================================
-- 1. Δοκιμαστικοί χρήστες
-- ==========================================

INSERT INTO users (username, email, password_hash)
VALUES
    ('detective', 'detective@example.com', '$2y$10$6So6jlldn/.bVgutb43RfehHwji0rY26pt8blXfbo1aQflRETKA62'),
    ('creator', 'creator@example.com', '$2y$10$83dJIDLWt2in9gtPFzhZfuXRlF5UXOpyISn3WTbqNoVdFlqtlD58O'),
    ('dual_user', 'dual_user@example.com', '$2y$10$21VA81To2khH8vzf8SMyEeW2jkMvKFqfYNTzyFq/KTIXYTvLH3FLS'),
    ('admin', 'admin@example.com', '$2y$10$jaW0D6.9PtnJUWw5bWjgS.3fue7FWsHAH17VI4Ye9UT3KJgIoT1RO');
	
	-- ============================================
-- 2. Αντιστοίχιση χρηστών με ρόλους
-- ============================================
INSERT INTO user_roles (user_id, role_id)
SELECT id, 1 FROM users WHERE username = 'detective'
UNION ALL
SELECT id, 1 FROM users WHERE username = 'creator'
UNION ALL
SELECT id, 2 FROM users WHERE username = 'creator'
UNION ALL
SELECT id, 1 FROM users WHERE username = 'dual_user'
UNION ALL
SELECT id, 2 FROM users WHERE username = 'dual_user'
UNION ALL
SELECT id, 3 FROM users WHERE username = 'admin';

-- ============================================
-- 3. Προφίλ συγγραφέων
-- ============================================

INSERT INTO creator_profiles (user_id, profession, organization, bio)
SELECT id, 'Εκπαιδευτικός', '2ο Γυμνάσιο',
       'Δημιουργία εκπαιδευτικών σεναρίων μυστηρίου.'
FROM users WHERE username = 'creator'
UNION ALL
SELECT id, 'Μουσειοπαιδαγωγός', 'Μουσείο Τέχνης',
       'Δημιουργία και εξερεύνηση παιχνιδιών πολιτιστικής κληρονομιάς.'
FROM users WHERE username = 'dual_user';

-- ============================================
-- 4. Δοκιμαστικό σενάριο μυστηρίου
-- ============================================

INSERT INTO scenarios (
    creator_id,
    title,
    story,
    type,
    difficulty,
    duration,
    era,
    age_min,
    age_max,
    publication_status,
    max_accusations,
    did_you_know,
    reviewed_by,
    place,
    short_description,
    solution,
    visibility
)
SELECT
    id,
    'Θάνατος στο ατελιέ',
    'Παρίσι, φθινόπωρο του 1890. Ο καταξιωμένος ζωγράφος Ζακ Μπερνάρ εντοπίζεται νεκρός το πρωί της Πέμπτης στο ατελιέ του, δίπλα σε έναν μισοτελειωμένο καμβά. Ο ιατροδικαστής διαπιστώνει δηλητηρίαση από άγνωστη ουσία στο αψέντι του, ενώ ένα πολύτιμο προσχέδιο του νέου του πίνακα λείπει από το καβαλέτο. Τρία άτομα είχαν επισκεφθεί το ατελιέ το προηγούμενο βράδυ, ενώ ο ιδιοκτήτης του εστιατορίου απέναντι από το ατελιέ αναφέρει δεν είδε δυστυχώς τίποτα καθώς είχε κλείσει το μαγαζί νωρίς το απόγευμα της Τετάρτης.',
    'mystery',
    'medium',
    30,
    '1890',
    15,
    NULL,
    'published',
    2,
    'Τον 19ο αιώνα, η χρωστική «Πράσινο του Παρισιού» (Paris Green), ένα έντονο σμαραγδί χρώμα με βάση τον χαλκό και το αρσενικό, ήταν εξαιρετικά δημοφιλής στους ιμπρεσιονιστές ζωγράφους, όπως ο Βαν Γκογκ και ο Μονέ, παρά το γεγονός ότι ήταν θανατηφόρα τοξική.',
    (SELECT id FROM users WHERE username = 'admin'),
    'Παρίσι, Γαλλία',
    'Ο διάσημος ζωγράφος Ζακ Μπερνάρ βρίσκεται νεκρός στο ατελιέ του στη Μονμάρτρη, λίγο πριν τα εγκαίνια της μεγάλης του έκθεσης.',
    'Δράστης είναι ο Ανρί Ντιμπουά, ο έμπορος τέχνης του Ζακ Μπερνάρ. Ο Μπερνάρ είχε ανακαλύψει ότι ο Ντιμπουά πουλούσε πλαστά αντίγραφα των έργων του σε πλούσιους συλλέκτες και σκόπευε να τον καταγγείλει δημόσια στα εγκαίνια της έκθεσης. Ο Ντιμπουά έριξε αρσενικό (την πράσινη χρωστική που βρέθηκε ατελιέ) στο αψέντι του ζωγράφου στις 21:00 και πήρε το προσχέδιο για να εξαφανίσει τις σημειώσεις του.',
    'public'
FROM users
WHERE username = 'creator';

SET @mystery_id = LAST_INSERT_ID();

-- ============================================
-- 5. Αντικείμενα Europeana
-- ============================================

INSERT INTO artifacts (
    europeana_id,
    title,
    source_url
)
VALUES
(
    '/2059516/data_foodanddrink_O1254480',
    'Ποτήρι 19ου αιώνα',
    'https://www.europeana.eu/en/item/2059516/data_foodanddrink_O1254480'
),
(
    '/615/_j386cs754',
    'Επιστολή / Χειρόγραφο 19ου αιώνα',
    'https://www.europeana.eu/en/item/615/_j386cs754'
),
(
    '/2048001/AP_10146493',
    'Ρολόι τσέπης 19ου αιώνα',
    'https://www.europeana.eu/en/item/2048001/AP_10146493'
),
(
    '/1354/https___catalonica_bnc_cat_catalonicahub_lod_H702254_ent0',
    'Σχέδιο / Πορτρέτο 19ου αιώνα',
    'https://www.europeana.eu/en/item/1354/https___catalonica_bnc_cat_catalonicahub_lod_H702254_ent0'
	
);
SET @glass_id = (
    SELECT id FROM artifacts
    WHERE europeana_id =
    '/2059516/data_foodanddrink_O1254480'
);

SET @letter_id = (
    SELECT id FROM artifacts
    WHERE europeana_id = '/615/_j386cs754'
);

SET @watch_id = (
    SELECT id FROM artifacts
    WHERE europeana_id = '/2048001/AP_10146493'
);

SET @portrait_id = (
    SELECT id FROM artifacts
    WHERE europeana_id =
    '/1354/https___catalonica_bnc_cat_catalonicahub_lod_H702254_ent0'
);

-- ============================================
-- 6. Σύνδεση αντικειμένων με το σενάριο
-- ============================================

INSERT INTO scenario_artifacts (
    scenario_id,
    artifact_id,
    in_mystery
)
VALUES
(
    @mystery_id,
    @glass_id,
    'Δείχνει τον τρόπο θανάτου (δηλητηρίαση), χωρίς όμως να υποδεικνύει ποιος από τους τρεις υπόπτους έριξε την ουσία.'
),
(
    @mystery_id,
    @letter_id,
    'Επιβεβαιώνει ότι υπήρχε προγραμματισμένη επίσκεψη στο ατελιέ το βράδυ του εγκλήματος και δείχνει ότι ο αποστολέας είχε καλλιτεχνικό υπόβαθρο, αλλά δεν αποκαλύπτει τον αποστολέα.'
),
(
    @mystery_id,
    @watch_id,
    'Ορίζει τη χρονική στιγμή του θανάτου, την οποία ο παίκτης μπορεί να συγκρίνει με τα άλλοθι των υπόπτων.'
),
(
    @mystery_id,
    @portrait_id,
    'Αποκαλύπτει το κίνητρο της πλαστογραφίας και δείχνει τον Ντιμπουά ως τον μοναδικό ύποπτο με αυτόν τον ρόλο.'
);
-- ==========================================
-- 7. Γρίφοι σεναρίου μυστηρίου
-- ==========================================

INSERT INTO puzzles (
    scenario_id,
    type,
    prompt,
    position,
    max_attempts,
    points
)
VALUES (
    @mystery_id,
    'text',
    'Στο τραπέζι δίπλα στο καβαλέτο υπάρχει ένα μισοάδειο ποτήρι με θολό πράσινο υγρό και ένα κουταλάκι με ίχνη λευκής σκόνης που δεν είναι ζάχαρη. Ποιο χημικό στοιχείο, βασικό συστατικό των πράσινων χρωστικών της εποχής, εντοπίζεται στο ποτήρι;',
    1,
    NULL,
    100
);

SET @puzzle1_id = LAST_INSERT_ID();

INSERT INTO puzzles (
    scenario_id,
    type,
    prompt,
    position,
    max_attempts,
    points
)
VALUES (
    @mystery_id,
    'text',
    'Κάτω από τον καμβά στο τραπέζι βρίσκεται μια μισοσκισμένη επιστολή με ημερομηνία του 1890 και αναφορά σε μυστική συνάντηση στο ατελιέ εκείνο το βράδυ. Στο τέλος ξεχωρίζει μια περίτεχνη καλλιγραφική υπογραφή. Τι είδους υπόβαθρο δείχνει αυτή η υπογραφή για τον αποστολέα;',
    2,
    NULL,
    100
);

SET @puzzle2_id = LAST_INSERT_ID();

INSERT INTO puzzles (
    scenario_id,
    type,
    prompt,
    position,
    max_attempts,
    points
)
VALUES (
    @mystery_id,
    'text',
    'Το ρολόι τσέπης του Μπερνάρ έπεσε στο πάτωμα κατά την πτώση του και οι δείκτες του σταμάτησαν. Ο μικρός δείκτης βρίσκεται στο 9 και ο μεγάλος στο 12. Τι ώρα σταμάτησε το ρολόι;',
    3,
    NULL,
    100
);

SET @puzzle3_id = LAST_INSERT_ID();

INSERT INTO puzzles (
    scenario_id,
    type,
    prompt,
    position,
    max_attempts,
    points
)
VALUES (
    @mystery_id,
    'text',
    'Πίσω από το καβαλέτο βρέθηκε ένα τσαλακωμένο προσχέδιο πίνακα με την αφιέρωση «Για την έκθεση» και μια σημείωση του ζωγράφου: «Ο έμπορός μου πουλάει αντίγραφα χωρίς άδεια». Ποια συνοικία του Παρισιού φαίνεται στον πίνακα;',
    4,
    NULL,
    100
);

SET @puzzle4_id = LAST_INSERT_ID();

-- ==========================================
-- 8. Σωστές και αποδεκτές απαντήσεις
-- ==========================================

INSERT INTO puzzle_answers (
    puzzle_id,
    answer_value,
    is_primary
)
VALUES
    -- Γρίφος 1
    (@puzzle1_id, 'Αρσενικό', 1),
    (@puzzle1_id, 'arsenic', 0),
    (@puzzle1_id, 'As', 0),

    -- Γρίφος 2
    (@puzzle2_id, 'Καλλιτεχνικό', 1),
    (@puzzle2_id, 'καλλιτεχνικό υπόβαθρο', 0),
    (@puzzle2_id, 'artistic', 0),

    -- Γρίφος 3
    (@puzzle3_id, '21:00', 1),
    (@puzzle3_id, '9:00', 0),
    (@puzzle3_id, '21.00', 0),
    (@puzzle3_id, '9 μμ', 0),
    (@puzzle3_id, '9 μ.μ.', 0),

    -- Γρίφος 4
    (@puzzle4_id, 'Μονμάρτρη', 1),
    (@puzzle4_id, 'Μονμάρτης', 0),
    (@puzzle4_id, 'Montmartre', 0);
	
	-- ==========================================
-- 9. Βοηθήματα γρίφων (hints)
-- ==========================================

INSERT INTO hints (
    puzzle_id,
    hint_text,
    point_cost,
    position
)
VALUES
    -- Γρίφος 1
    (@puzzle1_id,
     'Παρατήρησε τη χημική σύσταση της βαφής «Πράσινο του Παρισιού» που χρησιμοποιούσαν οι ζωγράφοι τον 19ο αιώνα.',
     10, 1),

    (@puzzle1_id,
     'Πρόκειται για γνωστό δηλητήριο που χρησιμοποιούνταν συχνά σε μυθιστορήματα μυστηρίου της Belle Époque.',
     10, 2),

    (@puzzle1_id,
     'Το χημικό του σύμβολο ξεκινάει από A.',
     10, 3),

    -- Γρίφος 2
    (@puzzle2_id,
     'Παρατήρησε τις καμπύλες και την επιμέλεια στις γραμμές της υπογραφής.',
     10, 1),

    (@puzzle2_id,
     'Σκέψου ποιος χώρος ταιριάζει με περίτεχνη καλλιγραφία στο ατελιέ.',
     10, 2),

    -- Γρίφος 3
    (@puzzle3_id,
     'Δες σε ποιον αριθμό έχει σταματήσει ο ωροδείκτης και πού ο λεπτοδείκτης.',
     10, 1),

    (@puzzle3_id,
     'Πρόκειται για ώρα το βράδυ, όχι το πρωί.',
     10, 2),

    -- Γρίφος 4
    (@puzzle4_id,
     'Είναι η γνωστή καλλιτεχνική συνοικία του Παρισιού.',
     10, 1),

    (@puzzle4_id,
     'Βρίσκεται στο βόρειο τμήμα του Παρισιού και η απάντηση ξεκινάει από «Μ».',
     10, 2);
	 
	 -- ==========================================
-- 10. Σύνδεση γρίφων με αντικείμενα
-- ==========================================

INSERT INTO puzzle_artifacts (
    puzzle_id,
    artifact_id,
    correct_position
)
VALUES
    (@puzzle1_id, @glass_id, NULL),
    (@puzzle2_id, @letter_id, NULL),
    (@puzzle3_id, @watch_id, NULL),
    (@puzzle4_id, @portrait_id, NULL);
	
	-- ==========================================
-- 11. Ύποπτοι του μυστηρίου
-- ==========================================

INSERT INTO suspects (
    scenario_id,
    name,
    statement,
    alibi,
    is_culprit,
    occupation,
    image_ref
)
VALUES (
    @mystery_id,
    'Μαρί Λεγκράν',
    'Ισχυρίζεται ότι έφυγε νωρίς το απόγευμα μετά από λογομαχία για την αμοιβή της και πήγε κατευθείαν στο θέατρο.',
    'Στο θέατρο',
    0,
    'Μοντέλο και μούσα του ζωγράφου',
    'suspect-02'
);

SET @marie_id = LAST_INSERT_ID();

INSERT INTO suspects (
    scenario_id,
    name,
    statement,
    alibi,
    is_culprit,
    occupation,
    image_ref
)
VALUES (
    @mystery_id,
    'Ανρί Ντιμπουά',
    'Ισχυρίζεται ότι στις 9 μ.μ. βρισκόταν στο απέναντι εστιατόριο.',
    'Στο απέναντι εστιατόριο',
    1,
    'Έμπορος τέχνης',
    'suspect-08'
);

SET @henri_id = LAST_INSERT_ID();

INSERT INTO suspects (
    scenario_id,
    name,
    statement,
    alibi,
    is_culprit,
    occupation,
    image_ref
)
VALUES (
    @mystery_id,
    'Λουί Μορό',
    'Δηλώνει ότι καθάρισε τα πινέλα νωρίς και πέρασε το βράδυ στο σπίτι του με την οικογένειά του.',
    'Στο σπίτι του με την οικογένειά του',
    0,
    'Μαθητευόμενος ζωγράφος',
    'suspect-05'
);

SET @louis_id = LAST_INSERT_ID();

-- ==========================================
-- 12. Αποδεικτικά στοιχεία μυστηρίου
-- ==========================================

INSERT INTO evidence (
    scenario_id,
    description,
    artifact_id,
    position
)
VALUES (
    @mystery_id,
    'Δείχνει τον τρόπο θανάτου (δηλητηρίαση), χωρίς όμως να υποδεικνύει ποιος από τους τρεις υπόπτους έριξε την ουσία.',
    @glass_id,
    1
);

SET @evidence1_id = LAST_INSERT_ID();

INSERT INTO evidence (
    scenario_id,
    description,
    artifact_id,
    position
)
VALUES (
    @mystery_id,
    'Επιβεβαιώνει ότι υπήρχε προγραμματισμένη επίσκεψη στο ατελιέ το βράδυ του εγκλήματος και δείχνει ότι ο αποστολέας είχε καλλιτεχνικό υπόβαθρο, αλλά δεν αποκαλύπτει τον αποστολέα.',
    @letter_id,
    2
);

SET @evidence2_id = LAST_INSERT_ID();

INSERT INTO evidence (
    scenario_id,
    description,
    artifact_id,
    position
)
VALUES (
    @mystery_id,
    'Ορίζει τη χρονική στιγμή του θανάτου, την οποία ο παίκτης μπορεί να συγκρίνει με τα άλλοθι των υπόπτων.',
    @watch_id,
    3
);

SET @evidence3_id = LAST_INSERT_ID();

INSERT INTO evidence (
    scenario_id,
    description,
    artifact_id,
    position
)
VALUES (
    @mystery_id,
    'Αποκαλύπτει το κίνητρο της πλαστογραφίας και δείχνει τον Ντιμπουά ως τον μοναδικό ύποπτο με αυτόν τον ρόλο.',
    @portrait_id,
    4
);

SET @evidence4_id = LAST_INSERT_ID();

-- ==========================================
-- 13. Σύνδεση υπόπτων με αποδεικτικά στοιχεία
-- ==========================================

INSERT INTO suspect_evidence (
    suspect_id,
    evidence_id
)
VALUES
    (@henri_id, @evidence3_id),
    (@henri_id, @evidence4_id);
	
	-- ==========================================
-- 14. Ξεκλείδωμα αποδεικτικών στοιχείων
-- ==========================================

INSERT INTO puzzle_unlocks (
    puzzle_id,
    evidence_id
)
VALUES
    (@puzzle1_id, @evidence1_id),
    (@puzzle2_id, @evidence2_id),
    (@puzzle3_id, @evidence3_id),
    (@puzzle4_id, @evidence4_id);
	
	-- ==========================================
-- Ολοκλήρωση συναλλαγής
-- ==========================================

COMMIT;