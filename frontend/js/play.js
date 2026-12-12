/**
 * Οθόνη παιχνιδιού: έλεγχος απάντησης και hints χωρίς να ξαναφορτώνει η σελίδα (#65, #66).
 * Χωρίς JavaScript η φόρμα δουλεύει κανονικά (POST → redirect).
 */

/**
 * Ζητά ξανά τη σελίδα και αλλάζει μόνο τα κομμάτια που δίνουμε (προεπιλογή: πίνακας, πρόοδος, βοήθειες, πόντοι).
 * false αν έγινε redirect (λύθηκαν όλα)
 */
async function refreshBoard(selectors = ['.play', '.game__progress', '.game__hints', '.game__points']) {
  const page = await fetch(location.href);
  if (!page.url.includes('play.php')) {
    location.href = page.url;
    return false;
  }
  const html = new DOMParser().parseFromString(await page.text(), 'text/html');
  const before = Number(document.querySelector('.game__points').dataset.points);
  for (const selector of selectors) {
    document.querySelector(selector).replaceWith(html.querySelector(selector));
  }
  const box  = document.querySelector('.game__points');
  const diff = Number(box.dataset.points) - before;
  if (diff !== 0 && !box.querySelector('.game__practice')) {
    box.insertAdjacentHTML('beforeend',
      `<span class="game__points-change ${diff > 0 ? 'is-up' : 'is-down'}" aria-hidden="true">${diff > 0 ? '+' : '−'}${Math.abs(diff)}</span>`);
  }
  if (selectors.includes('.play')) {
    document.querySelector('.play').classList.add('play--refresh');
  }
  return true;
}

document.addEventListener('submit', async (event) => {
  const form = event.target.closest('.puzzle__form');
  if (!form) return;
  event.preventDefault();

  // «Ζήτα hint»: στέλνουμε τη φόρμα μαζί με το κουμπί (name="hint") και ανανεώνουμε
  if (event.submitter?.name === 'hint') {
    await fetch(location.href, {
      method: 'POST',
      body: new FormData(form, event.submitter),               // μαζί με το κουμπί που πατήθηκε
      headers: { 'X-Requested-With': 'fetch' },
    });
    await refreshBoard();
    return;
  }

  const puzzle   = form.closest('.puzzle');
  const feedback = puzzle.querySelector('.puzzle__feedback');
  const input    = form.querySelector('#answer');

  // Η ίδια αποστολή με τη φόρμα, στο παρασκήνιο. Η κεφαλίδα λέει στο play.php «θέλω JSON»
  const response = await fetch(location.href, {
    method: 'POST',
    body: new FormData(form),
    headers: { 'X-Requested-With': 'fetch' },
  });
  const result = await response.json();               // { ok: true/false, message: "…" }

  feedback.textContent = result.message;

  if (!result.ok) {
    // Λάθος: το πεδίο κουνιέται. remove → offsetWidth → add: ξεκινά το animation από την αρχή,
    // αλλιώς θα έπαιζε μόνο την πρώτη φορά
    puzzle.classList.remove('puzzle--wrong');
    void puzzle.offsetWidth;
    puzzle.classList.add('puzzle--wrong');
    input.select();                                     // έτοιμο για νέα προσπάθεια
    await refreshBoard(['.game__points']);              // μόνο οι πόντοι: −10
    return;
  }

  // Σωστό: πράσινο και σφραγίδα «ΛΥΘΗΚΕ»
  puzzle.classList.add('puzzle--solved');
  puzzle.insertAdjacentHTML('beforeend',
    '<span class="stamp stamp--green stamp--double puzzle__stamp motion-stamp">Λύθηκε</span>');

  await new Promise((resolve) => setTimeout(resolve, 1200));   // να προλάβει να φανεί η σφραγίδα

  if (await refreshBoard()) {
    const solved = document.querySelectorAll('.evidence--solved');
    solved[solved.length - 1]?.classList.add('evidence--just-solved');   // η σφραγίδα μόνο στο νέο
  }
});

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
    navigator.sendBeacon(location.href, body);
  });
}