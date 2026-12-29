(() => {
  const form   = document.querySelector('form.scenario-form');
  const status = document.getElementById('save-status') || document.querySelector('.scenario-editor__saved');
  if (!form) return;

  let dirty = false;
  let saving = false;

  const markDirty = () => {
    dirty = true;
    if (status) status.textContent = 'Μη αποθηκευμένες αλλαγές…';
  };

  form.addEventListener('input', markDirty);
  form.addEventListener('change', markDirty);

  const nowHHMM = () => {
    const d = new Date();
    return String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0');
  };

  const autosave = async () => {
    if (!dirty || saving) return;
    saving = true;
    if (status) status.textContent = 'Αποθήκευση…';

    try {
      const data = new FormData(form);
      data.set('save_draft', '1');
      data.set('autosave', '1');

      const res = await fetch(form.action, {
        method: 'POST',
        body: data,
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
      });

      if (res.ok) {
        dirty = false;
        if (status) status.textContent = `✓ Αποθηκεύτηκε ${nowHHMM()}`;
      } else if (status) {
        status.textContent = '⚠ Σφάλμα αποθήκευσης';
      }
    } catch {
      if (status) status.textContent = '⚠ Χωρίς σύνδεση';
    } finally {
      saving = false;
    }
  };

  // Αυτόματη αποθήκευση κάθε 8 δευτερόλεπτα
  setInterval(autosave, 8000);
})();