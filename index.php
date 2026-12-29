<?php
declare(strict_types=1);

/**
 * Αρχική σελίδα (Mockup 01) — ό,τι βλέπει ο επισκέπτης πριν συνδεθεί
 */
require_once __DIR__ . '/backend/includes/bootstrap.php';
require_once APP_ROOT . '/backend/includes/sessions.php';
require_once APP_ROOT . '/backend/includes/game.php';

// #87: είσοδος με κωδικό, σε παράθυρο πάνω στην αρχική (mockups 02, 03)
$code    = (string) ($_GET['code'] ?? '');
$guest   = current_guest();
$overlay = null;

if ($code !== '') {
    // Ο κωδικός από το «Case No»: παράθυρο εισόδου (κωδικός ✓ + ψευδώνυμο)
    $overlay  = 'entry';
    $session  = find_session_by_code($code);
    $join     = $_SESSION['guest_join'] ?? [];      // λάθος από το guest-join.php
    unset($_SESSION['guest_join']);
    $error    = $join['error'] ?? '';
    $nickname = $join['nickname'] ?? (current_user()['name'] ?? '');

    if (!$session) {
        $error = $error ?: 'Δεν βρέθηκε υπόθεση με αυτόν τον κωδικό. Έλεγξέ τον και δοκίμασε ξανά.';
    } elseif ($guest && (int) $guest['session_id'] === (int) $session['id']) {
        $overlay = null;                             // ήδη μέσα σε αυτή τη συνεδρία: δείξε την εισαγωγή (και αν κλείδωσε, #96)
    } elseif (!session_is_open($session)) {
        $error   = 'Η είσοδος σε αυτή την υπόθεση έχει κλείσει.';
        $session = null;
    }
}
if ($overlay === null && $guest) {
    // Μπήκε ήδη: μικρή εισαγωγή της υπόθεσης
    $case    = load_case((int) $guest['scenario_id']);
    $overlay = $case ? 'intro' : null;
}

// Όποιος έχει ήδη συνδεθεί δεν χρειάζεται τη σελίδα υποδοχής (εκτός αν μπαίνει σε συνεδρία με κωδικό)
if (current_user() && $overlay === null) {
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

      <form class="landing__note paper paper--white paper--lined" method="get" action="<?= e(url('index.php')) ?>">
        <span class="tape landing__tape--tl" aria-hidden="true"></span>
        <span class="tape landing__tape--tr" aria-hidden="true"></span>
        <div class="landing__case-row">
          <label for="session-code" class="landing__case-label">Case No:</label>
          <input id="session-code" name="code" type="text" class="input landing__case-input"
                 maxlength="32" placeholder="K7M 42Q" required>
        </div>
        <p class="landing__case-hint">(γράψε τον κωδικό της υπόθεσης)</p>
        <!-- #87: ο κωδικός ανοίγει παράθυρο πάνω στην αρχική, που ζητά μετά το ψευδώνυμο (ΧΡ-53) -->
        <button type="submit" class="btn btn--primary landing__case-submit">Άνοιξε τον φάκελο →</button>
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

<?php if ($overlay !== null) { require APP_ROOT . '/backend/includes/guest-overlay.php'; } ?>

<?php require APP_ROOT . '/backend/includes/footer.php'; ?>