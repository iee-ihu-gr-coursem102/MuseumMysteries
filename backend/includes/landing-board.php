<?php
/**
 * Ο φάκελος της αρχικής (πολαρόιντ + σημείωμα με τον κωδικό). Τον δείχνουν η αρχική
 * και, σκοτεινιασμένο από πίσω, η Σύνδεση και η Εγγραφή (mockups 04/05).
 */
?>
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
  <?php require APP_ROOT . '/backend/includes/landing-board.php'; ?>