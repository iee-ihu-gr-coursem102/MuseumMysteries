<?php /* Styleguide · ενότητα 16: Μπάρα προόδου. Φορτώνεται από το styleguide.php */ ?>
<!-- =========================================================
     16. Μπάρα προόδου
     ========================================================= -->
<section class="sg-section" id="progress">
  <h2>Μπάρα προόδου <code>.progress .progress__fill --green --amber .progress-row</code></h2>
  <p>Το ποσοστό μπαίνει στη μεταβλητή --value. Για ανάγνωση: role="progressbar" ή, σε στατιστικά, το ποσοστό γραμμένο δίπλα.</p>

  <!-- Μόνη της, π.χ. πρόοδος υπόθεσης -->
  <div class="paper" style="max-width: 420px;">
    <p class="sg-label" style="margin-top: 0;" id="sg-prog-label">Στοιχεία 2/5</p>
    <div class="progress" role="progressbar" aria-labelledby="sg-prog-label"
         aria-valuemin="0" aria-valuemax="5" aria-valuenow="2" style="--value: 40%">
      <span class="progress__fill"></span>
    </div>
  </div>

  <!-- Σε στατιστικά: «Πού κολλάνε οι παίκτες» (λίστα: ετικέτα, μπάρα, ποσοστό, σημείωση) -->
  <p class="sg-label">Σε στατιστικά (.progress-row)</p>
  <ol class="paper progress-list">
    <li class="progress-row">
      <span class="progress-row__label">Πίνακας</span>
      <span class="progress" style="--value: 92%"><span class="progress__fill progress__fill--green"></span></span>
      <span class="progress-row__value">92%</span>
      <span class="progress-row__note">0,2 hints</span>
    </li>
    <li class="progress-row">
      <span class="progress-row__label">Επιστολή</span>
      <span class="progress" style="--value: 81%"><span class="progress__fill progress__fill--green"></span></span>
      <span class="progress-row__value">81%</span>
      <span class="progress-row__note">0,6 hints</span>
    </li>
    <!-- Κάτω από 50%: πορτοκαλί, «εδώ δυσκολεύονται» -->
    <li class="progress-row">
      <span class="progress-row__label">Χάρτης</span>
      <span class="progress" style="--value: 47%"><span class="progress__fill progress__fill--amber"></span></span>
      <span class="progress-row__value progress-row__value--amber">47%</span>
      <span class="progress-row__note">2,1 hints</span>
    </li>
  </ol>
</section>
