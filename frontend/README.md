# Frontend

Ό,τι βλέπει ο χρήστης στον browser: εμφάνιση και αλληλεπίδραση. Οι σελίδες είναι αρχεία PHP στο `backend/pages/` και χρησιμοποιούν τα αρχεία από εδώ.

**Τεχνολογίες:** HTML, CSS, JavaScript

## Δομή
- `css/` – τα αρχεία εμφάνισης (`main.css` με τα κοινά στοιχεία του Figma)
- `js/` – ο κώδικας JavaScript
- `img/` – εικόνες, εικονίδια

Σύνδεση από μια σελίδα: `<link rel="stylesheet" href="<?= url('frontend/css/main.css') ?>">`
