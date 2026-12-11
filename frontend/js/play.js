/**
 * Οθόνη παιχνιδιού: έλεγχος απάντησης και hints χωρίς να ξαναφορτώνει η σελίδα (#65, #66).
 * Χωρίς JavaScript η φόρμα δουλεύει κανονικά (POST → redirect).
 */

/** Ζητά ξανά τη σελίδα και αλλάζει μόνο τον πίνακα και την πρόοδο. false αν έγινε redirect (λύθηκαν όλα) */
async function refreshBoard() {
  const page = await fetch(location.href);
  if (!page.url.includes('play.php')) {
    location.href = page.url;
    return false;
  }
  const html = new DOMParser().parseFromString(await page.text(), 'text/html');
  for (const selector of ['.play', '.game__progress', '.game__hints']) {
    document.querySelector(selector).replaceWith(html.querySelector(selector));
  }
  document.querySelector('.play').classList.add('play--refresh');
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