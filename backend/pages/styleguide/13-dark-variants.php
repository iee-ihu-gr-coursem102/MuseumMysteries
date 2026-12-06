<?php /* Styleguide · ενότητα 13: Chips και πεδία σε σκούρο / kraft φόντο. Φορτώνεται από το styleguide.php */ ?>
<!-- =========================================================
     13. Chips και πεδία σε σκούρο / kraft φόντο
     ========================================================= -->
<section class="sg-section" id="dark-variants">
  <h2>Σκούρο και kraft φόντο <code>.chip--dark .chip--kraft .input--dark .field--dark</code></h2>
  <p>Τα ίδια στοιχεία με τις ενότητες 6 και 7, για όταν το φόντο δεν είναι ανοιχτό χαρτί. Το πατημένο chip μένει πάντα κόκκινο.</p>

  <p class="sg-label">Σε σκούρο φόντο</p>
  <div class="sg-dark">
    <div class="sg-row" style="gap: 10px;">
      <button class="chip chip--dark" aria-pressed="true">Όλα</button>
      <button class="chip chip--dark" aria-pressed="false">Φόνος</button>
      <button class="chip chip--dark" aria-pressed="false">Escape room</button>
    </div>

    <!-- .field--dark: ανοιχτή ετικέτα πάνω από σκούρο πεδίο -->
    <div class="field field--dark" style="max-width: 320px; margin-top: 24px;">
      <label for="sg-code">Κωδικός συνεδρίας</label>
      <input class="input input--dark" id="sg-code" type="text" placeholder="π.χ. K7M 42Q" autocomplete="off">
    </div>
  </div>

  <p class="sg-label">Πάνω σε φάκελο kraft</p>
  <div class="paper paper--kraft sg-row" style="gap: 10px;">
    <button class="chip chip--kraft" aria-pressed="true">Όλα</button>
    <button class="chip chip--kraft" aria-pressed="false">19ος αιώνας</button>
    <button class="chip chip--kraft" aria-pressed="false">Ζωγραφική</button>
  </div>
</section>
