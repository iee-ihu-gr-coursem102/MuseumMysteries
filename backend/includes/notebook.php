<?php
/**
 * Σημειωματάριο του παίκτη (ΠΑ-21 · #102 · mockups 09, 16).
 * Το ανοίγει κάθε κουμπί με data-notebook (play.php, accuse.php). Μένει ανοιχτό όσο παίζεις
 * (show(), όχι showModal()), ώστε να γράφεις βλέποντας τον γρίφο. Σώζεται μόνο του (notebook.js → api/notes.php).
 *
 * Θέλει: $case (η υπόθεση) και $attemptId (η προσπάθεια), όπως τα έχουν οι σελίδες του παιχνιδιού.
 */
$notes = load_notes($attemptId);
?>
<dialog class="notebook" id="notebook" aria-labelledby="notebook-title"
        data-save="<?= e(url('backend/api/notes.php')) ?>" data-case="<?= (int) $case['id'] ?>">
  <div class="notebook__head">
    <h2 class="notebook__title" id="notebook-title">Σημειωματάριο</h2>
    <span class="notebook__status" data-notebook-status aria-live="polite"><?= $notes !== '' ? '✓ Αποθηκεύτηκε' : '' ?></span>
    <button class="notebook__close" type="button" data-notebook-close aria-label="Κλείσιμο σημειωματάριου">✕</button>
  </div>
  <label class="visually-hidden" for="notebook-text">Οι σημειώσεις σου</label>
  <textarea class="notebook__text" id="notebook-text" maxlength="<?= NOTES_MAX ?>" spellcheck="false"
            placeholder="Ποιος είχε κίνητρο; Τι δεν ταιριάζει στο άλλοθι;…"><?= e($notes) ?></textarea>
  <p class="notebook__foot">Σώζεται μόνο του · το βλέπεις μόνο εσύ</p>
</dialog>
<script src="<?= url('frontend/js/notebook.js?v=' . filemtime(APP_ROOT . '/frontend/js/notebook.js')) ?>" defer></script>
