<?php /* Styleguide · ενότητα 12: Πίνακας. Φορτώνεται από το styleguide.php */ ?>
<!-- =========================================================
     12. Πίνακας
     ========================================================= -->
<section class="sg-section" id="table">
  <h2>Πίνακας <code>.table-wrap .table .badge .status .user-cell .table__row--alert</code></h2>
  <p>Για τον admin (χρήστες, αναφορές) και τα στατιστικά. Στο κινητό σέρνεται οριζόντια μέσα στο χαρτί.</p>

  <!-- Το χαρτί είναι το .table-wrap· ο πίνακας μέσα «σέρνεται» αν δεν χωράει -->
  <div class="paper table-wrap">
    <table class="table">
      <!-- caption: ο τίτλος του πίνακα για αναγνώστες οθόνης (κρυφός στο μάτι) -->
      <caption class="visually-hidden">Εγγεγραμμένοι χρήστες</caption>
      <thead>
        <tr>
          <!-- scope="col": «αυτή η επικεφαλίδα αφορά όλη τη στήλη» -->
          <th scope="col">Χρήστης</th>
          <th scope="col">Ρόλοι</th>
          <th scope="col">Εγγραφή</th>
          <th scope="col">Σενάρια / Παιχνίδια</th>
          <th scope="col">Κατάσταση</th>
          <th scope="col"><span class="visually-hidden">Ενέργειες</span></th>
        </tr>
      </thead>
      <tbody class="motion-stagger">
        <tr>
          <td>
            <div class="user-cell">
              <span class="user-cell__avatar"><svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7z"/></svg></span>
              <div>
                <span class="user-cell__name">Ελένη Τ.</span>
                <span class="user-cell__email">eleni.t@…</span>
              </div>
            </div>
          </td>
          <td><span class="badge badge--creator">Δημιουργός</span><span class="badge badge--player">Παίκτης</span></td>
          <td class="table__num">02/11/26</td>
          <td class="table__num">4 / 12</td>
          <td><span class="status status--ok">ενεργός</span></td>
          <td>
            <div class="table__actions">
              <!-- aria-label: «Ρόλοι» σκέτο δεν λέει ΠΟΙΟΥ χρήστη -->
              <button class="btn btn--secondary btn--sm" type="button" aria-label="Ρόλοι: Ελένη Τ.">Ρόλοι</button>
              <button class="btn btn--outline-red btn--sm" type="button" aria-label="Αναστολή: Ελένη Τ.">Αναστολή</button>
            </div>
          </td>
        </tr>

        <tr>
          <td>
            <div class="user-cell">
              <span class="user-cell__avatar"><svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7z"/></svg></span>
              <div>
                <span class="user-cell__name">detective_42</span>
                <span class="user-cell__email">d42@…</span>
              </div>
            </div>
          </td>
          <td><span class="badge badge--player">Παίκτης</span></td>
          <td class="table__num">09/11/26</td>
          <td class="table__num">— / 31</td>
          <td><span class="status status--ok">ενεργός</span></td>
          <td>
            <div class="table__actions">
              <button class="btn btn--secondary btn--sm" type="button" aria-label="Ρόλοι: detective_42">Ρόλοι</button>
              <button class="btn btn--outline-red btn--sm" type="button" aria-label="Αναστολή: detective_42">Αναστολή</button>
            </div>
          </td>
        </tr>

        <!-- Σειρά σε αναστολή: ροζ φόντο + κόκκινη κατάσταση -->
        <tr class="table__row--alert">
          <td>
            <div class="user-cell">
              <span class="user-cell__avatar"><svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7z"/></svg></span>
              <div>
                <span class="user-cell__name">troll_2026</span>
                <span class="user-cell__email">tr@…</span>
              </div>
            </div>
          </td>
          <td><span class="badge badge--player">Παίκτης</span></td>
          <td class="table__num">15/11/26</td>
          <td class="table__num">— / 4</td>
          <td><span class="status status--warn">αναστολή</span></td>
          <td>
            <div class="table__actions">
              <button class="btn btn--success btn--sm" type="button" aria-label="Άρση αναστολής: troll_2026">Άρση αναστολής</button>
            </div>
          </td>
        </tr>

        <tr>
          <td>
            <div class="user-cell">
              <span class="user-cell__avatar"><svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7z"/></svg></span>
              <div>
                <span class="user-cell__name">admin_mm</span>
                <span class="user-cell__email">admin@…</span>
              </div>
            </div>
          </td>
          <td><span class="badge badge--admin">Admin</span></td>
          <td class="table__num">31/10/26</td>
          <td class="table__num">— / —</td>
          <td><span class="status status--ok">ενεργός</span></td>
          <td>
            <div class="table__actions">
              <button class="btn btn--secondary btn--sm" type="button" aria-label="Ρόλοι: admin_mm">Ρόλοι</button>
            </div>
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</section>
