<?php /* Styleguide · ενότητα 2: Kraft και φάκελοι. Φορτώνεται από το styleguide.php */ ?>
<!-- =========================================================
     2. Kraft και φάκελοι
     ========================================================= -->
<section class="sg-section" id="kraft-folders">
  <h2>Kraft και φάκελοι <code>.paper--kraft .folder .folder--labeled .folder__tab</code></h2>
  <p>Χαρτί φακέλου. Το <code>.folder</code> προσθέτει αυτάκι· με <code>--labeled</code> το αυτάκι γράφει τον τίτλο της ενότητας.</p>

  <div class="sg-grid">
    <div class="paper paper--kraft folder">
      <h3>.paper--kraft .folder</h3>
      <p>Φάκελος με άδειο αυτάκι.</p>
    </div>

    <div class="paper paper--kraft paper--folded">
      <h3>.paper--kraft .paper--folded</h3>
      <p>Τσακισμένη γωνία με ::after.</p>
    </div>
  </div>

  <p class="sg-label">Φάκελος με επιγραφή (η επιγραφή είναι πραγματική επικεφαλίδα, &lt;h2&gt;)</p>
  <section class="paper paper--kraft folder folder--labeled">
    <h2 class="folder__tab">Φάκελος αντικειμένου</h2>
    <p>Περιεχόμενο του φακέλου…</p>
  </section>
</section>
