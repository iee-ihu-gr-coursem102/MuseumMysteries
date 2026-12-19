/* game-timer.js — Χρονόμετρο και παύση της μπάρας του παιχνιδιού (#66).
   Το φορτώνει το game-header.php, άρα τρέχει σε κάθε οθόνη με $layout = 'game'. */

/**
 * Χρονόμετρο (ΠΑ-03): μετράει από τα δευτερόλεπτα της βάσης. Τελευταίο λεπτό: κόκκινο.
 * Στο όριο ξαναφορτώνει και το play.php κλείνει την προσπάθεια («Ανεξιχνίαστη»).
 */
const timer = document.getElementById('game-timer');
let interval = null;

function startTimer(seconds) {
  const limit   = Number(timer.dataset.limit);
  const started = Date.now() - seconds * 1000;          // «πότε θα είχε ξεκινήσει»

  const tick = () => {
    const now   = Math.floor((Date.now() - started) / 1000);
    const shown = Math.min(now, limit);
    timer.textContent = `${String(Math.floor(shown / 60)).padStart(2, '0')}:${String(shown % 60).padStart(2, '0')}`;
    timer.closest('.game__time').classList.toggle('game__time--low', limit - now <= 60);
    if (now >= limit) {
      clearInterval(interval);
      location.reload();
    }
  };
  clearInterval(interval);
  interval = setInterval(tick, 1000);
  tick();
}

/** Στέλνει παύση ή συνέχεια στο play.php· επιστρέφει τα δευτερόλεπτα της βάσης */
async function sendTime(action) {
  const body = new FormData();
  body.append(action, '1');                             // pause=1 ή resume=1
  body.append('page', timer.dataset.page);              // από ποιο άνοιγμα σελίδας (βλ. enter_game)
  const response = await fetch(location.href, { method: 'POST', body, headers: { 'X-Requested-With': 'fetch' } });
  return (await response.json()).seconds;
}

if (timer) {
  startTimer(Number(timer.dataset.seconds));

  // ❚❚ Παύση: σταματά ο χρόνος (στη βάση και στο ρολόι) και ανοίγει το modal
  const modal = document.getElementById('pause-modal');
  document.querySelector('.game__pause')?.addEventListener('click', async () => {
    clearInterval(interval);
    await sendTime('pause');
    modal.showModal();
  });

  // Κλείσιμο του modal: «Έξοδος» → κατάλογος· «Συνέχεια» ή Escape → ο χρόνος ξαναρχίζει
  modal?.addEventListener('close', async () => {
    if (modal.returnValue === 'exit') {
      location.href = timer.dataset.exit;
      return;
    }
    startTimer(await sendTime('resume'));
  });

  // Φεύγει από τη σελίδα (κλείνει την καρτέλα, πάει αλλού, F5): παύση.
  // sendBeacon: ο browser το στέλνει ακόμα κι αν η σελίδα κλείνει
  window.addEventListener('pagehide', () => {
    const body = new FormData();
    body.append('pause', '1');
    body.append('page', timer.dataset.page);
    navigator.sendBeacon(location.href, body);
  });
}