// scenario-edit.js — Βήμα 1 του οδηγού σεναρίου (#45): η προεπισκόπηση ακολουθεί τη φόρμα καθώς γράφεις.
(() => {
  const form = document.querySelector('.scenario-form');
  if (!form) return;

  const $ = (id) => document.getElementById(id);
  const labels = { easy: 'Εύκολη', medium: 'Μέτρια', hard: 'Δύσκολη' };
  const levels = ['easy', 'medium', 'hard'];
  const sample = $('preview-cover').getAttribute('src');   // η εικόνα όταν δεν έχει εξώφυλλο

  const update = () => {
    const data = new FormData(form);
    const isEscape = data.get('type') === 'escape_room';

    $('preview-stamp').textContent = isEscape ? 'Escape room' : 'Φόνος';
    const step4 = $('step-4-tab');                 // κρατάμε το ✓, αν το βήμα είναι συμπληρωμένο (data-done)
    step4.textContent = (isEscape ? '4 Λουκέτα' : '4 Ύποπτοι') + ('done' in step4.dataset ? ' ✓' : '');
    $('preview-title').textContent = data.get('title').trim() || 'Τίτλος σεναρίου';

    const accusationsField = $('accusations-field');
    if (accusationsField) {
      accusationsField.hidden = isEscape;
    }

    const minutes = String(data.get('duration') || '').trim();
    $('preview-time').textContent = minutes ? minutes + "'" : '';

    const difficulty = data.get('difficulty') || 'medium';
    $('difficulty-text').textContent = labels[difficulty] || labels.medium;
    const level = levels.indexOf(difficulty) + 1;
    $('preview-difficulty').querySelectorAll('svg').forEach((lens, i) => {
      lens.classList.toggle('case-card__lens--off', i >= level);
    });
  };

    // Εξώφυλλο: μόνο όταν φύγεις από το πεδίο
  const cover = form.elements.cover_image;
  cover?.addEventListener('change', () => {
    const src = cover.value.trim() || sample;
    if ($('preview-cover')) $('preview-cover').src = src;
+    if ($('cover-thumb')) $('cover-thumb').src = src;
  });

  form.addEventListener('input', update);
  form.addEventListener('change', update);
  update();
})();