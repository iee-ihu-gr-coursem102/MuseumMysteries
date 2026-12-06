<?php /* Styleguide · ενότητα 1: Χαρτί. Φορτώνεται από το styleguide.php */ ?>
<!-- =========================================================
     1. Χαρτί
     ========================================================= -->
<section class="sg-section" id="paper">
  <h2>Χαρτί <code>.paper</code> <code>--aged --white --tilt-left/right --interactive --folded --lined</code></h2>
  <p>Η βάση για κάθε «έγγραφο». Οι τροποποιητές αλλάζουν τόνο, κλίση και λεπτομέρειες.</p>

  <div class="sg-grid">
    <div class="paper">
      <h3>.paper</h3>
      <p>Βασικό χαρτί: υφή, κιτρίνισμα στις άκρες, σκιά.</p>
    </div>

    <div class="paper paper--aged paper--tilt-left">
      <h3>--aged --tilt-left</h3>
      <p>Παλιό έγγραφο με κλίση.</p>
    </div>

    <div class="paper paper--white paper--tilt-right paper--interactive" tabindex="0">
      <h3>--interactive</h3>
      <p>Πέρασε το ποντίκι από πάνω.</p>
    </div>

    <div class="paper paper--folded">
      <h3>--folded</h3>
      <p>Τσακισμένη γωνία με ::after.</p>
    </div>

    <div class="paper paper--lined">
      <h3>--lined</h3>
      <p>Σημειώσεις ντετέκτιβ<br>πάνω σε γραμμές<br>τετραδίου.</p>
    </div>
  </div>
</section>
