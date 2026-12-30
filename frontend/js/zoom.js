// Μεγέθυνση εκθέματος στο «Τι έμαθες» (learned.php): ίδιο #zoom-modal με το παιχνίδι (play.js).
// Κάθε κουμπί [data-zoom] δίνει την εικόνα (data-src), τον τίτλο και τον σύνδεσμο της Europeana.
document.addEventListener('click', (event) => {
  const btn = event.target.closest('[data-zoom]');
  if (!btn) return;
  const dialog = document.getElementById('zoom-modal');
  if (!dialog) return;
  const img  = dialog.querySelector('.zoom-modal__img');
  const link = dialog.querySelector('.zoom-modal__link');
  img.src = btn.dataset.src;
  img.alt = btn.dataset.title || '';
  dialog.querySelector('.zoom-modal__title').textContent = btn.dataset.title || '';
  link.hidden = !btn.dataset.href;
  if (btn.dataset.href) link.href = btn.dataset.href;
  dialog.showModal();
});

// Κλείνει και με κλικ στο σκοτάδι γύρω από την εικόνα
document.getElementById('zoom-modal')?.addEventListener('click', (event) => {
  if (event.target === event.currentTarget) event.currentTarget.close();
});
