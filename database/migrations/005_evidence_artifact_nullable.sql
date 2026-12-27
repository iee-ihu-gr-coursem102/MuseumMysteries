-- MuseumMysteries | Issue #76
-- Editor βήμα 3: το πρόχειρο αποθηκεύεται και με στοιχείο που δεν έχει ακόμα έκθεμα.
-- Το evidence.artifact_id γίνεται προαιρετικό (NULL). Το αν λείπει έκθεμα ελέγχεται στη Δημοσίευση (#78).
-- Εκτελείται μία φορά σε υπάρχουσα βάση.
-- Επιλέξτε τη σωστή βάση πριν την εκτέλεση.

ALTER TABLE evidence MODIFY artifact_id INT UNSIGNED NULL;