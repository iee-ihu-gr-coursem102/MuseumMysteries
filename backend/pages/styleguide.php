<?php require __DIR__ . '/../includes/bootstrap.php'; ?>
<!DOCTYPE html>
<html lang="el">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Styleguide – Museum Mysteries</title>
  <link rel="stylesheet" href="<?= url('frontend/css/main.css') ?>">
</head>
<body>
    <main style="max-width: 960px; margin: 40px auto; padding: 0 16px;">
        <h1 style="font-family: var(--font-title);">Styleguide</h1>

        <h2>Χαρτί</h2>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 32px;">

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

        <h2>Kraft</h2>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 32px;">

            <div class="paper paper--kraft folder">
            <h3>.paper--kraft .folder</h3>
            <p>Βασικό kraft: υφή, κιτρίνισμα στις άκρες, σκιά.</p>
            </div>

            <div class="paper paper--kraft paper--folded">
            <h3>paper paper--kraft paper--folded</h3>
            <p>Τσακισμένη γωνία με ::after.</p>
            </div>
        </div>  
        
        <h2>Φελλός</h2>
        <div class="corkboard" style="display: flex; gap: 40px; flex-wrap: wrap; align-items: flex-start;">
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
                <img src="<?= url('frontend/img/sample.jpg') ?>" alt="HAPAG-Dampfer Vaterland auf der Elbe und Schule an der Krausestraße in Hamburg-Dulsberg">
                <figcaption>HAPAG-Dampfer "Vaterland" auf der Elbe und Schule an der Krausestraße in Hamburg-Dulsberg</figcaption>
            </figure>
        </div>
        
        <h2>Σφραγίδες</h2>
        <div style="display: flex; gap: 40px; flex-wrap: wrap; align-items: flex-start;">
            <div class="paper" style="width: 260px;">
                <h3>Αναφορά</h3>
                <span class="stamp">ΦΟΝΟΣ</span>
            </div>
            <div class="paper paper--kraft folder" style="width: 260px;">
                <h3>Θάνατος στο ατελιέ</h3>
                <span class="stamp stamp--green stamp--double">ΛΥΘΗΚΕ</span>
            </div>
            <div class="paper paper--aged" style="width: 260px;">
                <h3>Φάκελος</h3>
                <span class="stamp stamp--grey">ΑΠΟΡΡΗΤΟ</span>
            </div>
        </div>

        <h2>Κουμπιά</h2>
        <div class="paper" style="display: flex; gap: 16px; flex-wrap: wrap; align-items: center;">
            <button class="btn btn--primary">Άνοιξε τον φάκελο</button>
            <button class="btn btn--secondary">Άλλη υπόθεση</button>
            <button class="btn btn--outline-red">Αποσύνδεση</button>
            <button class="btn btn--success">Δημοσίευση</button>
            <button class="btn btn--gold">Ξεκλείδωσε</button>
            <button class="btn btn--primary" disabled>Κατηγόρησε</button>
            <a href="#" class="btn btn--secondary">Σύνδεσμος σαν κουμπί</a>
        </div>

        <div style="background: var(--dark); padding: 24px; margin-top: 24px; border-radius: 8px;">
            <button class="btn btn--on-dark">Κλείδωσε την είσοδο</button>
        </div>

        <h2>Φόρμες</h2>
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

        <h2>Φίλτρα</h2>
        <div class="paper" style="display: flex; gap: 10px; flex-wrap: wrap;">
            <button class="chip" aria-pressed="true">Όλες</button>
            <button class="chip" aria-pressed="false">Φόνος</button>
            <button class="chip" aria-pressed="false">Escape room</button>
        </div>
    </main>
</body>
</html>