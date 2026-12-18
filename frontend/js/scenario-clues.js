// scenario-clues.js — Βήμα 3 οδηγού σεναρίου: εναλλαγή θέσεων, προσθήκη (έως 6), drag/click & αναζήτηση
(() => {
  const slotsContainer = document.getElementById('clues-slots');
  const editorsContainer = document.getElementById('clue-editors');
  const addBtn = document.getElementById('add-clue-btn');
  const countLabel = document.getElementById('clues-count-label');
  const searchInput = document.getElementById('archive-search');
  const urlInput = document.getElementById('clue-europeana-url');
  const presets = document.querySelectorAll('#archive-presets .archive-card');

  if (!slotsContainer || !editorsContainer) return;

  let activeIndex = 0;

  const getClueCount = () => editorsContainer.querySelectorAll('[data-clue-panel]').length;

  const updateCountLabel = () => {
    if (countLabel) {
      countLabel.textContent = `${getClueCount()} από 3–6`;
    }
    if (addBtn) {
      addBtn.disabled = getClueCount() >= 6;
    }
  };
  
  const syncUrlBox = () => {
    if (!urlInput) return;
    const panelUrl = editorsContainer.querySelector(`#clue-url-${activeIndex}`);
    urlInput.value = panelUrl ? panelUrl.value : '';
  };

  const selectClue = (index) => {
    const total = getClueCount();
    if (index < 0 || index >= total) return;
    activeIndex = index;

    slotsContainer.querySelectorAll('[data-clue-index]').forEach((btn) => {
      const idx = Number(btn.dataset.clueIndex);
      const isAct = idx === activeIndex;
      btn.classList.toggle('is-active', isAct);
      btn.setAttribute('aria-selected', isAct ? 'true' : 'false');
    });

    editorsContainer.querySelectorAll('[data-clue-panel]').forEach((panel) => {
      const idx = Number(panel.dataset.cluePanel);
      panel.classList.toggle('is-hidden', idx !== activeIndex);
    });

    syncUrlBox();
  };

  const applyPresetToClue = (targetIdx, titleText) => {
    const panelTitle = editorsContainer.querySelector(`#clue-title-${targetIdx}`);
    if (panelTitle) {
      panelTitle.value = titleText;
      panelTitle.dispatchEvent(new Event('input', { bubbles: true }));
    }
    selectClue(targetIdx);
  };

  slotsContainer.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-clue-index]');
    if (!btn) return;
    selectClue(Number(btn.dataset.clueIndex));
  });

  slotsContainer.addEventListener('dragover', (e) => {
    const btn = e.target.closest('[data-clue-index]');
    if (!btn) return;
    e.preventDefault();
    btn.classList.add('is-drag-over');
  });

  slotsContainer.addEventListener('dragleave', (e) => {
    const btn = e.target.closest('[data-clue-index]');
    if (!btn) return;
    btn.classList.remove('is-drag-over');
  });

  slotsContainer.addEventListener('drop', (e) => {
    const btn = e.target.closest('[data-clue-index]');
    if (!btn) return;
    e.preventDefault();
    btn.classList.remove('is-drag-over');
    const droppedTitle = e.dataTransfer ? e.dataTransfer.getData('text/plain') : '';
    if (droppedTitle) {
      applyPresetToClue(Number(btn.dataset.clueIndex), droppedTitle);
    }
  });

  editorsContainer.addEventListener('input', (e) => {
    const input = e.target;
    if (input.classList.contains('clue-title-input')) {
      const idx = Number(input.dataset.clueIdx);
      const val = input.value.trim() || `Στοιχείο ${idx + 1}`;
      const slotName = slotsContainer.querySelector(`[data-slot-wrap="${idx}"] .clue-slot__name`);
      const headingName = editorsContainer.querySelector(`[data-clue-heading-title="${idx}"]`);
      if (slotName) slotName.textContent = val;
      if (headingName) headingName.textContent = val;
    }
    if (input.classList.contains('clue-url-input') && Number(input.dataset.clueIdx) === activeIndex) {
      syncUrlBox();
    }
  });

  if (urlInput) {
    urlInput.addEventListener('input', () => {
      const panelUrl = editorsContainer.querySelector(`#clue-url-${activeIndex}`);
      if (panelUrl) panelUrl.value = urlInput.value;
    });
  }

  presets.forEach((btn) => {
    btn.addEventListener('click', () => {
      const presetTitle = btn.dataset.presetTitle || '';
      if (presetTitle) {
        applyPresetToClue(activeIndex, presetTitle);
      }
    });

    btn.addEventListener('dragstart', (e) => {
      const presetTitle = btn.dataset.presetTitle || '';
      if (e.dataTransfer && presetTitle) {
        e.dataTransfer.setData('text/plain', presetTitle);
      }
    });
  });

  if (searchInput) {
    const filterPresets = () => {
      const q = searchInput.value.trim().toLowerCase();
      presets.forEach((btn) => {
        const text = `${btn.textContent || ''} ${btn.dataset.presetTitle || ''}`.toLowerCase();
        btn.classList.toggle('is-hidden', q !== '' && !text.includes(q));
      });
    };
    searchInput.addEventListener('input', filterPresets);
  }

  if (addBtn) {
    addBtn.addEventListener('click', () => {
      const currentTotal = getClueCount();
      if (currentTotal >= 6) return;

      const idx = currentTotal;
      const defaultTitle = `Στοιχείο ${idx + 1}`;

      const wrap = document.createElement('div');
      wrap.className = 'clue-slot-item';
      wrap.dataset.slotWrap = String(idx);
      wrap.innerHTML = `
        <button type="button"
                class="clue-slot"
                data-clue-index="${idx}"
                role="tab"
                aria-selected="false">
          <span class="clue-slot__box" aria-hidden="true"></span>
        </button>
        <span class="clue-slot__label">
          <span class="clue-slot__num">${idx + 1}.</span>
          <span class="clue-slot__name">${defaultTitle}</span>
        </span>
      `;
      slotsContainer.appendChild(wrap);







  })();
