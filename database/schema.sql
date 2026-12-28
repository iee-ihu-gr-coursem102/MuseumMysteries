-- MuseumMysteries | Σχήμα βάσης δεδομένων | ΒΔ-01 έως ΒΔ-36
-- ΠΡΟΣΟΧΗ: Η επανεισαγωγή διαγράφει όλους τους παρακάτω πίνακες και τα δεδομένα τους.
-- Χρήση μόνο σε βάση ανάπτυξης/δοκιμών. Επιλέξτε τη σωστή βάση πριν την εισαγωγή.
SET NAMES utf8mb4;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS
  `user_sessions`,
  `admin_action_log`,
  `user_achievements`,
  `achievements`,
  `accusation_evidence`,
  `reports`,
  `comments`,
  `ratings`,
  `player_notes`,
  `used_hints`,
  `unlocked_evidence`,
  `puzzle_progress`,
  `accusations`,
  `player_answers`,
  `game_attempts`,
  `participants`,
  `game_sessions`,
  `artifact_cache_log`,
  `metadata_corrections`,
  `collection_artifacts`,
  `puzzle_artifacts`,
  `locks`,
  `puzzle_unlocks`,
  `suspect_evidence`,
  `evidence`,
  `scenario_artifacts`,
  `artifacts`,
  `suspects`,
  `hints`,
  `puzzle_answers`,
  `puzzles`,
  `scenarios`,
  `team_members`,
  `teams`,
  `creator_profiles`,
  `user_roles`,
  `roles`,
  `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- Χρήστες
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `email` VARCHAR(255) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status` ENUM('active','suspended','deleted') NOT NULL DEFAULT 'active',
  PRIMARY KEY (id),
  UNIQUE (username),
  UNIQUE (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Ρόλοι
CREATE TABLE `roles` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(20) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Ρόλοι χρηστών
CREATE TABLE `user_roles` (
  `user_id` INT UNSIGNED NOT NULL,
  `role_id` INT UNSIGNED NOT NULL,
  `granted_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, role_id),
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Προφίλ συγγραφέων
CREATE TABLE `creator_profiles` (
  `user_id` INT UNSIGNED NOT NULL,
  `profession` VARCHAR(100) NULL,
  `organization` VARCHAR(150) NULL,
  `bio` TEXT NULL,
  PRIMARY KEY (user_id),
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Ομάδες
CREATE TABLE `teams` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `creator_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `join_code` VARCHAR(32) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE (join_code),
  FOREIGN KEY (`creator_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Μέλη ομάδων
CREATE TABLE `team_members` (
  `team_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `joined_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (team_id, user_id),
  FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Σενάρια
CREATE TABLE `scenarios` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `creator_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `language` VARCHAR(10) NOT NULL DEFAULT 'el',
  `story` TEXT NOT NULL,
  `question` VARCHAR(255) NULL,
  `type` ENUM('mystery','escape_room') NOT NULL,
  `difficulty` ENUM('easy','medium','hard') NOT NULL,
  `duration` INT UNSIGNED NULL,
  `era` VARCHAR(100) NULL,
  `age_min` TINYINT UNSIGNED NULL,
  `age_max` TINYINT UNSIGNED NULL,
  `publication_status` ENUM('draft','in_review','returned','published') NOT NULL DEFAULT 'draft',
  `max_accusations` INT UNSIGNED NULL,
  `did_you_know` TEXT NULL,
  `admin_feedback` TEXT NULL,
  `reviewed_by` INT UNSIGNED NULL,
  `place` VARCHAR(255) NULL,
  `short_description` TEXT NULL,
  `cover_image` TEXT NULL,
  `solution` TEXT NULL,
  `visibility` ENUM('public','teams_only') NOT NULL DEFAULT 'public',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CHECK (age_min IS NULL OR age_max IS NULL OR age_min <= age_max),
  FOREIGN KEY (`creator_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Γρίφοι
CREATE TABLE `puzzles` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `scenario_id` INT UNSIGNED NOT NULL,
  `type` VARCHAR(50) NOT NULL,
  `prompt` TEXT NOT NULL,
  `position` INT UNSIGNED NOT NULL,
  `max_attempts` INT UNSIGNED NULL,
  `points` INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE (scenario_id, position),
  FOREIGN KEY (`scenario_id`) REFERENCES `scenarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Αποδεκτές απαντήσεις
CREATE TABLE `puzzle_answers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `puzzle_id` INT UNSIGNED NOT NULL,
  `answer_value` TEXT NOT NULL,
  `is_primary` BOOLEAN NOT NULL DEFAULT FALSE,
  PRIMARY KEY (id),
  FOREIGN KEY (`puzzle_id`) REFERENCES `puzzles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Βοήθειες
CREATE TABLE `hints` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `puzzle_id` INT UNSIGNED NOT NULL,
  `hint_text` TEXT NOT NULL,
  `point_cost` INT UNSIGNED NOT NULL DEFAULT 0,
  `position` INT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  FOREIGN KEY (`puzzle_id`) REFERENCES `puzzles` (`id`) ON DELETE CASCADE,
  UNIQUE (puzzle_id, position)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Ύποπτοι
CREATE TABLE `suspects` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `scenario_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `statement` TEXT NULL,
  `alibi` TEXT NULL,
  `is_culprit` BOOLEAN NOT NULL DEFAULT FALSE,
  `occupation` VARCHAR(255) NULL,
  `image_ref` TEXT NULL,
  `height_cm` SMALLINT UNSIGNED NULL,
  PRIMARY KEY (id),
  FOREIGN KEY (`scenario_id`) REFERENCES `scenarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Πολιτιστικά αντικείμενα
CREATE TABLE `artifacts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `europeana_id` VARCHAR(512) COLLATE utf8mb4_bin NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `creator` TEXT NULL,
  `museum` VARCHAR(255) NULL,
  `date_text` VARCHAR(100) NULL,
  `description` TEXT NULL,
  `image_url` TEXT NULL,
  `iiif_url` TEXT NULL,
  `source_url` TEXT NULL,
  `rights` TEXT NULL,
  `place` VARCHAR(255) NULL,
  `object_type` VARCHAR(100) NULL,
  `cached_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE (europeana_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Αντικείμενα σεναρίων
CREATE TABLE `scenario_artifacts` (
  `scenario_id` INT UNSIGNED NOT NULL,
  `artifact_id` INT UNSIGNED NOT NULL,
  `in_mystery` TEXT NULL,
  PRIMARY KEY (scenario_id, artifact_id),
  FOREIGN KEY (`scenario_id`) REFERENCES `scenarios` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`artifact_id`) REFERENCES `artifacts` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Αποδεικτικά στοιχεία
CREATE TABLE `evidence` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `scenario_id` INT UNSIGNED NOT NULL,
  -- Τίτλος του στοιχείου που εμφανίζεται κάτω από την Polaroid.
  `description` TEXT NOT NULL,
  `rebuttal` TEXT NULL,
  -- NULL: στοιχείο του προχείρου που δεν έχει ακόμα έκθεμα (#76)
  `artifact_id` INT UNSIGNED NULL,
  `position` INT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  FOREIGN KEY (`scenario_id`) REFERENCES `scenarios` (`id`) ON DELETE CASCADE,
  UNIQUE (scenario_id, position),
  FOREIGN KEY (`artifact_id`) REFERENCES `artifacts` (`id`) ON DELETE RESTRICT,
  FOREIGN KEY (`scenario_id`, `artifact_id`) REFERENCES `scenario_artifacts` (`scenario_id`, `artifact_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Στοιχεία υπόπτων
-- Συνδέει τον δράστη με τα στοιχεία που αποδεικνύουν την ενοχή του (ΕΔ-07).
-- Η εφαρμογή πρέπει να ελέγχει ότι ο ύποπτος είναι ο δράστης
-- και ότι τα στοιχεία ανήκουν στο ίδιο σενάριο.
CREATE TABLE `suspect_evidence` (
  `suspect_id` INT UNSIGNED NOT NULL,
  `evidence_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (suspect_id, evidence_id),
  FOREIGN KEY (`suspect_id`) REFERENCES `suspects` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`evidence_id`) REFERENCES `evidence` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Ξεκλείδωμα στοιχείων
CREATE TABLE `puzzle_unlocks` (
  `puzzle_id` INT UNSIGNED NOT NULL,
  `evidence_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (puzzle_id, evidence_id),
  FOREIGN KEY (`puzzle_id`) REFERENCES `puzzles` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`evidence_id`) REFERENCES `evidence` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Λουκέτα
CREATE TABLE `locks` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `scenario_id` INT UNSIGNED NOT NULL,
  -- Μέσω puzzle_unlocks και evidence.artifact_id
  -- εντοπίζονται τα εκθέματα που συνδέονται με τον γρίφο του λουκέτου.
  -- Για το πεδίο «Κρύβεται στο», η εφαρμογή πρέπει
  -- να εξασφαλίζει τον προσδιορισμό του κατάλληλου εκθέματος.
  `puzzle_id` INT UNSIGNED NULL,
  `clue` VARCHAR(255) NULL,
  `correct_code` VARCHAR(100) NOT NULL,
  PRIMARY KEY (id),
  FOREIGN KEY (`scenario_id`) REFERENCES `scenarios` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`puzzle_id`) REFERENCES `puzzles` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Αντικείμενα γρίφων
CREATE TABLE `puzzle_artifacts` (
  `puzzle_id` INT UNSIGNED NOT NULL,
  `artifact_id` INT UNSIGNED NOT NULL,
  `correct_position` INT UNSIGNED NULL,
  PRIMARY KEY (puzzle_id, artifact_id),
  UNIQUE (puzzle_id, correct_position),
  FOREIGN KEY (`puzzle_id`) REFERENCES `puzzles` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`artifact_id`) REFERENCES `artifacts` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Προσωπική συλλογή
CREATE TABLE `collection_artifacts` (
  `creator_id` INT UNSIGNED NOT NULL,
  `artifact_id` INT UNSIGNED NOT NULL,
  `added_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (creator_id, artifact_id),
  FOREIGN KEY (`creator_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`artifact_id`) REFERENCES `artifacts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Διορθώσεις μεταδεδομένων
CREATE TABLE `metadata_corrections` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `artifact_id` INT UNSIGNED NOT NULL,
  `proposed_by` INT UNSIGNED NOT NULL,
  `reviewed_by` INT UNSIGNED NULL,
  `field_name` VARCHAR(100) NOT NULL,
  `proposed_value` TEXT NOT NULL,
  `status` ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `reviewed_at` DATETIME NULL,
  PRIMARY KEY (id),
  FOREIGN KEY (`artifact_id`) REFERENCES `artifacts` (`id`) ON DELETE RESTRICT,
  FOREIGN KEY (`proposed_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Καταγραφή προσωρινής αποθήκευσης
CREATE TABLE `artifact_cache_log` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `artifact_id` INT UNSIGNED NULL,
  `europeana_id` VARCHAR(512) NULL,
  `action` VARCHAR(50) NOT NULL,
  `status` VARCHAR(30) NOT NULL,
  `message` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  FOREIGN KEY (`artifact_id`) REFERENCES `artifacts` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Συνεδρίες παιχνιδιού
CREATE TABLE `game_sessions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `scenario_id` INT UNSIGNED NOT NULL,
  `creator_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(100) NOT NULL DEFAULT '',
  `join_code` VARCHAR(32) NOT NULL,
  `status` ENUM('waiting','active','locked','finished') NOT NULL DEFAULT 'waiting',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `team_id` INT UNSIGNED NULL,
  `extra_minutes` INT UNSIGNED NOT NULL DEFAULT 0,
  `started_at` DATETIME NULL,
  `ended_at` DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE (join_code),
  FOREIGN KEY (`scenario_id`) REFERENCES `scenarios` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`creator_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Συμμετοχές
CREATE TABLE `participants` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `session_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NULL,
  `nickname` VARCHAR(80) NOT NULL,
  `joined_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE (session_id, nickname),
  FOREIGN KEY (`session_id`) REFERENCES `game_sessions` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Προσπάθειες παιχνιδιού
CREATE TABLE `game_attempts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `scenario_id` INT UNSIGNED NOT NULL,
  `participant_id` INT UNSIGNED NULL,
  `user_id` INT UNSIGNED NULL,
  `started_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `resumed_at` DATETIME NULL,
  `ended_at` DATETIME NULL,
  `status` ENUM('in_progress','completed','abandoned','failed') NOT NULL DEFAULT 'in_progress',
  `score` INT NOT NULL DEFAULT 0,
  `elapsed_seconds` INT UNSIGNED NOT NULL DEFAULT 0,
  `mistake_count` INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  CHECK ((participant_id IS NULL) <> (user_id IS NULL)),
  FOREIGN KEY (`scenario_id`) REFERENCES `scenarios` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`participant_id`) REFERENCES `participants` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Απαντήσεις παικτών
CREATE TABLE `player_answers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `attempt_id` INT UNSIGNED NOT NULL,
  `puzzle_id` INT UNSIGNED NOT NULL,
  `answer_value` TEXT NOT NULL,
  `is_correct` BOOLEAN NOT NULL,
  `answered_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  FOREIGN KEY (`attempt_id`) REFERENCES `game_attempts` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`puzzle_id`) REFERENCES `puzzles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Κατηγορίες υπόπτων
CREATE TABLE `accusations` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `attempt_id` INT UNSIGNED NOT NULL,
  `suspect_id` INT UNSIGNED NOT NULL,
  `is_correct` BOOLEAN NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  FOREIGN KEY (`attempt_id`) REFERENCES `game_attempts` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`suspect_id`) REFERENCES `suspects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Πρόοδος γρίφων
CREATE TABLE `puzzle_progress` (
  `attempt_id` INT UNSIGNED NOT NULL,
  `puzzle_id` INT UNSIGNED NOT NULL,
  `status` ENUM('available','solved','failed') NOT NULL DEFAULT 'available',
  `solved_at` DATETIME NULL,
  PRIMARY KEY (attempt_id, puzzle_id),
  FOREIGN KEY (`attempt_id`) REFERENCES `game_attempts` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`puzzle_id`) REFERENCES `puzzles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Ξεκλειδωμένα στοιχεία
CREATE TABLE `unlocked_evidence` (
  `attempt_id` INT UNSIGNED NOT NULL,
  `evidence_id` INT UNSIGNED NOT NULL,
  `unlocked_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (attempt_id, evidence_id),
  FOREIGN KEY (`attempt_id`) REFERENCES `game_attempts` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`evidence_id`) REFERENCES `evidence` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Χρησιμοποιημένες βοήθειες
CREATE TABLE `used_hints` (
  `attempt_id` INT UNSIGNED NOT NULL,
  `hint_id` INT UNSIGNED NOT NULL,
  `used_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `points_charged` INT UNSIGNED NOT NULL,
  PRIMARY KEY (attempt_id, hint_id),
  FOREIGN KEY (`attempt_id`) REFERENCES `game_attempts` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`hint_id`) REFERENCES `hints` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Σημειώσεις παικτών
CREATE TABLE `player_notes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `attempt_id` INT UNSIGNED NOT NULL,
  `note_text` TEXT NOT NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  FOREIGN KEY (`attempt_id`) REFERENCES `game_attempts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Αξιολογήσεις
CREATE TABLE `ratings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `scenario_id` INT UNSIGNED NOT NULL,
  `rating` TINYINT UNSIGNED NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE (user_id, scenario_id),
  CHECK (rating BETWEEN 1 AND 5),
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`scenario_id`) REFERENCES `scenarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Σχόλια
CREATE TABLE `comments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `scenario_id` INT UNSIGNED NOT NULL,
  `body` TEXT NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`scenario_id`) REFERENCES `scenarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Αναφορές
CREATE TABLE `reports` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `scenario_id` INT UNSIGNED NOT NULL,
  `reason` TEXT NOT NULL,
  `status` ENUM('pending','resolved','dismissed') NOT NULL DEFAULT 'pending',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  FOREIGN KEY (`scenario_id`) REFERENCES `scenarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Στοιχεία κατηγορίας
CREATE TABLE `accusation_evidence` (
  `accusation_id` INT UNSIGNED NOT NULL,
  `evidence_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (accusation_id, evidence_id),
  FOREIGN KEY (`accusation_id`) REFERENCES `accusations` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`evidence_id`) REFERENCES `evidence` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Διακρίσεις
CREATE TABLE `achievements` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(80) NOT NULL UNIQUE,
  `name` VARCHAR(150) NOT NULL,
  `description` TEXT NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Διακρίσεις χρηστών
CREATE TABLE `user_achievements` (
  `user_id` INT UNSIGNED NOT NULL,
  `achievement_id` INT UNSIGNED NOT NULL,
  `awarded_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, achievement_id),
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`achievement_id`) REFERENCES `achievements` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Καταγραφή ενεργειών διαχειριστή
CREATE TABLE `admin_action_log` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `admin_id` INT UNSIGNED NOT NULL,
  `target_user_id` INT UNSIGNED NULL,
  `action` VARCHAR(80) NOT NULL,
  `details` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  FOREIGN KEY (`target_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Ενεργές συνδέσεις
CREATE TABLE `user_sessions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `session_token_hash` CHAR(64) NOT NULL UNIQUE,
  `remember_token_hash` CHAR(64) NULL UNIQUE,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `last_seen_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `expires_at` DATETIME NOT NULL,
  `remember_expires_at` DATETIME NULL,
  `revoked_at` DATETIME NULL,
  PRIMARY KEY (id),
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO roles (name) VALUES ('player'), ('creator'), ('admin');
