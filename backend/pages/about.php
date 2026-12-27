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
    <p class="help__lead"><!-- Μία πρόταση: τι είναι η εφαρμογή --></p>
  </header>

  <div class="help__layout">
    <div class="help__main">
      <article class="paper paper--white about__section">
        <h2>Τι είναι</h2>
        <p><!-- Τι κάνει ο παίκτης και τι ο Συγγραφέας --></p>
      </article>

      <article class="paper paper--white about__section">
        <h2>Σε ποιον απευθύνεται</h2>
        <p><!-- π.χ. σχολεία, μουσεία, φίλοι της ιστορίας και της τέχνης --></p>
      </article>

      <article class="paper paper--white about__section">
        <h2>Τα έργα και η Europeana</h2>
        <p><!-- Από πού έρχονται τα εκθέματα, ότι κάθε έργο έχει τα δικαιώματα χρήσης του στον φάκελό του --></p>
        <p>
          <a href="https://www.europeana.eu" target="_blank" rel="noopener noreferrer">Europeana ↗</a>
        </p>
      </article>

      <article class="paper paper--white about__section">
        <h2>Η ομάδα</h2>
        <p><!-- Μάθημα ΜΒ101, ΔΙΠΑΕ, και τα μέλη της ομάδας --></p>
        <ul class="about__team">
          <li><!-- Όνομα · ρόλος --></li>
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
