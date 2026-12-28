<?php /* Styleguide · ενότητα 18: Εφημερίδα (mockups 11: Λύθηκε, 14: Ανεξιχνίαστη). Φορτώνεται από το styleguide.php */ ?>
<!-- =========================================================
     18. Εφημερίδα (mockups 11: Λύθηκε, 14: Ανεξιχνίαστη)
     ========================================================= -->
<section class="sg-section" id="newspaper">
  <h2>Εφημερίδα <code>.newspaper .newspaper--unsolved .newspaper__box</code></h2>
  <p>Το τέλος της υπόθεσης, σαν πρωτοσέλιδο. Λύθηκε: δεύτερη γραμμή τίτλου κόκκινη. Ανεξιχνίαστη: πιο κιτρινισμένο χαρτί.</p>

  <!-- <article>: αυτόνομο κομμάτι (μια «εφημερίδα»). Ο τσάκισμα στη μέση γίνεται από το CSS -->
  <article class="newspaper" aria-labelledby="sg-news-title">

    <!-- Πάνω γραμμή: πόλη/ημερομηνία αριστερά, αριθμός φύλλου δεξιά -->
    <header class="newspaper__top">
      <p class="newspaper__dateline">Παρίσι · Παρασκευή 14 Μαρτίου 1890</p>
      <p class="newspaper__dateline">Αριθ. 2.847 · Τιμή 5 centimes</p>
    </header>

    <!-- Το όνομα της εφημερίδας (η «μάσκα»). Δεν είναι ο τίτλος της σελίδας → <p>, όχι <h1> -->
    <p class="newspaper__masthead">Η Ημερησία Ανάκρισις</p>

    <!-- Ο τίτλος του άρθρου: δύο γραμμές, η δεύτερη τονίζεται (κόκκινη στο «Λύθηκε») -->
    <h2 class="newspaper__headline" id="sg-news-title">
      Ο δολοφόνος του ατελιέ
      <span class="newspaper__headline-accent">συνελήφθη!</span>
    </h2>

    <!-- Σώμα: 3 στήλες με κάθετες γραμμές ανάμεσα (φωτογραφία · άρθρο · ντετέκτιβ) -->
    <div class="newspaper__body">

      <!-- Φωτογραφία του δράστη ΤΥΠΩΜΕΝΗ στην εφημερίδα: ασπρόμαυρη με κουκκίδες (raster), όχι polaroid.
           Το <span> τυλίγει μόνο την εικόνα, για να πέφτουν οι κουκκίδες (::after) πάνω της και όχι στη λεζάντα -->
      <figure class="newspaper__photo">
        <span class="newspaper__print">
          <img src="<?= url('frontend/img/suspects/suspect-08.svg') ?>" alt="Ανρί Ντιμπουά">
          <span class="stamp newspaper__stamp">Ένοχος</span>
        </span>
        <figcaption>Ανρί Ντιμπουά, ο δράστης</figcaption>
      </figure>

      <!-- Το άρθρο -->
      <div class="newspaper__article">
        <h3 class="newspaper__subhead">Ομολογία στο τμήμα της Rue de Rivoli</h3>
        <p>Ο έμπορος τέχνης Ανρί Ντιμπουά ομολόγησε χθες βράδυ τον φόνο στο ατελιέ της οδού Μονμάρτρης.
           Ο Ντιμπουά υποστήριζε ότι βρισκόταν στη Βιέννη, όμως η επιστολή του έφερε σφραγίδα του Παρισιού
           της ίδιας ημέρας.</p>

        <h4 class="newspaper__clues-title">Τα στοιχεία που τον πρόδωσαν:</h4>
        <!-- Κι αυτές τυπωμένες: ασπρόμαυρες, με λεπτό μαύρο πλαίσιο -->
        <ul class="newspaper__clues">
          <li><img src="https://lh3.googleusercontent.com/UpsCzybdSkstc-BCe5sS-GSK-RH5SJLPsQVispqO_HYgrQ6SN9yIaUPfmYGvqHo6_SPMEpu8j-2n6Zelc6rxqvgywTY=s800" alt="">Επιστολή</li>
          <li><img src="https://lh3.googleusercontent.com/UpsCzybdSkstc-BCe5sS-GSK-RH5SJLPsQVispqO_HYgrQ6SN9yIaUPfmYGvqHo6_SPMEpu8j-2n6Zelc6rxqvgywTY=s800" alt="">Χάρτης</li>
        </ul>
      </div>

      <!-- Το κουτί του ντετέκτιβ: διπλό περίγραμμα, σαν πλαίσιο σε παλιά εφημερίδα -->
      <aside class="newspaper__box">
        <p class="newspaper__box-title">Ο ντετέκτιβ <span class="newspaper__detective">Ελένη Τ.</span></p>
        <!-- Πάλι <dl>: όρος → τιμή, ένα ζευγάρι ανά γραμμή -->
        <dl class="newspaper__stats">
          <div><dt>Χρόνος</dt><dd>08:47</dd></div>
          <div><dt>Πόντοι</dt><dd class="newspaper__points">720</dd></div>
          <div><dt>Hints</dt><dd>1</dd></div>
          <div><dt>Θέση</dt><dd>4η</dd></div>
        </dl>
        <p class="newspaper__rate">Αξιολόγησε την υπόθεση
          <span class="newspaper__stars" aria-label="4 από 5">★★★★<span class="newspaper__star--off">★</span></span>
        </p>
      </aside>
    </div>

    <!-- Κουμπιά στο κάτω μέρος, με γραμμή από πάνω -->
    <footer class="newspaper__actions">
      <a class="btn btn--primary" href="#">Τι έμαθες →</a>
      <a class="btn btn--secondary" href="#">Leaderboard</a>
      <a class="btn btn--secondary" href="#">Άλλη υπόθεση</a>
    </footer>
  </article>

  <p class="sg-label">Ανεξιχνίαστη (.newspaper--unsolved): μόνο η κορυφή</p>
  <article class="newspaper newspaper--unsolved" aria-labelledby="sg-news-title-2">
    <header class="newspaper__top">
      <p class="newspaper__dateline">Παρίσι · Παρασκευή 14 Μαρτίου 1890</p>
      <p class="newspaper__dateline">Αριθ. 2.847 · Τιμή 5 centimes</p>
    </header>
    <p class="newspaper__masthead">Η Ημερησία Ανάκρισις</p>
    <h2 class="newspaper__headline" id="sg-news-title-2">
      Η υπόθεση του ατελιέ
      <span class="newspaper__headline-accent">παραμένει ανεξιχνίαστη</span>
    </h2>
  </article>
</section>
