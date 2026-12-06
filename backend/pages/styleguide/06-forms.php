<?php /* Styleguide · ενότητα 6: Φόρμες. Φορτώνεται από το styleguide.php */ ?>
<!-- =========================================================
     6. Φόρμες
     ========================================================= -->
<section class="sg-section" id="forms">
  <h2>Φόρμες <code>.field .field--error .field__error .input .input--select</code></h2>
  <p>Γραφομηχανή, σαν να συμπληρώνεις έντυπο. Το λάθος συνδέεται με το πεδίο με <code>aria-describedby</code>.</p>

  <form class="paper" style="max-width: 480px; display: grid; gap: 18px;">
    <div class="field">
      <label for="sg-email">Email</label>
      <input class="input" id="sg-email" type="email" placeholder="detective@museum.gr">
    </div>

    <div class="field field--error">
      <label for="sg-pass">Κωδικός</label>
      <input class="input" id="sg-pass" type="password" aria-describedby="sg-pass-err" aria-invalid="true">
      <p class="field__error" id="sg-pass-err">Ο κωδικός πρέπει να έχει τουλάχιστον 8 χαρακτήρες.</p>
    </div>

    <div class="field">
      <label for="sg-era">Εποχή</label>
      <select class="input input--select" id="sg-era">
        <option>Όλες</option>
        <option>19ος αιώνας</option>
      </select>
    </div>

    <div class="field">
      <label for="sg-story">Ιστορία</label>
      <textarea class="input" id="sg-story" rows="4"></textarea>
    </div>

    <button class="btn btn--primary">Αποθήκευση</button>
  </form>
</section>
