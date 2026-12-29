<?php /* Styleguide · ενότητα 8: Καρτέλες. Φορτώνεται από το styleguide.php */ ?>
<!-- =========================================================
     8. Καρτέλες
     ========================================================= -->
<section class="sg-section" id="tabs">
  <h2>Καρτέλες <code>.tabs .tabs__tab .tabs__tab--done .tabs-panel</code></h2>
  <p>Φάκελος με πολλά αυτιά: οι καρτέλες μπαίνουν ακριβώς πάνω από ένα <code>.tabs-panel</code>. Η ενεργή καρτέλα ορίζεται με <code>aria-current</code> ("page" στα φίλτρα, "step" στα βήματα).</p>

  <p class="sg-label">Κατάλογος: σύνδεσμοι-φίλτρα (&lt;nav&gt;)</p>
  <nav class="tabs" aria-label="Είδος υπόθεσης">
    <a class="tabs__tab" href="?type=all" aria-current="page">Όλες οι υποθέσεις</a>
    <a class="tabs__tab" href="?type=murder">Φόνος</a>
    <a class="tabs__tab" href="?type=escape">Escape room</a>
  </nav>
  <div class="tabs-panel">
    <!-- Μέσα στον φάκελο: κορνίζα με φελλό, και πάνω της οι κάρτες σε πλέγμα (.case-grid) -->
    <div class="corkboard">
      <div class="case-grid">
        <?php
          // Ψεύτικα δεδομένα: στον κατάλογο θα έρχονται από τη βάση
          $sgCases = [
              ['title' => 'Θάνατος στο ατελιέ',  'type' => 'ΦΟΝΟΣ',  'stamp' => '',               'level' => 2, 'min' => 20, 'rating' => '4.6', 'votes' => 32],
              ['title' => 'Κλειδωμένοι στο αρχείο', 'type' => 'ESCAPE', 'stamp' => ' stamp--gold', 'level' => 1, 'min' => 30, 'rating' => '4.2', 'votes' => 18],
          ];
        ?>
        <?php foreach ($sgCases as $case): ?>
          <article class="case-card paper paper--kraft folder">
            <?= paperclip() ?>  <!-- μέσα στο article: πιάνει φάκελο + φωτογραφία -->
            <figure class="case-card__photo polaroid paper paper--white">
              <img src="https://lh3.googleusercontent.com/UpsCzybdSkstc-BCe5sS-GSK-RH5SJLPsQVispqO_HYgrQ6SN9yIaUPfmYGvqHo6_SPMEpu8j-2n6Zelc6rxqvgywTY=s800" alt="Κίτρινα και λευκά κρίνα, Willem van Leen (Rijksmuseum)">
              <figcaption>
                <h3 class="case-card__title"><a href="#"><?= e($case['title']) ?></a></h3>
              </figcaption>
            </figure>

            <div class="case-card__meta">
              <span class="case-card__difficulty" aria-label="Δυσκολία: <?= $case['level'] ?> από 3">
                <?php for ($i = 1; $i <= 3; $i++): ?>
                  <svg class="case-card__lens<?= $i > $case['level'] ? ' case-card__lens--off' : '' ?>" aria-hidden="true"
                       width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
                    <circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>
                  </svg>
                <?php endfor; ?>
              </span>
              <span class="case-card__time">
                <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2.2" stroke-linecap="round">
                  <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
                </svg>
                <?= $case['min'] ?>'
              </span>
              <span class="stamp case-card__stamp<?= $case['stamp'] ?>"><?= e($case['type']) ?></span>
            </div>

            <p class="case-card__rating">
              <span aria-hidden="true">★</span> <?= e($case['rating']) ?> <span class="case-card__votes">(<?= $case['votes'] ?>)</span>
            </p>

            <a class="case-card__cover" href="#" tabindex="-1" aria-hidden="true"></a>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <p class="sg-label">Οδηγός σεναρίου: βήματα με σειρά (&lt;ol&gt;)</p>
  <ol class="tabs tabs--steps">
    <li><a class="tabs__tab tabs__tab--done" href="#">1 Τύπος <span aria-hidden="true">✓</span><span class="visually-hidden">(ολοκληρώθηκε)</span></a></li>
    <li><a class="tabs__tab" href="#" aria-current="step">2 Ιστορία</a></li>
    <li><a class="tabs__tab" href="#">3 Στοιχεία &amp; γρίφοι</a></li>
    <li><a class="tabs__tab" href="#">4 Ύποπτοι</a></li>
    <li><a class="tabs__tab" href="#">5 Δημοσίευση</a></li>
  </ol>
  <div class="tabs-panel">
    <p>Εδώ μπαίνει η φόρμα του βήματος.</p>
  </div>
</section>
