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
<?= svg_defs() ?>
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
                <?= paperclip() ?>  <!-- μέσα στο article: πιάνει φάκελο + φωτογραφία -->
                <figure class="case-card__photo polaroid paper paper--white">
                  <img src="<?= url('frontend/img/sample.jpg') ?>" alt="Το υπερωκεάνιο Vaterland στον Έλβα, Αμβούργο">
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
        <?= paperclip() ?>  <!-- μέσα στο article: πιάνει φάκελο + φωτογραφία -->
        <figure class="case-card__photo polaroid paper paper--white">
          <img src="<?= url('frontend/img/sample.jpg') ?>" alt="Το υπερωκεάνιο Vaterland στον Έλβα, Αμβούργο">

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

    <!-- =========================================================
         12. Πίνακας
         ========================================================= -->
    <section class="sg-section">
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
          <tbody>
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

    <!-- =========================================================
         13. Chips και πεδία σε σκούρο / kraft φόντο
         ========================================================= -->
    <section class="sg-section">
      <h2>Σκούρο και kraft φόντο <code>.chip--dark .chip--kraft .input--dark .field--dark</code></h2>
      <p>Τα ίδια στοιχεία με τις ενότητες 6 και 7, για όταν το φόντο δεν είναι ανοιχτό χαρτί. Το πατημένο chip μένει πάντα κόκκινο.</p>

      <p class="sg-label">Σε σκούρο φόντο</p>
      <div class="sg-dark">
        <div class="sg-row" style="gap: 10px;">
          <button class="chip chip--dark" aria-pressed="true">Όλα</button>
          <button class="chip chip--dark" aria-pressed="false">Φόνος</button>
          <button class="chip chip--dark" aria-pressed="false">Escape room</button>
        </div>

        <!-- .field--dark: ανοιχτή ετικέτα πάνω από σκούρο πεδίο -->
        <div class="field field--dark" style="max-width: 320px; margin-top: 24px;">
          <label for="sg-code">Κωδικός συνεδρίας</label>
          <input class="input input--dark" id="sg-code" type="text" placeholder="π.χ. K7M 42Q" autocomplete="off">
        </div>
      </div>

      <p class="sg-label">Πάνω σε φάκελο kraft</p>
      <div class="paper paper--kraft sg-row" style="gap: 10px;">
        <button class="chip chip--kraft" aria-pressed="true">Όλα</button>
        <button class="chip chip--kraft" aria-pressed="false">19ος αιώνας</button>
        <button class="chip chip--kraft" aria-pressed="false">Ζωγραφική</button>
      </div>
    </section>

    <!-- =========================================================
         14. Αντικείμενα της υπόθεσης
         ========================================================= -->
    <section class="sg-section">
      <h2>Αντικείμενα υπόθεσης <code>.object-frame .polaroid--empty .polaroid--locked .padlock .suspect</code></h2>
      <p>Έργα Europeana, στοιχεία που δεν βρέθηκαν ή είναι κλειδωμένα, λουκέτα και ύποπτοι.</p>

      <p class="sg-label">Κορνίζα έργου Europeana (με πηγή) και χωρίς εικόνα</p>
      <div class="sg-row">
        <figure class="object-frame" style="width: 300px;">
          <img src="<?= url('frontend/img/sample.jpg') ?>" alt="Το υπερωκεάνιο Vaterland στον Έλβα, Αμβούργο">
          <!-- Η Europeana ζητά να φαίνονται ο φορέας και η άδεια κάθε έργου -->
          <figcaption>
            <strong>Το «Vaterland» στον Έλβα</strong>
            Πηγή: Europeana · Φορέας · Άδεια χρήσης
          </figcaption>
        </figure>

        <figure class="object-frame" style="width: 300px;">
          <!-- Όταν η εικόνα λείπει ή δεν φόρτωσε -->
          <div class="object-frame__placeholder">αντικείμενο Europeana</div>
          <figcaption><strong>Χάρτης του Παρισιού</strong> 1850–1900</figcaption>
        </figure>
      </div>

      <p class="sg-label">Polaroid: κανονική, άδεια (δεν βρέθηκε ακόμα), κλειδωμένη</p>
      <div class="corkboard sg-row">
        <figure class="paper paper--white polaroid paper--tilt-left">
          <img src="<?= url('frontend/img/sample.jpg') ?>" alt="Το υπερωκεάνιο Vaterland">
          <figcaption>Βρέθηκε στο λιμάνι</figcaption>
        </figure>

        <!-- Άδεια: δεν υπάρχει εικόνα, μόνο «;» -->
        <figure class="paper paper--white polaroid polaroid--empty">
          <div class="polaroid__blank" aria-hidden="true">?</div>
          <figcaption>Δεν βρέθηκε ακόμα</figcaption>
        </figure>

        <!-- Κλειδωμένη: θολή εικόνα + λουκέτο. Το alt ΔΕΝ προδίδει τι δείχνει -->
        <figure class="paper paper--white polaroid polaroid--locked paper--tilt-right">
          <div class="polaroid__photo">
            <img src="<?= url('frontend/img/sample.jpg') ?>" alt="Κλειδωμένο στοιχείο">
            <?= padlock() ?>
          </div>
          <figcaption>Λύσε τον γρίφο για να το δεις</figcaption>
        </figure>
      </div>

      <p class="sg-label">Λουκέτο: &lt;?= padlock() ?&gt; και ανοιχτό &lt;?= padlock(true) ?&gt;</p>
      <div class="paper sg-row" style="align-items: flex-end;">
        <?= padlock() ?>
        <?= padlock(true) ?>
      </div>

      <p class="sg-label">Ύποπτοι: πορτρέτα, επιλεγμένος (.suspect--selected)</p>
      <div class="sg-dark sg-row" style="color: var(--paper);">
        <figure class="suspect">
          <div class="suspect__photo">
            <!-- Πορτρέτο από τα 10 έτοιμα (frontend/img/suspects/) -->
            <img src="<?= url('frontend/img/suspects/suspect-02.svg') ?>" alt="">
          </div>
          <figcaption class="suspect__name">Μαρί Λεγκράν</figcaption>
        </figure>

        <figure class="suspect">
          <div class="suspect__photo">
            <img src="<?= url('frontend/img/suspects/suspect-08.svg') ?>" alt="">
          </div>
          <figcaption class="suspect__name">Ανρί Ντιμπουά</figcaption>
        </figure>

        <figure class="suspect suspect--selected">
          <div class="suspect__photo">
            <img src="<?= url('frontend/img/suspects/suspect-05.svg') ?>" alt="">
          </div>
          <figcaption class="suspect__name">Λουί Μορό</figcaption>
        </figure>
      </div>
    </section>

    <!-- =========================================================
         15. Επιλογή φιγούρας υπόπτου (οδηγός σεναρίου)
         ========================================================= -->
    <section class="sg-section">
      <h2>Φιγούρα υπόπτου <code>.suspect-picker</code> <code>frontend/img/suspects/suspect-01…10.svg</code></h2>
      <p>10 πορτρέτα σαν χαρακτικά από παλιό βιβλίο μυστηρίου, για όταν ο συγγραφέας δεν θέλει φωτογραφία. Αποθηκεύεται το όνομα του αρχείου (π.χ. suspect-03).</p>

      <!-- Radio buttons: ένα μόνο επιλεγμένο, δουλεύει με βελάκια και χωρίς JavaScript.
           Το radio είναι κρυφό στο μάτι, αλλά ο αναγνώστης οθόνης το διαβάζει μαζί με το όνομα -->
      <fieldset class="paper suspect-picker">
        <legend>Φιγούρα υπόπτου</legend>
          <label class="suspect-picker__option">
            <input class="visually-hidden" type="radio" name="sg-figure" value="suspect-01">
            <img src="<?= url('frontend/img/suspects/suspect-01.svg') ?>" alt="">
            <span>Νεαρός</span>
          </label>
          <label class="suspect-picker__option">
            <input class="visually-hidden" type="radio" name="sg-figure" value="suspect-02">
            <img src="<?= url('frontend/img/suspects/suspect-02.svg') ?>" alt="">
            <span>Νεαρή</span>
          </label>
          <label class="suspect-picker__option">
            <input class="visually-hidden" type="radio" name="sg-figure" value="suspect-03" checked>
            <img src="<?= url('frontend/img/suspects/suspect-03.svg') ?>" alt="">
            <span>Ηλικιωμένος</span>
          </label>
          <label class="suspect-picker__option">
            <input class="visually-hidden" type="radio" name="sg-figure" value="suspect-04">
            <img src="<?= url('frontend/img/suspects/suspect-04.svg') ?>" alt="">
            <span>Ηλικιωμένη</span>
          </label>
          <label class="suspect-picker__option">
            <input class="visually-hidden" type="radio" name="sg-figure" value="suspect-05">
            <img src="<?= url('frontend/img/suspects/suspect-05.svg') ?>" alt="">
            <span>Ψηλός λεπτός</span>
          </label>
          <label class="suspect-picker__option">
            <input class="visually-hidden" type="radio" name="sg-figure" value="suspect-06">
            <img src="<?= url('frontend/img/suspects/suspect-06.svg') ?>" alt="">
            <span>Κοντόχοντρος</span>
          </label>
          <label class="suspect-picker__option">
            <input class="visually-hidden" type="radio" name="sg-figure" value="suspect-07">
            <img src="<?= url('frontend/img/suspects/suspect-07.svg') ?>" alt="">
            <span>Γυναίκα με καπέλο</span>
          </label>
          <label class="suspect-picker__option">
            <input class="visually-hidden" type="radio" name="sg-figure" value="suspect-08">
            <img src="<?= url('frontend/img/suspects/suspect-08.svg') ?>" alt="">
            <span>Άντρας με μουστάκι</span>
          </label>
          <label class="suspect-picker__option">
            <input class="visually-hidden" type="radio" name="sg-figure" value="suspect-09">
            <img src="<?= url('frontend/img/suspects/suspect-09.svg') ?>" alt="">
            <span>Γυναίκα με μπούκλες</span>
          </label>
          <label class="suspect-picker__option">
            <input class="visually-hidden" type="radio" name="sg-figure" value="suspect-10">
            <img src="<?= url('frontend/img/suspects/suspect-10.svg') ?>" alt="">
            <span>Άντρας με γένια</span>
          </label>
      </fieldset>
    </section>


    <!-- =========================================================
         16. Μπάρα προόδου
         ========================================================= -->
    <section class="sg-section">
      <h2>Μπάρα προόδου <code>.progress .progress__fill --green --amber .progress-row</code></h2>
      <p>Το ποσοστό μπαίνει στη μεταβλητή --value. Για ανάγνωση: role="progressbar" ή, σε στατιστικά, το ποσοστό γραμμένο δίπλα.</p>

      <!-- Μόνη της, π.χ. πρόοδος υπόθεσης -->
      <div class="paper" style="max-width: 420px;">
        <p class="sg-label" style="margin-top: 0;" id="sg-prog-label">Στοιχεία 2/5</p>
        <div class="progress" role="progressbar" aria-labelledby="sg-prog-label"
             aria-valuemin="0" aria-valuemax="5" aria-valuenow="2" style="--value: 40%">
          <span class="progress__fill"></span>
        </div>
      </div>

      <!-- Σε στατιστικά: «Πού κολλάνε οι παίκτες» (λίστα: ετικέτα, μπάρα, ποσοστό, σημείωση) -->
      <p class="sg-label">Σε στατιστικά (.progress-row)</p>
      <ol class="paper progress-list">
        <li class="progress-row">
          <span class="progress-row__label">Πίνακας</span>
          <span class="progress" style="--value: 92%"><span class="progress__fill progress__fill--green"></span></span>
          <span class="progress-row__value">92%</span>
          <span class="progress-row__note">0,2 hints</span>
        </li>
        <li class="progress-row">
          <span class="progress-row__label">Επιστολή</span>
          <span class="progress" style="--value: 81%"><span class="progress__fill progress__fill--green"></span></span>
          <span class="progress-row__value">81%</span>
          <span class="progress-row__note">0,6 hints</span>
        </li>
        <!-- Κάτω από 50%: πορτοκαλί, «εδώ δυσκολεύονται» -->
        <li class="progress-row">
          <span class="progress-row__label">Χάρτης</span>
          <span class="progress" style="--value: 47%"><span class="progress__fill progress__fill--amber"></span></span>
          <span class="progress-row__value progress-row__value--amber">47%</span>
          <span class="progress-row__note">2,1 hints</span>
        </li>
      </ol>
    </section>


    <!-- =========================================================
         17. Μεγάλος φάκελος υπόθεσης (mockup 08: Εισαγωγή υπόθεσης)
         ========================================================= -->
    <section class="sg-section">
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
            <img src="<?= url('frontend/img/sample.jpg') ?>" alt="Το υπερωκεάνιο Vaterland">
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


    <!-- =========================================================
         18. Εφημερίδα (mockups 11: Λύθηκε, 14: Ανεξιχνίαστη)
         ========================================================= -->
    <section class="sg-section">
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
              <li><img src="<?= url('frontend/img/sample.jpg') ?>" alt="">Επιστολή</li>
              <li><img src="<?= url('frontend/img/sample.jpg') ?>" alt="">Χάρτης</li>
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


    <!-- =========================================================
         19. Γρίφος και hints (mockup 09)
         ========================================================= -->
    <section class="sg-section">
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


    <!-- =========================================================
         20. Κατηγορία: παράταξη υπόπτων (mockup 10)
         ========================================================= -->
    <section class="sg-section">
      <h2>Κατηγορία <code>.lineup .lineup__suspect .evidence-pick .accuse__summary</code></h2>
      <p>Ολόσωμοι ύποπτοι (<code>suspect-NN-full.svg</code>) μπροστά σε τοίχο με γραμμές ύψους. Ένας επιλέγεται (radio),
         τα στοιχεία πολλά (checkbox). Το CSS «βλέπει» τι είναι τσεκαρισμένο με <code>:has(input:checked)</code>.</p>

      <!-- Όλες οι 10 ολόσωμες φιγούρες, για να τις βλέπουμε μαζί (στο παιχνίδι μπαίνουν μόνο όσοι ύποπτοι έχει το σενάριο) -->
      <p class="sg-label">Όλες οι φιγούρες (<code>suspect-01-full.svg</code> … <code>suspect-10-full.svg</code>)</p>
      <?php
        $sgFigures = ['Νεαρός', 'Νεαρή', 'Ηλικιωμένος', 'Ηλικιωμένη', 'Ψηλός λεπτός',
                      'Κοντόχοντρος', 'Γυναίκα με καπέλο', 'Άντρας με μουστάκι', 'Γυναίκα με μπούκλες', 'Άντρας με γένια'];
      ?>
      <div class="lineup lineup--all">
        <ul class="lineup__list">
          <?php foreach ($sgFigures as $i => $label): $n = sprintf('%02d', $i + 1); ?>
            <li>
              <span class="lineup__suspect">
                <span class="lineup__figure">
                  <img src="<?= url("frontend/img/suspects/suspect-{$n}-full.svg") ?>" alt="">
                  <span class="lineup__number"><?= $i + 1 ?></span>
                </span>
                <span class="lineup__name"><?= e($label) ?></span>
              </span>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>

      <p class="sg-label">Η οθόνη κατηγορίας</p>
      <form class="accuse">
        <!-- <fieldset> + <legend>: ομάδα από radio με τίτλο (το «Παράταξη υπόπτων» είναι η πινακίδα πάνω) -->
        <fieldset class="lineup">
          <legend class="lineup__plate">Παράταξη υπόπτων</legend>

          <!-- Γραμμές ύψους: οι αριθμοί. Το --cm λέει σε ποιο ύψος μπαίνει ο καθένας (calc στο CSS) -->
          <ol class="lineup__ruler" aria-hidden="true"><li style="--cm: 200"><span>200</span><span>200</span></li><li style="--cm: 180"><span>180</span><span>180</span></li><li style="--cm: 160"><span>160</span><span>160</span></li><li style="--cm: 140"><span>140</span><span>140</span></li><li style="--cm: 120"><span>120</span><span>120</span></li><li style="--cm: 100"><span>100</span><span>100</span></li></ol>

          <ul class="lineup__list">
            <li>
              <label class="lineup__suspect">
                <input class="visually-hidden" type="radio" name="sg-suspect" value="1">
                <span class="lineup__figure">
                  <img src="<?= url('frontend/img/suspects/suspect-02-full.svg') ?>" alt="">
                  <span class="lineup__number">1</span>       <!-- πάνω στην πινακίδα που κρατάει -->
                  <span class="stamp lineup__stamp">Ένοχος</span>   <!-- φαίνεται μόνο στον επιλεγμένο -->
                </span>
                <span class="lineup__name">Μαρί Λεγκράν</span>
              </label>
            </li>
            <li>
              <label class="lineup__suspect">
                <input class="visually-hidden" type="radio" name="sg-suspect" value="2" checked>
                <span class="lineup__figure">
                  <img src="<?= url('frontend/img/suspects/suspect-08-full.svg') ?>" alt="">
                  <span class="lineup__number">2</span>       <!-- πάνω στην πινακίδα που κρατάει -->
                  <span class="stamp lineup__stamp">Ένοχος</span>   <!-- φαίνεται μόνο στον επιλεγμένο -->
                </span>
                <span class="lineup__name">Ανρί Ντιμπουά</span>
              </label>
            </li>
            <li>
              <label class="lineup__suspect">
                <input class="visually-hidden" type="radio" name="sg-suspect" value="3">
                <span class="lineup__figure">
                  <img src="<?= url('frontend/img/suspects/suspect-05-full.svg') ?>" alt="">
                  <span class="lineup__number">3</span>       <!-- πάνω στην πινακίδα που κρατάει -->
                  <span class="stamp lineup__stamp">Ένοχος</span>   <!-- φαίνεται μόνο στον επιλεγμένο -->
                </span>
                <span class="lineup__name">Λουί Μορό</span>
              </label>
            </li>
          </ul>
        </fieldset>

        <!-- Κάτω: kraft πάνελ με τα στοιχεία και την κατηγορία -->
        <div class="accuse__panel paper paper--kraft">
          <fieldset class="evidence-pick">
            <legend class="evidence-pick__title">Με ποια στοιχεία το αποδεικνύεις; <span>(διάλεξε 2)</span></legend>
            <ul class="evidence-pick__list">
              <li>
                <label class="evidence-pick__item">
                  <input class="visually-hidden" type="checkbox" name="sg-evidence[]" value="Πίνακας">
                  <span class="evidence-pick__photo"><img src="<?= url('frontend/img/sample.jpg') ?>" alt=""></span>
                  <span class="evidence-pick__name">Πίνακας</span>
                </label>
              </li>
              <li>
                <label class="evidence-pick__item">
                  <input class="visually-hidden" type="checkbox" name="sg-evidence[]" value="Επιστολή" checked>
                  <span class="evidence-pick__photo"><img src="<?= url('frontend/img/sample.jpg') ?>" alt=""></span>
                  <span class="evidence-pick__name">Επιστολή</span>
                </label>
              </li>
              <li>
                <label class="evidence-pick__item">
                  <input class="visually-hidden" type="checkbox" name="sg-evidence[]" value="Χάρτης" checked>
                  <span class="evidence-pick__photo"><img src="<?= url('frontend/img/sample.jpg') ?>" alt=""></span>
                  <span class="evidence-pick__name">Χάρτης</span>
                </label>
              </li>
              <li>
                <label class="evidence-pick__item">
                  <input class="visually-hidden" type="checkbox" name="sg-evidence[]" value="Φωτογραφία">
                  <span class="evidence-pick__photo"><img src="<?= url('frontend/img/sample.jpg') ?>" alt=""></span>
                  <span class="evidence-pick__name">Φωτογραφία</span>
                </label>
              </li>
              <li>
                <label class="evidence-pick__item">
                  <input class="visually-hidden" type="checkbox" name="sg-evidence[]" value="Ημερολόγιο">
                  <span class="evidence-pick__photo"><img src="<?= url('frontend/img/sample.jpg') ?>" alt=""></span>
                  <span class="evidence-pick__name">Ημερολόγιο</span>
                </label>
              </li>
            </ul>
          </fieldset>

          <!-- Σύνοψη: το όνομα θα το αλλάζει η JS όταν διαλέγεις ύποπτο -->
          <div class="accuse__summary">
            <p class="accuse__label">Κατηγορείς:</p>
            <p class="accuse__name">Ανρί Ντιμπουά</p>
            <p class="accuse__meta">Στοιχεία 2/2 · Προσπάθειες: 2</p>
            <button class="btn btn--primary btn--block">Κατηγόρησε τον Ανρί →</button>
          </div>
        </div>
      </form>
    </section>

  </main>
</body>
</html>
