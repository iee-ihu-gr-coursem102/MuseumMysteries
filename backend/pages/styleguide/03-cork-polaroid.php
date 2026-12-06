<?php /* Styleguide · ενότητα 3: Φελλός, πινέζες, polaroid, σελοτέιπ. Φορτώνεται από το styleguide.php */ ?>
<!-- =========================================================
     3. Φελλός, πινέζες, polaroid, σελοτέιπ
     ========================================================= -->
<section class="sg-section" id="cork-polaroid">
  <h2>Φελλός <code>.corkboard .pin .pin--gold .polaroid .tape</code></h2>
  <p>Ο πίνακας του ντετέκτιβ. Οι λεζάντες της polaroid είναι χειρόγραφες (Playpen Sans).</p>

  <div class="corkboard sg-row">
    <div class="paper paper--tilt-left" style="width: 220px;">
      <span class="pin"></span>
      <h3>Ύποπτος 1</h3>
      <p>Μαρί Λεφέβρ</p>
    </div>

    <div class="paper paper--aged paper--tilt-right" style="width: 220px;">
      <span class="pin pin--gold"></span>
      <h3>Σημείωση</h3>
      <p>Πού ήταν στις 9;</p>
    </div>

    <figure class="paper paper--white polaroid paper--tilt-right">
      <span class="tape"></span>
      <img src="<?= url('frontend/img/sample.jpg') ?>" alt="Το υπερωκεάνιο Vaterland στον Έλβα, Αμβούργο">
      <figcaption>Το «Vaterland» στον Έλβα, Αμβούργο</figcaption>
    </figure>
  </div>
</section>
