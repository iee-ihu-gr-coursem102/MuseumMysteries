<?php
/**
 * Βοηθητικές συναρτήσεις για όλες τις σελίδες.
 */

/** Ασφαλής εμφάνιση κειμένου σε HTML (προστασία από XSS) */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Πλήρης διαδρομή μέσα στην εφαρμογή, π.χ. url('frontend/css/main.css') */
function url(string $path = ''): string
{
    return rtrim((string) config('base_url', ''), '/') . '/' . ltrim($path, '/');
}

/** Ανακατεύθυνση σε άλλη σελίδα της εφαρμογής */
function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

/** Απάντηση JSON (για το REST API και τα AJAX αιτήματα) */
function json_response($data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Ο συνδεδεμένος χρήστης ή null για επισκέπτη */
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

/** Έχει ο χρήστης αυτόν τον ρόλο; */
function has_role(string $role): bool
{
    return in_array($role, current_user()['roles'] ?? [], true);
}

/** Σε ποια λειτουργία είναι: 'visitor', 'player', 'creator' ή 'admin' */
function current_mode(): string
{
    if (!current_user()) {
        return 'visitor';
    }
    return $_SESSION['mode'] ?? current_user()['roles'][0];
}

/** Τα αρχικά του ονόματος για το avatar, π.χ. «Ελένη Τσότσου» → «ΕΤ» */
function initials(string $name): string
{
    $words = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY);
    $letters = '';
    foreach (array_slice($words, 0, 2) as $word) {
        $letters .= mb_substr($word, 0, 1);   // mb_: τα ελληνικά γράμματα πιάνουν 2 bytes
    }
    return mb_strtoupper($letters);
}

/** Σταματά τη σελίδα με 403 αν ο χρήστης δεν έχει τον ρόλο, π.χ. require_role('creator') */
function require_role(string $role): void
{
    if (!has_role($role)) {                               // ΔΕΝ έχει τον ρόλο
        require APP_ROOT . '/backend/pages/403.php';      // δείχνει τη σελίδα 403
        exit;                                             // και ΔΕΝ συνεχίζει στο υπόλοιπο της σελίδας
    }
}

/** Μήνυμα για την επόμενη σελίδα. $type: 'success', 'error' ή 'info' */
function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];   // [] = πρόσθεσε στο τέλος της λίστας
}

/** Παίρνει τα μηνύματα και τα σβήνει, ώστε να εμφανιστούν μόνο μία φορά */
function flash_messages(): array
{
    $messages = $_SESSION['flash'] ?? [];       // αν δεν υπάρχουν: άδεια λίστα
    unset($_SESSION['flash']);                  // σβήσε τα από το session
    return $messages;
}
