-- MuseumMysteries | Migration | Issue #66
-- Χρόνος παιχνιδιού χωρίς τις παύσεις: πότε ξεκίνησε το τρέχον κομμάτι της προσπάθειας.
-- NULL = σε παύση. Εκτέλεση μία φορά σε υπάρχουσα βάση.

SET NAMES utf8mb4;

ALTER TABLE `game_attempts`
  ADD COLUMN `resumed_at` DATETIME NULL AFTER `started_at`;