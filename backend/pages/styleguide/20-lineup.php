<?php /* Styleguide · ενότητα 20: Κατηγορία: παράταξη υπόπτων (mockup 10). Φορτώνεται από το styleguide.php */ ?>
<!-- =========================================================
     20. Κατηγορία: παράταξη υπόπτων (mockup 10)
     ========================================================= -->
<section class="sg-section" id="lineup">
  <h2>Κατηγορία <code>.lineup .lineup__suspect .evidence-pick .accuse__summary</code></h2>
  <p>Ολόσωμοι ύποπτοι (<code>suspect-NN-full.svg</code>) μπροστά σε τοίχο με γραμμές ύψους. Ένας επιλέγεται (radio),
     τα στοιχεία πολλά (checkbox). Το CSS «βλέπει» τι είναι τσεκαρισμένο με <code>:has(input:checked)</code>.</p>

  <!-- Όλες οι 10 ολόσωμες φιγούρες, για να τις βλέπουμε μαζί (στο παιχνίδι μπαίνουν μόνο όσοι ύποπτοι έχει το σενάριο) -->
  <p class="sg-label">Όλες οι φιγούρες (<code>suspect-01-full.svg</code> … <code>suspect-10-full.svg</code>)</p>
  <?php
    $sgFigures = ['Νεαρός', 'Νεαρή', 'Ηλικιωμένος', 'Ηλικιωμένη', 'Ψηλός λεπτός',
                  'Κοντόχοντρος', 'Γυναίκα με καπέλο', 'Άντρας με μουστάκι', 'Γυναίκα με μπούκλες', 'Άντρας με γένια'];
  ?>
  <div class="lineup lineup--all">
    <ul class="lineup__list">
      <?php foreach ($sgFigures as $i => $label): $n = sprintf('%02d', $i + 1); ?>
        <li>
          <span class="lineup__suspect">
            <span class="lineup__figure">
              <img src="<?= url("frontend/img/suspects/suspect-{$n}-full.svg") ?>" alt="">
              <span class="lineup__number"><?= $i + 1 ?></span>
            </span>
            <span class="lineup__name"><?= e($label) ?></span>
          </span>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>

  <p class="sg-label">Η οθόνη κατηγορίας</p>
  <form class="accuse">
    <!-- <fieldset> + <legend>: ομάδα από radio με τίτλο (το «Παράταξη υπόπτων» είναι η πινακίδα πάνω) -->
    <fieldset class="lineup">
      <legend class="lineup__plate">Παράταξη υπόπτων</legend>

      <!-- Γραμμές ύψους: οι αριθμοί. Το --cm λέει σε ποιο ύψος μπαίνει ο καθένας (calc στο CSS) -->
      <ol class="lineup__ruler" aria-hidden="true"><li style="--cm: 200"><span>200</span><span>200</span></li><li style="--cm: 180"><span>180</span><span>180</span></li><li style="--cm: 160"><span>160</span><span>160</span></li><li style="--cm: 140"><span>140</span><span>140</span></li><li style="--cm: 120"><span>120</span><span>120</span></li><li style="--cm: 100"><span>100</span><span>100</span></li></ol>

      <ul class="lineup__list">
        <li>
          <label class="lineup__suspect">
            <input class="visually-hidden" type="radio" name="sg-suspect" value="1">
            <span class="lineup__figure">
              <img src="<?= url('frontend/img/suspects/suspect-02-full.svg') ?>" alt="">
              <span class="lineup__number">1</span>       <!-- πάνω στην πινακίδα που κρατάει -->
              <span class="stamp lineup__stamp">Ένοχος</span>   <!-- φαίνεται μόνο στον επιλεγμένο -->
            </span>
            <span class="lineup__name">Μαρί Λεγκράν</span>
          </label>
        </li>
        <li>
          <label class="lineup__suspect">
            <input class="visually-hidden" type="radio" name="sg-suspect" value="2" checked>
            <span class="lineup__figure">
              <img src="<?= url('frontend/img/suspects/suspect-08-full.svg') ?>" alt="">
              <span class="lineup__number">2</span>       <!-- πάνω στην πινακίδα που κρατάει -->
              <span class="stamp lineup__stamp">Ένοχος</span>   <!-- φαίνεται μόνο στον επιλεγμένο -->
            </span>
            <span class="lineup__name">Ανρί Ντιμπουά</span>
          </label>
        </li>
        <li>
          <label class="lineup__suspect">
            <input class="visually-hidden" type="radio" name="sg-suspect" value="3">
            <span class="lineup__figure">
              <img src="<?= url('frontend/img/suspects/suspect-05-full.svg') ?>" alt="">
              <span class="lineup__number">3</span>       <!-- πάνω στην πινακίδα που κρατάει -->
              <span class="stamp lineup__stamp">Ένοχος</span>   <!-- φαίνεται μόνο στον επιλεγμένο -->
            </span>
            <span class="lineup__name">Λουί Μορό</span>
          </label>
        </li>
      </ul>
    </fieldset>

    <!-- Κάτω: kraft πάνελ με τα στοιχεία και την κατηγορία -->
    <div class="accuse__panel paper paper--kraft">
      <fieldset class="evidence-pick">
        <legend class="evidence-pick__title">Με ποια στοιχεία το αποδεικνύεις; <span>(διάλεξε 2)</span></legend>
        <ul class="evidence-pick__list">
          <li>
            <label class="evidence-pick__item">
              <input class="visually-hidden" type="checkbox" name="sg-evidence[]" value="Πίνακας">
              <span class="evidence-pick__photo"><img src="https://lh3.googleusercontent.com/UpsCzybdSkstc-BCe5sS-GSK-RH5SJLPsQVispqO_HYgrQ6SN9yIaUPfmYGvqHo6_SPMEpu8j-2n6Zelc6rxqvgywTY=s800" alt=""></span>
              <span class="evidence-pick__name">Πίνακας</span>
            </label>
          </li>
          <li>
            <label class="evidence-pick__item">
              <input class="visually-hidden" type="checkbox" name="sg-evidence[]" value="Επιστολή" checked>
              <span class="evidence-pick__photo"><img src="https://lh3.googleusercontent.com/UpsCzybdSkstc-BCe5sS-GSK-RH5SJLPsQVispqO_HYgrQ6SN9yIaUPfmYGvqHo6_SPMEpu8j-2n6Zelc6rxqvgywTY=s800" alt=""></span>
              <span class="evidence-pick__name">Επιστολή</span>
            </label>
          </li>
          <li>
            <label class="evidence-pick__item">
              <input class="visually-hidden" type="checkbox" name="sg-evidence[]" value="Χάρτης" checked>
              <span class="evidence-pick__photo"><img src="https://lh3.googleusercontent.com/UpsCzybdSkstc-BCe5sS-GSK-RH5SJLPsQVispqO_HYgrQ6SN9yIaUPfmYGvqHo6_SPMEpu8j-2n6Zelc6rxqvgywTY=s800" alt=""></span>
              <span class="evidence-pick__name">Χάρτης</span>
            </label>
          </li>
          <li>
            <label class="evidence-pick__item">
              <input class="visually-hidden" type="checkbox" name="sg-evidence[]" value="Φωτογραφία">
              <span class="evidence-pick__photo"><img src="https://lh3.googleusercontent.com/UpsCzybdSkstc-BCe5sS-GSK-RH5SJLPsQVispqO_HYgrQ6SN9yIaUPfmYGvqHo6_SPMEpu8j-2n6Zelc6rxqvgywTY=s800" alt=""></span>
              <span class="evidence-pick__name">Φωτογραφία</span>
            </label>
          </li>
          <li>
            <label class="evidence-pick__item">
              <input class="visually-hidden" type="checkbox" name="sg-evidence[]" value="Ημερολόγιο">
              <span class="evidence-pick__photo"><img src="https://lh3.googleusercontent.com/UpsCzybdSkstc-BCe5sS-GSK-RH5SJLPsQVispqO_HYgrQ6SN9yIaUPfmYGvqHo6_SPMEpu8j-2n6Zelc6rxqvgywTY=s800" alt=""></span>
              <span class="evidence-pick__name">Ημερολόγιο</span>
            </label>
          </li>
        </ul>
      </fieldset>

      <!-- Σύνοψη: το όνομα θα το αλλάζει η JS όταν διαλέγεις ύποπτο -->
      <div class="accuse__summary">
        <p class="accuse__label">Κατηγορείς:</p>
        <p class="accuse__name">Ανρί Ντιμπουά</p>
        <p class="accuse__meta">Στοιχεία 2/2 · Προσπάθειες: 2</p>
        <button class="btn btn--primary btn--block">Κατηγόρησε τον Ανρί →</button>
      </div>
    </div>
  </form>
</section>
