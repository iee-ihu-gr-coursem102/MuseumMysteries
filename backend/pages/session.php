<?php
/**
 * Μία συνεδρία (#85 · ΧΡ-28, ΧΡ-29, ΧΡ-31 · mockup 23, αριστερό μέρος).
 * Ο κωδικός μεγάλος, για να γραφτεί στον πίνακα της τάξης, και οι συμμετέχοντες με αφαίρεση.
 * Η ζωντανή πρόοδος, το κλείδωμα και το «+2 λεπτά» έρχονται με το #96.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once APP_ROOT . '/backend/includes/sessions.php';

require_role('creator');
$_SESSION['mode'] = 'creator';

$creatorId = (int) current_user()['id'];
$sessionId = (int) ($_GET['id'] ?? $_POST['session_id'] ?? 0);

// Μόνο οι δικές του συνεδρίες: για ξένη ή ανύπαρκτη, 404
$session = load_own_session($sessionId, $creatorId);
if (!$session) {
    http_response_code(404);
    require APP_ROOT . '/backend/pages/404.php';
    exit;
}

// Ενέργειες (POST → redirect): έναρξη ή αφαίρεση συμμετέχοντα
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!session_csrf_ok()) {
        flash('error', 'Η φόρμα έληξε. Ανανέωσε τη σελίδα και δοκίμασε ξανά.');
    } elseif (($_POST['action'] ?? '') === 'start') {
        if (start_session($sessionId, $creatorId)) {
            flash('success', 'Η συνεδρία ξεκίνησε. Ο χρόνος μετράει για όλους.');
        }
    } elseif (remove_participant($sessionId, (int) ($_POST['participant_id'] ?? 0))) {
        flash('success', 'Ο συμμετέχων αφαιρέθηκε από τη συνεδρία.');
    } else {
        flash('error', 'Ο συμμετέχων δεν βρέθηκε σε αυτή τη συνεδρία.');
    }
    redirect('backend/pages/session.php?id=' . $sessionId);
}

$participants = session_participants($sessionId);
$columns      = session_columns((int) $session['scenario_id'], $session['scenario_type']);
$code         = format_join_code($session['join_code']);
// #103: ο σύνδεσμος του QR, πλήρης διεύθυνση (το κινητό δεν ξέρει το «/MuseumMysteries/…» μόνο του).
// Ανοίγει την αρχική με τον κωδικό συμπληρωμένο: ο παίκτης γράφει μόνο το ψευδώνυμο (#87)
$scheme  = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$joinUrl = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . url('index.php?code=' . $session['join_code']);
$live         = $session['status'] === 'active';
// Ο χρόνος λήξης (σε ms για τη JS): έναρξη + διάρκεια σεναρίου + έξτρα λεπτά.
// Το UNIX_TIMESTAMP το δίνει η MySQL, για να μη μετράει η διαφορά ζώνης ώρας PHP/MySQL.
$endsAt = $session['started_ts']
    ? ((int) $session['started_ts'] + ((int) $session['duration'] + (int) $session['extra_minutes']) * 60) * 1000
    : null;
$statusLabels = ['waiting' => 'ΑΝΑΜΟΝΗ', 'active' => 'ΖΩΝΤΑΝΑ', 'locked' => 'ΚΛΕΙΔΩΜΕΝΗ', 'finished' => 'ΤΕΛΟΣ'];

$pageTitle = 'Συνεδρία · ' . $session['scenario_title'];
$layout    = 'bare';            // οθόνη συνεδρίας (mockup 23): δική της μπάρα, χωρίς το μενού και το footer
require APP_ROOT . '/backend/includes/header.php';
?>
<!-- Μπάρα συνεδρίας: όπως η μπάρα του παιχνιδιού -->
<header class="navbar navbar--game session-bar">
  <a class="session-bar__back" href="<?= url('backend/pages/sessions.php') ?>" aria-label="Πίσω στις συνεδρίες μου">←</a>
  <h1 class="game__title session-bar__title">Συνεδρία</h1>
  <p class="session-bar__meta">
    <span><?= e($session['scenario_title']) ?></span>
    <?php if ($session['name'] !== ''): ?><span><?= e($session['name']) ?></span><?php endif; ?>
  </p>
  <p class="session-bar__status session-bar__status--<?= e($session['status']) ?>">
    <span class="session-bar__dot" aria-hidden="true"></span><?= e($statusLabels[$session['status']] ?? '') ?>
  </p>
  <p class="session-bar__time">
    <span class="session-bar__clock" aria-hidden="true">🕓</span>
    <strong data-ends-at="<?= $live && $endsAt ? $endsAt : '' ?>">--:--</strong>
    <span class="session-bar__limit">/ <?= sprintf('%02d:00', (int) $session['duration']) ?></span>
  </p>
</header>

<main class="session">
  <!-- Αριστερά: ο πίνακας με τον κωδικό, για την τάξη -->
  <section class="session__board" aria-label="Κωδικός συνεδρίας">
    <div class="session__board-top">
      <p class="session__invite">Μπείτε στο <strong>Museum Mysteries</strong> με τον κωδικό:</p>
      <!-- #103: QR με τον σύνδεσμο της συνεδρίας. Πάτημα → μεγάλο, για τον προβολέα -->
      <button class="session__qr" type="button" data-open="qr-modal" aria-label="Μεγέθυνση του QR">
        <span class="session__qr-img" data-qr="<?= e($joinUrl) ?>"></span>
        <span class="session__qr-label">ή σκάναρε</span>
      </button>
    </div>
    <p class="session__code">
      <?= e($code) ?>
      <button class="session__copy" type="button" data-copy="<?= e($session['join_code']) ?>" aria-label="Αντιγραφή κωδικού">⧉</button>
    </p>

    <p class="session__count"><?= count($participants) ?> ντετέκτιβ μέσα</p>

    <?php if ($participants): ?>
      <ul class="session__chips">
        <?php foreach ($participants as $p): ?>
          <li class="session__chip">
            <?= e($p['nickname']) ?>
            <button class="session__remove" type="button"
                    data-open="remove-participant"
                    data-id="<?= (int) $p['id'] ?>"
                    data-name="<?= e($p['nickname']) ?>"
                    aria-label="Αφαίρεση <?= e($p['nickname']) ?>">✕</button>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php else: ?>
      <p class="session__wait">Περιμένουμε τους ντετέκτιβ…</p>
    <?php endif; ?>

    <?php if ($session['status'] === 'waiting'): ?>
      <!-- Έναρξη: από εδώ μετράει ο χρόνος για όλους -->
      <form class="session__start" method="post" action="<?= url('backend/pages/session.php?id=' . $sessionId) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(session_csrf_token()) ?>">
        <input type="hidden" name="action" value="start">
        <button class="btn btn--primary btn--block" type="submit">Ξεκίνα την υπόθεση</button>
      </form>
    <?php endif; ?>

    <!-- Κλείδωμα εισόδου: #96 -->
    <button class="btn btn--on-dark-outline session__lock" type="button" disabled title="Έρχεται με τη ζωντανή συνεδρία (#96)">Κλείδωσε την είσοδο</button>
  </section>

  <!-- Δεξιά: πρόοδος ομάδας (οι τιμές ανά παίκτη έρχονται με το #96) -->
  <section class="session__progress paper paper--kraft" aria-labelledby="progress-title">
    <h2 id="progress-title" class="session__progress-title">Πρόοδος ομάδας <span>ενημερώνεται κάθε 5"</span></h2>

    <?php if (!$participants): ?>
      <p class="session__empty">Μόλις μπουν οι πρώτοι ντετέκτιβ με τον κωδικό, θα εμφανιστούν εδώ.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="session__table">
          <thead>
            <tr>
              <th scope="col"><span class="visually-hidden">Ντετέκτιβ</span></th>
              <?php foreach ($columns as $label): ?>
                <th scope="col"><?= e($label) ?></th>
              <?php endforeach; ?>
              <th scope="col"><span class="visually-hidden">Κατάσταση</span></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($participants as $p): ?>
              <tr>
                <th scope="row"><?= e($p['nickname']) ?></th>
                <?php foreach ($columns as $label): ?>
                  <!-- data-label: στο κινητό φαίνεται κάτω από τον κύκλο, αντί για τις επικεφαλίδες -->
                  <td data-label="<?= e(mb_strimwidth($label, 0, 10, '…')) ?>"><span class="session__dot" aria-label="<?= e($label) ?>: δεν ξεκίνησε"></span></td>
                <?php endforeach; ?>
                <td class="session__state"></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>

    <div class="session__actions">
      <button class="btn btn--secondary" type="button" disabled title="Έρχεται με τη ζωντανή συνεδρία (#96)">+2 λεπτά σε όλους</button>
      <button class="btn btn--primary" type="button" disabled title="Έρχεται με τη ζωντανή συνεδρία (#96)">Τέλος &amp; κατάταξη</button>
    </div>
  </section>
</main>

<!-- Επιβεβαίωση αφαίρεσης: το modal του styleguide (ενότητα 11) αντί για το confirm() του browser -->
<dialog class="modal paper paper--aged" id="remove-participant" aria-labelledby="remove-title">
  <h2 id="remove-title">Αφαίρεση ντετέκτιβ</h2>
  <p>Να βγει ο/η <strong data-remove-name></strong> από τη συνεδρία; Η πρόοδός του/της σε αυτή τη συνεδρία θα χαθεί.</p>
  <form method="post" action="<?= url('backend/pages/session.php?id=' . $sessionId) ?>" class="modal__actions">
    <input type="hidden" name="csrf_token" value="<?= e(session_csrf_token()) ?>">
    <input type="hidden" name="participant_id" value="" data-remove-id>
    <!-- formmethod="dialog": κλείνει το παράθυρο χωρίς να στείλει τη φόρμα -->
    <button class="btn btn--secondary" type="submit" formmethod="dialog" formnovalidate autofocus>Ακύρωση</button>
    <button class="btn btn--primary" type="submit">Αφαίρεση</button>
  </form>
</dialog>

<!-- #103: το QR σε μεγάλο μέγεθος, για να το σκανάρει η τάξη από τον προβολέα -->
<dialog class="modal paper paper--white session__qr-modal" id="qr-modal" aria-labelledby="qr-modal-title">
  <h2 id="qr-modal-title">Σκάναρε για να μπεις</h2>
  <span class="session__qr-big" data-qr="<?= e($joinUrl) ?>"></span>
  <p class="session__qr-code"><?= e($code) ?></p>
  <form method="dialog" class="modal__actions">
    <button class="btn btn--secondary" autofocus>Κλείσιμο</button>
  </form>
</dialog>

<!-- QR Code Generator (MIT, Kazuhiko Arase), τοπικά όπως το OpenSeadragon -->
<script src="<?= e(url('frontend/js/vendor/qrcode.js')) ?>"></script>
<script>
// #103: ζωγραφίζει κάθε [data-qr] ως QR (SVG, καθαρό σε κάθε μέγεθος)
document.querySelectorAll('[data-qr]').forEach((el) => {
  const qr = qrcode(0, 'M');                   // 0: το μέγεθος το διαλέγει μόνο του · M: αντέχει ~15% φθορά
  qr.addData(el.dataset.qr);
  qr.make();
  el.innerHTML = qr.createSvgTag({ cellSize: 4, margin: 2, scalable: true });
});

// Αντιγραφή του κωδικού στο πρόχειρο, για να τον στείλει ο Συγγραφέας σε chat
document.querySelector('.session__copy')?.addEventListener('click', async (event) => {
  const button = event.currentTarget;
  try {
    await navigator.clipboard.writeText(button.dataset.copy);
    button.textContent = '✓';
    setTimeout(() => { button.textContent = '⧉'; }, 1500);
  } catch {
    // χωρίς πρόσβαση στο πρόχειρο: ο κωδικός φαίνεται ήδη μεγάλος στην οθόνη
  }
});

// Αντίστροφη μέτρηση στη μπάρα, όσο η συνεδρία είναι ζωντανή
const clock = document.querySelector('[data-ends-at]');
if (clock && clock.dataset.endsAt) {
  const endsAt = Number(clock.dataset.endsAt);
  const tick = () => {
    const left = Math.max(0, Math.round((endsAt - Date.now()) / 1000));
    clock.textContent = String(Math.floor(left / 60)).padStart(2, '0') + ':' + String(left % 60).padStart(2, '0');
    if (left === 0) clearInterval(timer);
  };
  const timer = setInterval(tick, 1000);
  tick();
}

// Το μήνυμα (flash) φαίνεται σαν ειδοποίηση πάνω από τη μπάρα και φεύγει μόνο του
document.querySelectorAll('.page > .flash').forEach((flash) => {
  setTimeout(() => flash.classList.add('is-leaving'), 3500);
  flash.addEventListener('transitionend', () => flash.remove());
});

// Το ✕ γεμίζει το modal με το όνομα και το id (το modal το ανοίγει το data-open, main.js)
document.querySelectorAll('.session__remove').forEach((button) => {
  button.addEventListener('click', () => {
    document.querySelector('[data-remove-name]').textContent = button.dataset.name;
    document.querySelector('[data-remove-id]').value = button.dataset.id;
  });
});
</script>
<?php require APP_ROOT . '/backend/includes/footer.php'; ?>
