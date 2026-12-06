# Frontend

Ό,τι βλέπει ο χρήστης στον browser: εμφάνιση και αλληλεπίδραση. Οι σελίδες είναι αρχεία PHP στο `backend/pages/` και χρησιμοποιούν τα αρχεία από εδώ.

**Τεχνολογίες:** HTML, CSS, JavaScript

## Δομή
- `css/` – τα αρχεία εμφάνισης, ένα ανά θέμα: `base/` (μεταβλητές, γραμματοσειρές), `materials/` (χαρτί, φελλός), `components/` (κοινά στοιχεία), `layout/` (μπάρα, footer), `screens/` (οθόνες)
- `js/` – ο κώδικας JavaScript
- `img/` – εικόνες, εικονίδια

Φορτώνονται όλα αυτόματα από το `header.php` (`css_links()`). Νέο αρχείο CSS → μία γραμμή στη λίστα `CSS_FILES` στο `backend/includes/helpers.php`.
