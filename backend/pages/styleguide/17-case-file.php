<?php /* Styleguide · ενότητα 17: Μεγάλος φάκελος υπόθεσης (mockup 08: Εισαγωγή υπόθεσης). Φορτώνεται από το styleguide.php */ ?>
<!-- =========================================================
     17. Μεγάλος φάκελος υπόθεσης (mockup 08: Εισαγωγή υπόθεσης)
     ========================================================= -->
<section class="sg-section" id="case-file">
  <h2>Μεγάλος φάκελος <code>.case-file .report .steps .case-facts .suspect-row .leaderboard .btn--block</code></h2>
  <p>Ο ανοιχτός φάκελος μιας υπόθεσης: 3 στήλες σε μεγάλη οθόνη. Στο κινητό «διπλώνει»: μικρή φωτογραφία δίπλα στον τίτλο,
     «Πώς παίζεται» και «Κορυφαίοι» κλειστά, το κουμπί κολλημένο κάτω.</p>

  <!-- Ο φάκελος: kraft με αυτάκι που γράφει τον αριθμό (ήδη έτοιμα από το Μέρος 1) -->
  <section class="case-file paper paper--kraft folder folder--labeled" aria-labelledby="sg-case-title">
    <p class="folder__tab">Φάκελος υπόθεσης #014</p>

    <!-- Κλείσιμο: πάνω δεξιά. aria-label γιατί το ✕ μόνο του δεν «διαβάζεται» -->
    <a class="case-file__close" href="#" aria-label="Κλείσιμο φακέλου">✕</a>

    <!-- Στήλη 1: εικόνα + βασικά στοιχεία (τα συμπληρώνουμε σε επόμενο βήμα) -->
    <div class="case-file__col">
      <!-- Κάθε κομμάτι έχει δική του κλάση (case-file__photo, __head, …): στο κινητό τα τοποθετούμε με grid-template-areas -->
      <figure class="case-file__photo polaroid paper paper--white paper--tilt-left" style="width: auto;">
        <img src="https://lh3.googleusercontent.com/UpsCzybdSkstc-BCe5sS-GSK-RH5SJLPsQVispqO_HYgrQ6SN9yIaUPfmYGvqHo6_SPMEpu8j-2n6Zelc6rxqvgywTY=s800" alt="Κίτρινα και λευκά κρίνα (Rijksmuseum)">
        <figcaption>Παρίσι, 1889</figcaption>
      </figure>

      <!-- Καρτέλα στοιχείων: λίστα «όρος → τιμή» = <dl>.
           Κάθε ζευγάρι <dt>/<dd> μέσα σε <div>, για να μπαίνει ως ένα κουτάκι στο grid (2 στήλες) -->
      <dl class="case-facts paper paper--white">
        <div>
          <dt>Δυσκολία</dt>
          <dd>
            <!-- Ίδιοι φακοί με την κάρτα υπόθεσης (ενότητα 9): σχέδιο με currentColor, όχι emoji (που βγαίνουν χρωματιστά).
                 Μέτρια = 2 από 3, ο 3ος αχνός (--off) -->
            <span class="case-card__difficulty">
              <?php for ($i = 1; $i <= 3; $i++): ?>
                <svg class="case-card__lens<?= $i > 2 ? ' case-card__lens--off' : '' ?>" aria-hidden="true"
                     width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
                  <circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>
                </svg>
              <?php endfor; ?>
              Μέτρια
            </span>
          </dd>
        </div>
        <div><dt>Διάρκεια</dt><dd>20 λεπτά</dd></div>
        <div><dt>Εποχή</dt><dd>1850–1900</dd></div>
        <div><dt>Ηλικίες</dt><dd>12–15</dd></div>
        <div><dt>Στοιχεία</dt><dd>4 εκθέματα</dd></div>
        <div><dt>Ύποπτοι</dt><dd>3</dd></div>
      </dl>
    </div>

    <!-- Στήλη 2: τίτλος, αναφορά αστυνομίας, πώς παίζεται -->
    <div class="case-file__col">
      <!-- Τίτλος + βαθμολογία μαζί, για να μπαίνουν ως ένα κομμάτι δίπλα στη φωτογραφία στο κινητό -->
      <header class="case-file__head">
        <h2 class="case-file__title" id="sg-case-title">Θάνατος στο ατελιέ</h2>
        <p class="case-file__meta">★ 4,6 (32 αξιολογήσεις) · 148 παιχνίδια</p>
      </header>

      <!-- Αναφορά: λευκό χαρτί, γραφομηχανή. Η ερώτηση στο τέλος κόκκινη, πλάγια -->
      <article class="report paper paper--white">
        <h3 class="report__title">Αναφορά αστυνομίας</h3>
        <p>Παρίσι, Μάρτιος 1890. Ο έμπορος τέχνης Ζακ Μπερνάρ βρέθηκε νεκρός στο ατελιέ ενός νεαρού
           ζωγράφου, λίγες μέρες πριν από τη Διεθνή Έκθεση. Στο δωμάτιο έμειναν ένας πίνακας, μια
           μισοκαμένη επιστολή και ένας χάρτης της πόλης.</p>
        <p class="report__question">Ποιος σκότωσε τον Μπερνάρ;</p>
      </article>

      <!-- <details>: ανοίγει/κλείνει πατώντας το <summary>, χωρίς δική μας JS.
           open = ανοιχτό (στον υπολογιστή). data-mobile-closed: το main.js το κλείνει στο κινητό -->
      <details class="case-file__more case-file__how" open data-mobile-closed>
        <summary class="case-file__heading">Πώς παίζεται</summary>
        <!-- Αριθμημένα βήματα: ο αριθμός μπαίνει από το CSS (counter), σε μαύρο κύκλο -->
        <ol class="steps">
          <li>Εξέτασε τα 4 εκθέματα και λύσε τους γρίφους.</li>
          <li>Κάθε σωστή απάντηση ξεκλειδώνει ένα στοιχείο.</li>
          <li>Κατηγόρησε τον δράστη πριν τελειώσει ο χρόνος.</li>
        </ol>
      </details>
    </div>

    <!-- Στήλη 3: ύποπτοι (άγνωστοι ακόμα), κορυφαίοι ντετέκτιβ, κουμπί -->
    <div class="case-file__col">
      <div class="case-file__suspects">
        <h3 class="case-file__heading">Οι ύποπτοι</h3>

        <!-- Άγνωστοι ύποπτοι: μικρές polaroid με σιλουέτα και «?». Τα ονόματα δεν φαίνονται πριν το παιχνίδι -->
        <ul class="suspect-row">
          <li class="suspect-unknown" aria-label="Άγνωστος ύποπτος"><span aria-hidden="true">?</span></li>
          <li class="suspect-unknown" aria-label="Άγνωστος ύποπτος"><span aria-hidden="true">?</span></li>
          <li class="suspect-unknown" aria-label="Άγνωστος ύποπτος"><span aria-hidden="true">?</span></li>
        </ul>
        <p class="case-file__meta">τα ονόματα αποκαλύπτονται στο παιχνίδι</p>
      </div>

      <!-- Κορυφαίοι: αριθμημένη λίστα (<ol>). Ο αριθμός σε χρωματιστό κύκλο: χρυσό, ασημί, χάλκινο -->
      <!-- Κι αυτό <details>: ανοιχτό στον υπολογιστή, κλειστό στο κινητό -->
      <details class="leaderboard paper paper--white case-file__more case-file__leaders" open data-mobile-closed>
        <summary class="leaderboard__title">Κορυφαίοι ντετέκτιβ</summary>
        <ol class="leaderboard__list">
          <li><span class="leaderboard__name">detective_42</span> <span class="leaderboard__time">8:12</span></li>
          <li><span class="leaderboard__name">sherlock_g</span>   <span class="leaderboard__time">9:40</span></li>
          <li><span class="leaderboard__name">anna_k</span>       <span class="leaderboard__time">11:05</span></li>
        </ol>
        <p class="leaderboard__me">Εσύ: δεν το έχεις παίξει ακόμα</p>
      </details>

      <!-- Κουμπί + σημείωση μαζί: στο κινητό μένουν κολλημένα στο κάτω μέρος της οθόνης (sticky) -->
      <div class="case-file__start">
        <a class="btn btn--primary btn--block" href="#">Άνοιξε την υπόθεση</a>
        <p class="case-file__note">ο χρόνος ξεκινά μόλις πατήσεις</p>
      </div>
    </div>
  </section>
</section>
