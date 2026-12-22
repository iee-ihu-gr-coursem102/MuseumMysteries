<?php
/**
 * Μία συνεδρία (#85 · ΧΡ-28, ΧΡ-29, ΧΡ-31 · mockup 23, αριστερό μέρος).
 * Ο κωδικός μεγάλος, για να γραφτεί στον πίνακα της τάξης, και οι συμμετέχοντες με αφαίρεση.
 * #96 (ΧΡ-57, ΧΡ-58, ΧΡ-69, ΠΑ-20): ζωντανή πρόοδος ανά 5", κλείδωμα εισόδου, «+2 λεπτά σε όλους»,
 * τέλος με κατάταξη (mockup 15).
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once APP_ROOT . '/backend/includes/sessions.php';
require_once APP_ROOT . '/backend/includes/session-live.php';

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

// Ενέργειες (POST → redirect): έναρξη, κλείδωμα, +2 λεπτά, τέλος ή αφαίρεση συμμετέχοντα
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = $_POST['action'] ?? '';
    if (!session_csrf_ok()) {
        flash('error', 'Η φόρμα έληξε. Ανανέωσε τη σελίδα και δοκίμασε ξανά.');
    } elseif ($action === 'start') {
        if (start_session($sessionId, $creatorId)) {
            flash('success', 'Η συνεδρία ξεκίνησε. Ο χρόνος μετράει για όλους.');
        }
    } elseif ($action === 'lock' || $action === 'unlock') {
        if (lock_session($sessionId, $creatorId, $action === 'lock')) {
            flash('success', $action === 'lock'
                ? 'Η είσοδος κλείδωσε: δεν μπαίνουν νέοι ντετέκτιβ.'
                : 'Η είσοδος άνοιξε ξανά.');
        }
    } elseif ($action === 'extra') {
        if (add_session_minutes($sessionId, $creatorId, 2)) {
            flash('success', '+2 λεπτά σε όλους.');
        }
    } elseif ($action === 'end') {
        if (end_session($sessionId, $creatorId)) {
            flash('success', 'Η συνεδρία τελείωσε. Ιδού η κατάταξη!');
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
$status   = $session['status'];
$live     = in_array($status, ['active', 'locked'], true);   // ο χρόνος τρέχει (κλειδωμένη = ζωντανή, χωρίς νέους)
$finished = $status === 'finished';
$endsAt   = session_ends_at($session);                       // σε ms, για την αντίστροφη μέτρηση
$progress = $finished ? [] : session_progress($session);
$ranking  = $finished ? session_ranking($sessionId) : [];
$csrf     = session_csrf_token();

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
  <p class="session-bar__status session-bar__status--<?= e($status) ?>" data-status>
    <span class="session-bar__dot" aria-hidden="true"></span><span data-status-label><?= e(SESSION_STATUS_LABELS[$status] ?? '') ?></span>
  </p>
  <p class="session-bar__time"<?= $finished ? ' hidden' : '' ?>>
    <span class="session-bar__clock" aria-hidden="true">🕓</span>
    <strong data-ends-at="<?= $endsAt ?? '' ?>">--:--</strong>
    <span class="session-bar__limit" data-limit>/ <?= sprintf('%02d:00', (int) $session['duration'] + (int) $session['extra_minutes']) ?></span>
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

    <p class="session__count"><span data-count><?= count($participants) ?></span> ντετέκτιβ μέσα</p>

    <!-- Τα chips ξαναζωγραφίζονται κάθε 5" (api/session-live.php) -->
    <div data-chips><?= render_session_chips($participants, !$finished) ?></div>

    <?php if ($status === 'waiting'): ?>
      <!-- Έναρξη: από εδώ μετράει ο χρόνος για όλους -->
      <form class="session__start" method="post" action="<?= url('backend/pages/session.php?id=' . $sessionId) ?>">
        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
        <input type="hidden" name="action" value="start">
        <button class="btn btn--primary btn--block" type="submit">Ξεκίνα την υπόθεση</button>
      </form>
    <?php endif; ?>

    <?php if ($live): ?>
      <!-- Κλείδωμα εισόδου (ΧΡ-57): δεν μπαίνουν νέοι· όσοι είναι μέσα συνεχίζουν -->
      <form class="session__lock-form" method="post" action="<?= url('backend/pages/session.php?id=' . $sessionId) ?>">
        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
        <?php if ($status === 'locked'): ?>
          <input type="hidden" name="action" value="unlock">
          <p class="session__locked">🔒 Η είσοδος είναι κλειδωμένη</p>
          <button class="btn session__lock" type="submit">Άνοιξε την είσοδο</button>
        <?php else: ?>
          <input type="hidden" name="action" value="lock">
          <button class="btn session__lock" type="submit">Κλείδωσε την είσοδο</button>
        <?php endif; ?>
      </form>
    <?php elseif ($status === 'waiting'): ?>
      <button class="btn session__lock" type="button" disabled title="Η είσοδος κλειδώνει όταν ξεκινήσει η υπόθεση">Κλείδωσε την είσοδο</button>
    <?php endif; ?>
  </section>

  <?php if ($finished): ?>
    <!-- Δεξιά, στο τέλος: η κατάταξη της ομάδας (ΠΑ-20 · mockup 15) -->
    <section class="session__progress session__progress--ranking paper paper--kraft" aria-labelledby="progress-title">
      <h2 id="progress-title" class="session__progress-title">Πίνακας τιμής ντετέκτιβ</h2>
      <?php if ($participants): ?>
        <?= render_session_ranking($ranking) ?>
      <?php else: ?>
        <p class="session__empty">Δεν έπαιξε κανείς σε αυτή τη συνεδρία.</p>
      <?php endif; ?>
      <div class="session__actions">
        <p class="leaderboard-rule">Κατάταξη: πόντοι ↓, μετά χρόνος ↑ · μόνο όσοι έλυσαν την υπόθεση έχουν θέση</p>
        <!-- Νέος γύρος: νέα συνεδρία με το ίδιο σενάριο (νέος κωδικός, όλοι από την αρχή) -->
        <a class="btn btn--primary" href="<?= url('backend/pages/sessions.php?scenario=' . (int) $session['scenario_id']) ?>">Νέα συνεδρία με την ίδια υπόθεση</a>
      </div>
    </section>
  <?php else: ?>
    <!-- Δεξιά: πρόοδος ομάδας, ενημερώνεται κάθε 5" (api/session-live.php) -->
    <section class="session__progress paper paper--kraft" aria-labelledby="progress-title">
      <h2 id="progress-title" class="session__progress-title">Πρόοδος ομάδας <span>ενημερώνεται κάθε 5"</span></h2>

      <p class="session__empty" data-empty<?= $participants ? ' hidden' : '' ?>>Μόλις μπουν οι πρώτοι ντετέκτιβ με τον κωδικό, θα εμφανιστούν εδώ.</p>
      <div class="table-wrap" data-table<?= $participants ? '' : ' hidden' ?>>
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
          <!-- data-label στα κελιά: στο κινητό φαίνεται κάτω από τον κύκλο, αντί για τις επικεφαλίδες -->
          <tbody data-rows><?= render_session_rows($progress, $columns) ?></tbody>
        </table>
      </div>

      <div class="session__actions">
        <form method="post" action="<?= url('backend/pages/session.php?id=' . $sessionId) ?>">
          <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
          <input type="hidden" name="action" value="extra">
          <button class="btn btn--secondary" type="submit"<?= $live ? '' : ' disabled title="Μετά την έναρξη της υπόθεσης"' ?>>+2 λεπτά σε όλους</button>
        </form>
        <button class="btn btn--primary" type="button" data-open="end-session"<?= $live ? '' : ' disabled title="Μετά την έναρξη της υπόθεσης"' ?>>Τέλος &amp; κατάταξη</button>
      </div>
    </section>
  <?php endif; ?>
</main>

<!-- Επιβεβαίωση τέλους (ΧΡ-69): δεν γυρίζει πίσω -->
<dialog class="modal paper paper--aged" id="end-session" aria-labelledby="end-title">
  <h2 id="end-title">Τέλος συνεδρίας</h2>
  <p>Η συνεδρία θα κλείσει για όλους. Όσοι παίζουν ακόμα σταματούν εκεί που βρίσκονται και η υπόθεση μένει γι' αυτούς ανεξιχνίαστη. Μετά εμφανίζεται η κατάταξη.</p>
  <form method="post" action="<?= url('backend/pages/session.php?id=' . $sessionId) ?>" class="modal__actions">
    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
    <input type="hidden" name="action" value="end">
    <button class="btn btn--secondary" type="submit" formmethod="dialog" formnovalidate autofocus>Ακύρωση</button>
    <button class="btn btn--primary" type="submit">Τέλος &amp; κατάταξη</button>
  </form>
</dialog>

<!-- Επιβεβαίωση αφαίρεσης: το modal του styleguide (ενότητα 11) αντί για το confirm() του browser -->
<dialog class="modal paper paper--aged" id="remove-participant" aria-labelledby="remove-title">
  <h2 id="remove-title">Αφαίρεση ντετέκτιβ</h2>
  <p>Να βγει ο/η <strong data-remove-name></strong> από τη συνεδρία; Η πρόοδός του/της σε αυτή τη συνεδρία θα χαθεί.</p>
  <form method="post" action="<?= url('backend/pages/session.php?id=' . $sessionId) ?>" class="modal__actions">
    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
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

// Αντίστροφη μέτρηση στη μπάρα, όσο η συνεδρία είναι ζωντανή.
// Το data-ends-at διαβάζεται σε κάθε χτύπο: το «+2 λεπτά» το μεγαλώνει (βλ. ενημέρωση παρακάτω)
const clock = document.querySelector('[data-ends-at]');
const tick = () => {
  if (!clock.dataset.endsAt) return;
  const left = Math.max(0, Math.round((Number(clock.dataset.endsAt) - Date.now()) / 1000));
  clock.textContent = String(Math.floor(left / 60)).padStart(2, '0') + ':' + String(left % 60).padStart(2, '0');
  clock.classList.toggle('is-low', left <= 60);         // τελευταίο λεπτό: κόκκινο
};
setInterval(tick, 1000);
tick();

<?php if (!$finished): ?>
// #96: κάθε 5" η πρόοδος, οι παίκτες και η κατάσταση από το api/session-live.php.
// Όταν τελειώσει η συνεδρία (π.χ. από άλλη καρτέλα), ξαναφορτώνει για να δείξει την κατάταξη
const liveUrl = <?= json_encode(url('backend/api/session-live.php?id=' . $sessionId)) ?>;
const startStatus = <?= json_encode($status) ?>;
async function refresh() {
  // μην αλλάζεις τη σελίδα όσο είναι ανοιχτή μια επιβεβαίωση (αφαίρεση, τέλος)· το μεγάλο QR δεν σταματά την ενημέρωση
  if (document.querySelector('#remove-participant[open], #end-session[open]')) return;
  try {
    const response = await fetch(liveUrl, { headers: { 'X-Requested-With': 'fetch' } });
    if (!response.ok) return;
    const data = await response.json();
    // Άλλαξε η κατάσταση (ξεκίνησε, κλείδωσε, τελείωσε): πλήρης φόρτωση, γιατί αλλάζουν και τα κουμπιά
    if (data.status !== startStatus) {
      location.reload();
      return;
    }
    clock.dataset.endsAt = data.ends_at ?? '';
    document.querySelector('[data-count]').textContent = data.count;
    document.querySelector('[data-chips]').innerHTML = data.chips;
    document.querySelector('[data-rows]').innerHTML = data.rows;
    document.querySelector('[data-empty]').hidden = data.count > 0;
    document.querySelector('[data-table]').hidden = data.count === 0;
  } catch {
    // χωρίς σύνδεση για λίγο: ξαναδοκιμάζει στον επόμενο γύρο
  }
}
setInterval(refresh, 5000);
<?php endif; ?>

// Το μήνυμα (flash) φαίνεται σαν ειδοποίηση πάνω από τη μπάρα και φεύγει μόνο του
document.querySelectorAll('.page > .flash').forEach((flash) => {
  setTimeout(() => flash.classList.add('is-leaving'), 3500);
  flash.addEventListener('transitionend', () => flash.remove());
});

// Το ✕ γεμίζει το modal με το όνομα και το id (το modal το ανοίγει το data-open, main.js).
// Με ένα listener στο document: τα chips ξαναζωγραφίζονται κάθε 5", άρα τα κουμπιά αλλάζουν
document.addEventListener('click', (event) => {
  const button = event.target.closest('.session__remove');
  if (!button) return;
  document.querySelector('[data-remove-name]').textContent = button.dataset.name;
  document.querySelector('[data-remove-id]').value = button.dataset.id;
  const dialog = document.getElementById('remove-participant');
  if (!dialog.open) dialog.showModal();                 // τα νέα chips δεν τα ξέρει το main.js
});
</script>
<?php require APP_ROOT . '/backend/includes/footer.php'; ?>
