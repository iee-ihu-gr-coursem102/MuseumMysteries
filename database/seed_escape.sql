-- MuseumMysteries | Δοκιμαστικό σενάριο Escape Room: «Κλειδωμένοι στο αρχείο»
-- Εκτελείται στο phpMyAdmin μετά το schema.sql και το seed.sql.

SET NAMES utf8mb4;

START TRANSACTION;

-- ============================================
-- 1. Σενάριο Escape Room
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
    visibility,
    cover_image
)
SELECT
    id,
    'Κλειδωμένοι στο αρχείο',
    'Βράδυ του 1885 στο ιστορικό αρχείο της Εθνικής Βιβλιοθήκης του Δουβλίνου. Ο επιστάτης έχει ήδη σβήσει τα περισσότερα φώτα και η πλαϊνή έξοδος ασφαλίζει με τρία λουκέτα. Στο γραφείο και στα ράφια βρίσκονται 3 τεκμήρια που κρύβουν τα ψηφία των κωδικών τους.',
    'escape_room',
    'easy',
    12,                                  -- λεπτά: ~4' ανά λουκέτο
    '1885',
    12,
    NULL,
    'published',
    NULL,
    'Τον 18ο και τον 19ο αιώνα, οι βοτανικές μελέτες λουλουδιών (όπως τα κρίνα) δεν ζωγραφίζονταν μόνο για διακόσμηση, αλλά ως ακριβή οπτικά αρχεία ειδών, συχνά από εξωτικούς κήπους και συλλογές, πριν καν υπάρξει η έγχρωμη φωτογραφία.',
    (SELECT id FROM users WHERE username = 'admin'),
    'Εθνική Βιβλιοθήκη, Δουβλίνο, Ιρλανδία',
    'Η βαριά πόρτα του ιστορικού αρχείου κλείνει πίσω σας καθώς πέφτει η νύχτα. Λύστε 3 γρίφους με αντικείμενα του αρχείου για να ανοίξετε τα τρία λουκέτα της εξόδου.',
    'Τα 3 στοιχεία δίνουν με τη σειρά τους κωδικούς των λουκέτων. Το Στοιχείο 1 δίνει τον κωδικό 18 για το Λουκέτο 1, το Στοιχείο 2 δίνει τον κωδικό 233 για το Λουκέτο 2 και το Στοιχείο 3 δίνει τον κωδικό 24 για το Λουκέτο 3, και η πλαϊνή έξοδος ανοίγει.',
    'public',
    'https://gams.uni-graz.at/iiif/o:km.9252%2FIMAGE.1/full/full/0/default.jpg'   -- εξώφυλλο: η εικόνα του πρώτου στοιχείου (#184)
FROM users
WHERE username = 'creator';

SET @escape_id = LAST_INSERT_ID();

-- ============================================
-- 2. Αντικείμενα Europeana (artifacts)
-- ============================================
-- Τα ίδια αντικείμενα υπάρχουν ήδη στο seed.sql (#151), με πλήρη στοιχεία:
-- το IGNORE τα κρατά όπως είναι και προσθέτει μόνο όσα λείπουν.

INSERT IGNORE INTO artifacts (
    europeana_id,
    title,
    source_url,
    image_url,
    date_text
)
VALUES
(
    '/09403/https___gams_uni_graz_at_o_km_9252_CHO',
    'Κλειδί ιστορικού αρχείου 19ου αιώνα / skeleton key',
    'https://www.europeana.eu/en/item/09403/https___gams_uni_graz_at_o_km_9252_CHO',
    'https://gams.uni-graz.at/iiif/o:km.9252%2FIMAGE.1/full/full/0/default.jpg',
    '19ος αιώνας'
),
(
    '/719/_zk528806m',
    'Dublin City Council Minutes Volume 42 - 1η σελίδα',
    'https://www.europeana.eu/en/item/719/_zk528806m',
    'https://repository.dri.ie/loris/zk528806m:0000cr31f/full/full/0/default.jpg',
    '19ος αιώνας'
),
(
    '/90402/RP_T_1976_67',
    'Yellow and White Lilies',
    'https://www.europeana.eu/en/item/90402/RP_T_1976_67',
    'https://lh3.googleusercontent.com/UpsCzybdSkstc-BCe5sS-GSK-RH5SJLPsQVispqO_HYgrQ6SN9yIaUPfmYGvqHo6_SPMEpu8j-2n6Zelc6rxqvgywTY=s0',
    '19ος αιώνας'
);

-- Βάσεις που φτιάχτηκαν πριν από το #184 έχουν ακόμη τη δοκιμαστική εικόνα (sample.jpg):
-- τη διορθώνουμε μόνο σε όσα την έχουν, χωρίς να αγγίζουμε αλλαγές του Admin.
UPDATE artifacts SET image_url = 'https://gams.uni-graz.at/iiif/o:km.9252%2FIMAGE.1/full/full/0/default.jpg'
 WHERE europeana_id = '/09403/https___gams_uni_graz_at_o_km_9252_CHO' AND image_url = 'frontend/img/sample.jpg';
UPDATE artifacts SET image_url = 'https://repository.dri.ie/loris/zk528806m:0000cr31f/full/full/0/default.jpg'
 WHERE europeana_id = '/719/_zk528806m' AND image_url = 'frontend/img/sample.jpg';
UPDATE artifacts SET image_url = 'https://lh3.googleusercontent.com/UpsCzybdSkstc-BCe5sS-GSK-RH5SJLPsQVispqO_HYgrQ6SN9yIaUPfmYGvqHo6_SPMEpu8j-2n6Zelc6rxqvgywTY=s0'
 WHERE europeana_id = '/90402/RP_T_1976_67' AND image_url = 'frontend/img/sample.jpg';
UPDATE scenarios SET cover_image = 'https://gams.uni-graz.at/iiif/o:km.9252%2FIMAGE.1/full/full/0/default.jpg'
 WHERE title = 'Κλειδωμένοι στο αρχείο' AND cover_image = 'frontend/img/sample.jpg';

SET @key_id = (
    SELECT id FROM artifacts
    WHERE europeana_id = '/09403/https___gams_uni_graz_at_o_km_9252_CHO'
);

SET @minutes_id = (
    SELECT id FROM artifacts
    WHERE europeana_id = '/719/_zk528806m'
);

SET @lilies_id = (
    SELECT id FROM artifacts
    WHERE europeana_id = '/90402/RP_T_1976_67'
);

-- ============================================
-- 3. Σύνδεση αντικειμένων με το σενάριο
-- ============================================

INSERT INTO scenario_artifacts (
    scenario_id,
    artifact_id,
    in_mystery
)
VALUES
(
    @escape_id,
    @key_id,
    'Δίνει τον διψήφιο κωδικό για το Λουκέτο 1.'
),
(
    @escape_id,
    @minutes_id,
    'Δίνει τον τριψήφιο κωδικό για το Λουκέτο 2.'
),
(
    @escape_id,
    @lilies_id,
    'Δίνει τον διψήφιο κωδικό για το Λουκέτο 3.'
);

-- ============================================
-- 4. Αποδεικτικά στοιχεία (evidence)
-- ============================================

INSERT INTO evidence (
    scenario_id,
    description,
    artifact_id,
    position
)
VALUES (
    @escape_id,
    'Κλειδί ιστορικού αρχείου 19ου αιώνα / skeleton key',
    @key_id,
    1
);

SET @evidence_e1 = LAST_INSERT_ID();

INSERT INTO evidence (
    scenario_id,
    description,
    artifact_id,
    position
)
VALUES (
    @escape_id,
    'Dublin City Council Minutes Volume 42 - 1η σελίδα',
    @minutes_id,
    2
);

SET @evidence_e2 = LAST_INSERT_ID();

INSERT INTO evidence (
    scenario_id,
    description,
    artifact_id,
    position
)
VALUES (
    @escape_id,
    'Yellow and White Lilies',
    @lilies_id,
    3
);

SET @evidence_e3 = LAST_INSERT_ID();

-- ============================================
-- 5. Γρίφοι (puzzles - 1 ανά λουκέτο)
-- ============================================

INSERT INTO puzzles (
    scenario_id,
    type,
    prompt,
    position,
    max_attempts,
    points
)
VALUES (
    @escape_id,
    'text',
    'Δίπλα στο παλιό σιδερένιο κλειδί βρίσκεται η ετικέτα καταγραφής του με τον κωδικό τεκμηρίου. Ο κωδικός κρύβεται στον τρόπο που κλείνει αυτή η σειρά αριθμών. Ποιος είναι ο κωδικός για το πρώτο λουκέτο;',
    1,
    NULL,
    150
);

SET @puzzle_e1 = LAST_INSERT_ID();

INSERT INTO puzzles (
    scenario_id,
    type,
    prompt,
    position,
    max_attempts,
    points
)
VALUES (
    @escape_id,
    'text',
    'Στο τραπέζι του αρχείου βρίσκεται ανοιχτός ένας τόμος πρακτικών με χειρόγραφες καταχωρίσεις. Ποιός αριθμός σελίδας είναι γραμμένος στο χειρόγραφο;',
    2,
    NULL,
    150
);

SET @puzzle_e2 = LAST_INSERT_ID();

INSERT INTO puzzles (
    scenario_id,
    type,
    prompt,
    position,
    max_attempts,
    points
)
VALUES (
    @escape_id,
    'text',
    'Στον τοίχο του αρχείου κρέμεται μια μελέτη με κίτρινα και λευκά κρίνα. Παρατήρησε τα κλειστά και ανοιχτά άνθη που ξεχωρίζουν στην εικόνα. Ποιος διψήφιος κωδικός σχηματίζεται από αυτά τα δύο μέρη;',
    3,
    NULL,
    150
);

SET @puzzle_e3 = LAST_INSERT_ID();

-- ============================================
-- 6. Ξεκλείδωμα στοιχείων (puzzle_unlocks)
-- ============================================

INSERT INTO puzzle_unlocks (
    puzzle_id,
    evidence_id
)
VALUES
    (@puzzle_e1, @evidence_e1),
    (@puzzle_e2, @evidence_e2),
    (@puzzle_e3, @evidence_e3);

-- ============================================
-- 7. Σωστές και αποδεκτές απαντήσεις
-- ============================================

INSERT INTO puzzle_answers (
    puzzle_id,
    answer_value,
    is_primary
)
VALUES
    -- Γρίφος 1
    (@puzzle_e1, '18', 1),
    (@puzzle_e1, 'δεκαοκτώ', 0),
    (@puzzle_e1, 'δεκαοχτώ', 0),

    -- Γρίφος 2
    (@puzzle_e2, '233', 1),
    (@puzzle_e2, 'διακόσια τριάντα τρία', 0),

    -- Γρίφος 3
    (@puzzle_e3, '24', 1),
    (@puzzle_e3, 'είκοσι τέσσερα', 0);

-- ============================================
-- 8. Βοηθήματα γρίφων (hints)
-- ============================================

INSERT INTO hints (
    puzzle_id,
    hint_text,
    point_cost,
    position
)
VALUES
    -- Γρίφος 1
    (@puzzle_e1, 'Ο κωδικός είναι διψήφιος.', 20, 1),
    (@puzzle_e1, 'Στην ετικέτα: 1155 – ?', 30, 2),

    -- Γρίφος 2
    (@puzzle_e2, 'Κοίτα προσεκτικά τις πάνω γωνίες της ανοιχτής σελίδας στο χειρόγραφο.', 20, 1),

    -- Γρίφος 3
    (@puzzle_e3, 'Μέτρησε χωριστά τα κλειστά και τα ανοιχτά και ένωσέ τα.', 20, 1),
    (@puzzle_e3, 'Ξεκίνα μετρώντας πρώτα όσα δεν έχουν ανοίξει ακόμα.', 30, 2);

-- ============================================
-- 9. Λουκέτα (locks)
-- ============================================

INSERT INTO locks (
    scenario_id,
    puzzle_id,
    clue,
    correct_code
)
VALUES
    (@escape_id, @puzzle_e1, 'Ο αριθμός που κλείνει τη σειρά στην ετικέτα του κλειδιού', '18'),
    (@escape_id, @puzzle_e2, 'Ο αριθμός σελίδας στον ανοιχτό τόμο πρακτικών', '233'),
    (@escape_id, @puzzle_e3, 'Κλειστά και ανοιχτά κρίνα', '24');

-- ============================================
-- Ολοκλήρωση συναλλαγής
-- ============================================

COMMIT;