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
            <div class="paper" style="width: 260px;">
                <h3>Αναφορά</h3>
                <span class="stamp stamp--blue">ΣΕ ΕΛΕΓΧΟ</span>
            </div>
            <div class="paper" style="width: 260px;">
                <h3>Αναφορά</h3>
                <span class="stamp stamp--purple">ΜΟΝΟ ΓΙΑ ΤΙΣ ΟΜΑΔΕΣ ΜΟΥ</span>
            </div>
            <div class="paper" style="width: 260px;">
                <h3>Αναφορά</h3>
                <span class="stamp stamp--gold">ESCAPE</span>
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

        <article class="case-card paper paper--kraft folder">
            <figure class="case-card__photo polaroid paper paper--white">
                <img src="<?= url('frontend/img/sample.jpg') ?>" alt="HAPAG-Dampfer Vaterland auf der Elbe und Schule an der Krausestraße in Hamburg-Dulsberg">
                <!-- Συνδετήρας: σκούρο σύρμα + μεταλλικό χρώμα + λεπτή γυαλάδα (το ίδιο σχήμα 3 φορές) -->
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
                <span class="case-card__difficulty" aria-label="Δυσκολία: 2 από 3">
                <svg class="case-card__lens" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24"
                    fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
                <circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>
                </svg>
                <svg class="case-card__lens" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24"
                    fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
                <circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>
                </svg>
                <svg class="case-card__lens, case-card__lens--off" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24"
                    fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
                <circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>
                </svg>
                </span>
                <span class="case-card__time">
                    <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="2.2" stroke-linecap="round">
                    <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
                    </svg> 
                    20'
                </span>
                <span class="stamp case-card__stamp">ΦΟΝΟΣ</span>
            </div>

            <p class="case-card__rating">
                <span aria-hidden="true">★</span> 4.6 <span class="case-card__votes">(32)</span>
            </p>

            <!-- Κάνει όλη την κάρτα να πατιέται. Κρυφό από αναγνώστες οθόνης και Tab:
                 αυτοί χρησιμοποιούν το link του τίτλου -->
            <a class="case-card__cover" href="#" tabindex="-1" aria-hidden="true"></a>
        </article>

        <section class="paper paper--kraft folder folder--labeled">
            <h2 class="folder__tab">Φάκελος αντικειμένου</h2>
            <p>Περιεχόμενο του φακέλου…</p>
        </section>

    </main>
</body>
</html>