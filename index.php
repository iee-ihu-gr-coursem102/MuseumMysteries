<?php
declare(strict_types=1);

/**
 * Αρχική σελίδα (Mockup 01) — ό,τι βλέπει ο επισκέπτης πριν συνδεθεί
 */
require_once __DIR__ . '/backend/includes/bootstrap.php';

// Όποιος έχει ήδη συνδεθεί δεν χρειάζεται τη σελίδα υποδοχής
if (current_user()) {
    redirect('backend/pages/catalog.php');
}


$pageTitle = 'Museum Mysteries';
$activeNav = 'home';

require APP_ROOT . '/backend/includes/header.php';
?>

<section class="landing">
  <div class="landing__dossier paper paper--kraft folder">
    <span class="landing__tab-label paper paper--white">Museum Mysteries</span>

    <div class="landing__board">
        <div class="landing__polaroid-wrap">
            <?= paperclip() ?>

            <div class="landing__polaroid polaroid paper paper--white">
                <div class="landing__polaroid-screen">
                    <p class="landing__polaroid-heading">Είσαι ντετέκτιβ ή δημιουργός;</p>
                    <a class="btn btn--primary" href="<?= e(url('backend/pages/login.php')) ?>">Σύνδεση</a>

                    <p class="landing__polaroid-sub">Νέος στην ομάδα;</p>
                    <a class="btn btn--secondary" href="<?= e(url('backend/pages/register.php')) ?>">Εγγραφή</a>
                </div>
            </div>
        </div>

      <form class="landing__note paper paper--white paper--lined" method="get" action="<?= e(url('backend/pages/guest.php')) ?>">
        <span class="tape landing__tape--tl" aria-hidden="true"></span>
        <span class="tape landing__tape--tr" aria-hidden="true"></span>
        <div class="landing__case-row">
          <label for="session-code" class="landing__case-label">Case No:</label>
          <input id="session-code" name="code" type="text" class="input landing__case-input"
                 maxlength="32" placeholder="K7M 42Q" required>
        </div>
        <p class="landing__case-hint">(γράψε τον κωδικό της υπόθεσης)</p>
        <!-- ενεργοποιείται με το #87 (σημείωση: η ΧΡ-53 θέλει κωδικό και ψευδώνυμο) -->
        <button type="submit" class="btn btn--primary landing__case-submit" disabled title="Σύντομα">Άνοιξε τον φάκελο →</button>
        <span class="stamp landing__stamp">TOP SECRET</span>
      </form>
    </div>
  </div>

  <section class="landing__how paper paper--kraft" aria-label="Πώς λειτουργεί">
    <h2>Πώς λειτουργεί</h2>
    <ol class="landing__steps">
        <li><strong>Διάλεξε υπόθεση ή κωδικό:</strong> Μπες σε δημόσιο σενάριο ή άνοιξε έναν φάκελο συνεδρίας.</li>
        <li><strong>Εξέτασε στοιχεία &amp; γρίφους:</strong> Ανακάλυψε τεκμήρια, ζήτησε hints αν χρειαστεί και δες τι έμαθες.</li>
        <li><strong>Λύσε το μυστήριο:</strong> Οδήγησε την έρευνα στο τέλος ή δημιούργησε το δικό σου σενάριο.</li>
    </ol>
  </section>

  
</section>

<?php require APP_ROOT . '/backend/includes/footer.php'; ?>