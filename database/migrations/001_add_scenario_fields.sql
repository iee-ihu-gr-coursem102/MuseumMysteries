-- MuseumMysteries | Migration | Issue #118
-- Προσθήκη πεδίων σεναρίου για τις οθόνες και τον editor.
-- Εκτέλεση μία φορά σε υπάρχουσα βάση.
-- Επιλέξτε τη σωστή βάση και κρατήστε αντίγραφο ασφαλείας.

SET NAMES utf8mb4;

ALTER TABLE `scenarios`
  ADD COLUMN `language` VARCHAR(10) NOT NULL DEFAULT 'el' AFTER `title`,
  ADD COLUMN `question` VARCHAR(255) NULL AFTER `story`;

ALTER TABLE `suspects`
  ADD COLUMN `height_cm` SMALLINT UNSIGNED NULL AFTER `image_ref`;

ALTER TABLE `evidence`
  ADD COLUMN `rebuttal` TEXT NULL AFTER `description`;

ALTER TABLE `locks`
  ADD COLUMN `clue` VARCHAR(255) NULL AFTER `puzzle_id`;