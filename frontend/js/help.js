// Βοήθεια (#105): αναζήτηση και φίλτρα κατηγορίας στις συχνές ερωτήσεις.
// Χωρίς JS φαίνονται όλες οι ερωτήσεις, απλώς χωρίς φιλτράρισμα.
(() => {
  const search  = document.getElementById('help-search');
  const filters = document.querySelectorAll('[data-help-filter]');
  const items   = document.querySelectorAll('.help__item');
  const empty   = document.querySelector('[data-help-empty]');
  if (!search || !items.length) return;

  let category = 'all';

  // Πεζά και χωρίς τόνους, ώστε το «σεναριο» να βρίσκει το «σενάριο»
  const normalize = (text) => text.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');

  function apply() {
    const term = normalize(search.value.trim());
    let shown = 0;

    items.forEach((item) => {
      const inCategory = category === 'all' || item.dataset.category === category;
      const matches    = term === '' || normalize(item.textContent).includes(term);
      item.hidden = !(inCategory && matches);
      if (!item.hidden) shown++;
      // Όταν ψάχνει, ανοίγουν όσες ταιριάζουν, για να φαίνεται αμέσως η απάντηση
      if (term !== '') item.open = !item.hidden;
    });

    empty.hidden = shown > 0;
  }

  search.addEventListener('input', apply);

  filters.forEach((button) => {
    button.addEventListener('click', () => {
      category = button.dataset.helpFilter;
      filters.forEach((other) => other.setAttribute('aria-pressed', String(other === button)));
      apply();
    });
  });
})();
