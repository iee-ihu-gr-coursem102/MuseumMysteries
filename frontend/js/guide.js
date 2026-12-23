/* guide.js — Οδηγός οθόνης (ΕΜ-24, ΕΜ-25).
   Την πρώτη φορά που ανοίγει μια οθόνη φωτίζει ένα-ένα τα βασικά της σημεία, με ένα σημείωμα δίπλα.
   Τα βήματα έρχονται από το backend/includes/guides.php (footer.php → #guide-data).
   «Το είδε» μένει στον browser (localStorage), ανά οθόνη. Το κουμπί «?» (data-guide-open) τον ξανανοίγει. */

(() => {                                          // δικό του scope: δεν «συγκρούεται» με μεταβλητές άλλων scripts
  const data = JSON.parse(document.getElementById('guide-data')?.textContent || 'null');

  if (data) {
    const seenKey = 'guide-seen:' + data.key;
    let steps = [];
    let index = 0;
    let root = null;
    let spot = null;
    let card = null;
    let lastFocus = null;

    // Φαίνεται και έχει μέγεθος (μια κρυμμένη καρτέλα στο κινητό μένει μια λεπτή λωρίδα: δεν μετράει)
  const visible = (el) => {
    if (!el || getComputedStyle(el).visibility === 'hidden') return false;
    const r = el.getBoundingClientRect();
    return r.width > 30 && r.height > 30;
  };

    const markSeen = () => { try { localStorage.setItem(seenKey, '1'); } catch { /* χωρίς localStorage: θα ξαναβγεί */ } };
    const wasSeen  = () => { try { return localStorage.getItem(seenKey) === '1'; } catch { return false; } };

    function build() {
      root = document.createElement('div');
      root.className = 'guide';
      root.innerHTML = `
        <div class="guide__spot" aria-hidden="true"></div>
        <div class="guide__card paper paper--white" role="dialog" aria-modal="true" aria-labelledby="guide-title" tabindex="-1">
          <span class="tape guide__tape" aria-hidden="true"></span>
          <p class="guide__count"></p>
          <h2 class="guide__title" id="guide-title"></h2>
          <p class="guide__text"></p>
          <div class="guide__actions">
            <button class="guide__skip" type="button" data-guide="skip">Παράλειψη</button>
            <span class="guide__nav">
              <button class="btn btn--secondary btn--sm" type="button" data-guide="prev">← Πίσω</button>
              <button class="btn btn--primary btn--sm" type="button" data-guide="next">Επόμενο →</button>
            </span>
          </div>
        </div>`;
      document.body.append(root);
      spot = root.querySelector('.guide__spot');
      card = root.querySelector('.guide__card');

      root.addEventListener('click', (event) => {
        const action = event.target.closest('[data-guide]')?.dataset.guide;
        if (action === 'next') go(index + 1);
        if (action === 'prev') go(index - 1);
        if (action === 'skip') end();
      });
    }

    // Το φωτισμένο πλαίσιο πάνω στο στοιχείο και το σημείωμα από κάτω (ή από πάνω, αν δεν χωράει)
    function place() {
      const el = steps[index]?.el;
      if (!el || !root) return;
      const r   = el.getBoundingClientRect();
      const pad = 8;
      Object.assign(spot.style, {
        top: `${r.top - pad}px`, left: `${r.left - pad}px`,
        width: `${r.width + pad * 2}px`, height: `${r.height + pad * 2}px`,
      });

      if (window.matchMedia('(max-width: 600px)').matches) {
        card.style.top = card.style.left = '';            // κινητό: σταθερά κάτω (CSS)
        return;
      }
      const cw = card.offsetWidth;
      const ch = card.offsetHeight;
      const gap = 16;
      const fitsBelow = r.bottom + pad + gap + ch <= window.innerHeight - 12;
      const fitsAbove = r.top - pad - gap - ch >= 12;
      let top;
      let left = Math.max(12, Math.min(r.left, window.innerWidth - cw - 12));
      if (fitsBelow) {
        top = r.bottom + pad + gap;                         // κάτω από το στοιχείο
      } else if (fitsAbove) {
        top = r.top - pad - gap - ch;                       // από πάνω
      } else {
        // Ψηλό στοιχείο (π.χ. όλη η στήλη): δίπλα του, όπου υπάρχει χώρος, αλλιώς πάνω του
        top = Math.max(12, Math.min(r.top, window.innerHeight - ch - 12));
        if (r.right + pad + gap + cw <= window.innerWidth - 12) left = r.right + pad + gap;
        else if (r.left - pad - gap - cw >= 12) left = r.left - pad - gap - cw;
      }
      card.style.top = `${top}px`;
      card.style.left = `${left}px`;
    }

    function go(i) {
      if (i < 0) return;
      if (i >= steps.length) { end(); return; }
      index = i;
      const step = steps[i];
      card.querySelector('.guide__count').textContent = `${i + 1} / ${steps.length}`;
      card.querySelector('.guide__title').textContent = step.title;
      card.querySelector('.guide__text').textContent = step.text;
      card.querySelector('[data-guide="prev"]').hidden = i === 0;
      card.querySelector('[data-guide="next"]').textContent = i === steps.length - 1 ? 'Τέλος ✓' : 'Επόμενο →';

      // Το στοιχείο στο κέντρο της οθόνης, και μετά το πλαίσιο πάνω του
      step.el.scrollIntoView({ block: 'center', behavior: 'smooth' });
      place();
      setTimeout(place, 350);
      card.focus({ preventScroll: true });
    }

    function start() {
      steps = data.steps
        .map((s) => ({ ...s, el: document.querySelector(s.sel) }))
        .filter((s) => visible(s.el));                   // ό,τι δεν υπάρχει σε αυτή την παραλλαγή της οθόνης, έξω
      if (!steps.length) return;
      if (!root) build();
      lastFocus = document.activeElement;
      root.hidden = false;
      document.documentElement.classList.add('is-guiding');
      go(0);
    }

    function end() {
      if (!root || root.hidden) return;
      root.hidden = true;
      document.documentElement.classList.remove('is-guiding');
      markSeen();
      lastFocus?.focus?.({ preventScroll: true });
    }

    document.addEventListener('keydown', (event) => {
      if (!root || root.hidden) return;
      if (event.key === 'Escape') { event.preventDefault(); end(); }
      if (event.key === 'ArrowRight') go(index + 1);
      if (event.key === 'ArrowLeft') go(index - 1);
    });
    window.addEventListener('resize', place);
    window.addEventListener('scroll', place, { passive: true });

    // «?» στη μπάρα: ο οδηγός ξανά, από την αρχή
    document.addEventListener('click', (event) => {
      if (event.target.closest('[data-guide-open]')) start();
    });

    // Πρώτη φορά: μόλις κλείσουν τυχόν παράθυρα της σελίδας (π.χ. η ιστορία του escape room, η είσοδος με κωδικό)
    if (!wasSeen()) {
      let tries = 0;
      const wait = setInterval(() => {
        tries += 1;
        if (!document.querySelector('dialog[open]') || tries > 120) {
          clearInterval(wait);
          if (!document.querySelector('dialog[open]')) start();
        }
      }, 500);
    }
  }
})();
