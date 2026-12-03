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
