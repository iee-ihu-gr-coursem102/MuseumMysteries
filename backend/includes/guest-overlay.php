<?php
/**
 * Είσοδος με κωδικό πάνω στην αρχική (#87 · mockups 02, 03): παράθυρο <dialog> πάνω από τον φάκελο.
 * Το index.php ορίζει $overlay:
 *   'entry' – κωδικός και ψευδώνυμο ($session: η συνεδρία του κωδικού ή null, $code, $nickname, $error)
 *   'intro' – μικρή εισαγωγή για τον παίκτη που μπήκε ($guest, $case)
 */
$difficultyLabels = [1 => 'Εύκολη', 2 => 'Μέτρια', 3 => 'Δύσκολη'];
?>
<dialog class="guest-dialog" id="guest-dialog" aria-labelledby="guest-dialog-title" data-open-on-load>
<?php if ($overlay === 'entry'): ?>
  <div class="guest__wrap">
    <?= paperclip() ?>
    <div class="guest__polaroid polaroid paper paper--white">
      <div class="guest__screen">
        <a class="guest__close" href="<?= url('index.php') ?>" aria-label="Κλείσιμο">✕</a>
        <h2 class="guest__title" id="guest-dialog-title">Μπαίνεις στην υπόθεση</h2>

        <!-- Χωρίς έγκυρο κωδικό: GET, μόνο ο κωδικός. Με κωδικό: POST, το ψευδώνυμο -->
        <form class="guest__form" method="<?= $session ? 'post' : 'get' ?>"
              action="<?= url($session ? 'backend/actions/guest-join.php' : 'index.php') ?>" novalidate>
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
<?php else: ?>
<?php
  $waiting = $guest['status'] === 'waiting';
  // #96: έπαιξε ήδη (μία φορά ανά συνεδρία) ή ο Συγγραφέας τερμάτισε → η κατάταξη αντί για «Ξεκίνα».
  // Με κλειδωμένη είσοδο όσοι είναι ήδη μέσα ξεκινούν κανονικά
  $attempt = participant_attempt((int) $guest['participant_id']);
  $played  = $attempt !== null && $attempt['status'] !== 'in_progress';
  $closed  = $played || $guest['status'] === 'finished';
?>
  <article class="guest__card paper paper--white">
    <form method="dialog"><button class="guest__close guest__close--card" aria-label="Κλείσιμο">✕</button></form>
    <figure class="guest__cover">
      <img src="<?= e(url($case['cover'])) ?>" alt="">
      <span class="stamp guest__stamp"><?= $case['escape'] ? 'Escape room' : 'Φόνος' ?></span>
    </figure>

    <p class="guest__welcome">Καλώς ήρθες, <?= e($guest['nickname']) ?>!</p>
    <h2 class="guest__case-title" id="guest-dialog-title"><?= e($case['title']) ?></h2>
    <?php if ($case['summary']): ?>
      <p class="guest__summary"><?= e($case['summary']) ?></p>
    <?php endif; ?>

    <ul class="guest__facts">
      <li><span aria-hidden="true">🕓</span> <?= (int) $case['duration'] ?> λεπτά</li>
      <li><?= e($difficultyLabels[$case['difficulty']] ?? '') ?></li>
      <li><?= count($case['evidence']) ?> <?= $case['escape'] ? 'λουκέτα' : 'στοιχεία' ?></li>
    </ul>

    <?php if ($closed): ?>
      <a class="btn btn--primary btn--block" href="<?= url('backend/pages/session-ranking.php') ?>">Κατάταξη συνεδρίας</a>
      <p class="guest__notice"><?= $played ? 'Έπαιξες ήδη σε αυτή τη συνεδρία.' : 'Η υπόθεση έκλεισε από τον Συγγραφέα.' ?></p>
    <?php elseif ($waiting): ?>
      <button class="btn btn--primary btn--block" type="button" disabled>Περίμενε να ξεκινήσει…</button>
      <p class="guest__notice" data-waiting>Ο Συγγραφέας θα ξεκινήσει την υπόθεση σε λίγο. Η σελίδα ανανεώνεται μόνη της.</p>
    <?php else: ?>
      <form method="post" action="<?= url('backend/actions/guest-start.php') ?>">
        <input type="hidden" name="csrf_token" value="<?= e(session_csrf_token()) ?>">
        <button class="btn btn--primary btn--block" type="submit" autofocus>Ξεκίνα την έρευνα</button>
      </form>
    <?php endif; ?>

    <p class="guest__team">
      <?= $guest['session_name'] !== '' ? e($guest['session_name']) . ' · ' : '' ?><?= (int) $guest['participants'] ?> παίκτες ήδη μέσα
    </p>
  </article>
<?php endif; ?>
</dialog>

<script>
// Το παράθυρο ανοίγει μόλις φορτώσει η αρχική (showModal: σκοτεινό φόντο, Esc το κλείνει)
document.getElementById('guest-dialog')?.showModal();
<?php if ($overlay === 'entry' && !$session && $error !== ''): ?>
// Λάθος κωδικός: μένει επιλεγμένος. Αν γράψει από την αρχή σβήνει, αλλιώς διορθώνει ένα γράμμα
const codeInput = document.getElementById('guest-code');
codeInput?.focus();
codeInput?.select();
<?php endif; ?>
<?php if ($overlay === 'intro' && $guest['status'] === 'waiting'): ?>
// Όσο η συνεδρία περιμένει: ανανέωση κάθε 5", για να ανοίξει το κουμπί μόλις ξεκινήσει ο Συγγραφέας
setTimeout(() => { if (document.getElementById('guest-dialog')?.open) location.reload(); }, 5000);
<?php endif; ?>
</script>
