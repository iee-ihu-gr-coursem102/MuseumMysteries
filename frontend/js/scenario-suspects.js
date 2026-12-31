// scenario-suspects.js — Βήμα 4: προσθήκη υπόπτου, πορτρέτα & προεπισκόπηση παράταξης
(() => {
  const grid = document.getElementById('suspects-grid');
  const stage = document.getElementById('lineup-stage');
  const addBtn = document.getElementById('add-suspect-btn');
  if (!grid || !stage) return;
  
  const MIN_SUSPECTS = 3;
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

      const stampHost = photoBox || card;
      card.querySelectorAll('.suspect-card__stamp').forEach((el) => {
        if (!isCulprit || el.parentElement !== stampHost) el.remove();
      });
      if (isCulprit && !stampHost.querySelector('.suspect-card__stamp')) {
        const stamp = document.createElement('span');
        stamp.className = 'stamp suspect-card__stamp';
        stamp.textContent = 'ΔΡΑΣΤΗΣ';
        stampHost.appendChild(stamp);
      }


      const li = document.createElement('li');
      const fullSrc = src ? src.replace(/\.svg$/i, '-full.svg') : '';
      li.innerHTML = `
        <span class="lineup__suspect${isCulprit ? ' is-culprit' : ''}">
             <span class="lineup__figure">
                <img alt="">
            <span class="lineup__number">${idx + 1}</span>
        </span>
        <span class="lineup__name"></span>
        </span>`;
      li.querySelector('.lineup__name').textContent = nameInput?.value.trim() || `Ύποπτος ${idx + 1}`;   // textContent: όχι HTML από το input
      const previewImg = li.querySelector('img');
      if (src) {
        previewImg.src = fullSrc;
        previewImg.addEventListener('error', () => {
          if (previewImg.dataset.fallbackDone) {
            previewImg.remove();
            return;
          }
          previewImg.dataset.fallbackDone = '1';
          previewImg.src = src;
        }, { once: true });
      } else {
        previewImg.remove();
      }
      stage.appendChild(li);
        
    });
    
    const lineup = stage.closest('.lineup');
    if (lineup) {
      const count = Math.max(stage.children.length, 1);
      const namePad = count > 4 ? 2 : 14;
      const perSuspect = (lineup.clientWidth - 20 - (count - 1) * 6) / count - namePad;
      const figH = Math.max(70, Math.min(150, Math.floor(perSuspect * 300 / 120)));
      lineup.style.setProperty('--fig-h', figH + 'px');
      lineup.style.setProperty('--name-pad', namePad + 'px');
      lineup.classList.toggle('lineup--small', figH < 120);
    }


    if (addBtn) {
      addBtn.disabled = cards.length >= MAX_SUSPECTS;
    }
  };

  grid.addEventListener('input', syncCardsAndPreview);
  grid.addEventListener('change', syncCardsAndPreview);
  grid.addEventListener('click', (e) => {
    const btn = e.target.closest('.suspect-card__remove');
    if (!btn) return;
    const cards = grid.querySelectorAll('.suspect-card');
    if (cards.length <= MIN_SUSPECTS) return;
    const card = btn.closest('.suspect-card');
    if (!card) return;
    const wasCulprit = Boolean(card.querySelector('input[type="radio"][name="culprit_index"]')?.checked);
    card.remove();
    if (wasCulprit) {
      const firstRadio = grid.querySelector('.suspect-card input[type="radio"][name="culprit_index"]');
      if (firstRadio) firstRadio.checked = true;
    }
    syncCardsAndPreview();
  });

  

  if (addBtn) {
    addBtn.addEventListener('click', () => {
      const cards = Array.from(grid.querySelectorAll('.suspect-card'));
      if (!cards.length || cards.length >= MAX_SUSPECTS) return;

      const idx = Math.max(-1, ...cards.map((c) => Number(c.dataset.suspectIndex))) + 1;
      const clone = cards[0].cloneNode(true);

      clone.dataset.suspectIndex = String(idx);
      clone.classList.remove('is-culprit');
      clone.querySelectorAll('.suspect-card__stamp').forEach((el) => el.remove());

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
        } else if (el.type === 'hidden') {
          el.remove();
        } else if (el.type === 'text') {
          el.value = '';
        }
      });

      grid.appendChild(clone);
      
      syncCardsAndPreview();
    });
  }
  
  window.addEventListener('resize', syncCardsAndPreview);
  syncCardsAndPreview();
})();