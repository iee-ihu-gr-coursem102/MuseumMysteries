# Backend

Ο server της εφαρμογής σε PHP: διαβάζει και αποθηκεύει στη βάση MySQL, μιλάει με το Europeana API και παρέχει το δικό μας REST API.

**Τεχνολογίες:** PHP 8, MySQL (PDO)

## Δομή
- `config.example.php` – πρότυπο ρυθμίσεων. Αντιγράφεται ως `config.php` (δεν ανεβαίνει στο GitHub)
- `includes/` – κοινά αρχεία που φορτώνουν όλες οι σελίδες
  - `bootstrap.php` – session, ρυθμίσεις, φόρτωση των υπολοίπων
  - `db.php` – σύνδεση με τη βάση: `db()`
  - `helpers.php` – `e()`, `url()`, `redirect()`, `json_response()`
- `pages/` – οι σελίδες της εφαρμογής
- `api/` – τα endpoints του REST API (επιστρέφουν JSON)
- `europeana/` – επικοινωνία με το Europeana API

## Νέα σελίδα
```php
<?php
require __DIR__ . '/../includes/bootstrap.php';

$stmt = db()->prepare('SELECT title FROM scenarios WHERE id = ?');
$stmt->execute([$_GET['id'] ?? 0]);
$scenario = $stmt->fetch();
?>
<h1><?= e($scenario['title'] ?? '') ?></h1>
```

## Κανόνες
- Πάντα `prepare()` + `execute()`, ποτέ τιμές μέσα στο SQL.
- Κάθε κείμενο από χρήστη ή βάση εμφανίζεται με `e()`.
- Κωδικοί χρηστών μόνο με `password_hash()` / `password_verify()`.
