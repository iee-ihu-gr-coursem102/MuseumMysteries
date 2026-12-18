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





  })();
