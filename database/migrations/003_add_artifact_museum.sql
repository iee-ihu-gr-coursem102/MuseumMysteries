-- MuseumMysteries | Issue #110
-- Προσθήκη μουσείου / φορέα στα πολιτιστικά αντικείμενα.
-- Εκτελείται μία φορά σε υπάρχουσα βάση.
-- Επιλέξτε τη σωστή βάση πριν την εκτέλεση.

SET NAMES utf8mb4;

ALTER TABLE `artifacts`
  ADD COLUMN `museum` VARCHAR(255) NULL AFTER `creator`;
