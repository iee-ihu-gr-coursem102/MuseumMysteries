// Αξιολόγηση στην εφημερίδα (backend/includes/rating.php, φόρμα με data-autosave):
// τα αστέρια σώζονται με fetch, χωρίς να ξαναφορτώσει η σελίδα και να ξαναπέσει η εφημερίδα.
document.querySelectorAll('.review__form[data-autosave]').forEach((form) => {
  const saved = form.querySelector('.review__saved');

  form.addEventListener('change', async (e) => {
    const star = e.target.closest('input[name="rating"]');
    if (!star) return;

    const label = form.querySelector(`label[for="${star.id}"]`);   // το title έχει «Πολύ καλό» κ.λπ.
    saved.hidden = false;
    saved.classList.remove('review__saved--error');
    saved.textContent = 'Αποθήκευση…';

    try {
      const res = await fetch(form.action, {
        method: 'POST',
        body: new FormData(form),
        headers: { Accept: 'application/json' },               // το rate-scenario.php απαντά JSON
      });
      const data = await res.json();
      if (!res.ok || !data.ok) throw new Error(data.message);
      saved.textContent = `Έδωσες ${star.value} από 5 · ${label.title}`;
    } catch (err) {
      saved.classList.add('review__saved--error');
      saved.textContent = err.message || 'Δεν αποθηκεύτηκε. Δοκίμασε ξανά.';
    }
  });
});