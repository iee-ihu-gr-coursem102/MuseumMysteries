/**
 * Αυτόματη αποθήκευση προχείρου (~2") για τις φόρμες του editor σεναρίων (Issue #186).
 * Διαδρομή: frontend/js/scenario-autosave.js
 *
 * Βασικές λειτουργίες:
 * - Περιμένει 2 δευτερόλεπτα αδράνειας (debounce) μετά από αλλαγή πεδίου πριν στείλει αίτημα.
 * - Ακυρώνει προηγούμενο εκκρεμές αίτημα (AbortController) ώστε να μη γράφονται παλιές αλλαγές.
 * - Στο πρώτο autosave νέου σεναρίου ενημερώνει το action/URL με ?id= ώστε να μη γίνονται διπλά INSERT.
 * - Ενημερώνει την ένδειξη κατάστασης (π.χ. «Αποθήκευση…», «✓ Αποθηκεύτηκε HH:MM»).
 */
(() => {
  // Εντοπίζουμε τη φόρμα του editor (προτιμάμε ρητό data attribute αν υπάρχει)
  const form =
    document.querySelector('[data-autosave-form]') ||
    document.querySelector('form.scenario-form');
  if (!form) return;

  // Τρέχον endpoint αποθήκευσης (ενημερώνεται αν ο server επιστρέψει νέο id)
  let endpoint = form.dataset.autosaveUrl || form.getAttribute('action') || '';

  // Στοιχείο που δείχνει την κατάσταση αποθήκευσης στην μπάρα του editor
  const statusEl =
    document.querySelector('[data-autosave-status]') ||
    document.querySelector('.scenario-editor__saved');

  // Χρόνος αναμονής (debounce) σε ms πριν εκτελεστεί η αυτόματη αποθήκευση
  const DEBOUNCE_MS = 2000;

  let timerId = null;                      // ID του ενεργού setTimeout για το debounce
  let activeController = null;             // Controller για ακύρωση προηγούμενου fetch
  let isDirty = false;                     // Αν υπάρχουν αλλαγές που δεν έχουν σταλεί ακόμη
  let lastSnapshot = serializeForm(form);  // Τελευταίο «στιγμιότυπο» δεδομένων

  /**
   * Μετατρέπει τα πεδία της φόρμας σε σταθερό string σύγκρισης,
   * ώστε να καταλαβαίνουμε αν άλλαξε όντως κάτι (και για αρχεία κρατάμε το όνομα).
   */
  function serializeForm(f) {
    const data = new FormData(f);
    return new URLSearchParams(
      [...data.entries()].map(([k, v]) => [k, typeof v === 'string' ? v : v.name])
    ).toString();
  }

  /**
   * Ενημερώνει το κείμενο και το data-state της ένδειξης αποθήκευσης.
   */
  function setStatus(text, state = 'idle') {
    if (!statusEl) return;
    statusEl.hidden = false;
    statusEl.textContent = text;
    statusEl.dataset.state = state;
  }

  /**
   * Μορφοποιεί την τρέχουσα ώρα σε ΩΩ:ΛΛ για το μήνυμα επιτυχίας.
   */
  function formatTime(date = new Date()) {
    return date.toLocaleTimeString('el-GR', {
      hour: '2-digit',
      minute: '2-digit',
    });
  }

  /**
   * Ενημερώνει το action της φόρμας, το data-autosave-url και το URL του browser
   * όταν ένα νέο πρόχειρο αποκτήσει ID από τον server.
   */
  function applyScenarioId(newId) {
    const idNum = Number(newId);
    if (!Number.isInteger(idNum) || idNum <= 0) return;

    const baseEndpoint = (endpoint || window.location.pathname).split('?')[0];
    const nextUrl = `${baseEndpoint}?id=${encodeURIComponent(String(idNum))}`;

    endpoint = nextUrl;
    form.setAttribute('action', nextUrl);
    form.dataset.autosaveUrl = nextUrl;

    if (window.history && typeof window.history.replaceState === 'function') {
      const currentUrl = new URL(window.location.href);
      currentUrl.searchParams.set('id', String(idNum));
      window.history.replaceState(null, '', currentUrl.toString());
    }
  }

  /**
   * Στέλνει το πρόχειρο στον server μέσω POST (με αποφυγή παράλληλων αιτημάτων).
   */
  async function saveDraft() {
    if (!endpoint || !isDirty) return;

    // Αν τρέχει ήδη προηγούμενο αίτημα, το ακυρώνουμε
    if (activeController) {
      activeController.abort();
    }
    activeController = new AbortController();

    const snapshotAtSend = serializeForm(form);
    const body = new FormData(form);
    body.set('autosave', '1'); // Σημαία για το backend ώστε να μην κάνει flash/redirect

    setStatus('Αποθήκευση…', 'saving');

    try {
      const res = await fetch(endpoint, {
        method: 'POST',
        body,
        credentials: 'same-origin', // Στέλνει cookie συνεδρίας (session / CSRF)
        headers: {
          'X-Requested-With': 'XMLHttpRequest',
          Accept: 'application/json',
        },
        signal: activeController.signal,
      });

      if (!res.ok) {
        throw new Error(`HTTP ${res.status}`);
      }

      // Αν ο server επιστρέψει JSON με νέο id (πρώτο autosave σε νέο σενάριο), το κλειδώνουμε
      const contentType = res.headers.get('content-type') || '';
      if (res.status !== 204 && contentType.includes('application/json')) {
        const payload = await res.json();
        if (payload && payload.id) {
          applyScenarioId(payload.id);
        }
      }

      // Ελέγχουμε αν ο χρήστης έγραψε κάτι νέο όσο έτρεχε το fetch
      const currentSnapshot = serializeForm(form);
      isDirty = currentSnapshot !== snapshotAtSend;
      lastSnapshot = snapshotAtSend;

      setStatus(
        isDirty ? 'Υπάρχουν αλλαγές…' : `✓ Αποθηκεύτηκε ${formatTime()}`,
        isDirty ? 'dirty' : 'saved'
      );
    } catch (err) {
      // Η σκόπιμη ακύρωση (π.χ. νέο πληκτρολόγημα ή submit) δεν είναι σφάλμα χρήστη
      if (err.name === 'AbortError') return;
      setStatus('Σφάλμα αυτόματης αποθήκευσης', 'error');
    } finally {
      activeController = null;
    }
  }

  /**
   * Προγραμματίζει την αποθήκευση μετά από DEBOUNCE_MS (2 δευτερόλεπτα).
   */
  function scheduleAutosave() {
    const nowSnapshot = serializeForm(form);
    if (nowSnapshot === lastSnapshot) return;

    isDirty = true;
    setStatus('Μη αποθηκευμένες αλλαγές', 'dirty');

    clearTimeout(timerId);
    timerId = setTimeout(saveDraft, DEBOUNCE_MS);
  }

  // Ακούμε αλλαγές τόσο κατά την πληκτρολόγηση όσο και σε select/checkbox/radio
  form.addEventListener('input', scheduleAutosave);
  form.addEventListener('change', scheduleAutosave);

  // Στην κανονική υποβολή (Αποθήκευση / Επόμενο) ακυρώνουμε το autosave για να μη γίνει διπλό POST
  form.addEventListener('submit', () => {
    clearTimeout(timerId);
    if (activeController) activeController.abort();
    isDirty = false;
  });

  // Προειδοποίηση αν ο χρήστης πάει να κλείσει/φύγει ενώ υπάρχουν αλλαγές που δεν στάλθηκαν
  window.addEventListener('beforeunload', (e) => {
    if (!isDirty) return;
    e.preventDefault();
    e.returnValue = '';
  });
})();