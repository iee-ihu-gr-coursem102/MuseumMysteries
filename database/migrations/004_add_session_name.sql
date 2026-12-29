-- MuseumMysteries | Issue #85
-- Όνομα συνεδρίας (ΧΡ-26, π.χ. «Β2 Γυμνασίου»).
-- Εκτελείται μία φορά σε υπάρχουσα βάση.
-- Επιλέξτε τη σωστή βάση πριν την εκτέλεση.

ALTER TABLE game_sessions ADD COLUMN name VARCHAR(100) NOT NULL DEFAULT '' AFTER creator_id;