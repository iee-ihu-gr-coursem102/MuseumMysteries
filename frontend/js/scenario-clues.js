// scenario-clues.js — Βήμα 3 οδηγού σεναρίου: εναλλαγή θέσεων, προσθήκη (έως 6), drag/click & αναζήτηση
(() => {
  const slotsContainer = document.getElementById('clues-slots');
  const editorsContainer = document.getElementById('clue-editors');
  const addBtn = document.getElementById('add-clue-btn');
  const countLabel = document.getElementById('clues-count-label');
  const searchInput = document.getElementById('archive-search');
  const searchBtn = document.getElementById('archive-search-btn');
  const presetsGrid = document.getElementById('archive-presets');
  const statusEl = document.getElementById('archive-status');
  const emptyBox = document.getElementById('collection-empty');
  const collectionCountEl = document.getElementById('collection-count');
  const reloadCollectionBtn = document.getElementById('reload-collection-btn');
  const sourceTabs = Array.from(document.querySelectorAll('[data-source-tab]'));
  const europeanaControls = Array.from(document.querySelectorAll('[data-europeana-controls]'));
  const drawerBtn = document.getElementById('open-archive-drawer-btn');
  const archiveAside = document.querySelector('.clues-archive');
  const form = document.querySelector('.clues-form');
  const urlInput = document.getElementById('clue-europeana-url');
  

  if (!slotsContainer || !editorsContainer) return;

  let activeIndex = 0;
  let activeSource = 'collection';
  let collectionItems = [];
  let collectionExpanded = false;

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
    
    const syncSlotThumbnails = () => {
      slotsContainer.querySelectorAll('[data-slot-wrap]').forEach((wrap) => {
        const idx = Number(wrap.dataset.slotWrap);
        const box = wrap.querySelector('.clue-slot__box');
        const panel = editorsContainer.querySelector(`[data-clue-panel="${idx}"]`);
        const thumb = (panel?.dataset.thumb || wrap.dataset.thumb || '').trim();
        if (!box) return;

        box.innerHTML = '';
        if (!thumb) return;

        const img = document.createElement('img');
        img.src = thumb;
        img.alt = '';
        img.loading = 'lazy';
        img.className = 'clue-slot__thumb';
        img.addEventListener('error', () => { box.innerHTML = ''; }, { once: true });
        box.appendChild(img);
      });
    };


    const applyPresetToClue = (targetIdx, item) => {
    const payload = typeof item === 'string' ? { title: item } : (item || {});
    const panel = editorsContainer.querySelector(`[data-clue-panel="${targetIdx}"]`);
    const panelTitle = editorsContainer.querySelector(`#clue-title-${targetIdx}`);
    const panelUrl = editorsContainer.querySelector(`#clue-url-${targetIdx}`);

    if (payload.europeanaId && panelUrl) {
      const inputs = Array.from(editorsContainer.querySelectorAll('.clue-url-input'));
      const isDuplicate = inputs.some(
        (inp, i) => i !== targetIdx && (inp.dataset.europeanaId || inp.value.trim()) === payload.europeanaId
      );
      if (isDuplicate) {
        // #189: μήνυμα κάτω από τις κάρτες αντί για το alert() του browser
        setArchiveStatus('Προσοχή: το ίδιο έκθεμα χρησιμοποιείται ήδη σε άλλο στοιχείο.', true);
      }
      panelUrl.dataset.europeanaId = payload.europeanaId;
    }

    if (panelTitle && payload.title) {
      panelTitle.value = payload.title;
      panelTitle.dispatchEvent(new Event('input', { bubbles: true }));
    }
    if (panelUrl && payload.url) {
      panelUrl.value = payload.url;
      if (targetIdx === activeIndex) {
        syncUrlBox();
      }
    }
    if (panel && typeof payload.thumb === 'string') {
      panel.dataset.thumb = payload.thumb;
      const slotWrap = slotsContainer.querySelector(`[data-slot-wrap="${targetIdx}"]`);
      if (slotWrap) slotWrap.dataset.thumb = payload.thumb;
      syncSlotThumbnails();
    }

    if (panel) {
      const yearInp = panel.querySelector(`#clue-year-${targetIdx}`);
      const placeInp = panel.querySelector(`#clue-place-${targetIdx}`);
      const creatorInp = panel.querySelector(`#clue-creator-${targetIdx}`);
      const banner = panel.querySelector(`[data-missing-banner="${targetIdx}"]`);

      const missingYear = Boolean(payload.europeanaId) && !(payload.year || '').trim();
      const missingPlace = Boolean(payload.europeanaId) && !(payload.place || '').trim();
      const missingCreator = Boolean(payload.europeanaId) && !(payload.creator || '').trim();

      if (yearInp) {
        if (payload.year) yearInp.value = payload.year;
        yearInp.hidden = !missingYear;
      }
      if (placeInp) {
        if (payload.place) placeInp.value = payload.place;
        placeInp.hidden = !missingPlace;
      }
      if (creatorInp) {
        if (payload.creator) creatorInp.value = payload.creator;
        creatorInp.hidden = !missingCreator;
      }
      if (banner) {
        banner.hidden = !(missingYear || missingPlace || missingCreator);
      }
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
    const raw = e.dataTransfer ? e.dataTransfer.getData('application/json') : '';
    if (raw) {
      try {
        applyPresetToClue(Number(btn.dataset.clueIndex), JSON.parse(raw));
        return;
      } catch (_) {}
    }
    const droppedTitle = e.dataTransfer ? e.dataTransfer.getData('text/plain') : '';
    if (droppedTitle) {
      applyPresetToClue(Number(btn.dataset.clueIndex), { title: droppedTitle });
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

  const readCardPayload = (card) => ({
    europeanaId: card.dataset.europeanaId || '',
    title: card.dataset.presetTitle || '',
    url: card.dataset.url || '',
    thumb: card.dataset.thumb || '',
    year: card.dataset.year || '',
    place: card.dataset.place || '',
    creator: card.dataset.creator || '',
  });

    presetsGrid?.addEventListener('click', (e) => {
    const card = e.target.closest('.archive-card');
    if (!card) return;
    const payload = readCardPayload(card);
    if (payload.title || payload.url) {
      applyPresetToClue(activeIndex, payload);
      archiveAside?.classList.remove('is-open');
    }
  });

  presetsGrid?.addEventListener('dragstart', (e) => {
    const card = e.target.closest('.archive-card');
    if (!card || !e.dataTransfer) return;
    const payload = readCardPayload(card);
    e.dataTransfer.setData('text/plain', payload.title);
    e.dataTransfer.setData('application/json', JSON.stringify(payload));
  });

  const setArchiveStatus = (msg, isError = false) => {
    if (!statusEl) return;
    statusEl.textContent = msg;
    statusEl.hidden = !msg;
    statusEl.classList.toggle('is-error', isError);
  };


  const renderCards = (items) => {
    if (!presetsGrid) return;
    presetsGrid.innerHTML = '';
    const isCollection = activeSource === 'collection';
    const count = items.length;

    if (emptyBox) {
      emptyBox.hidden = !isCollection;
    }
    if (collectionCountEl && isCollection) {
      collectionCountEl.textContent = count === 0
        ? 'Η συλλογή σου είναι άδεια.'
        : `Έχεις ${count} ${count === 1 ? 'στοιχείο' : 'στοιχεία'} στη συλλογή σου.`;
    }
    if (isCollection && !collectionExpanded) {
      presetsGrid.hidden = true;
      return;
    }
    presetsGrid.hidden = false;


    items.forEach((item) => {
      const id = String(item.europeana_id || item.id || '');
      const title = String(item.title || 'Αντικείμενο');
      const year = String(item.date_text || item.year || '');
      const place = String(item.place || item.country || '');
      const creator = String(item.creator || '');
      const thumb = String(item.thumbnail_url || item.thumbnail || item.image_url || '');
      const sourceUrl = String(item.source_url || item.url || '');
      const missingMeta = Boolean(id) && (!year || !place || !creator);

      const btn = document.createElement('div');
      btn.setAttribute('role', 'button');
      btn.tabIndex = 0;
      btn.className = 'archive-card';
      btn.draggable = true;
      btn.dataset.europeanaId = id;
      btn.dataset.presetTitle = title;
      btn.dataset.url = sourceUrl;
      btn.dataset.thumb = thumb;
      btn.dataset.year = year;
      btn.dataset.place = place;
      btn.dataset.creator = creator;
      btn.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' || e.key === ' ') {
          e.preventDefault();
          btn.click();
        }
      });
      if (thumb) {
        const img = document.createElement('img');
        img.className = 'archive-card__thumb';
        img.src = thumb;
        img.alt = '';
        img.loading = 'lazy';
        img.addEventListener('error', () => {
          const placeholder = document.createElement('span');
          placeholder.className = 'archive-card__thumb';
          placeholder.setAttribute('aria-hidden', 'true');
          img.replaceWith(placeholder);
        }, { once: true });
        btn.appendChild(img);
      } else {
        const placeholder = document.createElement('span');
        placeholder.className = 'archive-card__thumb';
        placeholder.setAttribute('aria-hidden', 'true');
        btn.appendChild(placeholder);
      }

      const caption = document.createElement('span');
      caption.className = 'archive-card__caption';
      caption.textContent = title + (missingMeta ? ' ⚠️' : '');
      btn.appendChild(caption);

      if (!isCollection && id) {
        const addBtn = document.createElement('button');
        addBtn.type = 'button';
        addBtn.className = 'archive-card__save';
        addBtn.textContent = '+';
        addBtn.title = 'Προσθήκη στη συλλογή μου';
        addBtn.setAttribute('aria-label', `Προσθήκη «${title}» στη συλλογή`);

        addBtn.addEventListener('click', async (e) => {
          e.preventDefault();
          e.stopPropagation();
          if (addBtn.disabled) return;

          const endpoint = form?.dataset.collectionUrl || '/MuseumMysteries/backend/api/save-collection.php';
          addBtn.disabled = true;
          addBtn.textContent = '…';

          try {
            const res = await fetch(endpoint, {
              method: 'POST',
              headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': form?.dataset.collectionToken || '',
              },
              body: JSON.stringify({
                europeana_id: id,
                title,
                date_text: year,
                place,
                creator,
                source_url: sourceUrl,
                image_url: thumb,
              }),
            });
            if (!res.ok) throw new Error('Save failed');

            addBtn.textContent = '✓';
            addBtn.classList.add('is-saved');
            setArchiveStatus(`Προστέθηκε «${title}» στη συλλογή.`);
          } catch (_) {
            addBtn.disabled = false;
            addBtn.textContent = '+';
            setArchiveStatus('Δεν ήταν δυνατή η προσθήκη στη συλλογή.', true);
          }
        });

        btn.appendChild(addBtn);
      }


      presetsGrid.appendChild(btn);
    });
  };

  const loadSource = async (source) => {
    activeSource = source === 'europeana' ? 'europeana' : 'collection';
    sourceTabs.forEach((tab) => {
      const isAct = tab.dataset.sourceTab === activeSource;
      tab.classList.toggle('is-active', isAct);
      tab.setAttribute('aria-selected', isAct ? 'true' : 'false');
    });
    europeanaControls.forEach((el) => {
      el.hidden = activeSource !== 'europeana';
    });

    if (activeSource === 'collection') {
      const endpoint = form?.dataset.collectionUrl || '/MuseumMysteries/backend/api/save-collection.php';
      const res = await fetch(endpoint);
      if (!res.ok) return;
      const data = await res.json();
      collectionItems = Array.isArray(data.items) ? data.items : (Array.isArray(data) ? data : []);
      renderCards(collectionItems);
      return;
    }

    if (emptyBox) emptyBox.hidden = true;
    if (presetsGrid) presetsGrid.hidden = false;
    const baseUrl = form?.dataset.searchUrl || '/MuseumMysteries/backend/europeana/search.php';
    const era = document.getElementById('archive-era')?.value || 'all';
    const [yearFrom, yearTo] = era === 'all' ? ['', ''] : era.split('-');
    const params = new URLSearchParams({
      q: searchInput?.value.trim() || 'Paris 1890',
      type: document.getElementById('archive-type')?.value || '',
      year_from: yearFrom,
      year_to: yearTo,
      complete: document.getElementById('archive-full')?.checked ? '1' : '0',
    });
    const res = await fetch(`${baseUrl}?${params.toString()}`);
    if (!res.ok) return;
    const data = await res.json();
    renderCards(Array.isArray(data.items) ? data.items : (Array.isArray(data) ? data : []));
  };

  sourceTabs.forEach((tab) => {
    tab.addEventListener('click', () => loadSource(tab.dataset.sourceTab));
  });
  searchBtn?.addEventListener('click', () => loadSource('europeana'));
  searchInput?.addEventListener('keydown', (e) => {
    if (e.key === 'Enter') {
      e.preventDefault();
      loadSource('europeana');
    }
  });
  drawerBtn?.addEventListener('click', () => {
    archiveAside?.classList.toggle('is-open');
  });
  loadSource('collection');
  reloadCollectionBtn?.addEventListener('click', (e) => {
    e.preventDefault();
    activeSource = 'collection';
    collectionExpanded = !collectionExpanded;
    if (collectionItems.length > 0) {
      renderCards(collectionItems);
    } else {
      loadSource('collection');
    }
  });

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
      
      const fieldset = document.createElement('fieldset');
      fieldset.className = 'clue-editor paper paper--white is-hidden';
      fieldset.dataset.cluePanel = String(idx);
      fieldset.innerHTML = `
        <legend class="clue-editor__legend">
          Στοιχείο ${idx + 1} · <span data-clue-heading-title="${idx}">${defaultTitle}</span>
          <span class="clue-editor__tools">
            <button type="button" class="clue-editor__tool" data-move-clue="-1" aria-label="Μετακίνηση αριστερά" title="Μετακίνηση αριστερά">←</button>
            <button type="button" class="clue-editor__tool" data-move-clue="1" aria-label="Μετακίνηση δεξιά" title="Μετακίνηση δεξιά">→</button>
            <button type="button" class="clue-editor__tool clue-editor__remove" data-remove-clue="${idx}" aria-label="Διαγραφή στοιχείου ${idx + 1}" title="Διαγραφή">✕</button>
          </span>
        </legend>
        <div class="clue-year-banner" hidden data-missing-banner="${idx}">
          <span class="clue-year-banner__text">
            <span aria-hidden="true">⚠</span> Το αντικείμενο δεν έχει χρονιά στο Europeana. Συμπλήρωσέ τη:
          </span>
          <input id="clue-year-${idx}" name="clues[${idx}][year]" type="text"
                 class="input input--sm clue-year-input" value="" placeholder="1889">
        </div>
        <div class="scenario-form__grid">
          <div class="field">
            <label for="clue-title-${idx}">Τίτλος αντικειμένου</label>
            <input id="clue-title-${idx}" name="clues[${idx}][title]" type="text"
                   class="input clue-title-input" data-clue-idx="${idx}"
                   value="${defaultTitle}" placeholder="π.χ. Χάρτης του Παρισιού">
          </div>
          <div class="field">
            <label for="clue-url-${idx}">Σύνδεσμος Europeana</label>
            <input id="clue-url-${idx}" name="clues[${idx}][europeana_url]" type="text"
                   class="input clue-url-input" data-clue-idx="${idx}"
                   value="" placeholder="https://www.europeana.eu/...">
          </div>
          <div class="field scenario-form__full">
            <label for="clue-riddle-${idx}">Γρίφος (ερώτηση)</label>
            <input id="clue-riddle-${idx}" name="clues[${idx}][riddle]" type="text"
                   class="input" value="" placeholder="Σε ποια συνοικία βρίσκεται το ατελιέ στον χάρτη;">
          </div>
          <div class="field">
            <label for="clue-answer-${idx}">Σωστή απάντηση</label>
            <input id="clue-answer-${idx}" name="clues[${idx}][answer]" type="text"
                   class="input" value="" placeholder="Μονμάρτρη">
          </div>
          <div class="field scenario-form__wide">
            <label for="clue-variants-${idx}">Δεκτές και παραλλαγές</label>
            <input id="clue-variants-${idx}" name="clues[${idx}][variants]" type="text"
                   class="input" value="" placeholder="montmartre, μονμαρτη">
          </div>
          <div class="field scenario-form__full">
            <span class="field__label">Hints (έως 3)</span>
            <div class="clues-hints">
              <input name="clues[${idx}][hints][0]" type="text" class="input" value="" placeholder="Hint 1">
              <input name="clues[${idx}][hints][1]" type="text" class="input" value="" placeholder="Hint 2">
              <input name="clues[${idx}][hints][2]" type="text" class="input" value="" placeholder="+ hint">
            </div>
          </div>
          <div class="field scenario-form__full">
            <label for="clue-mystery-${idx}">Στο μυστήριο (τι αποδεικνύει το στοιχείο)</label>
            <textarea id="clue-mystery-${idx}" name="clues[${idx}][in_mystery]"
                      class="input" rows="2" placeholder="Τι αποδεικνύει αυτό το στοιχείο στην υπόθεση..."></textarea>
          </div>
        </div>
      `;
      editorsContainer.appendChild(fieldset);

      updateCountLabel();
      selectClue(idx);
    });
  }

  // Μετά από διαγραφή: οι θέσεις και τα πεδία παίρνουν ξανά αριθμούς 0, 1, 2…
  // (ids, name="clues[N][…]", data-*) ώστε να μη μένουν κενά.
  const renumber = () => {
    editorsContainer.querySelectorAll('[data-clue-panel]').forEach((panel, i) => {
      panel.dataset.cluePanel = String(i);
      panel.querySelectorAll('[name^="clues["]').forEach((el) => {
        el.name = el.name.replace(/^clues\[\d+\]/, `clues[${i}]`);
      });
      panel.querySelectorAll('[id^="clue-"]').forEach((el) => { el.id = el.id.replace(/-\d+$/, `-${i}`); });
      panel.querySelectorAll('label[for^="clue-"]').forEach((el) => { el.htmlFor = el.htmlFor.replace(/-\d+$/, `-${i}`); });
      panel.querySelectorAll('[data-clue-idx]').forEach((el) => { el.dataset.clueIdx = String(i); });
      panel.querySelectorAll('[data-clue-heading-title]').forEach((el) => { el.dataset.clueHeadingTitle = String(i); });
      panel.querySelectorAll('[data-missing-banner]').forEach((el) => { el.dataset.missingBanner = String(i); });
      const remove = panel.querySelector('[data-remove-clue]');
      if (remove) {
        remove.dataset.removeClue = String(i);
        remove.setAttribute('aria-label', `Διαγραφή στοιχείου ${i + 1}`);
      }
      const legend = panel.querySelector('.clue-editor__legend');
      if (legend && legend.firstChild && legend.firstChild.nodeType === Node.TEXT_NODE) {
        legend.firstChild.textContent = legend.firstChild.textContent.replace(/Στοιχείο \d+/, `Στοιχείο ${i + 1}`);
      }
    });
    slotsContainer.querySelectorAll('[data-slot-wrap]').forEach((wrap, i) => {
      wrap.dataset.slotWrap = String(i);
      const btn = wrap.querySelector('[data-clue-index]');
      if (btn) btn.dataset.clueIndex = String(i);
      const num = wrap.querySelector('.clue-slot__num');
      if (num) num.textContent = `${i + 1}.`;
    });
    syncSlotThumbnails();
  };

  // ✕ μόνο όταν υπάρχουν περισσότερα από 3 στοιχεία (το ελάχιστο)
  const updateRemoveButtons = () => {
    const canRemove = getClueCount() > 3;
    editorsContainer.querySelectorAll('[data-remove-clue]').forEach((btn) => { btn.hidden = !canRemove; });
  };

  const removeClue = (idx) => {
    editorsContainer.querySelector(`[data-clue-panel="${idx}"]`)?.remove();
    slotsContainer.querySelector(`[data-slot-wrap="${idx}"]`)?.remove();
    renumber();
    updateCountLabel();
    updateRemoveButtons();
    selectClue(Math.min(idx, getClueCount() - 1));
  };

  // #189: επιβεβαίωση με το modal της εφαρμογής (styleguide 11) αντί για το confirm() του browser.
  // Ένα κοινό <dialog> για όλα τα στοιχεία, το κείμενο αλλάζει από εδώ.
  const removeModal   = document.getElementById('remove-clue-modal');
  const removeDesc    = document.getElementById('remove-clue-desc');
  const removeConfirm = document.getElementById('remove-clue-confirm');
  let pendingRemove = null;   // { idx, trigger }

  if (removeModal) {
    removeModal.querySelector('[data-modal-cancel]')?.addEventListener('click', () => removeModal.close());
    removeConfirm?.addEventListener('click', () => {
      const pending = pendingRemove;
      pendingRemove = null;
      removeModal.close();
      if (pending) removeClue(pending.idx);
    });
    // Escape ή «Ακύρωση»: η εστίαση γυρνά στο ✕ που το άνοιξε
    removeModal.addEventListener('close', () => {
      if (pendingRemove?.trigger?.isConnected) pendingRemove.trigger.focus();
      pendingRemove = null;
    });
  }

  editorsContainer.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-remove-clue]');
    if (!btn || getClueCount() <= 3) return;
    const idx = Number(btn.dataset.removeClue);
    const title = editorsContainer.querySelector(`#clue-title-${idx}`)?.value.trim() || `Στοιχείο ${idx + 1}`;
    const question = `Διαγραφή του «${title}»; Θα χαθεί μόλις αποθηκεύσεις.`;

    if (!removeModal || typeof removeModal.showModal !== 'function') {
      if (window.confirm(question)) removeClue(idx);   // παλιός browser χωρίς <dialog>
      return;
    }
    removeDesc.textContent = question;
    pendingRemove = { idx, trigger: btn };
    removeModal.showModal();
  });

  // ΕΔ-17 (#106): ← → αλλάζουν θέση με το διπλανό στοιχείο (καρτέλα + θέση πάνω).
  // Ο γρίφος, η απάντηση και τα hints είναι μέσα στην ίδια καρτέλα, άρα ακολουθούν το στοιχείο.
  // Η αποθήκευση κρατά τη σειρά της φόρμας (position = 1, 2, 3…).
  const updateMoveButtons = () => {
    const last = getClueCount() - 1;
    editorsContainer.querySelectorAll('[data-clue-panel]').forEach((panel, i) => {
      const left  = panel.querySelector('[data-move-clue="-1"]');
      const right = panel.querySelector('[data-move-clue="1"]');
      if (left) left.disabled = i === 0;
      if (right) right.disabled = i === last;
    });
  };

  editorsContainer.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-move-clue]');
    if (!btn || btn.disabled) return;
    const panel = btn.closest('[data-clue-panel]');
    const from  = Number(panel.dataset.cluePanel);
    const to    = from + Number(btn.dataset.moveClue);
    if (to < 0 || to >= getClueCount()) return;

    const otherPanel = editorsContainer.querySelector(`[data-clue-panel="${to}"]`);
    const slot       = slotsContainer.querySelector(`[data-slot-wrap="${from}"]`);
    const otherSlot  = slotsContainer.querySelector(`[data-slot-wrap="${to}"]`);
    if (to < from) {
      otherPanel.before(panel);
      otherSlot.before(slot);
    } else {
      otherPanel.after(panel);
      otherSlot.after(slot);
    }
    renumber();
    updateMoveButtons();
    selectClue(to);
    editorsContainer.querySelector(`[data-clue-panel="${to}"] [data-move-clue="${btn.dataset.moveClue}"]`)?.focus();
  });

  if (addBtn) addBtn.addEventListener('click', updateRemoveButtons);   // μετά την προσθήκη (ο πρώτος listener φτιάχνει το στοιχείο)
  if (addBtn) addBtn.addEventListener('click', updateMoveButtons);
  editorsContainer.addEventListener('click', (e) => {                  // μετά τη διαγραφή
    if (e.target.closest('[data-remove-clue]')) updateMoveButtons();
  });

  updateCountLabel();
  updateRemoveButtons();
  updateMoveButtons();
  syncUrlBox();
  syncSlotThumbnails();

})(); // <-- τέλος του υπάρχοντος κώδικα του scenario-clues.js

// =========================================================================
// #186 — Κουμπί «Δοκίμασε» δίπλα στη σωστή απάντηση (backend/api/check-answer.php)
// =========================================================================
(() => {
  // Διαδρομή του endpoint ελέγχου απάντησης (ίδιος κανόνας με το game.php)
  const CHECK_ANSWER_URL = document.querySelector('.clues-form')?.dataset.checkAnswerUrl || '';

  const getTestBoxContext = (element) => {
    const field = element.closest('.field');
    const box = field?.querySelector('.answer-test') || element.closest('.answer-test');
    return { field, box };
  };

  document.addEventListener('click', async (event) => {
    // 1. Άνοιγμα / κλείσιμο του μικρού κουτιού δοκιμής
    const openBtn = event.target.closest('[data-test-answer]');
    if (openBtn) {
      const { box } = getTestBoxContext(openBtn);
      if (!box) return;

      box.hidden = !box.hidden;
      if (!box.hidden) {
        box.querySelector('[data-test-given]')?.focus();
      }
      return;
    }

    // 2. Υποβολή δοκιμαστικής απάντησης στο API
    const submitBtn = event.target.closest('[data-test-submit]');
    if (!submitBtn) return;

    const { field, box } = getTestBoxContext(submitBtn);
    const givenInput = box?.querySelector('[data-test-given]');
    const resultEl = box?.querySelector('.answer-test__result');
    if (!givenInput || !resultEl) return;

    const given = givenInput.value.trim();
    if (!given) {
      resultEl.textContent = 'Γράψε μια απάντηση για δοκιμή.';
      givenInput.focus();
      return;
    }

    if (!CHECK_ANSWER_URL) {
      resultEl.textContent = 'Ο έλεγχος απάντησης δεν είναι διαθέσιμος.';
      resultEl.classList.remove('answer-test__result--ok');
      resultEl.classList.add('answer-test__result--err');
      return;
    }
    
    // Βρίσκουμε το container του γρίφου (fallback αν λείπει το id με index)
    const card =
      submitBtn.closest('[data-clue-panel], .clue-editor, fieldset, .scenario-form') ||
      document;

    // Εντοπίζουμε το πεδίο απάντησης (στο HTML είναι μέσα σε .field__inline)
    const answerInput =
      field?.querySelector('input[id^="clue-answer-"], input[name*="[answer]"]') ||
      card.querySelector('input[id^="clue-answer-"], input[name*="[answer]"]') ||
      document.querySelector('input[id^="clue-answer-"]');

    // Αν το id είναι π.χ. "clue-answer-0", παίρνουμε το αντίστοιχο "clue-variants-0"
    const idxMatch = answerInput?.id?.match(/^clue-answer-(\d+)$/);
    const variantsInput = idxMatch
      ? document.getElementById(`clue-variants-${idxMatch[1]}`)
      : card.querySelector('input[id^="clue-variants-"], input[name*="[variants]"]');

    const answerVal = answerInput?.value ?? '';
    const variantsArr = (variantsInput?.value ?? '')
      .split(/[\r\n,;]+/)
      .map((s) => s.trim())
      .filter(Boolean);

    // Προειδοποίηση χωρίς κλείδωμα του κουμπιού αν δεν έχει συμπληρωθεί ούτε απάντηση ούτε παραλλαγή
    if (!answerVal.trim() && variantsArr.length === 0) {
      resultEl.textContent = 'Συμπλήρωσε πρώτα τη σωστή απάντηση (ή παραλλαγή) για να τη δοκιμάσεις.';
      answerInput?.focus();
      return;
    }

    resultEl.textContent = 'Έλεγχος…';
    submitBtn.disabled = true;

    try {
      const res = await fetch(CHECK_ANSWER_URL, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          answer: answerVal,
          variants: variantsArr,
          given,
        }),
      });

      const data = await res.json().catch(() => ({}));
      if (!res.ok || data.ok === false) {
        resultEl.textContent = data.message || 'Σφάλμα ελέγχου απάντησης.';
        return;
      }

      resultEl.textContent =
        data.message || (data.matched ? '✓ Ταιριάζει' : '✕ Δεν ταιριάζει');
    } catch {
      resultEl.textContent = 'Αδυναμία σύνδεσης με τον έλεγχο απάντησης.';
    } finally {
      submitBtn.disabled = false;
    }
  });

  // Καθαρίζει το μήνυμα προειδοποίησης μόλις ο χρήστης αρχίσει να ξαναγράφει
  document.addEventListener('input', (event) => {
    const target = event.target;
    if (!(target instanceof HTMLInputElement)) return;
    if (!target.matches('input[id^="clue-answer-"], input[id^="clue-variants-"], [data-test-given]')) {
      return;
    }

    const { box } = getTestBoxContext(target);
    const resultEl = box?.querySelector('.answer-test__result');
    if (resultEl && resultEl.textContent.startsWith('Συμπλήρωσε')) {
      resultEl.textContent = '';
    }
  });
})();