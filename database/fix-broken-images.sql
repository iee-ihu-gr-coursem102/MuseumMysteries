-- Διορθώνει τις εικόνες που δεν φόρτωναν σε βάσεις που έχουν ήδη στηθεί:
-- το «Ποτήρι αψεντιού» (Albertina) και το «Τσαλακωμένο προσχέδιο» (MNAC).
-- Οι σελίδες των μουσείων δεν δίνουν την εικόνα έξω από το site τους,
-- οπότε χρησιμοποιούμε τη μικρογραφία της Europeana για το ίδιο έργο.
-- Τρέχει όσες φορές θέλουμε, χωρίς παρενέργειες.

UPDATE artifacts SET image_url = 'https://api.europeana.eu/thumbnail/v3/400/60e50e43dbb99e2db1e70bde8bea8bef'
WHERE europeana_id = '/15508/https___id_kulturpool_at_c3a9980a_1d32_4b15_b0d3_f062a31046cc_cho';

UPDATE artifacts SET image_url = 'https://api.europeana.eu/thumbnail/v3/400/13a04485a02498935876b4cfd056ab4a'
WHERE europeana_id = '/1354/https___catalonica_bnc_cat_catalonicahub_lod_H702254_ent0';

UPDATE scenarios SET cover_image = 'https://api.europeana.eu/thumbnail/v3/400/60e50e43dbb99e2db1e70bde8bea8bef'
WHERE cover_image = 'https://sammlungenonline.albertina.at/internal/media/dispatcher/97443';
