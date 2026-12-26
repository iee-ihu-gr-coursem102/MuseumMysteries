<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/metadata-corrections.php';

require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}

$redirectUrl = 'backend/pages/admin/reports.php?tab=corrections';

$token = $_POST['csrf_token'] ?? '';
$sessionToken = $_SESSION['metadata_review_token'] ?? '';

if (!is_string($token) || $sessionToken === '' ||
    !hash_equals($sessionToken, $token)) {
    flash('error', 'Μη έγκυρο αίτημα ασφαλείας.');
    redirect($redirectUrl);
}

$correctionId = filter_input(INPUT_POST, 'correction_id', FILTER_VALIDATE_INT);
$decision = $_POST['decision'] ?? '';
$adminId = (int) (current_user()['id'] ?? 0);

if (!$correctionId || $correctionId <= 0 || $adminId <= 0 ||
    !in_array($decision, ['approve', 'reject'], true)) {
    flash('error', 'Μη έγκυρη ενέργεια.');
    redirect($redirectUrl);
}

try {
    metadata_review_correction($correctionId, $adminId, $decision);

    flash(
        'success',
        $decision === 'approve'
            ? 'Η διόρθωση εγκρίθηκε και τα μεταδεδομένα ενημερώθηκαν.'
            : 'Η πρόταση διόρθωσης απορρίφθηκε.'
    );
} catch (InvalidArgumentException $e) {
    flash('error', $e->getMessage());
} catch (Throwable $e) {
    error_log($e->getMessage());
    flash('error', 'Αδυναμία επεξεργασίας της διόρθωσης.');
}

redirect($redirectUrl);