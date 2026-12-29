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

      const selectedOpt = select && select.selectedOptions ? select.selectedOptions[0] : null;
      const src = (selectedOpt && selectedOpt.dataset.src) || (img && img.getAttribute('src')) || '';
      if (img && src && img.getAttribute('src') !== src) {
        img.src = src;
      }

      const slot = document.createElement('div');
      slot.className = 'lineup-slot' + (isCulprit ? ' is-culprit' : '');

      if (src) {
        const avatar = document.createElement('img');
        avatar.src = src;
        avatar.alt = '';
        slot.appendChild(avatar);
      }

      const num = document.createElement('span');
      num.textContent = String(idx + 1);
      slot.appendChild(num);

      const labelText = nameInput ? nameInput.value.trim() : '';
      if (labelText) {
        const label = document.createElement('small');
        label.textContent = labelText;
        slot.appendChild(label);
      }

      stage.appendChild(slot);
    });

    if (addBtn) {
      addBtn.disabled = cards.length >= MAX_SUSPECTS;
    }
  };