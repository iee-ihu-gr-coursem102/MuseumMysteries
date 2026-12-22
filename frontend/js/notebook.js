/* notebook.js — Σημειωματάριο του παίκτη (ΠΑ-21 · #102). Το HTML: backend/includes/notebook.php.
   Αποθηκεύει μόνο του λίγο αφού σταματήσεις να γράφεις, όταν το κλείνεις και όταν φεύγεις από τη σελίδα. */

const notebook = document.getElementById('notebook');

if (notebook) {
  const text   = notebook.querySelector('.notebook__text');
  const status = notebook.querySelector('[data-notebook-status]');
  let saved = text.value;                       // τι υπάρχει ήδη στη βάση
  let timer = null;

  const body = () => {
    const data = new FormData();
    data.append('id', notebook.dataset.case);
    data.append('text', text.value);
    return data;
  };

  async function save() {
    clearTimeout(timer);
    if (text.value === saved) return;
    const value = text.value;
    status.textContent = 'Αποθήκευση…';
    try {
      const response = await fetch(notebook.dataset.save, { method: 'POST', body: body() });
      if (!response.ok) throw new Error();
      saved = value;
      status.textContent = '✓ Αποθηκεύτηκε';
    } catch {
      status.textContent = 'Δεν αποθηκεύτηκε · ξαναδοκιμάζω…';
      timer = setTimeout(save, 3000);
    }
  }

  // Γράφεις → σώζει 0,8" αφού σταματήσεις
  text.addEventListener('input', () => {
    status.textContent = '';
    clearTimeout(timer);
    timer = setTimeout(save, 800);
  });

  // Άνοιγμα / κλείσιμο. Με ένα listener στο document: το play.js ξαναζωγραφίζει τον πίνακα
  // (refreshBoard), άρα τα κουμπιά data-notebook αλλάζουν
  document.addEventListener('click', (event) => {
    if (event.target.closest('[data-notebook]')) {
      if (notebook.open) {
        notebook.close();
      } else {
        notebook.show();                       // όχι modal: ο γρίφος μένει διαθέσιμος
        text.focus();
        text.setSelectionRange(text.value.length, text.value.length);   // ο κέρσορας στο τέλος
      }
    } else if (event.target.closest('[data-notebook-close]')) {
      notebook.close();
    }
  });
  notebook.addEventListener('close', save);
  notebook.addEventListener('keydown', (event) => { if (event.key === 'Escape') notebook.close(); });

  // Σύρσιμο από την κόκκινη κορυφή, για να μην κρύβει ό,τι θέλεις να δεις (όχι στο κινητό: εκεί είναι φύλλο κάτω).
  // Η θέση μένει για την επόμενη σελίδα του ίδιου παιχνιδιού (localStorage, αν επιτρέπεται)
  const head   = notebook.querySelector('.notebook__head');
  const mobile = window.matchMedia('(max-width: 600px)');
  const place  = (left, top) => {
    const maxLeft = window.innerWidth - notebook.offsetWidth;
    const maxTop  = window.innerHeight - notebook.offsetHeight;
    notebook.style.left   = Math.min(Math.max(0, left), Math.max(0, maxLeft)) + 'px';
    notebook.style.top    = Math.min(Math.max(0, top), Math.max(0, maxTop)) + 'px';
    notebook.style.bottom = 'auto';
  };
  try {
    const pos = JSON.parse(localStorage.getItem('notebook-pos') || 'null');
    if (pos && !mobile.matches) notebook.addEventListener('toggle', () => notebook.open && place(pos.left, pos.top), { once: true });
  } catch { /* χωρίς localStorage: η προεπιλεγμένη θέση */ }

  head.addEventListener('pointerdown', (event) => {
    if (mobile.matches || event.target.closest('button')) return;
    const box = notebook.getBoundingClientRect();
    const dx = event.clientX - box.left;
    const dy = event.clientY - box.top;
    notebook.classList.add('is-dragging');
    head.setPointerCapture(event.pointerId);
    const move = (e) => place(e.clientX - dx, e.clientY - dy);
    head.addEventListener('pointermove', move);
    head.addEventListener('pointerup', () => {
      head.removeEventListener('pointermove', move);
      notebook.classList.remove('is-dragging');
      try {
        localStorage.setItem('notebook-pos', JSON.stringify({ left: parseInt(notebook.style.left, 10), top: parseInt(notebook.style.top, 10) }));
      } catch { /* δεν πειράζει */ }
    }, { once: true });
  });

  // Φεύγει από τη σελίδα (κατηγορία, κατάλογος, κλείσιμο καρτέλας): sendBeacon, φτάνει κι αν η σελίδα κλείνει
  window.addEventListener('pagehide', () => {
    if (text.value !== saved) navigator.sendBeacon(notebook.dataset.save, body());
  });
}
