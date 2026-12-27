<?php
declare(strict_types=1);

/**
 * Σχετικά: ταυτότητα και σκοπός της εφαρμογής (#105 · ΕΜ-09).
 * Ανοιχτή σε όλους, και χωρίς λογαριασμό. Ίδια εμφάνιση με τη Βοήθεια (screens/help.css).
 */
require_once __DIR__ . '/../includes/bootstrap.php';

$pageTitle = 'Σχετικά — Museum Mysteries';

require APP_ROOT . '/backend/includes/header.php';
?>

<section class="help about" aria-labelledby="about-title">
  <header class="help__head">
    <p class="help__eyebrow">Ο φάκελος της εφαρμογής</p>
    <h1 class="help__title" id="about-title">Σχετικά με το Museum Mysteries</h1>
    <p class="help__lead">Παιχνίδια μυστηρίου με πραγματικά έργα από τα μουσεία της Ευρώπης.</p>
  </header>

  <div class="help__layout">
    <div class="help__main">
      <article class="paper paper--white about__section">
        <h2>Τι είναι</h2>
        <p>Το Museum Mysteries είναι μια εφαρμογή όπου η ιστορία και η τέχνη γίνονται υπόθεση για λύσιμο. Ο παίκτης, ο «ντετέκτιβ», εξετάζει στοιχεία, λύνει γρίφους και στο τέλος κατηγορεί τον δράστη ή, στο escape room, ανοίγει τα λουκέτα πριν τελειώσει ο χρόνος.</p>
        <p>Οι Συγγραφείς γράφουν τα δικά τους σενάρια με εκθέματα από το Αρχείο μουσείου και τα παίζουν με την τάξη ή την ομάδα τους σε ζωντανές συνεδρίες με κωδικό.</p>
      </article>

      <article class="paper paper--white about__section">
        <h2>Σε ποιον απευθύνεται</h2>
        <p>Σε εκπαιδευτικούς που θέλουν να κάνουν το μάθημα της ιστορίας και της τέχνης πιο ζωντανό, σε μουσεία και πολιτιστικούς φορείς που θέλουν να γνωρίσει το κοινό τις συλλογές τους, και σε όποιον αγαπά τα μυστήρια και τους γρίφους.</p>
      </article>

      <article class="paper paper--white about__section">
        <h2>Τα έργα και η Europeana</h2>
        <p>Τα εκθέματα προέρχονται από την Europeana, την ψηφιακή πλατφόρμα της Ευρωπαϊκής Ένωσης για την πολιτιστική κληρονομιά, που συγκεντρώνει έργα από χιλιάδες μουσεία, βιβλιοθήκες και αρχεία.</p>
        <p>Κάθε έργο κρατά τα στοιχεία του φορέα που το φυλάσσει και τα δικαιώματα χρήσης του, που φαίνονται στον φάκελο του αντικειμένου. Οι εικόνες φορτώνουν από τους φορείς, οπότε σπάνια κάποια μπορεί να μην είναι διαθέσιμη.</p>
        <p>
          <a href="https://www.europeana.eu" target="_blank" rel="noopener noreferrer">Europeana ↗</a>
        </p>
      </article>

      <article class="paper paper--white about__section">
        <h2>Η ομάδα</h2>
        <p>Η εφαρμογή φτιάχτηκε ως ομαδική εργασία για το μάθημα ΜΒ101 στο Διεθνές Πανεπιστήμιο της Ελλάδος (ΔΙΠΑΕ).</p>
        <ul class="about__team">
          <!-- TODO: έλεγξε τα επώνυμα και πρόσθεσε τον ρόλο της καθεμιάς -->
          <li>Ελένη Τσότσου · Project Manager &amp; Scrum Master</li>
          <li>Αργυρώ Παπαστεργίου</li>
          <li>Αικατερίνη Κουτούβου</li>
          <li>Δήμητρα Κριτσίμη</li>
          <li>Ευσταθία Μακράκη</li>
        </ul>
      </article>
    </div>

    <aside class="help__side">
      <div class="help__card help__card--dark">
        <h2>Έχεις απορία;</h2>
        <p>Στη Βοήθεια θα βρεις τις συχνές ερωτήσεις για παίκτες, Συγγραφείς και συνεδρίες.</p>
        <a class="btn btn--primary" href="<?= e(url('backend/pages/help.php')) ?>">Βοήθεια</a>
      </div>
    </aside>
  </div>
</section>

<?php require APP_ROOT . '/backend/includes/footer.php'; ?>
