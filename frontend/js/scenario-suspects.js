// scenario-suspects.js — Βήμα 4: προσθήκη υπόπτου, πορτρέτα & προεπισκόπηση παράταξης
(() => {
  const grid = document.getElementById('suspects-grid');
  const stage = document.getElementById('lineup-stage');
  const addBtn = document.getElementById('add-suspect-btn');
  if (!grid || !stage) return;

  const MAX_SUSPECTS = 6;

  const syncCardsAndPreview = () => {
    const cards = Array.from(grid.querySelectorAll('.suspect-card'));
    stage.innerHTML = '';

    cards.forEach((card, idx) => {
      card.dataset.suspectIndex = String(idx);

      const nameInput = card.querySelector('.suspect-name-input');
      const select = card.querySelector('.suspect-portrait-select');
      const img = card.querySelector('.suspect-card__photo img');
      const radio = card.querySelector('input[type="radio"][name="culprit_index"]');

      if (radio) radio.value = String(idx);

      const isCulprit = Boolean(radio && radio.checked);
      card.classList.toggle('is-culprit', isCulprit);

      // Μεταφορά / δημιουργία / αφαίρεση σφραγίδας «ΔΡΑΣΤΗΣ» στην επιλεγμένη κάρτα
      let stamp = card.querySelector('.suspect-card__stamp');
      if (isCulprit) {
        if (!stamp) {
          stamp = document.createElement('span');
          stamp.className = 'stamp suspect-card__stamp';
          stamp.textContent = 'ΔΡΑΣΤΗΣ';
          card.appendChild(stamp);
        }
      } else if (stamp) {
        stamp.remove();
      }

      const selectedOpt = select && select.selectedOptions ? select.selectedOptions[0] : null;
      const src = (selectedOpt && selectedOpt.dataset.src) || '';
      const photoBox = card.querySelector('.suspect-card__photo');

      if (img) {
         if (src) {
           img.src = src;
           photoBox?.classList.remove('is-empty');
         } else {
           img.removeAttribute('src');
           photoBox?.classList.add('is-empty');
         }
      }

      const li = document.createElement('li');
      li.innerHTML = `
        <span class="lineup__suspect${isCulprit ? ' is-culprit' : ''}">
             <span class="lineup__figure">
                <img src="${src.replace(/\.svg$/, '-full.svg')}" alt="">
            <span class="lineup__number">${idx + 1}</span>
        </span>
        <span class="lineup__name"></span>
        </span>`;
      li.querySelector('.lineup__name').textContent = nameInput?.value.trim() || `Ύποπτος ${idx + 1}`;   // textContent: όχι HTML από το input
      stage.appendChild(li);
        avatar.alt = '';
        avatar.addEventListener('error', () => {
          avatar.remove();
          slot.classList.add('is-silhouette');
        }, { once: true });
        slot.appendChild(avatar);
      } else {
        slot.classList.add('is-silhouette');
        const silhouette = document.createElement('span');
        silhouette.className = 'lineup-slot__silhouette';
        silhouette.setAttribute('aria-hidden', 'true');
        slot.appendChild(silhouette);
      }

      stage.appendChild(slot);
    });

    if (addBtn) {
      addBtn.disabled = cards.length >= MAX_SUSPECTS;
    }
  };

  grid.addEventListener('input', syncCardsAndPreview);
  grid.addEventListener('change', syncCardsAndPreview);

  if (addBtn) {
    addBtn.addEventListener('click', () => {
      const cards = grid.querySelectorAll('.suspect-card');
      if (!cards.length || cards.length >= MAX_SUSPECTS) return;

      const idx = cards.length;
      const clone = cards[0].cloneNode(true);

      clone.classList.remove('is-culprit');
      clone.querySelector('.suspect-card__stamp')?.remove();

      clone.querySelectorAll('label').forEach((lbl) => {
        if (lbl.htmlFor) lbl.htmlFor = lbl.htmlFor.replace(/-\d+$/, '-' + idx);
      });

      clone.querySelectorAll('input, select, textarea').forEach((el) => {
        if (el.id) el.id = el.id.replace(/-\d+$/, '-' + idx);
        if (el.name) el.name = el.name.replace(/suspects\[\d+\]/, 'suspects[' + idx + ']');

        if (el.tagName === 'TEXTAREA') {
          el.value = '';
        } else if (el.tagName === 'SELECT') {
          el.selectedIndex = 0;
        } else if (el.type === 'radio') {
          el.value = String(idx);
          el.checked = false;
        } else if (el.type === 'text') {
          el.value = '';
        }
      });

      grid.appendChild(clone);
      syncCardsAndPreview();
    });
  }

  syncCardsAndPreview();
})();