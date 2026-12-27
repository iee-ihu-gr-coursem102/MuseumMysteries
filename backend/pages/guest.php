<?php
/**
 * Είσοδος με κωδικό (#87 · ΧΡ-53, ΧΡ-54, ΠΑ-07 · mockup 02).
 * Ο παίκτης γράφει τον κωδικό της συνεδρίας (από την αρχική) και ένα ψευδώνυμο, χωρίς λογαριασμό.
 * Το ψευδώνυμο πρέπει να μην υπάρχει ήδη στη συνεδρία. Μετά → μικρή εισαγωγή (guest-intro.php).
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once APP_ROOT . '/backend/includes/sessions.php';

$code     = (string) ($_POST['code'] ?? $_GET['code'] ?? '');
$nickname = trim((string) ($_POST['nickname'] ?? (current_user()['name'] ?? '')));
$session  = $code !== '' ? find_session_by_code($code) : null;
$error    = '';

// Ήδη μέσα σε αυτή τη συνεδρία (π.χ. πάτησε «πίσω»): κατευθείαν στην εισαγωγή
$guest = current_guest();
if ($guest && (!$session || (int) $guest['session_id'] === (int) $session['id'])) {
    redirect('backend/pages/guest-intro.php');
}

if ($code !== '' && !$session) {
    $error = 'Δεν βρέθηκε υπόθεση με αυτόν τον κωδικό. Έλεγξέ τον και δοκίμασε ξανά.';
} elseif ($session && !session_is_open($session)) {
    $error = 'Η είσοδος σε αυτή την υπόθεση έχει κλείσει.';
    $session = null;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && $session && $error === '') {
    if (!session_csrf_ok()) {
        $error = 'Η φόρμα έληξε. Δοκίμασε ξανά.';
    } elseif (!preg_match('/^[\p{L}\p{N}_. -]{2,30}$/u', $nickname)) {
        $error = 'Το όνομα θέλει 2–30 χαρακτήρες: γράμματα, αριθμούς, κενό, _ . -';
    } else {
        try {
            $participantId = join_session((int) $session['id'], $nickname, current_user() ? (int) current_user()['id'] : null);
            session_regenerate_id(true);
            $_SESSION['guest'] = ['participant_id' => $participantId, 'nickname' => $nickname];
            redirect('backend/pages/guest-intro.php');
        } catch (InvalidArgumentException $e) {
            $error = 'Το όνομα «' . $nickname . '» το έχει ήδη άλλος ντετέκτιβ σε αυτή την υπόθεση. Διάλεξε άλλο.';
        }
    }
}

$pageTitle = 'Μπαίνεις στην υπόθεση';
$layout    = 'bare';
require APP_ROOT . '/backend/includes/header.php';
?>
<section class="guest">
  <div class="guest__wrap">
    <?= paperclip() ?>
    <div class="guest__polaroid polaroid paper paper--white">
      <div class="guest__screen">
        <a class="guest__close" href="<?= url('index.php') ?>" aria-label="Κλείσιμο">✕</a>
        <h1 class="guest__title">Μπαίνεις στην υπόθεση</h1>

        <!-- Χωρίς έγκυρο κωδικό: GET, μόνο ο κωδικός. Με κωδικό: POST, το ψευδώνυμο -->
        <form class="guest__form" method="<?= $session ? 'post' : 'get' ?>" action="<?= url('backend/pages/guest.php') ?>" novalidate>
          <?php if ($session): ?>
            <input type="hidden" name="csrf_token" value="<?= e(session_csrf_token()) ?>">
          <?php endif; ?>

          <?php if ($session): ?>
            <!-- Ο κωδικός βρέθηκε: φαίνεται ποια υπόθεση και ποια ομάδα -->
            <input type="hidden" name="code" value="<?= e($session['join_code']) ?>">
            <div class="guest__found">
              <p class="guest__found-code"><span aria-hidden="true">✓</span> Κωδικός <?= e(format_join_code($session['join_code'])) ?></p>
              <p class="guest__found-meta">
                <?= e($session['scenario_title']) ?><?= $session['name'] !== '' ? ' · ' . e($session['name']) : '' ?>
              </p>
            </div>
          <?php else: ?>
            <div class="field">
              <label for="guest-code">Κωδικός υπόθεσης</label>
              <input class="input guest__code-input" id="guest-code" name="code" type="text" maxlength="12"
                     value="<?= e($code) ?>" placeholder="K7M 42Q" autocomplete="off" autocapitalize="characters">
            </div>
          <?php endif; ?>

          <?php if ($error !== ''): ?>
            <p class="guest__error" role="alert"><?= e($error) ?></p>
          <?php endif; ?>

          <?php if ($session): ?>
            <div class="field">
              <label for="guest-nickname">Το όνομά σου ως ντετέκτιβ</label>
              <input class="input" id="guest-nickname" name="nickname" type="text" maxlength="30"
                     value="<?= e($nickname) ?>" placeholder="π.χ. mikros_poirot" autocomplete="off" autofocus>
              <p class="guest__hint">Έτσι θα φαίνεσαι στην κατάταξη της ομάδας. Μην γράψεις το πραγματικό σου ονοματεπώνυμο.</p>
            </div>
            <button class="btn btn--primary guest__submit" type="submit">Μπες στην υπόθεση</button>
          <?php else: ?>
            <button class="btn btn--primary guest__submit" type="submit">Συνέχεια</button>
          <?php endif; ?>
        </form>
      </div>

      <?php if (!current_user()): ?>
        <p class="guest__caption">Χωρίς λογαριασμό;</p>
        <p class="guest__footer">Θες να κρατάς το σκορ σου; <a href="<?= url('backend/pages/login.php') ?>">Σύνδεση →</a></p>
      <?php else: ?>
        <p class="guest__caption">Καλή έρευνα!</p>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php require APP_ROOT . '/backend/includes/footer.php'; ?>
