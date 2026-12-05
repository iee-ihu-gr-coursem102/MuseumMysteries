// ☰ για κινητά: ανοίγει/κλείνει το #nav-panel.
// Το CSS «ακούει» το aria-expanded, οπότε εδώ αλλάζουμε μόνο αυτό.
const toggle = document.querySelector('.navbar__toggle');

if (toggle) {                                   // ο επισκέπτης δεν έχει ☰
  toggle.addEventListener('click', () => {
    const isOpen = toggle.getAttribute('aria-expanded') === 'true';
    toggle.setAttribute('aria-expanded', String(!isOpen));
  });

  // Escape: κλείνει το μενού και γυρίζει την εστίαση στο ☰
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') {
      toggle.setAttribute('aria-expanded', 'false');
      toggle.focus();
    }
  });
}
