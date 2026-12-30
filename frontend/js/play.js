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

  // Escape room: τα κελιά αδειάζουν και ο κέρσορας γυρνά στο πρώτο
  form.querySelectorAll('.code-cell').forEach((c) => { c.value = ''; });
  form.querySelector('.code-cell')?.focus();

  lockWait(form.querySelector('.escape-keypad__submit'), result.wait);

  // Escape room: το λουκέτο έσπασε → λίγο να διαβαστεί το μήνυμα και πάμε στο «Έμεινες κλειδωμένος»
  if (result.redirect) {
    puzzle.classList.add('puzzle--broken');
    setTimeout(() => { location.href = result.redirect; }, 1600);
    return;
  }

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
  const stampText = puzzle.classList.contains('escape-keypad') ? 'Άνοιξε!' : 'Λύθηκε';
  puzzle.insertAdjacentHTML('beforeend',
    `<span class="stamp stamp--green stamp--double puzzle__stamp motion-stamp">${stampText}</span>`);

  await new Promise((resolve) => setTimeout(resolve, 1200));   // να προλάβει να φανεί η σφραγίδα

  if (await refreshBoard()) {
    const solved = document.querySelectorAll('.evidence--solved');
    solved[solved.length - 1]?.classList.add('evidence--just-solved');   // η σφραγίδα μόνο στο νέο
  }
});

/* Escape room: κελί προς κελί. Γράφεις → πάει στο επόμενο · Backspace σε άδειο → πίσω ·
   επικόλληση → μοιράζεται στα κελιά. Ο έλεγχος γίνεται μόνο με το «Ξεκλείδωσε» (όχι αυτόματα).
   Ακροατές στο document, γιατί ο πίνακας αλλάζει μετά από κάθε λουκέτο */
function syncCode(cell) {
  const form  = cell.closest('form');
  const cells = [...form.querySelectorAll('.code-cell')];
  const code  = cells.map((c) => c.value).join('');
  form.querySelector('#answer').value = code;
}

/* Escape room: μετά από 3 λάθη το λουκέτο μπλοκάρει. Το κουμπί μετράει αντίστροφα και ξανανοίγει */
function lockWait(button, seconds) {
  if (!button || !seconds) return;
  const label = button.dataset.label ?? button.textContent;
  button.dataset.label = label;
  button.disabled = true;
  let left = seconds;
  const tick = () => {
    if (!button.isConnected) return;                            // άλλαξε ο πίνακας
    if (left <= 0) { button.disabled = false; button.textContent = label; return; }
    button.textContent = `Μπλοκαρισμένο · ${left--}''`;
    setTimeout(tick, 1000);
  };
  tick();
}
lockWait(document.querySelector('.escape-keypad__submit[data-wait]'),
         Number(document.querySelector('.escape-keypad__submit[data-wait]')?.dataset.wait));

document.addEventListener('input', (event) => {
  const cell = event.target.closest('.code-cell');
  if (!cell) return;
  cell.value = cell.value.slice(-1).toUpperCase();
  if (cell.value) cell.nextElementSibling?.focus();
  syncCode(cell);
});

document.addEventListener('keydown', (event) => {
  const cell = event.target.closest('.code-cell');
  if (cell && event.key === 'Backspace' && !cell.value) cell.previousElementSibling?.focus();
});

document.addEventListener('paste', (event) => {
  const cell = event.target.closest('.code-cell');
  if (!cell) return;
  event.preventDefault();
  const chars = [...event.clipboardData.getData('text').trim().toUpperCase()];
  let c = cell;
  for (const ch of chars) { if (!c) break; c.value = ch; c = c.nextElementSibling; }
  (c ?? cell).focus();
  syncCode(cell);
});
/* Escape room: το πληκτρολόγιο γράφει στο επόμενο άδειο κελί · ⌫ σβήνει το τελευταίο · C τα αδειάζει */
document.addEventListener('click', (event) => {
  const key = event.target.closest('.escape-numpad__key');
  if (!key) return;
  const cells = [...key.closest('form').querySelectorAll('.code-cell')];
  if (key.dataset.digit !== undefined) {
    const empty = cells.find((c) => !c.value);
    if (!empty) return;
    empty.value = key.dataset.digit;
    empty.dispatchEvent(new Event('input', { bubbles: true }));   // → επόμενο κελί / έλεγχος (πιο πάνω)
  } else if (key.dataset.action === 'back') {
    const filled = cells.filter((c) => c.value).pop();
    if (filled) { filled.value = ''; filled.focus(); }
  } else if (key.dataset.action === 'clear') {
    cells.forEach((c) => { c.value = ''; });
    cells[0]?.focus();
  }
});

/* Escape room: «Το σημείωμα» ανοίγει την ιστορία. Ακροατής στο document, γιατί το κουμπί
   είναι μέσα στον πίνακα που αλλάζει μετά από κάθε λουκέτο */
document.addEventListener('click', (event) => {
  if (!event.target.closest('.escape-note-btn')) return;
  const dialog = document.getElementById('escape-story');
  if (dialog && !dialog.open) dialog.showModal();
});


/* Μεγέθυνση εκθέματος: το κουμπί «μεγέθυνση» (στη φωτογραφία του φόνου και στα κάδρα του escape room)
   ανοίγει το #zoom-modal με την εικόνα μεγάλη. Ακροατής στο document, γιατί τα κάδρα ξαναφτιάχνονται */
document.addEventListener('click', (event) => {
  const btn = event.target.closest('[data-zoom]');
  if (!btn) return;
  const dialog = document.getElementById('zoom-modal');
  if (!dialog) return;
  const img  = dialog.querySelector('.zoom-modal__img');
  const link = dialog.querySelector('.zoom-modal__link');
  img.src = btn.dataset.src;
  img.alt = btn.dataset.title || '';
  dialog.querySelector('.zoom-modal__title').textContent = btn.dataset.title || '';
  link.hidden = !btn.dataset.href;
  if (btn.dataset.href) link.href = btn.dataset.href;
  dialog.showModal();
});

// Κλικ έξω από την εικόνα (στο σκοτάδι) κλείνει τη μεγέθυνση
document.getElementById('zoom-modal')?.addEventListener('click', (event) => {
  if (event.target === event.currentTarget) event.currentTarget.close();
});
