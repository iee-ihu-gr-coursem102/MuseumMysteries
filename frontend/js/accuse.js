/* accuse.js — Οθόνη κατηγορίας: η σύνοψη αλλάζει μόλις διαλέγεις ύποπτο ή στοιχεία.
   backend/pages/game/accuse.php */

const form = document.querySelector('.accuse');                 // η φόρμα της κατηγορίας (η κλάση της)

if (form) {                                               // μόνο αν υπάρχει στη σελίδα
  const nameEl  = form.querySelector('.accuse__name');    // «Διάλεξε ύποπτο» → όνομα
  const countEl = form.querySelector('.accuse__count');                // το 0 στο «Στοιχεία 0/2»
  const maxEvidence = Number(form.dataset.maxEvidence);
  const submitBtn = form.querySelector('button[type="submit"]');   // το «Κατηγόρησε»

  function updateSummary() {
    // Ο επιλεγμένος ύποπτος: το radio με name="suspect" που είναι :checked (ή null αν κανένας)
    const suspect = form.querySelector('input[name="suspect"]:checked');

    if (suspect) {
      // Από το radio ανεβαίνουμε στη «φιγούρα» του (closest) και κατεβαίνουμε στο όνομα
      const name = suspect.closest('.lineup__suspect').querySelector('.lineup__name').textContent;
      nameEl.textContent = name;
    }

    // Πόσα στοιχεία είναι τσεκαρισμένα
    const picked = form.querySelectorAll('input[name="evidence[]"]:checked').length;
    countEl.textContent = picked;

    // Αν έφτασε το όριο, κλείδωσε όσα ΔΕΝ είναι τσεκαρισμένα. Αλλιώς ξεκλείδωσέ τα όλα
    form.querySelectorAll('input[name="evidence[]"]').forEach(function (box) {
      box.disabled = !box.checked && picked >= maxEvidence;
    });

    // Το «Κατηγόρησε» ανοίγει μόνο όταν υπάρχει ύποπτος ΚΑΙ έχουν διαλεχτεί όσα στοιχεία χρειάζονται
    submitBtn.disabled =  !suspect || picked < maxEvidence;
  }

  // Ένας «ακροατής» για όλη τη φόρμα: το change φτάνει εδώ από οποιοδήποτε radio ή checkbox μέσα της
  form.addEventListener('change', updateSummary);

  // Όταν διαλέγεις ύποπτο, η παράταξη τον φέρνει στη μέση (στο κινητό· στο λάπτοπ δεν κυλάει, άρα δεν αλλάζει τίποτα)
  form.addEventListener('change', function (event) {
    if (event.target.name === 'suspect') {                         // μόνο για τα radio των υπόπτων, όχι για τα στοιχεία
      event.target.closest('.lineup__suspect').scrollIntoView({
        behavior: 'smooth',                                  // απαλά, όχι «πήδημα»
        block: 'nearest',                                    // κάθετα: μην κουνήσεις τη σελίδα αν δεν χρειάζεται
        inline: 'center'                                          // οριζόντια: στη μέση
      });
    }
  });

  // ΠΡΟΣΩΡΙΝΟ μέχρι τη μηχανή (#67): το «Κατηγόρησε» ανοίγει το «Λάθος ύποπτος» αντί να στείλει τη φόρμα
  form.addEventListener('submit', function (event) {
    event.preventDefault();                          // μην στείλεις τη φόρμα στον server
    document.getElementById('wrong-suspect').showModal();        // το id του <dialog>
  });

  updateSummary();

  // Κινητό: η παράταξη ανοίγει «στη μέση», για να φαίνονται όλοι οι ύποπτοι, έστω και λίγο.
  // scrollWidth = όλο το πλάτος της λωρίδας · clientWidth = όσο φαίνεται · η διαφορά = πόσο κυλάει
  const list = form.querySelector('.lineup__list');
  list.scrollLeft = (list.scrollWidth - list.clientWidth) / 2;
}