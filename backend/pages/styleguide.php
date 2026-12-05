<?php
/**
 * Styleguide: όλα τα κοινά στοιχεία σε μία σελίδα, για να τα βλέπει η ομάδα
 * και να αντιγράφει το HTML τους. Κάθε ενότητα γράφει δίπλα στον τίτλο ποιες κλάσεις χρησιμοποιεί.
 * Τα .sg-* είναι ΜΟΝΟ για τη διάταξη αυτής της σελίδας, όχι για την εφαρμογή.
 */
require __DIR__ . '/../includes/bootstrap.php';
?>
<!DOCTYPE html>
<html lang="el">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Styleguide · Museum Mysteries</title>
  <link rel="stylesheet" href="<?= url('frontend/css/main.css') ?>">
  <script src="<?= url('frontend/js/main.js') ?>" defer></script>
  <style>
    /* Διάταξη μόνο για τη styleguide */
    .sg { max-width: 1040px; margin: 40px auto 80px; padding: 0 16px; }
    .sg h1 { font: 44px "IM Fell English", var(--font-title); color: var(--red); margin: 0 0 4px; }
    .sg-intro { margin: 0 0 40px; opacity: .8; }

    .sg-section { margin-top: 64px; }
    .sg-section > h2 {
      display: flex; align-items: baseline; flex-wrap: wrap; gap: 4px 12px;
      margin: 0 0 8px; padding-bottom: 8px;
      border-bottom: 1px solid rgb(245 239 230 / .25);
      font: 28px var(--font-title);
    }
    .sg-section > h2 code { font: 13px var(--font-type); opacity: .7; }
    .sg-section > p { margin: 0 0 24px; opacity: .8; max-width: 70ch; }

    .sg-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 32px; align-items: start; }
    .sg-row  { display: flex; flex-wrap: wrap; gap: 16px 40px; align-items: flex-start; }
    .sg-dark { margin-top: 24px; padding: 24px; border-radius: 8px; background: var(--dark); }
    .sg-label { margin: 24px 0 12px; font: 600 14px var(--font-ui); opacity: .8; }
  </style>
</head>
<body>
  <main class="sg">
    <h1>Styleguide</h1>
    <p class="sg-intro">Τα κοινά στοιχεία του Museum Mysteries. Τα στυλ τους είναι στο <code>frontend/css/main.css</code>.</p>


    <!-- =========================================================
         1. Χαρτί
         ========================================================= -->
    <section class="sg-section">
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


    <!-- =========================================================
         2. Kraft και φάκελοι
         ========================================================= -->
    <section class="sg-section">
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


    <!-- =========================================================
         3. Φελλός, πινέζες, polaroid, σελοτέιπ
         ========================================================= -->
    <section class="sg-section">
      <h2>Φελλός <code>.corkboard .pin .pin--gold .polaroid .tape</code></h2>
      <p>Ο πίνακας του ντετέκτιβ. Οι λεζάντες της polaroid είναι χειρόγραφες (Playpen Sans).</p>

      <div class="corkboard sg-row">
        <div class="paper paper--tilt-left" style="width: 220px;">
          <span class="pin"></span>
          <h3>Ύποπτος 1</h3>
          <p>Μαρί Λεφέβρ</p>
        </div>

        <div class="paper paper--aged paper--tilt-right" style="width: 220px;">
          <span class="pin pin--gold"></span>
          <h3>Σημείωση</h3>
          <p>Πού ήταν στις 9;</p>
        </div>

        <figure class="paper paper--white polaroid paper--tilt-right">
          <span class="tape"></span>
          <img src="<?= url('frontend/img/sample.jpg') ?>" alt="Το υπερωκεάνιο Vaterland στον Έλβα, Αμβούργο">
          <figcaption>Το «Vaterland» στον Έλβα, Αμβούργο</figcaption>
        </figure>
      </div>
    </section>


    <!-- =========================================================
         4. Σφραγίδες
         ========================================================= -->
    <section class="sg-section">
      <h2>Σφραγίδες <code>.stamp --green --grey --blue --purple --gold --double</code></h2>
      <p>Μελάνι σφραγίδας πάνω σε χαρτί. Το χρώμα αλλάζει με τον τροποποιητή (μεταβλητή <code>--stamp-color</code>).</p>

      <div class="sg-grid">
        <div class="paper">
          <h3>Κόκκινη (βασική)</h3>
          <span class="stamp">ΦΟΝΟΣ</span>
        </div>
        <div class="paper paper--kraft">
          <h3>--green --double</h3>
          <span class="stamp stamp--green stamp--double">ΛΥΘΗΚΕ</span>
        </div>
        <div class="paper paper--aged">
          <h3>--grey</h3>
          <span class="stamp stamp--grey">ΠΡΟΧΕΙΡΟ</span>
        </div>
        <div class="paper">
          <h3>--blue</h3>
          <span class="stamp stamp--blue">ΣΕ ΕΛΕΓΧΟ</span>
        </div>
        <div class="paper">
          <h3>--purple</h3>
          <span class="stamp stamp--purple">ΜΟΝΟ ΓΙΑ ΤΙΣ ΟΜΑΔΕΣ ΜΟΥ</span>
        </div>
        <div class="paper">
          <h3>--gold</h3>
          <span class="stamp stamp--gold">ESCAPE</span>
        </div>
      </div>
    </section>


    <!-- =========================================================
         5. Κουμπιά
         ========================================================= -->
    <section class="sg-section">
      <h2>Κουμπιά <code>.btn --primary --secondary --outline-red --success --gold --on-dark --candle</code></h2>
      <p>Ελάχιστο ύψος 44px (για δάχτυλο). Δουλεύουν και σε &lt;a&gt;.</p>

      <div class="paper sg-row" style="align-items: center;">
        <button class="btn btn--primary">Άνοιξε τον φάκελο</button>
        <button class="btn btn--secondary">Άλλη υπόθεση</button>
        <button class="btn btn--outline-red">Αποσύνδεση</button>
        <button class="btn btn--success">Δημοσίευση</button>
        <button class="btn btn--gold">Ξεκλείδωσε</button>
        <button class="btn btn--primary" disabled>Κατηγόρησε</button>
        <a href="#" class="btn btn--secondary">Σύνδεσμος σαν κουμπί</a>
      </div>

      <div class="sg-dark sg-row" style="align-items: center;">
        <button class="btn btn--on-dark">Κλείδωσε την είσοδο</button>
        <a href="#" class="btn btn--candle">Γίνε ντετέκτιβ</a>
      </div>
    </section>


    <!-- =========================================================
         6. Φόρμες
         ========================================================= -->
    <section class="sg-section">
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


    <!-- =========================================================
         7. Φίλτρα (chips)
         ========================================================= -->
    <section class="sg-section">
      <h2>Φίλτρα <code>.chip[aria-pressed]</code></h2>
      <p>Κουμπιά που μένουν πατημένα. Το στυλ ακολουθεί το <code>aria-pressed</code>.</p>

      <div class="paper sg-row" style="gap: 10px;">
        <button class="chip" aria-pressed="true">Όλες</button>
        <button class="chip" aria-pressed="false">Φόνος</button>
        <button class="chip" aria-pressed="false">Escape room</button>
      </div>
    </section>


    <!-- =========================================================
         8. Καρτέλες
         ========================================================= -->
    <section class="sg-section">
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
                <figure class="case-card__photo polaroid paper paper--white">
                  <img src="<?= url('frontend/img/sample.jpg') ?>" alt="Το υπερωκεάνιο Vaterland στον Έλβα, Αμβούργο">
                  <!-- Μόνο τα <use>: το σχήμα (#clip-shape) ορίζεται μία φορά -->
                  <svg class="paperclip" aria-hidden="true" width="18" height="70" viewBox="0 0 18 70">
                    <use href="#clip-shape" fill="none" stroke="#5f6267" stroke-width="2.4" stroke-linecap="round"/>
                    <use href="#clip-shape" fill="none" stroke="#c9ccd1" stroke-width="1.6" stroke-linecap="round"/>
                    <use href="#clip-shape" fill="none" stroke="#fff" stroke-opacity=".8" stroke-width=".5"
                         stroke-linecap="round" transform="translate(-.4 -.3)"/>
                  </svg>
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


    <!-- =========================================================
         9. Κάρτα υπόθεσης
         ========================================================= -->
    <section class="sg-section">
      <h2>Κάρτα υπόθεσης <code>.case-card .paperclip</code></h2>
      <p>Για τον κατάλογο και τα προφίλ. Όλη η κάρτα πατιέται· το href πρέπει να είναι ίδιο στο link του τίτλου και στο .case-card__cover.</p>

      <article class="case-card paper paper--kraft folder">
        <figure class="case-card__photo polaroid paper paper--white">
          <img src="<?= url('frontend/img/sample.jpg') ?>" alt="Το υπερωκεάνιο Vaterland στον Έλβα, Αμβούργο">

          <!-- Συνδετήρας: σκούρο σύρμα + μεταλλικό χρώμα + λεπτή γυαλάδα (το ίδιο σχήμα 3 φορές).
               Στον κατάλογο το <defs> μπαίνει μία φορά στο header.php, εδώ μένουν μόνο τα <use> -->
          <svg class="paperclip" aria-hidden="true" width="18" height="70" viewBox="0 0 18 70">
            <defs>
              <path id="clip-shape" d="M12 46 V14 a3 3 0 0 0 -6 0 V58 a5 5 0 0 0 10 0 V8 a7 7 0 0 0 -14 0 V60"/>
            </defs>
            <use href="#clip-shape" fill="none" stroke="#5f6267" stroke-width="2.4" stroke-linecap="round"/>
            <use href="#clip-shape" fill="none" stroke="#c9ccd1" stroke-width="1.6" stroke-linecap="round"/>
            <use href="#clip-shape" fill="none" stroke="#fff" stroke-opacity=".8" stroke-width=".5"
                 stroke-linecap="round" transform="translate(-.4 -.3)"/>
          </svg>

          <figcaption>
            <h3 class="case-card__title"><a href="#">Θάνατος στο ατελιέ</a></h3>
          </figcaption>
        </figure>

        <div class="case-card__meta">
          <!-- Δυσκολία: 3 φακοί, οι «σβηστοί» με --off -->
          <span class="case-card__difficulty" aria-label="Δυσκολία: 2 από 3">
            <svg class="case-card__lens" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24"
                 fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
              <circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>
            </svg>
            <svg class="case-card__lens" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24"
                 fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
              <circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>
            </svg>
            <svg class="case-card__lens case-card__lens--off" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24"
                 fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
              <circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>
            </svg>
          </span>

          <!-- Διάρκεια -->
          <span class="case-card__time">
            <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none"
                 stroke="currentColor" stroke-width="2.2" stroke-linecap="round">
              <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
            </svg>
            20'
          </span>

          <!-- Είδος -->
          <span class="stamp case-card__stamp">ΦΟΝΟΣ</span>
        </div>

        <p class="case-card__rating">
          <span aria-hidden="true">★</span> 4.6 <span class="case-card__votes">(32)</span>
        </p>

        <!-- Κάνει όλη την κάρτα να πατιέται. Κρυφό από αναγνώστες οθόνης και Tab:
             αυτοί χρησιμοποιούν το link του τίτλου -->
        <a class="case-card__cover" href="#" tabindex="-1" aria-hidden="true"></a>
      </article>
    </section>


    <!-- =========================================================
         10. Στατιστικά
         ========================================================= -->
    <section class="sg-section">
      <h2>Στατιστικά <code>.stats .stat .stat__value .stat__label</code></h2>
      <p>Καρτέλες αρχειοθέτησης. Λίστα, ώστε ο αναγνώστης οθόνης να ξέρει πόσα είναι. Οι στήλες προσαρμόζονται μόνες τους στο πλάτος.</p>

      <ul class="stats">
        <li class="stat paper">
          <span class="stat__value">12</span>
          <span class="stat__label">φόνοι λύθηκαν</span>
        </li>
        <li class="stat paper">
          <span class="stat__value">3</span>
          <span class="stat__label">escape rooms</span>
        </li>
        <li class="stat paper">
          <span class="stat__value">4.6</span>
          <span class="stat__label">μέση βαθμολογία</span>
        </li>
      </ul>
    </section>

    <!-- =========================================================
         11. Modal
         ========================================================= -->
    <section class="sg-section">
      <h2>Modal <code>&lt;dialog&gt; .modal .modal__actions [data-open]</code></h2>
      <p>Σημείωμα πάνω στο γραφείο, με το δωμάτιο να σκοτεινιάζει. Ο browser κλείνει με Escape και κρατάει την εστίαση μέσα.</p>

      <!-- Το κουμπί που το ανοίγει: data-open = το id του <dialog> (main.js) -->
      <button class="btn btn--primary" type="button" data-open="sg-modal">Άνοιξε το modal</button>

      <!-- aria-labelledby: ο αναγνώστης οθόνης διαβάζει τον τίτλο όταν ανοίγει -->
      <dialog class="modal paper paper--aged" id="sg-modal" aria-labelledby="sg-modal-title">
        <h2 id="sg-modal-title">Παύση</h2>
        <p>Ο χρόνος σταμάτησε. Η υπόθεση σε περιμένει.</p>

        <!-- method="dialog": κάθε κουμπί κλείνει το modal χωρίς JavaScript.
             Το value λέει ποιο πατήθηκε (dialog.returnValue). -->
        <form method="dialog" class="modal__actions">
          <button class="btn btn--secondary" value="exit">Έξοδος</button>
          <!-- autofocus: η εστίαση πάει στην ασφαλή επιλογή -->
          <button class="btn btn--primary" value="continue" autofocus>Συνέχεια</button>
        </form>
      </dialog>
    </section>

  </main>
</body>
</html>
