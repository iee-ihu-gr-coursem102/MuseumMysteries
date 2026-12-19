<?php /* Styleguide · ενότητα 21: Κίνηση. Φορτώνεται από το styleguide.php */ ?>
<section class="sg-section" id="motion">
  <h2>Κίνηση <code>base/motion.css</code></h2>
  <p>Βάζεις την κλάση στο HTML και το στοιχείο εμφανίζεται με κίνηση. Καθυστέρηση: <code>style="--delay: .3s"</code>.</p>

  <button class="btn btn--secondary" type="button" id="sg-motion-replay">↻ Παίξε ξανά</button>

  <div class="sg-motion" id="sg-motion">
    <div class="sg-motion__row">
      <figure class="paper paper--white sg-motion__box motion-fade"><code>.motion-fade</code><figcaption>σβήνει-ανάβει</figcaption></figure>
      <figure class="paper paper--white sg-motion__box motion-rise"><code>.motion-rise</code><figcaption>ανεβαίνει</figcaption></figure>
      <figure class="paper paper--white sg-motion__box motion-slide"><code>.motion-slide</code><figcaption>από αριστερά</figcaption></figure>
      <figure class="paper paper--white paper--tilt-left sg-motion__box motion-drop"><code>.motion-drop</code><figcaption>χαρτί που πέφτει (κρατάει την κλίση του)</figcaption></figure>
      <figure class="paper paper--white sg-motion__box motion-pop" style="--delay: .2s"><code>.motion-pop</code><figcaption>«σκάει» · --delay: .2s</figcaption></figure>
      <figure class="paper paper--white sg-motion__box"><span class="stamp motion-stamp" style="--delay: .4s">Λύθηκε</span><figcaption><code>.motion-stamp</code></figcaption></figure>
    </div>

    <h3><code>.motion-stagger</code>: τα παιδιά ένα ένα</h3>
    <ul class="sg-motion__list motion-stagger">
      <?php for ($n = 1; $n <= 6; $n++): ?>
        <li class="paper paper--white sg-motion__box"><?= $n ?></li>
      <?php endfor; ?>
    </ul>
  </div>
    <script>
    // Βγάζει την ενότητα από τη σελίδα και ξαναβάζει ένα αντίγραφο, οπότε τα animation ξεκινούν από την αρχή
    document.getElementById('sg-motion-replay').addEventListener('click', function () {
      const demo = document.getElementById('sg-motion');
      demo.replaceWith(demo.cloneNode(true));
    });
  </script>
</section>