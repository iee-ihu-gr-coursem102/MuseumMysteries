<?php
declare(strict_types=1);

/**
 * Αρχική σελίδα (Mockup 01) — ό,τι βλέπει ο επισκέπτης πριν συνδεθεί
 */
require_once __DIR__ . '/backend/includes/bootstrap.php';

$featuredScenarios = [];
if (function_exists('fetch_public_scenarios')) {
    $allPublic = fetch_public_scenarios();
    if (is_array($allPublic)) {
        $featuredScenarios = array_slice($allPublic, 0, 3);
    }
}

$pageTitle = 'Museum Mysteries';
$activeNav = 'home';

require APP_ROOT . '/backend/includes/header.php';
?>
<!DOCTYPE html>
<html lang="el">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Museum Mysteries</title>
    <style>
        body { margin: 0; font-family: Inter, Arial, sans-serif; background: #D6BE96; color: #2A211B; }
        header { background: #1C1917; padding: 16px 40px; }
        header h1 { margin: 0; color: #B93829; font-size: 26px; }
        main { max-width: 640px; margin: 60px auto; background: #F5EFE6; padding: 32px 40px; border-radius: 8px; }
        .ok { color: #2E7D32; font-weight: 600; }
        .error { color: #B93829; font-weight: 600; }
        code { background: #fff; padding: 2px 6px; border-radius: 4px; }
    </style>
</head>
<body>
<header><h1>Museum Mysteries</h1></header>
<main>
    <h2>Η εφαρμογή τρέχει</h2>
    <p>Σκελετός εφαρμογής: PHP <?= e(PHP_VERSION) ?></p>
    <?php if ($dbStatus === true): ?>
        <p class="ok">✔ Σύνδεση με τη βάση <code><?= e(config('db')['name']) ?></code>: επιτυχής</p>
    <?php else: ?>
        <p class="error">✖ Σύνδεση με τη βάση: αποτυχία</p>
        <?php if (config('debug')): ?><p><code><?= e($dbStatus) ?></code></p><?php endif; ?>
        <p>Έλεγξε τις ρυθμίσεις στο <code>backend/config.php</code> και ότι τρέχει η MySQL στο XAMPP.</p>
    <?php endif; ?>
</main>
</body>
</html>
