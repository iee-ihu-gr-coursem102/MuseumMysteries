<?php
declare(strict_types=1);

/**
 * Σχόλιο ελέγχου στον editor (#180 · πρώτη γραμμή του #81).
 * Όταν ο admin επιστρέφει ένα σενάριο, ο Συγγραφέας βλέπει το σχόλιό του σε όλα τα βήματα,
 * με την ίδια εμφάνιση όπως στην κάρτα του στα «Τα σενάριά μου».
 *
 * Φαίνεται και όταν το σενάριο έγινε ξανά «Πρόχειρο»: η αποθήκευση του βήματος 1 το γυρίζει
 * σε draft, αλλά ο Συγγραφέας χρειάζεται το σχόλιο μέχρι να το ξαναυποβάλει.
 * Το admin_feedback σβήνει μόνο με την έγκριση (admin/scenarios.php).
 */
function review_feedback(int $scenarioId): string
{
    if ($scenarioId <= 0) {
        return '';
    }
    $stmt = db()->prepare(
        "SELECT admin_feedback FROM scenarios
          WHERE id = ? AND publication_status IN ('returned', 'draft')"
    );
    $stmt->execute([$scenarioId]);
    $feedback = trim((string) ($stmt->fetchColumn() ?: ''));
    if ($feedback === '') {
        return '';
    }

    return '<aside class="review-feedback" role="note">'
         . '<p class="review-feedback__title">Σχόλιο ελέγχου</p>'
         . '<p class="review-feedback__text">' . e($feedback) . '</p>'
         . '<p class="review-feedback__hint">Διόρθωσε ό,τι ζητήθηκε και υπόβαλε ξανά το σενάριο στο τελευταίο βήμα.</p>'
         . '</aside>';
}
