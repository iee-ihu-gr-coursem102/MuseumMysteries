<?php /* Styleguide · ενότητα 14: Αντικείμενα της υπόθεσης. Φορτώνεται από το styleguide.php */ ?>
<!-- =========================================================
     14. Αντικείμενα της υπόθεσης
     ========================================================= -->
<section class="sg-section" id="case-objects">
  <h2>Αντικείμενα υπόθεσης <code>.object-frame .polaroid--empty .polaroid--locked .padlock .suspect</code></h2>
  <p>Έργα Europeana, στοιχεία που δεν βρέθηκαν ή είναι κλειδωμένα, λουκέτα και ύποπτοι.</p>

  <p class="sg-label">Κορνίζα έργου Europeana (με πηγή) και χωρίς εικόνα</p>
  <div class="sg-row">
    <figure class="object-frame" style="width: 300px;">
      <img src="https://lh3.googleusercontent.com/UpsCzybdSkstc-BCe5sS-GSK-RH5SJLPsQVispqO_HYgrQ6SN9yIaUPfmYGvqHo6_SPMEpu8j-2n6Zelc6rxqvgywTY=s800" alt="Κίτρινα και λευκά κρίνα, Willem van Leen (Rijksmuseum)">
      <!-- Η Europeana ζητά να φαίνονται ο φορέας και η άδεια κάθε έργου -->
      <figcaption>
        <strong>Κίτρινα και λευκά κρίνα</strong>
        Πηγή: Europeana · Φορέας · Άδεια χρήσης
      </figcaption>
    </figure>

    <figure class="object-frame" style="width: 300px;">
      <!-- Όταν η εικόνα λείπει ή δεν φόρτωσε -->
      <div class="object-frame__placeholder">αντικείμενο Europeana</div>
      <figcaption><strong>Χάρτης του Παρισιού</strong> 1850–1900</figcaption>
    </figure>
  </div>

  <p class="sg-label">Polaroid: κανονική, άδεια (δεν βρέθηκε ακόμα), κλειδωμένη</p>
  <div class="corkboard sg-row">
    <figure class="paper paper--white polaroid paper--tilt-left">
      <img src="https://lh3.googleusercontent.com/UpsCzybdSkstc-BCe5sS-GSK-RH5SJLPsQVispqO_HYgrQ6SN9yIaUPfmYGvqHo6_SPMEpu8j-2n6Zelc6rxqvgywTY=s800" alt="Κίτρινα και λευκά κρίνα (Rijksmuseum)">
      <figcaption>Βρέθηκε στο λιμάνι</figcaption>
    </figure>

    <!-- Άδεια: δεν υπάρχει εικόνα, μόνο «;» -->
    <figure class="paper paper--white polaroid polaroid--empty">
      <div class="polaroid__blank" aria-hidden="true">?</div>
      <figcaption>Δεν βρέθηκε ακόμα</figcaption>
    </figure>

    <!-- Κλειδωμένη: θολή εικόνα + λουκέτο. Το alt ΔΕΝ προδίδει τι δείχνει -->
    <figure class="paper paper--white polaroid polaroid--locked paper--tilt-right">
      <div class="polaroid__photo">
        <img src="https://lh3.googleusercontent.com/UpsCzybdSkstc-BCe5sS-GSK-RH5SJLPsQVispqO_HYgrQ6SN9yIaUPfmYGvqHo6_SPMEpu8j-2n6Zelc6rxqvgywTY=s800" alt="Κλειδωμένο στοιχείο">
        <?= padlock() ?>
      </div>
      <figcaption>Λύσε τον γρίφο για να το δεις</figcaption>
    </figure>
  </div>

  <p class="sg-label">Λουκέτο: &lt;?= padlock() ?&gt; και ανοιχτό &lt;?= padlock(true) ?&gt;</p>
  <div class="paper sg-row" style="align-items: flex-end;">
    <?= padlock() ?>
    <?= padlock(true) ?>
  </div>

  <p class="sg-label">Ύποπτοι: πορτρέτα, επιλεγμένος (.suspect--selected)</p>
  <div class="sg-dark sg-row" style="color: var(--paper);">
    <figure class="suspect">
      <div class="suspect__photo">
        <!-- Πορτρέτο από τα 10 έτοιμα (frontend/img/suspects/) -->
        <img src="<?= url('frontend/img/suspects/suspect-02.svg') ?>" alt="">
      </div>
      <figcaption class="suspect__name">Μαρί Λεγκράν</figcaption>
    </figure>

    <figure class="suspect">
      <div class="suspect__photo">
        <img src="<?= url('frontend/img/suspects/suspect-08.svg') ?>" alt="">
      </div>
      <figcaption class="suspect__name">Ανρί Ντιμπουά</figcaption>
    </figure>

    <figure class="suspect suspect--selected">
      <div class="suspect__photo">
        <img src="<?= url('frontend/img/suspects/suspect-05.svg') ?>" alt="">
      </div>
      <figcaption class="suspect__name">Λουί Μορό</figcaption>
    </figure>
  </div>
</section>
