<?php /* Styleguide · ενότητα 19: Γρίφος και hints (mockup 09). Φορτώνεται από το styleguide.php */ ?>
<!-- =========================================================
     19. Γρίφος και hints (mockup 09)
     ========================================================= -->
<section class="sg-section" id="puzzle">
  <h2>Γρίφος και hints <code>.puzzle --wrong --solved .hints .hint-note .puzzle__hint-btn</code></h2>
  <p>Η κάρτα του γρίφου σε 4 καταστάσεις. Το hint ανοίγει σαν χειρόγραφο σημείωμα κολλημένο με ταινία.</p>

  <div class="sg-grid" style="grid-template-columns: repeat(auto-fill, minmax(min(100%, 420px), 1fr));">
    <!-- α. Λάθος απάντηση: κόκκινο πεδίο + μήνυμα, και το πεδίο «κουνιέται» μία φορά (animation) -->
    <section class="puzzle puzzle--wrong paper paper--white" aria-labelledby="sg-pz1-t">
      <h3 class="puzzle__title" id="sg-pz1-t">Γρίφος 3</h3>
      <p class="puzzle__question">Ο ύποπτος λέει ότι έμενε κοντά στο ατελιέ.<br>Σε ποια συνοικία βρίσκεται το ατελιέ στον χάρτη;</p>
      <form class="puzzle__form">
        <div class="field puzzle__field field--error">
          <label class="visually-hidden" for="sg-pz1">Η απάντησή σου</label>
          <!-- Πεδίο + «Έλεγχος» κολλημένα: μία μπάρα -->
          <div class="puzzle__answer">
            <input class="input" id="sg-pz1" placeholder="Η απάντησή σου…" value="Καρτιέ Λατέν" aria-describedby="sg-pz1-err" aria-invalid="true">
            <button class="btn btn--primary">Έλεγχος</button>
          </div>
          <p class="field__error" id="sg-pz1-err">Όχι ακριβώς. Ξανακοίτα τον χάρτη.</p>
        </div>
        <!-- Hint: διακριτικό, με μία λάμπα και τον αριθμό που απομένει -->
        <button class="puzzle__hint-btn" type="button">
            <svg class="bulb" aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                 stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M15 14c.2-1 .7-1.7 1.5-2.5 1-.9 1.5-2.2 1.5-3.5A6 6 0 0 0 6 8c0 1 .2 2.2 1.5 3.5.7.7 1.3 1.5 1.5 2.5"/><path d="M9 18h6"/><path d="M10 22h4"/>
            </svg>
            <!-- Πόσα απομένουν: ο αριθμός αλλάζει (από τη βάση/JS), η λάμπα είναι μία -->
            <span class="puzzle__hints-left">2</span>
            Ζήτα hint
          </button>
      </form>
    </section>

    <!-- β. Hint ανοιχτό: σημείωμα κάτω από τη φόρμα. aria-live: ο αναγνώστης οθόνης το διαβάζει μόλις εμφανιστεί -->
    <section class="puzzle paper paper--white" aria-labelledby="sg-pz2-t">
      <h3 class="puzzle__title" id="sg-pz2-t">Γρίφος 3</h3>
      <p class="puzzle__question">Ο ύποπτος λέει ότι έμενε κοντά στο ατελιέ.<br>Σε ποια συνοικία βρίσκεται το ατελιέ στον χάρτη;</p>
      <form class="puzzle__form">
        <div class="field puzzle__field">
          <label class="visually-hidden" for="sg-pz2">Η απάντησή σου</label>
          <!-- Πεδίο + «Έλεγχος» κολλημένα: μία μπάρα -->
          <div class="puzzle__answer">
            <input class="input" id="sg-pz2" placeholder="Η απάντησή σου…">
            <button class="btn btn--primary">Έλεγχος</button>
          </div>
        </div>
        <!-- Hint: διακριτικό, με μία λάμπα και τον αριθμό που απομένει -->
        <button class="puzzle__hint-btn" type="button">
            <svg class="bulb" aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                 stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M15 14c.2-1 .7-1.7 1.5-2.5 1-.9 1.5-2.2 1.5-3.5A6 6 0 0 0 6 8c0 1 .2 2.2 1.5 3.5.7.7 1.3 1.5 1.5 2.5"/><path d="M9 18h6"/><path d="M10 22h4"/>
            </svg>
            <!-- Πόσα απομένουν: ο αριθμός αλλάζει (από τη βάση/JS), η λάμπα είναι μία -->
            <span class="puzzle__hints-left">1</span>
            Ζήτα hint
          </button>
      </form>
      <!-- Τα hints που έχει ήδη ανοίξει: το καθένα ένα <details>. Το τελευταίο ανοιχτό (open),
           τα προηγούμενα «διπλωμένα»: πατάς τον τίτλο και το ξαναβλέπεις, χωρίς να χάσεις πόντους.
           aria-live: ο αναγνώστης οθόνης διαβάζει το νέο hint μόλις προστεθεί -->
      <div class="hints" aria-live="polite">
        <details class="hint-note">
          <summary class="hint-note__label">Hint 1 από 3</summary>
          <p class="hint-note__text">Το ατελιέ είναι σε λόφο, όχι δίπλα στο ποτάμι.</p>
        </details>
        <details class="hint-note" open>
          <summary class="hint-note__label">Hint 2 από 3</summary>
          <p class="hint-note__text">Ψάξε στον λόφο με τους ανεμόμυλους, βόρεια του ποταμού.</p>
        </details>
      </div>
    </section>

    <!-- γ. Τελείωσαν τα hints: το κουμπί disabled (δεν πατιέται) και το λέει -->
    <section class="puzzle paper paper--white" aria-labelledby="sg-pz3-t">
      <h3 class="puzzle__title" id="sg-pz3-t">Γρίφος 3</h3>
      <p class="puzzle__question">Ο ύποπτος λέει ότι έμενε κοντά στο ατελιέ.<br>Σε ποια συνοικία βρίσκεται το ατελιέ στον χάρτη;</p>
      <form class="puzzle__form">
        <div class="field puzzle__field">
          <label class="visually-hidden" for="sg-pz3">Η απάντησή σου</label>
          <!-- Πεδίο + «Έλεγχος» κολλημένα: μία μπάρα -->
          <div class="puzzle__answer">
            <input class="input" id="sg-pz3" placeholder="Η απάντησή σου…">
            <button class="btn btn--primary">Έλεγχος</button>
          </div>
        </div>
        <!-- Hint: διακριτικό, με μία λάμπα και τον αριθμό που απομένει -->
        <button class="puzzle__hint-btn" type="button" disabled>
            <svg class="bulb bulb--used" aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                 stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M15 14c.2-1 .7-1.7 1.5-2.5 1-.9 1.5-2.2 1.5-3.5A6 6 0 0 0 6 8c0 1 .2 2.2 1.5 3.5.7.7 1.3 1.5 1.5 2.5"/><path d="M9 18h6"/><path d="M10 22h4"/>
            </svg>
            Τέλος τα hints
          </button>
      </form>
    </section>

    <!-- δ. Λύθηκε: πράσινο, το πεδίο κλειδωμένο με τη σωστή απάντηση, σφραγίδα ΛΥΘΗΚΕ -->
    <section class="puzzle puzzle--solved paper paper--white" aria-labelledby="sg-pz4-t">
      <h3 class="puzzle__title" id="sg-pz4-t">Γρίφος 3</h3>
      <p class="puzzle__question">Ο ύποπτος λέει ότι έμενε κοντά στο ατελιέ.<br>Σε ποια συνοικία βρίσκεται το ατελιέ στον χάρτη;</p>
      <form class="puzzle__form">
        <div class="field puzzle__field">
          <label class="visually-hidden" for="sg-pz4">Η απάντησή σου</label>
          <div class="puzzle__answer">
            <input class="input" id="sg-pz4" value="Μονμάρτρη" disabled>
          </div>
        </div>
      </form>
      <span class="stamp stamp--green stamp--double puzzle__stamp">Λύθηκε</span>
    </section>
  </div>
</section>
