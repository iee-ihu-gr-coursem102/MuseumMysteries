<?php /* Styleguide · ενότητα 15: Επιλογή φιγούρας υπόπτου (οδηγός σεναρίου). Φορτώνεται από το styleguide.php */ ?>
<!-- =========================================================
     15. Επιλογή φιγούρας υπόπτου (οδηγός σεναρίου)
     ========================================================= -->
<section class="sg-section" id="suspect-picker">
  <h2>Φιγούρα υπόπτου <code>.suspect-picker</code> <code>frontend/img/suspects/suspect-01…10.svg</code></h2>
  <p>10 πορτρέτα σαν χαρακτικά από παλιό βιβλίο μυστηρίου, για όταν ο συγγραφέας δεν θέλει φωτογραφία. Αποθηκεύεται το όνομα του αρχείου (π.χ. suspect-03).</p>

  <!-- Radio buttons: ένα μόνο επιλεγμένο, δουλεύει με βελάκια και χωρίς JavaScript.
       Το radio είναι κρυφό στο μάτι, αλλά ο αναγνώστης οθόνης το διαβάζει μαζί με το όνομα -->
  <fieldset class="paper suspect-picker">
    <legend>Φιγούρα υπόπτου</legend>
      <label class="suspect-picker__option">
        <input class="visually-hidden" type="radio" name="sg-figure" value="suspect-01">
        <img src="<?= url('frontend/img/suspects/suspect-01.svg') ?>" alt="">
        <span>Νεαρός</span>
      </label>
      <label class="suspect-picker__option">
        <input class="visually-hidden" type="radio" name="sg-figure" value="suspect-02">
        <img src="<?= url('frontend/img/suspects/suspect-02.svg') ?>" alt="">
        <span>Νεαρή</span>
      </label>
      <label class="suspect-picker__option">
        <input class="visually-hidden" type="radio" name="sg-figure" value="suspect-03" checked>
        <img src="<?= url('frontend/img/suspects/suspect-03.svg') ?>" alt="">
        <span>Ηλικιωμένος</span>
      </label>
      <label class="suspect-picker__option">
        <input class="visually-hidden" type="radio" name="sg-figure" value="suspect-04">
        <img src="<?= url('frontend/img/suspects/suspect-04.svg') ?>" alt="">
        <span>Ηλικιωμένη</span>
      </label>
      <label class="suspect-picker__option">
        <input class="visually-hidden" type="radio" name="sg-figure" value="suspect-05">
        <img src="<?= url('frontend/img/suspects/suspect-05.svg') ?>" alt="">
        <span>Ψηλός λεπτός</span>
      </label>
      <label class="suspect-picker__option">
        <input class="visually-hidden" type="radio" name="sg-figure" value="suspect-06">
        <img src="<?= url('frontend/img/suspects/suspect-06.svg') ?>" alt="">
        <span>Κοντόχοντρος</span>
      </label>
      <label class="suspect-picker__option">
        <input class="visually-hidden" type="radio" name="sg-figure" value="suspect-07">
        <img src="<?= url('frontend/img/suspects/suspect-07.svg') ?>" alt="">
        <span>Γυναίκα με καπέλο</span>
      </label>
      <label class="suspect-picker__option">
        <input class="visually-hidden" type="radio" name="sg-figure" value="suspect-08">
        <img src="<?= url('frontend/img/suspects/suspect-08.svg') ?>" alt="">
        <span>Άντρας με μουστάκι</span>
      </label>
      <label class="suspect-picker__option">
        <input class="visually-hidden" type="radio" name="sg-figure" value="suspect-09">
        <img src="<?= url('frontend/img/suspects/suspect-09.svg') ?>" alt="">
        <span>Γυναίκα με μπούκλες</span>
      </label>
      <label class="suspect-picker__option">
        <input class="visually-hidden" type="radio" name="sg-figure" value="suspect-10">
        <img src="<?= url('frontend/img/suspects/suspect-10.svg') ?>" alt="">
        <span>Άντρας με γένια</span>
      </label>
  </fieldset>
</section>
