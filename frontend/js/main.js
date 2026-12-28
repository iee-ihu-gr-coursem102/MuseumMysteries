// ☰ για κινητά: ανοίγει/κλείνει το #nav-panel.
// Το CSS «ακούει» το aria-expanded, οπότε εδώ αλλάζουμε μόνο αυτό.
const toggle = document.querySelector('.navbar__toggle');

if (toggle) {                                   // ο επισκέπτης δεν έχει ☰
  toggle.addEventListener('click', () => {
    const isOpen = toggle.getAttribute('aria-expanded') === 'true';
    toggle.setAttribute('aria-expanded', String(!isOpen));
  });

  // Escape: κλείνει το μενού και γυρίζει την εστίαση στο ☰
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') {
      toggle.setAttribute('aria-expanded', 'false');
      toggle.focus();
    }
  });
}

// «Γύρισε τη συσκευή»: το «Συνέχεια έτσι κι αλλιώς» το κρύβει για όλη την επίσκεψη
// (sessionStorage: σβήνει όταν κλείσει η καρτέλα)
const skipRotate = document.querySelector('.rotate-hint__skip');

try {
  if (sessionStorage.getItem('rotate-dismissed')) {
    document.documentElement.classList.add('rotate-dismissed');
  }
} catch (e) { /* χωρίς storage: απλώς ξαναεμφανίζεται */ }

if (skipRotate) {
  skipRotate.addEventListener('click', () => {
    document.documentElement.classList.add('rotate-dismissed');
    try { sessionStorage.setItem('rotate-dismissed', '1'); } catch (e) {}
  });
}

// Modal: κάθε κουμπί με data-open="κάποιο-id" ανοίγει το <dialog> με αυτό το id
document.querySelectorAll('[data-open]').forEach((btn) => {
  btn.addEventListener('click', () => {
    const dialog = document.getElementById(btn.dataset.open);   // data-open="sg-modal" → dataset.open
    dialog?.showModal();                                          // ?. : αν δεν βρεθεί, δεν σκάει
  });
});

// Στο κινητό: τα <details data-mobile-closed> («Πώς παίζεται», «Κορυφαίοι») ξεκινούν κλειστά,
// για να χωράει ο φάκελος στην οθόνη. Στον υπολογιστή μένουν ανοιχτά (έχουν open στο HTML).
// matchMedia = το ίδιο media query με το CSS, αλλά από τη JS
if (window.matchMedia('(max-width: 900px)').matches) {            // ίδιο όριο με το @media του .case-file
  document.querySelectorAll('[data-mobile-closed]').forEach((details) => {
    details.open = false;                                          // η ιδιότητα που αντιστοιχεί στο attribute open
  });
}

// Εικόνα που δεν φορτώνει (π.χ. η Europeana ή ο φορέας δεν τη δίνουν προσωρινά): αντί για σπασμένο εικονίδιο,
// η ουδέτερη «Χωρίς εικόνα» (#184). Μία φορά ανά εικόνα, για να μη γίνει βρόχος.
(() => {
  const script = document.querySelector('script[src*="frontend/js/main.js"]');
  if (!script) return;
  const fallback = script.src.replace(/frontend\/js\/main\.js.*$/, 'frontend/img/no-image.svg');

  const useFallback = (img) => {
    if (img.dataset.fallback === 'done' || img.src === fallback) return;
    img.dataset.fallback = 'done';
    img.src = fallback;
  };

  // Όσες απέτυχαν μετά το φόρτωμα του script
  document.addEventListener('error', (event) => {
    if (event.target instanceof HTMLImageElement) useFallback(event.target);
  }, true);                                      // capture: το error των εικόνων δεν «ανεβαίνει» (bubble)

  // Όσες είχαν ήδη αποτύχει πριν τρέξει το script (defer)
  document.querySelectorAll('img').forEach((img) => {
    if (img.complete && img.naturalWidth === 0 && img.getAttribute('src')) useFallback(img);
  });
})();
