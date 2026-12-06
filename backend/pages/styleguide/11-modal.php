<?php /* Styleguide · ενότητα 11: Modal. Φορτώνεται από το styleguide.php */ ?>
<!-- =========================================================
     11. Modal
     ========================================================= -->
<section class="sg-section" id="modal">
  <h2>Modal <code>&lt;dialog&gt; .modal .modal__actions [data-open]</code></h2>
  <p>Σημείωμα πάνω στο γραφείο, με το δωμάτιο να σκοτεινιάζει. Ο browser κλείνει με Escape και κρατάει την εστίαση μέσα.</p>

  <!-- Το κουμπί που το ανοίγει: data-open = το id του <dialog> (main.js) -->
  <button class="btn btn--primary" type="button" data-open="sg-modal">Άνοιξε το modal</button>

  <!-- aria-labelledby: ο αναγνώστης οθόνης διαβάζει τον τίτλο όταν ανοίγει -->
  <dialog class="modal paper paper--aged" id="sg-modal" aria-labelledby="sg-modal-title">
    <h2 id="sg-modal-title">Παύση</h2>
    <p>Ο χρόνος σταμάτησε. Η υπόθεση σε περιμένει.</p>

    <!-- method="dialog": κάθε κουμπί κλείνει το modal χωρίς JavaScript.
         Το value λέει ποιο πατήθηκε (dialog.returnValue). -->
    <form method="dialog" class="modal__actions">
      <button class="btn btn--secondary" value="exit">Έξοδος</button>
      <!-- autofocus: η εστίαση πάει στην ασφαλή επιλογή -->
      <button class="btn btn--primary" value="continue" autofocus>Συνέχεια</button>
    </form>
  </dialog>
</section>
