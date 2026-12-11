/**
 * Οθόνη παιχνιδιού: έλεγχος απάντησης χωρίς να ξαναφορτώνει η σελίδα (#65).
 * Χωρίς JavaScript η φόρμα δουλεύει κανονικά (POST → redirect).
 */
document.addEventListener('submit', async (event) => {
  const form = event.target.closest('.puzzle__form');
  if (!form || event.submitter?.name === 'hint') return;   // το κουμπί hint μένει όπως είναι (#66)
  event.preventDefault();                                  // σταμάτα την κανονική αποστολή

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

  // Νέα κατάσταση: ζητάμε ξανά τη σελίδα στο παρασκήνιο
  const page = await fetch(location.href);
  if (!page.url.includes('play.php')) {                 // λύθηκαν όλα → το play.php έκανε redirect στην κατηγορία
    location.href = page.url;
    return;
  }

  // ... και αλλάζουμε μόνο τον πίνακα και την πρόοδο στη μπάρα (όχι το χρονόμετρο)
  const html = new DOMParser().parseFromString(await page.text(), 'text/html');
  for (const selector of ['.play', '.game__progress', '.game__hints']) {
    document.querySelector(selector).replaceWith(html.querySelector(selector));
  }

  // Χωρίς αυτό ξαναπαίζουν όλα τα animation εισόδου (καρφώματα, ύποπτοι) και μοιάζει με ανανέωση.
  // Η σφραγίδα «ΛΥΘΗΚΕ» πέφτει μόνο στο στοιχείο που μόλις λύθηκε (το τελευταίο λυμένο)
  const board  = document.querySelector('.play');
  const solved = board.querySelectorAll('.evidence--solved');
  board.classList.add('play--refresh');
  solved[solved.length - 1]?.classList.add('evidence--just-solved');
});