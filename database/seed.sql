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
SELECT u.id, r.id
FROM users AS u
JOIN roles AS r ON r.name = 'player'
WHERE u.username IN ('detective', 'creator', 'dual_user')

UNION ALL

SELECT u.id, r.id
FROM users AS u
JOIN roles AS r ON r.name = 'creator'
WHERE u.username IN ('creator', 'dual_user')

UNION ALL

SELECT u.id, r.id
FROM users AS u
JOIN roles AS r ON r.name = 'admin'
WHERE u.username = 'admin';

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
    visibility,
    cover_image
)
SELECT
    id,
    'Θάνατος στο ατελιέ',
    'Παρίσι, φθινόπωρο του 1890. Ο καταξιωμένος ζωγράφος Ζακ Μπερνάρ εντοπίζεται νεκρός το πρωί της Πέμπτης στο ατελιέ του, δίπλα σε έναν μισοτελειωμένο καμβά. Ο ιατροδικαστής διαπιστώνει δηλητηρίαση από άγνωστη ουσία στο αψέντι του, ενώ ένα πολύτιμο προσχέδιο του νέου του πίνακα λείπει από το καβαλέτο. Τρία άτομα είχαν επισκεφθεί το ατελιέ το προηγούμενο βράδυ, ενώ ο ιδιοκτήτης του εστιατορίου απέναντι από το ατελιέ αναφέρει ότι δεν είδε δυστυχώς τίποτα καθώς είχε κλείσει το μαγαζί νωρίς το απόγευμα της Τετάρτης.',
    'mystery',
    'medium',
    20,                                  -- λεπτά: ~4' ανά στοιχείο + 5' για καταθέσεις/κατηγορία
    '1890',
    15,
    NULL,
    'published',
    2,
    'Τον 19ο αιώνα, η χρωστική «Πράσινο του Παρισιού» (Paris Green), ένα έντονο σμαραγδί χρώμα με βάση τον χαλκό και το αρσενικό, ήταν εξαιρετικά δημοφιλής στους ιμπρεσιονιστές ζωγράφους, όπως ο Βαν Γκογκ και ο Μονέ, παρά το γεγονός ότι ήταν θανατηφόρα τοξική.',
    (SELECT id FROM users WHERE username = 'admin'),
    'Παρίσι, Γαλλία',
    'Ο διάσημος ζωγράφος Ζακ Μπερνάρ βρίσκεται νεκρός στο ατελιέ του στη Μονμάρτρη, λίγο πριν τα εγκαίνια της μεγάλης του έκθεσης.',
    'Δράστης είναι ο Ανρί Ντιμπουά, ο έμπορος τέχνης του Ζακ Μπερνάρ. Ο Μπερνάρ είχε ανακαλύψει ότι ο Ντιμπουά πουλούσε πλαστά αντίγραφα των έργων του σε πλούσιους συλλέκτες και σκόπευε να τον καταγγείλει δημόσια στα εγκαίνια της έκθεσης. Ο Ντιμπουά έριξε αρσενικό (την πράσινη χρωστική που βρέθηκε στο ατελιέ) στο αψέντι του ζωγράφου στις 21:00 και πήρε το προσχέδιο για να εξαφανίσει τις σημειώσεις του.',
     'public',
    'https://api.europeana.eu/thumbnail/v3/400/60e50e43dbb99e2db1e70bde8bea8bef'
FROM users
WHERE username = 'creator';

SET @mystery_id = LAST_INSERT_ID();

-- ============================================
-- 5. Αντικείμενα Europeana
-- ============================================
INSERT INTO artifacts (
    europeana_id,
    title,
    creator,
    museum,
    date_text,
    description,
    image_url,
    iiif_url,
    source_url,
    rights,
    place,
    object_type
) VALUES
('/15508/https___id_kulturpool_at_c3a9980a_1d32_4b15_b0d3_f062a31046cc_cho', 'ABSINTHE ROBETTE', 'Privat-Livemont', 'The Albertina Museum', '1896', NULL, 'https://api.europeana.eu/thumbnail/v3/400/60e50e43dbb99e2db1e70bde8bea8bef', 'https://sammlungenonline.albertina.at/apis/iiif/presentation/v2/1-objects-153947/manifest', 'https://sammlungenonline.albertina.at/objects/153947', 'http://creativecommons.org/publicdomain/mark/1.0/', NULL, 'prints (visual works)'),
('/615/_j386cs754', 'Letter', 'Wide Street Commission', 'Dublin City Library and Archive', '1820-1825', 'A letter which accompanies the other items from 423 which are maps of Crown Alley, Cope Street, Ardill’s Row, Temple Bar, Aston’s Quay and Wellington Quay', 'https://repository.dri.ie/images/j386cs754:j673dp590/full/full/0/default.jpg', 'https://repository.dri.ie/iiif/j386cs754/manifest.json', 'https://doi.org/10.7486/DRI.j386cs754', 'http://creativecommons.org/licenses/by-nc-nd/4.0/', 'Crown Alley', 'Image'),
('/2048001/AP_10146493', 'zakhorloge', 'onbekend', 'Royal Institute for Cultural Heritage', ' 1876/1900', NULL, 'https://api.europeana.eu/thumbnail/v2/url.json?uri=http%3A%2F%2Fbalat.kikirpa.be%2Ftimthumb.php%3Fsrc%3Dhttp%3A%2F%2Fbalat.kikirpa.be%2Fimage%2Fthumbnail%2FM145384.jpg%26q%3D75%26w%3D250&type=IMAGE', 'https://iiif.europeana.eu/presentation/2048001/AP_10146493/manifest', 'http://balat.kikirpa.be/object/148334', 'http://creativecommons.org/licenses/by-nc-sa/3.0/', 'Brussels', 'zakhorloge'),
('/1354/https___catalonica_bnc_cat_catalonicahub_lod_H702254_ent0', 'Le Sacré Coeur, Montmartre', 'Ramon Casas', 'National Museum of Art of Catalonia', 'c. 1900', NULL, 'https://api.europeana.eu/thumbnail/v3/400/13a04485a02498935876b4cfd056ab4a', 'https://iiif.europeana.eu/presentation/1354/https___catalonica_bnc_cat_catalonicahub_lod_H702254_ent0/manifest', 'https://www.museunacional.cat/en/permalink/H702254', 'http://creativecommons.org/licenses/by-nc/4.0/', NULL, 'painting (visual work)'),
('/09403/https___gams_uni_graz_at_o_km_9252_CHO', 'Dietrich KM-O.1155-18', NULL, 'University of Graz', NULL, 'Dietrich aus Stahl', 'https://gams.uni-graz.at/iiif/o:km.9252%2FIMAGE.1/full/full/0/default.jpg', 'https://iiif.europeana.eu/presentation/09403/https___gams_uni_graz_at_o_km_9252_CHO/manifest', 'https://gams.uni-graz.at/o:km.9252', 'http://creativecommons.org/licenses/by-nc-sa/4.0/', NULL, 'skeleton key'),
('/719/_zk528806m', 'Dublin City Council Minutes Volume 42', NULL, 'Dublin City Library and Archive', '1880-10-25 - 1880-10-25', NULL, 'https://repository.dri.ie/loris/zk528806m:0000cr31f/full/full/0/default.jpg', NULL, 'https://doi.org/10.7486/DRI.zk528806m', 'http://creativecommons.org/licenses/by-sa/4.0/', 'City Hall, Cork Hill, Dublin', NULL),
('/90402/RP_T_1976_67', 'Yellow and White Lilies', NULL, 'Rijksmuseum', '1780', 'At the age of twenty Willem van Leen moved to Paris, where he lived for three years. There, he frequently drew the – often exotic – blooms in the Jardin des Plantes. Upon his return he specialised in flower painting, and became an art dealer. Van Leen made studies of flowers – like these lilies, which were sent to him – into old age. He used them to compose his painted still lifes.', 'https://lh3.googleusercontent.com/UpsCzybdSkstc-BCe5sS-GSK-RH5SJLPsQVispqO_HYgrQ6SN9yIaUPfmYGvqHo6_SPMEpu8j-2n6Zelc6rxqvgywTY=s0', 'https://iiif.europeana.eu/presentation/90402/RP_T_1976_67/manifest', 'http://hdl.handle.net/10934/RM0001.COLLECT.230872', 'http://creativecommons.org/publicdomain/mark/1.0/', NULL, 'drawing'),
('/90402/SK_C_5', 'Militia Company of District II under the Command of Captain Frans Banninck Cocq, Known as the ‘Night Watch’', NULL, 'Rijksmuseum', '1642', NULL, 'https://lh3.googleusercontent.com/J-mxAE7CPu-DXIOx4QKBtb0GC4ud37da1QK7CzbTIDswmvZHXhLm4Tv2-1H3iBXJWAW_bHm7dMl3j5wv_XiWAg55VOM=s0', 'https://iiif.europeana.eu/presentation/90402/SK_C_5/manifest', 'http://hdl.handle.net/10934/RM0001.COLLECT.5216', 'http://creativecommons.org/publicdomain/mark/1.0/', 'Amsterdam', 'painting'),
('/90402/SK_A_4', 'The Threatened Swan', NULL, 'Rijksmuseum', '1650', 'A swan fiercely defends its nest against a dog. In later centuries this scuffle was interpreted as a political allegory: the white swan was thought to symbolize the Dutch statesman Johan de Witt (assassinated in 1672) protecting the country from its enemies. This was the meaning attached to the painting when it became the very first acquisition to enter the Nationale Kunstgalerij (the forerunner of the Rijksmuseum) in 1800.', 'https://lh3.googleusercontent.com/tm1DbZrAP0uBM-OJhLwvKir1Le5LglRF_bvbaNi6m-F_pIyttsWQz040soRY9pWA9PgNEYFA_fBkg_keYixRXCAjz9Q=s0', 'https://iiif.europeana.eu/presentation/90402/SK_A_4/manifest', 'http://hdl.handle.net/10934/RM0001.COLLECT.5829', 'http://creativecommons.org/publicdomain/mark/1.0/', NULL, 'painting'),
('/90402/SK_C_6', 'The Sampling Officials of the Amsterdam Drapers’ Guild, known as ‘The Syndics’', NULL, 'Rijksmuseum', '1662', 'This is Rembrandt’s first and only corporate group portrait. The Syndics stands out for its exceptionally large format and more than life-sized figures. All eyes of the sampling officials – who assessed the quality of dyed cloth – are turned to us and one figure even rises from his chair as if to acknowledge our presence. Because of the low vantage point, the table seems to jut out of the picture.', 'https://lh3.googleusercontent.com/gShVRyvLLbwVB8jeIPghCXgr96wxTHaM4zqfmxIWRsUpMhMn38PwuUU13o1mXQzLMt5HFqX761u8Tgo4L_JG1XLATvw=s0', 'https://iiif.europeana.eu/presentation/90402/SK_C_6/manifest', 'http://hdl.handle.net/10934/RM0001.COLLECT.5217', 'http://creativecommons.org/publicdomain/mark/1.0/', NULL, 'painting'),
('/198/1X130401', 'Jardin botanique de Bruxelles : Aquarium #0001', NULL, 'Meise Botanic Garden', NULL, NULL, 'https://api.europeana.eu/thumbnail/v2/url.json?uri=http%3A%2F%2Foxalis.br.fgov.be%2FVUBIS%2FTHUMB%2FGLASSPLATES%2FNBGB_BIB_G_0001_P.png&type=IMAGE', 'https://iiif.europeana.eu/presentation/198/1X130401/manifest', 'http://193.190.116.6/airwebopac/www.main.cls?surl=search&p=*#recordId=1.130401', 'http://creativecommons.org/licenses/by-sa/4.0/', NULL, 'Illustration'),
('/188/item_4GVVVHWCIKJNIUPBYH3TPCINHON5SLLB', 'Tabak - Tobacco, Cultivated Tobacco, Virginian Tobacco - Nicotiane, Tabac. Familie: Solaneae. Gattung: Nicotiana L. Farbtaf. 68 aus: Köhler\'s Medizinal-Pflanzen in naturgetreuen Abbildungen mit kurz erläuterndem Texte - Band 2 : ([circa] 1890). Dresden: S', NULL, 'Deutsche Fotothek', '2013 (Aufnahme)', 'Tabak - Tobacco, Cultivated Tobacco, Virginian Tobacco - Nicotiane, Tabac. Familie: Solaneae. Gattung: Nicotiana L. Farbtaf. 68 aus: Köhler\'s Medizinal-Pflanzen in naturgetreuen Abbildungen mit kurz erläuterndem Texte - Band 2 : ([circa] 1890). Dresden: SLUB 2038 05040 002 001', 'https://api.europeana.eu/thumbnail/v2/url.json?uri=http%3A%2F%2Ffotothek.slub-dresden.de%2Ffotos%2Fdf_dat_0010863.jpg&type=IMAGE', 'https://iiif.europeana.eu/presentation/188/item_4GVVVHWCIKJNIUPBYH3TPCINHON5SLLB/manifest', 'http://www.deutschefotothek.de/documents/obj/90049807', 'http://creativecommons.org/publicdomain/mark/1.0/', 'Dresden ((Standort))', 'Illustration'),
('/198/1X133544', 'Jardin botanique de Bruxelles : Serre aux orchidées #0223', NULL, 'Meise Botanic Garden', NULL, NULL, 'https://api.europeana.eu/thumbnail/v2/url.json?uri=http%3A%2F%2Foxalis.br.fgov.be%2FVUBIS%2FJPG%2FGLASSPLATES%2FNBGB_BIB_G_0223_P.jpg&type=IMAGE', 'https://iiif.europeana.eu/presentation/198/1X133544/manifest', 'http://193.190.116.6/airwebopac/www.main.cls?surl=search&p=*#recordId=1.133544', 'http://creativecommons.org/licenses/by-sa/4.0/', NULL, 'Illustration'),
('/198/1X131724', 'Jardin botanique de Bruxelles : Serre #0010', NULL, 'Meise Botanic Garden', NULL, NULL, 'https://api.europeana.eu/thumbnail/v2/url.json?uri=http%3A%2F%2Foxalis.br.fgov.be%2FVUBIS%2FJPG%2FGLASSPLATES%2FNBGB_BIB_G_0010_P.jpg&type=IMAGE', 'https://iiif.europeana.eu/presentation/198/1X131724/manifest', 'http://193.190.116.6/airwebopac/www.main.cls?surl=search&p=*#recordId=1.131724', 'http://creativecommons.org/licenses/by-sa/4.0/', NULL, 'Illustration'),
('/91647/SMVK_MM_Cyprus_3202320', 'Hadl , Amphora', NULL, 'The Museum of Mediterranean and Near Eastern Antiquities', 'C.G. III-C.A. II.', '-', 'https://api.europeana.eu/thumbnail/v2/url.json?uri=http%3A%2F%2Fcollections.smvk.se%2Fcarlotta-mhm%2Fweb%2Fimage%2Fzoom%2F3679698%2Frepresentation&type=IMAGE', 'https://iiif.europeana.eu/presentation/91647/SMVK_MM_Cyprus_3202320/manifest', 'http://collections.smvk.se/carlotta-mhm/web/object/3202320', 'http://creativecommons.org/licenses/by/2.5/', 'Cypern', 'Amphora'),
('/91647/SMVK_MM_Cyprus_3202524', 'Amphora', NULL, 'The Museum of Mediterranean and Near Eastern Antiquities', 'M.C. III.', '-', 'https://api.europeana.eu/thumbnail/v2/url.json?uri=http%3A%2F%2Fcollections.smvk.se%2Fcarlotta-mhm%2Fweb%2Fimage%2Fzoom%2F3680513%2Frepresentation&type=IMAGE', 'https://iiif.europeana.eu/presentation/91647/SMVK_MM_Cyprus_3202524/manifest', 'http://collections.smvk.se/carlotta-mhm/web/object/3202524', 'http://creativecommons.org/licenses/by/2.5/', 'Cypern', 'Amphora'),
('/91639/SMVK_MM_objekt_3100044', 'Amphora', NULL, 'The Museum of Mediterranean and Near Eastern Antiquities', 'Late Archaic', 'Charlotte Scheffer, ‘Notes on an Athenian, black-figured amphora’, MedMusBull 13, 1978, 45-49.\n\nCharlotte Scheffer, \'Marine Fauna - An Unusual Motif in Athenian Black Figure\', Opuscula Atheniensia 17, 1988, 231-234.', 'https://collections.smvk.se/carlotta-mhm/web/image/zoom/3770510/representation', 'https://iiif.europeana.eu/presentation/91639/SMVK_MM_objekt_3100044/manifest', 'https://collections.smvk.se/carlotta-mhm/web/object/3100044', 'http://creativecommons.org/publicdomain/zero/1.0/', 'Grekland', 'Amphora'),
('/91639/SMVK_MM_objekt_3101446', 'Amphora', NULL, 'The Museum of Mediterranean and Near Eastern Antiquities', 'Archaic (Etruscan)', 'The vase is a panel amphora of Beazley’s type B.\nNya bilder Medelhavsmuseet 2008.', 'https://collections.smvk.se/carlotta-mhm/web/image/zoom/3788786/representation', 'https://iiif.europeana.eu/presentation/91639/SMVK_MM_objekt_3101446/manifest', 'https://collections.smvk.se/carlotta-mhm/web/object/3101446', 'http://creativecommons.org/publicdomain/zero/1.0/', 'Italien', 'Amphora'),
('/91639/SMVK_MM_objekt_3100300', 'Amphora', NULL, 'The Museum of Mediterranean and Near Eastern Antiquities', 'Late Geometric', 'Late Geometric IIb', 'https://collections.smvk.se/carlotta-mhm/web/image/zoom/3772867/representation', 'https://iiif.europeana.eu/presentation/91639/SMVK_MM_objekt_3100300/manifest', 'https://collections.smvk.se/carlotta-mhm/web/object/3100300', 'http://creativecommons.org/licenses/by/4.0/', 'Grekland', 'Amphora'),
('/91639/SMVK_MM_objekt_3100877', 'Amphora', NULL, 'The Museum of Mediterranean and Near Eastern Antiquities', 'Late Archaic-Classical', 'Gift from dir. H. Throne-Holst, Marabou, on the occasion of king Gustaf VI Adolf’s 80th birthday. Purchased at an auction at Ars Antiqua A.G., Luzern (December 1962).', 'https://collections.smvk.se/carlotta-mhm/web/image/zoom/3957204/image.jpg', 'https://iiif.europeana.eu/presentation/91639/SMVK_MM_objekt_3100877/manifest', 'https://collections.smvk.se/carlotta-mhm/web/object/3100877', 'http://creativecommons.org/publicdomain/zero/1.0/', 'Grekland', 'Amphora'),
('/91639/SMVK_MM_objekt_3100472', 'Amphora', NULL, 'The Museum of Mediterranean and Near Eastern Antiquities', 'Archaic', 'East Greek', 'https://collections.smvk.se/carlotta-mhm/web/image/zoom/3774575/representation', 'https://iiif.europeana.eu/presentation/91639/SMVK_MM_objekt_3100472/manifest', 'https://collections.smvk.se/carlotta-mhm/web/object/3100472', 'http://creativecommons.org/licenses/by/4.0/', 'Melos (?).', 'Amphora'),
('/91639/SMVK_MM_objekt_3400536', 'Amphora', NULL, 'The Museum of Mediterranean and Near Eastern Antiquities', 'Middle Bronze Age (c.1900-1550 BC)', 'Tomb HII', 'https://collections.smvk.se/carlotta-mhm/web/image/zoom/3823675/representation', 'https://iiif.europeana.eu/presentation/91639/SMVK_MM_objekt_3400536/manifest', 'https://collections.smvk.se/carlotta-mhm/web/object/3400536', 'http://creativecommons.org/publicdomain/zero/1.0/', 'Jericho H.11.43.', 'Amphora'),
('/2020903/KMS1257', 'Vase i græsk stil med blomster, stående på en træstub', '2691_person', 'National Gallery of Denmark', '1832', NULL, 'https://api.smk.dk/api/v1/thumbnail/ae87ec81-db05-40a6-a3e8-a69d8f855a57.jpg', 'https://iiif.europeana.eu/presentation/2020903/KMS1257/manifest', 'https://open.smk.dk/artwork/image/kms1257', 'http://creativecommons.org/publicdomain/mark/1.0/', 'Statens Museum for Kunst', 'έργο ζωγραφικής'),
('/91639/SMVK_MM_objekt_3201473', 'Vase', NULL, 'The Museum of Mediterranean and Near Eastern Antiquities', 'E.C.-L.C. III.', 'Broken. Parts missing. Worn.', 'https://collections.smvk.se/carlotta-mhm/web/image/zoom/3676380/representation', 'https://iiif.europeana.eu/presentation/91639/SMVK_MM_objekt_3201473/manifest', 'https://collections.smvk.se/carlotta-mhm/web/object/3201473', 'http://creativecommons.org/licenses/by/4.0/', 'Cypern', 'Vase'),
('/401/item_SRXO6O2XNLKLBEQBA74YAY5GP3FMLMWF', 'Vaas', 'van den Briel, Jan (autor)', 'Tallinn City Museum', '1768', 'sündmuses osalenud objekti kommentaar: Dateeris Hollandi Leiden`i  muuseumi töötaja Heikki Pauts.', 'https://www.muis.ee/digitaalhoidla/api/meedia/originaal?id=f8500de6-1541-4d5b-971c-fd99450d8a1a', 'https://iiif.europeana.eu/presentation/401/item_SRXO6O2XNLKLBEQBA74YAY5GP3FMLMWF/manifest', 'https://www.muis.ee/museaalView/1200611', 'http://creativecommons.org/publicdomain/zero/1.0/', 'Holland', 'vaas'),
('/91639/SMVK_MM_objekt_3201230', 'Vase', NULL, 'The Museum of Mediterranean and Near Eastern Antiquities', 'M.C. I.-II. (1800-1700 BC)', '- SCE IV:1B, fig VIII:9.', 'https://collections.smvk.se/carlotta-mhm/web/image/zoom/3675027/representation', 'https://iiif.europeana.eu/presentation/91639/SMVK_MM_objekt_3201230/manifest', 'https://collections.smvk.se/carlotta-mhm/web/object/3201230', 'http://creativecommons.org/licenses/by/4.0/', 'Cypern', 'Vase'),
('/91639/SMVK_MM_objekt_3211346', 'Vase', NULL, 'The Museum of Mediterranean and Near Eastern Antiquities', 'C.G. I. (1050-950 BC)', 'Cypern', 'https://collections.smvk.se/carlotta-mhm/web/image/zoom/3708734/representation', 'https://iiif.europeana.eu/presentation/91639/SMVK_MM_objekt_3211346/manifest', 'https://collections.smvk.se/carlotta-mhm/web/object/3211346', 'http://creativecommons.org/licenses/by/4.0/', 'Cypern', 'Vase'),
('/91639/SMVK_MM_objekt_3202562', 'Vase', NULL, 'The Museum of Mediterranean and Near Eastern Antiquities', 'C.H. I. (325-150 BC)', 'Mended. Parts of rim and body reconstructed. Worn.', 'https://collections.smvk.se/carlotta-mhm/web/image/zoom/3680654/representation', 'https://iiif.europeana.eu/presentation/91639/SMVK_MM_objekt_3202562/manifest', 'https://collections.smvk.se/carlotta-mhm/web/object/3202562', 'http://creativecommons.org/licenses/by/4.0/', 'Cypern', 'Vase'),
('/91639/SMVK_MM_objekt_3200028', 'Vase', NULL, 'The Museum of Mediterranean and Near Eastern Antiquities', 'L.C. II. (1450-1200 BC)', 'Cypern genom tiderna - Showcase 10:06.', 'https://collections.smvk.se/carlotta-mhm/web/image/zoom/3670088/representation', 'https://iiif.europeana.eu/presentation/91639/SMVK_MM_objekt_3200028/manifest', 'https://collections.smvk.se/carlotta-mhm/web/object/3200028', 'http://creativecommons.org/licenses/by/4.0/', 'Cypern', 'Vase'),
('/91639/SMVK_MM_objekt_3300058', 'Vase, Vas', NULL, 'The Museum of Mediterranean and Near Eastern Antiquities', 'Ottoman (1299-1922)', 'Hexagonal vase on a 12-lobed splayed foot, light reddish brown (5YR 6/4), dark brown glaze and inlaid with silver in vegetal motifs.', 'https://collections.smvk.se/carlotta-mhm/web/image/zoom/3805245/representation', 'https://iiif.europeana.eu/presentation/91639/SMVK_MM_objekt_3300058/manifest', 'https://collections.smvk.se/carlotta-mhm/web/object/3300058', 'http://creativecommons.org/publicdomain/zero/1.0/', 'Turkiet', 'Vas'),
('/122/https___www_searchculture_gr_aggregator_edm_ELIA_000100_22_542244', 'Ο Χριστός Μέγας Αρχιερεύς. Φορητή εικόνα.', 'Γεωργιάδης, Γεώργιος   Σπάρτη', 'Ελληνικό Λογοτεχνικό και Ιστορικό Αρχείο - Μορφωτικό Ίδρυμα Εθνικής Τραπέζης', '1920-1925', NULL, 'https://api.europeana.eu/thumbnail/v2/url.json?uri=https%3A%2F%2Fwww.searchculture.gr%2Faggregator%2Fthumbnails%2Fedm-record%2FELIA%2F000100-22_542244&type=IMAGE', 'https://iiif.europeana.eu/presentation/122/https___www_searchculture_gr_aggregator_edm_ELIA_000100_22_542244/manifest', 'http://eliaserver.elia.org.gr/lselia/rec.aspx?id=542244', 'http://creativecommons.org/licenses/by/4.0/', 'Μυστράς', 'Φώτο/Λευκώματα'),
('/122/https___www_searchculture_gr_aggregator_edm_ELIA_000100_22_542254', 'Ο Χριστός Μέγας Αρχιερεύς. Φορητή εικόνα.', 'Γεωργιάδης, Γεώργιος   Σπάρτη', 'Ελληνικό Λογοτεχνικό και Ιστορικό Αρχείο - Μορφωτικό Ίδρυμα Εθνικής Τραπέζης', '1920-1925', NULL, 'https://api.europeana.eu/thumbnail/v2/url.json?uri=https%3A%2F%2Fwww.searchculture.gr%2Faggregator%2Fthumbnails%2Fedm-record%2FELIA%2F000100-22_542254&type=IMAGE', 'https://iiif.europeana.eu/presentation/122/https___www_searchculture_gr_aggregator_edm_ELIA_000100_22_542254/manifest', 'http://eliaserver.elia.org.gr/lselia/rec.aspx?id=542254', 'http://creativecommons.org/licenses/by/4.0/', 'Μυστράς', 'Φώτο/Λευκώματα'),
('/122/https___www_searchculture_gr_aggregator_edm_ELIA_000100_22_542040', 'Ανάγλυφη εικόνα του Ιησού, ναός Περιβλέπτου (Ναός Κοιμήσεως Θεοτόκου).', 'Γεωργιάδης, Γεώργιος   Σπάρτη', 'Ελληνικό Λογοτεχνικό και Ιστορικό Αρχείο - Μορφωτικό Ίδρυμα Εθνικής Τραπέζης', '1920-1925', NULL, 'https://api.europeana.eu/thumbnail/v2/url.json?uri=https%3A%2F%2Fwww.searchculture.gr%2Faggregator%2Fthumbnails%2Fedm-record%2FELIA%2F000100-22_542040&type=IMAGE', 'https://iiif.europeana.eu/presentation/122/https___www_searchculture_gr_aggregator_edm_ELIA_000100_22_542040/manifest', 'http://eliaserver.elia.org.gr/lselia/rec.aspx?id=542040', 'http://creativecommons.org/licenses/by/4.0/', 'Μυστράς', 'Φώτο/Λευκώματα'),
('/122/https___www_searchculture_gr_aggregator_edm_ELIA_000100_22_542016', 'Ανάγλυφο πλαίσιο του εικοναστασίου της Μητρόπολης Μυστρά (ναός Αγίου Δημητρίου).', 'Γεωργιάδης, Γεώργιος   Σπάρτη', 'Ελληνικό Λογοτεχνικό και Ιστορικό Αρχείο - Μορφωτικό Ίδρυμα Εθνικής Τραπέζης', '1920-1925', NULL, 'https://api.europeana.eu/thumbnail/v2/url.json?uri=https%3A%2F%2Fwww.searchculture.gr%2Faggregator%2Fthumbnails%2Fedm-record%2FELIA%2F000100-22_542016&type=IMAGE', 'https://iiif.europeana.eu/presentation/122/https___www_searchculture_gr_aggregator_edm_ELIA_000100_22_542016/manifest', 'http://eliaserver.elia.org.gr/lselia/rec.aspx?id=542016', 'http://creativecommons.org/licenses/by/4.0/', 'Μυστράς', 'Φώτο/Λευκώματα'),
('/122/https___www_searchculture_gr_aggregator_edm_ELIA_000100_22_542012', 'Ανάγλυφο πλαίσιο του εικοναστασίου της Μητρόπολης Μυστρά (ναός Αγίου Δημητρίου).', 'Γεωργιάδης, Γεώργιος   Σπάρτη', 'Ελληνικό Λογοτεχνικό και Ιστορικό Αρχείο - Μορφωτικό Ίδρυμα Εθνικής Τραπέζης', '1920-1925', NULL, 'https://api.europeana.eu/thumbnail/v2/url.json?uri=https%3A%2F%2Fwww.searchculture.gr%2Faggregator%2Fthumbnails%2Fedm-record%2FELIA%2F000100-22_542012&type=IMAGE', 'https://iiif.europeana.eu/presentation/122/https___www_searchculture_gr_aggregator_edm_ELIA_000100_22_542012/manifest', 'http://eliaserver.elia.org.gr/lselia/rec.aspx?id=542012', 'http://creativecommons.org/licenses/by/4.0/', 'Μυστράς', 'Φώτο/Λευκώματα'),
('/122/https___www_searchculture_gr_aggregator_edm_ELIA_000100_22_461321', 'Στο Χριστό, Κάστρο, \"Η Γέννηση\", βυζαντινή εικόνα τέμπλου.', NULL, 'Ελληνικό Λογοτεχνικό και Ιστορικό Αρχείο - Μορφωτικό Ίδρυμα Εθνικής Τραπέζης', '1949', NULL, 'https://api.europeana.eu/thumbnail/v2/url.json?uri=https%3A%2F%2Fwww.searchculture.gr%2Faggregator%2Fthumbnails%2Fedm-record%2FELIA%2F000100-22_461321&type=IMAGE', 'https://iiif.europeana.eu/presentation/122/https___www_searchculture_gr_aggregator_edm_ELIA_000100_22_461321/manifest', 'http://eliaserver.elia.org.gr/lselia/rec.aspx?id=461321', 'http://creativecommons.org/licenses/by/4.0/', 'Σκιάθος', 'Φώτο/Λευκώματα'),
('/2058612/PMRMaeyaert_80560d01016add75984800b4392a7f942bdfecf7', 'Cambrai, Cathédrale Notre-Dame de Grâce, icône F 581', 'Paul M.R. Maeyaert', 'PMR Maeyaert', 'circa 1340 date QS:P571,+1340-00-00T00:00:00Z/9,P1480,Q5727902', 'Italo-Byzantine, possibly Sienese. Replica of an Eleusa icon.', 'https://upload.wikimedia.org/wikipedia/commons/4/4f/Cambrai%2C_Cath%C3%A9drale_Notre-Dame_de_Gr%C3%A2ce%2C_ic%C3%B4ne_F_581.jpg', 'https://iiif.europeana.eu/presentation/2058612/PMRMaeyaert_80560d01016add75984800b4392a7f942bdfecf7/manifest', 'http://commons.wikimedia.org/wiki/File:Cambrai,_Cath%C3%A9drale_Notre-Dame_de_Gr%C3%A2ce,_ic%C3%B4ne_F_581.jpg', 'http://creativecommons.org/licenses/by-sa/3.0/', NULL, NULL),
('/123/https___www_searchculture_gr_aggregator_edm_medusa_000114_3_3568manifest', 'Russian folk costume doll', NULL, 'Δημόσια Κεντρική Βιβλιοθήκη της Βέροιας', '1900', 'Γιορτινή ενδυμασία της Ρωσίας. Φοράει κόκκινο καπέλο με σιρίτια και ενιαίο φόρεμα. Στις άκρες των χεριών υπάρχει λευκή δαντέλα και το φόρεμα έχει διαφορετικά μοτίβα. Το μαλλί της είναι δεμένο πλεξούδα σε κόκκινο φιόγκο.', 'https://medusa.libver.gr/iguana/iiif/image/mnt/vsmart_srv/assets_rw/3_3568_TIFF/123_8919_00001.tif/full/full/0/default.jpg', 'https://medusa.libver.gr/iguana/iiif/3_3568/manifest', 'https://medusa.libver.gr/iguana/www.main.cls?surl=search&p=2cafc322-e6e4-433a-9fcf-b8b0e4d5c7da#recordId=3.3568&srchDb=3', 'http://creativecommons.org/licenses/by/4.0/', 'Ρωσία', '[Κούκλα]'),
('/123/https___www_searchculture_gr_aggregator_edm_medusa_000114_3_9765manifest', 'A girl in latvian national folk costume from Latvia, Ogre district', NULL, 'Δημόσια Κεντρική Βιβλιοθήκη της Βέροιας', '2023', '1 κούκλα: ξύλινη; 13 εκ.', 'https://medusa.libver.gr/iguana/iiif/image/mnt/vsmart_srv/assets_rw/3_9765_TIFF/DSC_1304.tif/full/full/0/default.jpg', 'https://medusa.libver.gr/iguana/iiif/3_9765/manifest', 'https://medusa.libver.gr/iguana/www.main.cls?surl=search&p=2cafc322-e6e4-433a-9fcf-b8b0e4d5c7da#recordId=3.9765&srchDb=3', 'http://creativecommons.org/licenses/by/4.0/', 'Λετονία', '[Κούκλα]'),
('/123/https___www_searchculture_gr_aggregator_edm_medusa_000114_3_9471manifest', 'Παρουσίαση φορεσιάς', 'Κώστογλου, Βούλα -- Φωτογράφος', 'Δημόσια Κεντρική Βιβλιοθήκη της Βέροιας', '2002', '2 φωτογραφίες: έγχρ.', 'https://medusa.libver.gr/iguana/iiif/image/mnt/vsmart_srv/assets_rw/3_9471_TIFF/9471_001.tif/full/full/0/default.jpg', 'https://medusa.libver.gr/iguana/iiif/3_9471/manifest', 'https://medusa.libver.gr/iguana/www.main.cls?surl=search&p=2cafc322-e6e4-433a-9fcf-b8b0e4d5c7da#recordId=3.9471&srchDb=3', 'http://creativecommons.org/licenses/by/4.0/', 'Θράκη (Ιστορική περιοχή)', '[Φωτογραφία]'),
('/123/https___www_searchculture_gr_aggregator_edm_medusa_000114_3_5437manifest', 'Ανδρική Ποντιακή φορεσιά', 'Γκαλίτσος, Γιώργος -- Φωτογράφος', 'Δημόσια Κεντρική Βιβλιοθήκη της Βέροιας', '2018', 'Ανδρική παραδοσιακή φορεσιά', 'https://medusa.libver.gr/iguana/iiif/image/mnt/vsmart_srv/assets_rw/3_5437_TIFF/5437_00001.tif/full/full/0/default.jpg', 'https://medusa.libver.gr/iguana/iiif/3_5437/manifest', 'https://medusa.libver.gr/iguana/www.main.cls?surl=search&p=2cafc322-e6e4-433a-9fcf-b8b0e4d5c7da#recordId=3.5437&srchDb=3', 'http://creativecommons.org/licenses/by/4.0/', 'Πόντος', '[Φωτογραφία]'),
('/123/https___www_searchculture_gr_aggregator_edm_medusa_000114_3_5773manifest', 'Παιδική ποντιακή φορεσιά', 'Γκαλίτσος, Γιώργος -- Φωτογράφος', 'Δημόσια Κεντρική Βιβλιοθήκη της Βέροιας', '2018', 'Διακρίνεται η τάπλα ή τεπελίκ στο κεφάλι του κοριτσιού -- Παιδική ποντιακή φορεσιά -- Παιδική παραδοσιακή αντρική φορεσιά. Αντί για όπλα φέρει φυσεκλίκια δηλαδή δερμάτινη ζώνη που ήταν δεμένη στην μέση και στα πλάγια του στήθους. Επάνω στη ζώνη έχει θήκες που μπαίνουν οι σφαίρες -- Διακρίνουμε το λαχόρ με κρόσσια ,αποτελεί μέρος της ποντιακής παραδοσιακής ποντιακής φορεσιάς -- Διακρίνουμε το λαχόρ με κρόσσια ,αποτελεί μέρος της ποντιακής παραδοσιακής ποντιακής φορεσιάς -- Παιδική ποντιακή φορεσιά Τραπεζούντας', 'https://medusa.libver.gr/iguana/iiif/image/mnt/vsmart_srv/assets_rw/3_5773_TIFF/5773_00001.tif/full/full/0/default.jpg', 'https://medusa.libver.gr/iguana/iiif/3_5773/manifest', 'https://medusa.libver.gr/iguana/www.main.cls?surl=search&p=2cafc322-e6e4-433a-9fcf-b8b0e4d5c7da#recordId=3.5773&srchDb=3', 'http://creativecommons.org/licenses/by/4.0/', 'Πόντος', '[Φωτογραφία]'),
('/123/https___www_searchculture_gr_aggregator_edm_medusa_000114_3_5511manifest', 'Γυναικεία φορεσιά Σάντας', 'Γκαλίτσος, Γιώργος -- Φωτογράφος', 'Δημόσια Κεντρική Βιβλιοθήκη της Βέροιας', '2018', 'Γυναικεία φορεσιά Σάντας [1900-1970]. Φωτογραφήθηκε το έτος 2018 -- Γυναικεία φορεσιά Σάντας. Κατιφέ (η), γιλέκο. Πεσταμπάλ (το), ποδιά. Φωτογραφήθηκε το έτος 2018', 'https://medusa.libver.gr/iguana/iiif/image/mnt/vsmart_srv/assets_rw/3_5511_TIFF/5511_00001.tif/full/full/0/default.jpg', 'https://medusa.libver.gr/iguana/iiif/3_5511/manifest', 'https://medusa.libver.gr/iguana/www.main.cls?surl=search&p=2cafc322-e6e4-433a-9fcf-b8b0e4d5c7da#recordId=3.5511&srchDb=3', 'http://creativecommons.org/licenses/by/4.0/', 'Πόντος', '[Φωτογραφία]'),
('/123/https___www_searchculture_gr_aggregator_edm_medusa_000114_3_5504manifest', 'Γυναικεία παραδοσιακή φορεσιά Ματσούκας', 'Γκαλίτσος, Γιώργος -- Φωτογράφος', 'Δημόσια Κεντρική Βιβλιοθήκη της Βέροιας', '2018', 'Γυναικεία ποντιακή αμφίεση -- Γυναικεία αμφίεση. Εμπροστέα (η), πεσταμπάλ (το), φοτά (η). Η ποδιά φοτά (η), περσική λέξη. Πεσταμπάλ (το), στη Σάντα έλεγαν την τσόχικη ποδιά [1900-1970]. Φωτογραφήθηκε το έτος 2018 -- Γυναικεία παραδοσιακή φορεσιά Ματσούκας. Φωτογραφήθηκε το έτος 2018 -- Γυναικεία αμφίεση. Κατιφές (ο), γιλέκο. Φωτογραφήθηκε το έτος 2018', 'https://medusa.libver.gr/iguana/iiif/image/mnt/vsmart_srv/assets_rw/3_5504_TIFF/5504_00001.tif/full/full/0/default.jpg', 'https://medusa.libver.gr/iguana/iiif/3_5504/manifest', 'https://medusa.libver.gr/iguana/www.main.cls?surl=search&p=2cafc322-e6e4-433a-9fcf-b8b0e4d5c7da#recordId=3.5504&srchDb=3', 'http://creativecommons.org/licenses/by/4.0/', 'Πόντος', '[Φωτογραφία]'),
('/123/https___www_searchculture_gr_aggregator_edm_medusa_000114_3_5509manifest', 'Γυναικεία ποντιακή φορεσιά Τραπεζούντας', 'Γκαλίτσος, Γιώργος -- Φωτογράφος', 'Δημόσια Κεντρική Βιβλιοθήκη της Βέροιας', '2018', 'Γυναικεία παραδοσιακή ποντιακή φορεσιά Τραπεζούντας -- Γυναικεία ποντιακή φορεσιά Τραπεζούντας', 'https://medusa.libver.gr/iguana/iiif/image/mnt/vsmart_srv/assets_rw/3_5509_TIFF/5509_00001.tif/full/full/0/default.jpg', 'https://medusa.libver.gr/iguana/iiif/3_5509/manifest', 'https://medusa.libver.gr/iguana/www.main.cls?surl=search&p=2cafc322-e6e4-433a-9fcf-b8b0e4d5c7da#recordId=3.5509&srchDb=3', 'http://creativecommons.org/licenses/by/4.0/', 'Τραπεζούντα', '[Φωτογραφία]'),
('/283/0156_C', 'veliero', 'ambito culturale: manifattura Benucci e Latti - Pesaro', 'Madama Palace', 'XIX', NULL, 'https://api.europeana.eu/thumbnail/v2/url.json?uri=http%3A%2F%2F93.62.170.226%2Ffoto%2FM0000456.jpg&type=IMAGE', 'https://iiif.europeana.eu/presentation/283/0156_C/manifest', 'http://www.palazzomadamatorino.it/it/node/7701', 'http://creativecommons.org/licenses/by/4.0/', 'Palazzo Madama, Torino', 'works of art'),
('/122/https___www_searchculture_gr_aggregator_edm_ELIA_000100_22_462565', 'Ιστιοφόρο πλοίο.', NULL, 'Ελληνικό Λογοτεχνικό και Ιστορικό Αρχείο - Μορφωτικό Ίδρυμα Εθνικής Τραπέζης', '1905 c.', NULL, 'https://api.europeana.eu/thumbnail/v2/url.json?uri=https%3A%2F%2Fwww.searchculture.gr%2Faggregator%2Fthumbnails%2Fedm-record%2FELIA%2F000100-22_462565&type=IMAGE', 'https://iiif.europeana.eu/presentation/122/https___www_searchculture_gr_aggregator_edm_ELIA_000100_22_462565/manifest', 'http://eliaserver.elia.org.gr/lselia/rec.aspx?id=462565', 'http://creativecommons.org/licenses/by/4.0/', NULL, 'Φώτο/Λευκώματα'),
('/122/https___www_searchculture_gr_aggregator_edm_ELIA_000100_22_462641', 'Ιστιοφόρο πλοίο.', NULL, 'Ελληνικό Λογοτεχνικό και Ιστορικό Αρχείο - Μορφωτικό Ίδρυμα Εθνικής Τραπέζης', '1905 c.', NULL, 'https://api.europeana.eu/thumbnail/v2/url.json?uri=https%3A%2F%2Fwww.searchculture.gr%2Faggregator%2Fthumbnails%2Fedm-record%2FELIA%2F000100-22_462641&type=IMAGE', 'https://iiif.europeana.eu/presentation/122/https___www_searchculture_gr_aggregator_edm_ELIA_000100_22_462641/manifest', 'http://eliaserver.elia.org.gr/lselia/rec.aspx?id=462641', 'http://creativecommons.org/licenses/by/4.0/', NULL, 'Φώτο/Λευκώματα'),
('/122/https___www_searchculture_gr_aggregator_edm_ELIA_000100_22_421885', 'Ιστιοφόρο πλοίο.', NULL, 'Ελληνικό Λογοτεχνικό και Ιστορικό Αρχείο - Μορφωτικό Ίδρυμα Εθνικής Τραπέζης', '1900 c.', NULL, 'https://api.europeana.eu/thumbnail/v2/url.json?uri=https%3A%2F%2Fwww.searchculture.gr%2Faggregator%2Fthumbnails%2Fedm-record%2FELIA%2F000100-22_421885&type=IMAGE', 'https://iiif.europeana.eu/presentation/122/https___www_searchculture_gr_aggregator_edm_ELIA_000100_22_421885/manifest', 'http://eliaserver.elia.org.gr/lselia/rec.aspx?id=421885', 'http://creativecommons.org/licenses/by/4.0/', NULL, 'Φώτο/Λευκώματα'),
('/122/https___www_searchculture_gr_aggregator_edm_ELIA_000100_22_462553', 'Ιστιοφόρο πλοίο.', NULL, 'Ελληνικό Λογοτεχνικό και Ιστορικό Αρχείο - Μορφωτικό Ίδρυμα Εθνικής Τραπέζης', '1905 c.', NULL, 'https://api.europeana.eu/thumbnail/v2/url.json?uri=https%3A%2F%2Fwww.searchculture.gr%2Faggregator%2Fthumbnails%2Fedm-record%2FELIA%2F000100-22_462553&type=IMAGE', 'https://iiif.europeana.eu/presentation/122/https___www_searchculture_gr_aggregator_edm_ELIA_000100_22_462553/manifest', 'http://eliaserver.elia.org.gr/lselia/rec.aspx?id=462553', 'http://creativecommons.org/licenses/by/4.0/', NULL, 'Φώτο/Λευκώματα'),
('/122/https___www_searchculture_gr_aggregator_edm_ELIA_000100_22_462559', 'Ιστιοφόρο πλοίο.', NULL, 'Ελληνικό Λογοτεχνικό και Ιστορικό Αρχείο - Μορφωτικό Ίδρυμα Εθνικής Τραπέζης', '1905 c.', NULL, 'https://api.europeana.eu/thumbnail/v2/url.json?uri=https%3A%2F%2Fwww.searchculture.gr%2Faggregator%2Fthumbnails%2Fedm-record%2FELIA%2F000100-22_462559&type=IMAGE', 'https://iiif.europeana.eu/presentation/122/https___www_searchculture_gr_aggregator_edm_ELIA_000100_22_462559/manifest', 'http://eliaserver.elia.org.gr/lselia/rec.aspx?id=462559', 'http://creativecommons.org/licenses/by/4.0/', NULL, 'Φώτο/Λευκώματα'),
('/122/https___www_searchculture_gr_aggregator_edm_ELIA_000100_22_462601', 'Ιστιοφόρο πλοίο.', NULL, 'Ελληνικό Λογοτεχνικό και Ιστορικό Αρχείο - Μορφωτικό Ίδρυμα Εθνικής Τραπέζης', '1905 c.', NULL, 'https://api.europeana.eu/thumbnail/v2/url.json?uri=https%3A%2F%2Fwww.searchculture.gr%2Faggregator%2Fthumbnails%2Fedm-record%2FELIA%2F000100-22_462601&type=IMAGE', 'https://iiif.europeana.eu/presentation/122/https___www_searchculture_gr_aggregator_edm_ELIA_000100_22_462601/manifest', 'http://eliaserver.elia.org.gr/lselia/rec.aspx?id=462601', 'http://creativecommons.org/licenses/by/4.0/', 'Μαύρη Θάλασσα', 'Φώτο/Λευκώματα'),
('/122/https___www_searchculture_gr_aggregator_edm_ELIA_000100_22_462583', 'Ιστιοφόρο πλοίο.', NULL, 'Ελληνικό Λογοτεχνικό και Ιστορικό Αρχείο - Μορφωτικό Ίδρυμα Εθνικής Τραπέζης', '1905 c.', NULL, 'https://api.europeana.eu/thumbnail/v2/url.json?uri=https%3A%2F%2Fwww.searchculture.gr%2Faggregator%2Fthumbnails%2Fedm-record%2FELIA%2F000100-22_462583&type=IMAGE', 'https://iiif.europeana.eu/presentation/122/https___www_searchculture_gr_aggregator_edm_ELIA_000100_22_462583/manifest', 'http://eliaserver.elia.org.gr/lselia/rec.aspx?id=462583', 'http://creativecommons.org/licenses/by/4.0/', NULL, 'Φώτο/Λευκώματα'),
('/2059209/5519_11038142513_ca4f98c121_o_jpg', 'map from \"Histoire de Mardick et de la Flandre maritime\".', NULL, 'The British Library', '1852', 'This image has been taken from scan 000411 from \"Histoire de Mardick et de la Flandre maritime\". The title and subject terms of this image have been generated from tags, created by users of the British Library\'s flickr photostream.', 'https://farm6.staticflickr.com/5519/11038142513_ca4f98c121_o.jpg', 'https://iiif.europeana.eu/presentation/2059209/5519_11038142513_ca4f98c121_o_jpg/manifest', 'https://flickr.com/photos/britishlibrary/11038142513', 'http://creativecommons.org/publicdomain/mark/1.0/', 'Dunkerque', 'scanned image'),
('/2059209/7407_11039888686_bc4eb004c0_o_jpg', 'map from \"Histoire de Mardick et de la Flandre maritime\".', NULL, 'The British Library', '1852', 'This image has been taken from scan 000268 from \"Histoire de Mardick et de la Flandre maritime\". The title and subject terms of this image have been generated from tags, created by users of the British Library\'s flickr photostream.', 'https://farm8.staticflickr.com/7407/11039888686_bc4eb004c0_o.jpg', 'https://iiif.europeana.eu/presentation/2059209/7407_11039888686_bc4eb004c0_o_jpg/manifest', 'https://flickr.com/photos/britishlibrary/11039888686', 'http://creativecommons.org/publicdomain/mark/1.0/', 'Dunkerque', 'scanned image'),
('/2059209/3670_11039705864_3277a7e0e6_o_jpg', 'map from \"Histoire de Mardick et de la Flandre maritime\".', NULL, 'The British Library', '1852', 'This image has been taken from scan 000084 from \"Histoire de Mardick et de la Flandre maritime\". The title and subject terms of this image have been generated from tags, created by users of the British Library\'s flickr photostream.', 'https://farm4.staticflickr.com/3670/11039705864_3277a7e0e6_o.jpg', 'https://iiif.europeana.eu/presentation/2059209/3670_11039705864_3277a7e0e6_o_jpg/manifest', 'https://flickr.com/photos/britishlibrary/11039705864', 'http://creativecommons.org/publicdomain/mark/1.0/', 'Dunkerque', 'scanned image'),
('/401/item_CAXGBWPUHOLTFJVLRXE56OLOUTBSIJIT', 'kaart-planšett, merepiirivalve staabi juhtimiskeskus', NULL, 'Saaremaa Museum', 'umbes.1970', 'sündmuse kommentaar: Staap asus Koplis', 'https://www.muis.ee/digitaalhoidla/api/meedia/originaal?id=5da95439-ffda-4525-8cec-49887b44c505', 'https://iiif.europeana.eu/presentation/401/item_CAXGBWPUHOLTFJVLRXE56OLOUTBSIJIT/manifest', 'https://www.muis.ee/museaalView/1401809', 'http://creativecommons.org/publicdomain/zero/1.0/', NULL, 'merekaart'),
('/401/item_JGNSFMAU3CFJZW7OQE55WPXNFMTBIU7B', 'kaart-planšett, merepiirivalve staabi juhtimiskeskus', NULL, 'Saaremaa Museum', 'umbes.1970', 'sündmuses osalenud objekti kommentaar: Staap asus Koplis', 'https://www.muis.ee/digitaalhoidla/api/meedia/originaal?id=16082f3a-2acd-4f25-904c-a9da24398701', 'https://iiif.europeana.eu/presentation/401/item_JGNSFMAU3CFJZW7OQE55WPXNFMTBIU7B/manifest', 'https://www.muis.ee/museaalView/1401828', 'http://creativecommons.org/publicdomain/zero/1.0/', NULL, 'merekaart'),
('/401/item_7SC4KMDO64U3FPXJTCA2X5OCSKIQ5YEA', 'kaart-planšett, merepiirivalve staabi juhtimiskeskus', NULL, 'Saaremaa Museum', 'umbes.1970', 'sündmuses osalenud objekti kommentaar: Staap asus Koplis.', 'https://www.muis.ee/digitaalhoidla/api/meedia/originaal?id=37de11a7-aede-412a-8147-9612ea48473d', 'https://iiif.europeana.eu/presentation/401/item_7SC4KMDO64U3FPXJTCA2X5OCSKIQ5YEA/manifest', 'https://www.muis.ee/museaalView/1401856', 'http://creativecommons.org/publicdomain/zero/1.0/', NULL, 'merekaart'),
('/2022706/https___hispana_mcu_es_lod_oai_galiciana_bibliotecadegalicia_xunta_es_6527_ent0', 'Carte de la Baye de Corcubion : [Le petit Atlas maritime]', 'Bellin, Jacques Nicollas', 'Galiciana: Digital Library of Galicia', '1764', 'Comprende a ría de Corcubión e a costa próxima ó Cabo Fisterra. Contén pouca información toponímica. Faise especial mención as illas Lobeira. Cidades representadas por conxuntos de edificios segundo a súa importancia', 'https://api.europeana.eu/thumbnail/v2/url.json?uri=http%3A%2F%2Fbiblioteca.galiciana.gal%2Fes%2Fcatalogo_imagenes%2Fimagen_id.do%3FidImagen%3D11240244&type=IMAGE', 'https://iiif.europeana.eu/presentation/2022706/https___hispana_mcu_es_lod_oai_galiciana_bibliotecadegalicia_xunta_es_6527_ent0/manifest', 'http://biblioteca.galiciana.gal/es/consulta/registro.do?id=6527', 'http://creativecommons.org/publicdomain/mark/1.0/', 'Corcubión (Ría)', 'Mapas'),
('/2059209/2884_11148414993_171bd0e50d_o_jpg', 'map from \"Newfoundland to Manitoba. A guide through Canada\'s maritime, mining and prairie provinces ... Reprinted, with ... additions, from the “Times.” With ... illustrations\".', NULL, 'The British Library', '1881', 'This image has been taken from scan 000008 from \"Newfoundland to Manitoba. A guide through Canada\'s maritime, mining and prairie provinces ... Reprinted, with ... additions, from the “Times.” With ... illustrations\". The title and subject terms of this image have been generated from tags, created by users of the British Library\'s flickr photostream.', 'https://farm3.staticflickr.com/2884/11148414993_171bd0e50d_o.jpg', 'https://iiif.europeana.eu/presentation/2059209/2884_11148414993_171bd0e50d_o_jpg/manifest', 'https://flickr.com/photos/britishlibrary/11148414993', 'http://creativecommons.org/publicdomain/mark/1.0/', 'London', 'scanned image'),
('/401/item_AAQ7TDHYX6CHLUZ2GMMTPDNZ5YMXTXT7', 'Tallinn. Arheoloogilised kaevamised', 'Maran, Rein (autor)', 'Tallinn City Museum', '1953', NULL, 'https://www.muis.ee/digitaalhoidla/api/meedia/originaal?id=04dd96a8-a54a-4dd2-baf4-799b1407a791', 'https://iiif.europeana.eu/presentation/401/item_AAQ7TDHYX6CHLUZ2GMMTPDNZ5YMXTXT7/manifest', 'https://www.muis.ee/museaalView/2365847', 'http://creativecommons.org/licenses/by/4.0/', 'Eesti', 'foto'),
('/401/item_BZSA5K7ZS2U2CNMYDKRGFCRJEXSTRR7I', 'Tallinn. Arheoloogilised kaevamised', 'Maran, Rein (autor)', 'Tallinn City Museum', '1953', NULL, 'https://www.muis.ee/digitaalhoidla/api/meedia/originaal?id=b99fe9cf-eb8d-438e-bbb8-5be846a31294', 'https://iiif.europeana.eu/presentation/401/item_BZSA5K7ZS2U2CNMYDKRGFCRJEXSTRR7I/manifest', 'https://www.muis.ee/museaalView/2365936', 'http://creativecommons.org/licenses/by/4.0/', 'Eesti', 'foto'),
('/401/item_KRKOE5ENX4MSOP2ZNB3XR2UM5PTXEJXF', 'Tallinn. Arheoloogilised kaevamised', 'Maran, Rein (autor)', 'Tallinn City Museum', '1953', NULL, 'https://www.muis.ee/digitaalhoidla/api/meedia/originaal?id=404f4256-8f40-4740-8236-fd54aea4cbd0', 'https://iiif.europeana.eu/presentation/401/item_KRKOE5ENX4MSOP2ZNB3XR2UM5PTXEJXF/manifest', 'https://www.muis.ee/museaalView/2365933', 'http://creativecommons.org/licenses/by/4.0/', 'Eesti', 'foto'),
('/401/item_QZDXJXWNY3H54IBQHPGGFQWSUYFA3Q7E', 'Tallinn. Arheoloogilised kaevamised', 'Maran, Rein (autor)', 'Tallinn City Museum', '1953', NULL, 'https://www.muis.ee/digitaalhoidla/api/meedia/originaal?id=48dcb2a5-ddbe-47d1-bb6f-cc22640512c1', 'https://iiif.europeana.eu/presentation/401/item_QZDXJXWNY3H54IBQHPGGFQWSUYFA3Q7E/manifest', 'https://www.muis.ee/museaalView/2365941', 'http://creativecommons.org/licenses/by/4.0/', 'Eesti', 'foto'),
('/401/item_KJIIJBAHPV7CI2VDLAC37ML2IB6YPNL5', 'Tallinn. Arheoloogilised kaevamised', 'Maran, Rein (autor)', 'Tallinn City Museum', '1953', NULL, 'https://www.muis.ee/digitaalhoidla/api/meedia/originaal?id=7d9e5f9a-7a7f-494f-83b8-b92854cd2798', 'https://iiif.europeana.eu/presentation/401/item_KJIIJBAHPV7CI2VDLAC37ML2IB6YPNL5/manifest', 'https://www.muis.ee/museaalView/2365846', 'http://creativecommons.org/licenses/by/4.0/', 'Eesti', 'foto'),
('/401/item_ZYKXEUXRZGPAS63UHAEVHOF44DBZOJM3', 'Tallinn. Arheoloogilised kaevamised', 'Maran, Rein (autor)', 'Tallinn City Museum', '1953', NULL, 'https://www.muis.ee/digitaalhoidla/api/meedia/originaal?id=0c3b3655-3cef-432a-a3e5-0ffcd62a15ff', 'https://iiif.europeana.eu/presentation/401/item_ZYKXEUXRZGPAS63UHAEVHOF44DBZOJM3/manifest', 'https://www.muis.ee/museaalView/2365848', 'http://creativecommons.org/licenses/by/4.0/', 'Eesti', 'foto'),
('/91617/upmu_photo_UB062583', 'Arkeologisk utgrävning, Högsta, Uppland', 'Uppsala-Bild', 'Upplands Museum', '1958-01-01 - 1959-01-01', 'Arkeologisk utgrävning, Högsta, Uppland', 'https://mm.dimu.org/image/0136NRHPmn1Y?dimension=1200x1200', 'https://iiif.europeana.eu/presentation/91617/upmu_photo_UB062583/manifest', 'https://digitaltmuseum.se/021019714122', 'http://creativecommons.org/publicdomain/zero/1.0/', NULL, 'Photo'),
('/91617/upmu_photo_UP5800', 'Arkeologisk utgrävning, Studentholmen, Uppsala 1907', 'Okänd,', 'Upplands Museum', '1907-08-15 - 1907-08-15', 'Arkeologisk utgrävning, Studentholmen, Uppsala 1907', 'https://mm.dimu.org/image/013AkNhACt5M?dimension=1200x1200', 'https://iiif.europeana.eu/presentation/91617/upmu_photo_UP5800/manifest', 'https://digitaltmuseum.se/0210111527845', 'http://creativecommons.org/publicdomain/zero/1.0/', NULL, 'Photo'),
('/91650/HeM_objekt_170457', 'målning', 'Okänd [dep. konst], Nelson, Paul [troligen]', 'Helsingborg Museum', '1889 - 1889', 'Målning av okänd konstnär med Öresund från öster, Norra hamnen. Inom förgylld ram.', 'https://api.europeana.eu/thumbnail/v2/url.json?uri=http%3A%2F%2Fmuseum.helsingborg.se%2Fweb%2Fimage%2Fzoom%2F1266137%2F178-31.jpg&type=IMAGE', 'https://iiif.europeana.eu/presentation/91650/HeM_objekt_170457/manifest', 'http://museum.helsingborg.se/web/object/170457', 'http://creativecommons.org/publicdomain/mark/1.0/', 'Sverige', 'målning'),
('/916119/blm_item_2635', 'Akvarellmålning', NULL, 'Blekinge Museum', '1813', 'Akvarellmålningar och blyertsteckningar av D. Feiff 1813. Akvarellerna är svartvita. Sammanbundna. Innehåller bland annat byggnader och växter.\nGåva 1925 av gravör Pira.', 'https://blm.kulturhotell.se/files/original/238ec53f87fbf68281625cbb560c5552.jpg', 'https://iiif.europeana.eu/presentation/916119/blm_item_2635/manifest', 'https://blm.kulturhotell.se/items/show/2635', 'http://creativecommons.org/publicdomain/zero/1.0/', NULL, 'Konst'),
('/916119/blm_item_2378', 'Oljemålning', NULL, 'Blekinge Museum', '1893', NULL, 'https://blm.kulturhotell.se/files/original/e25eb91b934567c63e7c259447b94fde.jpg', 'https://iiif.europeana.eu/presentation/916119/blm_item_2378/manifest', 'https://blm.kulturhotell.se/items/show/2378', 'http://creativecommons.org/publicdomain/zero/1.0/', 'Sverige', 'Konst'),
('/91643/SMVK_OM_objekt_115067', 'Målning, Bildkonst, Painting', 'Kamata Ritci', 'Museum of Far Eastern Antiquities', '1860', 'OM-1972-0030', 'https://collections.smvk.se/carlotta-om/web/image/zoom/363810/representation', 'https://iiif.europeana.eu/presentation/91643/SMVK_OM_objekt_115067/manifest', 'https://collections.smvk.se/carlotta-om/web/object/115067', 'http://creativecommons.org/publicdomain/zero/1.0/', 'Japan', 'Bildkonst'),
('/91643/SMVK_OM_objekt_115077', 'Målning, Bildkonst, Painting', 'Tani Buncho (1800-tal)', 'Museum of Far Eastern Antiquities', '1827', 'OM-1980-0002', 'https://collections.smvk.se/carlotta-om/web/image/zoom/377603/representation', 'https://iiif.europeana.eu/presentation/91643/SMVK_OM_objekt_115077/manifest', 'https://collections.smvk.se/carlotta-om/web/object/115077', 'http://creativecommons.org/publicdomain/zero/1.0/', 'Japan', 'Bildkonst'),
('/91643/SMVK_OM_objekt_115046', 'Målning, Bildkonst, Painting', 'Kamata Ritci', 'Museum of Far Eastern Antiquities', '1860', 'OM-1972-0031', 'https://collections.smvk.se/carlotta-om/web/image/zoom/363822/representation', 'https://iiif.europeana.eu/presentation/91643/SMVK_OM_objekt_115046/manifest', 'https://collections.smvk.se/carlotta-om/web/object/115046', 'http://creativecommons.org/publicdomain/zero/1.0/', 'Japan', 'Bildkonst'),
('/91643/SMVK_OM_objekt_105995', 'Målning, Bildkonst, Painting', NULL, 'Museum of Far Eastern Antiquities', '1800', 'OM-1969-0147', 'https://collections.smvk.se/carlotta-om/web/image/zoom/361650/representation', 'https://iiif.europeana.eu/presentation/91643/SMVK_OM_objekt_105995/manifest', 'https://collections.smvk.se/carlotta-om/web/object/105995', 'http://creativecommons.org/publicdomain/zero/1.0/', 'Indien', 'Bildkonst'),
('/91643/SMVK_OM_objekt_106017', 'Målning, Bildkonst, Painting', NULL, 'Museum of Far Eastern Antiquities', '1830', 'OM-1989-0081', 'https://collections.smvk.se/carlotta-om/web/image/zoom/381235/representation', 'https://iiif.europeana.eu/presentation/91643/SMVK_OM_objekt_106017/manifest', 'https://collections.smvk.se/carlotta-om/web/object/106017', 'http://creativecommons.org/publicdomain/zero/1.0/', 'Indien', 'Bildkonst')
ON DUPLICATE KEY UPDATE
    title = VALUES(title),
    creator = VALUES(creator),
    museum = VALUES(museum),
    date_text = VALUES(date_text),
    description = VALUES(description),
    image_url = VALUES(image_url),
    iiif_url = VALUES(iiif_url),
    source_url = VALUES(source_url),
    rights = VALUES(rights),
    place = VALUES(place),
    object_type = VALUES(object_type),
    cached_at = CURRENT_TIMESTAMP;

SET @glass_id = (
    SELECT id FROM artifacts
    WHERE europeana_id =
    '/15508/https___id_kulturpool_at_c3a9980a_1d32_4b15_b0d3_f062a31046cc_cho'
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
    'Η αφίσα του 1896 παρουσιάζει την κουλτούρα του αψεντιού στα τέλη του 19ου αιώνα. Η πράσινη «νεράιδα» των αφισών της εποχής συμβολίζει εδώ το ποτό που έκρυβε το δηλητήριο, χωρίς να αποκαλύπτει τον δράστη.'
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
     20, 1),

    (@puzzle1_id,
     'Πρόκειται για γνωστό δηλητήριο που χρησιμοποιούνταν συχνά σε μυθιστορήματα μυστηρίου της Belle Époque.',
     30, 2),

    (@puzzle1_id,
     'Το χημικό του σύμβολο ξεκινάει από A.',
     50, 3),

    -- Γρίφος 2
    (@puzzle2_id,
     'Παρατήρησε τις καμπύλες και την επιμέλεια στις γραμμές της υπογραφής.',
     20, 1),

    (@puzzle2_id,
     'Σκέψου ποιος χώρος ταιριάζει με περίτεχνη καλλιγραφία στο ατελιέ.',
     30, 2),

    -- Γρίφος 3
    (@puzzle3_id,
     'Δες σε ποιον αριθμό έχει σταματήσει ο ωροδείκτης και πού ο λεπτοδείκτης.',
     20, 1),

    (@puzzle3_id,
     'Πρόκειται για ώρα το βράδυ, όχι το πρωί.',
     30, 2),

    -- Γρίφος 4
    (@puzzle4_id,
     'Είναι η γνωστή καλλιτεχνική συνοικία του Παρισιού.',
     20, 1),

    (@puzzle4_id,
     'Βρίσκεται στο βόρειο τμήμα του Παρισιού και η απάντηση ξεκινάει από «Μ».',
     30, 2);

-- ==========================================
-- 10. Ύποπτοι του μυστηρίου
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
    'Ο ταμίας του θεάτρου τη θυμάται: αγόρασε εισιτήριο για την παράσταση των 20:30 και έμεινε ως το τέλος.',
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
    'Η σπιτονοικοκυρά του τον είδε να γυρίζει πριν τις 8 και να μη βγαίνει ξανά.',
    0,
    'Μαθητευόμενος ζωγράφος',
    'suspect-05'
);

SET @louis_id = LAST_INSERT_ID();

-- ==========================================
-- 11. Αποδεικτικά στοιχεία μυστηρίου
-- ==========================================

INSERT INTO evidence (
    scenario_id,
    description,
    artifact_id,
    position
)
VALUES (
    @mystery_id,
    'Αφίσα Absinthe Robette',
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
    'Μισοσκισμένη επιστολή',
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
    'Ρολόι τσέπης',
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
    'Τσαλακωμένο προσχέδιο',
    @portrait_id,
    4
);

SET @evidence4_id = LAST_INSERT_ID();

-- ==========================================
-- 12. Σύνδεση υπόπτων με αποδεικτικά στοιχεία
-- ==========================================

INSERT INTO suspect_evidence (
    suspect_id,
    evidence_id
)
VALUES
    (@henri_id, @evidence3_id),
    (@henri_id, @evidence4_id);

-- ==========================================
-- 13. Ξεκλείδωμα αποδεικτικών στοιχείων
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
