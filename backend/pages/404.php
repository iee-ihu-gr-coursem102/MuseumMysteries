<?php
require_once __DIR__ . '/../includes/bootstrap.php';

http_response_code(404);           // ο browser και οι μηχανές αναζήτησης να ξέρουν ότι η σελίδα δεν υπάρχει

$pageTitle = 'Η σελίδα δεν βρέθηκε';   // ο τίτλος στην καρτέλα του browser
require APP_ROOT . '/backend/includes/header.php';
?>
<section class="error-page paper paper--tilt-left motion-drop">
  <p class="error-page__code">404</p>
  <span class="stamp stamp--grey motion-stamp" style="--delay: .6s">Δεν βρέθηκε</span>     <!-- γκρι, όπως στο mockup -->

  <h1>Η σελίδα δεν βρέθηκε</h1>
  <p>Ο φάκελος που ψάχνεις δεν υπάρχει στο αρχείο μας. Ίσως μετακινήθηκε ή ο σύνδεσμος είναι λάθος.</p>

  <div class="error-page__actions">
    <a class="btn btn--primary" href="<?= url('index.php') ?>">Επιστροφή στην αρχική</a>
    <a class="btn btn--secondary" href="<?= url('backend/pages/catalog.php') ?>">Κατάλογος υποθέσεων</a>
  </div>
</section>
<?php require APP_ROOT . '/backend/includes/footer.php'; ?>