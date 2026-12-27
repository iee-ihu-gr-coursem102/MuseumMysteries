<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/metadata-corrections.php';

// Πρόσβαση μόνο σε συνδεδεμένους συγγραφείς.
$user = current_user();

if (!$user || !has_role('creator')) {
    json_response([
        'success' => false,
        'message' => 'Δεν επιτρέπεται η πρόσβαση.'
    ], 403);
}

// Επιτρέπονται αποκλειστικά αιτήματα POST.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');

    json_response([
        'success' => false,
        'message' => 'Μη επιτρεπόμενη μέθοδος.'
    ], 405);
}

// Προστασία CSRF.
$token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
$sessionToken = $_SESSION['metadata_correction_token'] ?? '';

if (!is_string($token) ||
    !is_string($sessionToken) ||
    $sessionToken === '' ||
    !hash_equals($sessionToken, $token)) {

    json_response([
        'success' => false,
        'message' => 'Μη έγκυρο αίτημα ασφαλείας.'
    ], 403);
}

try {
    $data = json_decode(
        file_get_contents('php://input'),
        true,
        512,
        JSON_THROW_ON_ERROR
    );

    if (!is_array($data)) {
        throw new InvalidArgumentException(
            'Μη έγκυρα δεδομένα.'
        );
    }

    $europeanaId = $data['europeana_id'] ?? '';
    $field = $data['field_name'] ?? '';
    $value = $data['proposed_value'] ?? '';

    if (!is_string($europeanaId) ||
        !is_string($field) ||
        !is_string($value)) {

        throw new InvalidArgumentException(
            'Μη έγκυρα στοιχεία διόρθωσης.'
        );
    }

    $correctionId = metadata_submit_correction(
        (int) $user['id'],
        $europeanaId,
        $field,
        $value
    );

    json_response([
        'success' => true,
        'correction_id' => $correctionId,
        'message' => 'Η πρόταση υποβλήθηκε και αναμένει έγκριση.'
    ], 201);

} catch (JsonException $e) {

    json_response([
        'success' => false,
        'message' => 'Μη έγκυρο JSON.'
    ], 400);

} catch (InvalidArgumentException $e) {

    json_response([
        'success' => false,
        'message' => $e->getMessage()
    ], 400);

} catch (Throwable $e) {
    error_log($e->getMessage());

    json_response([
        'success' => false,
        'message' => 'Αποτυχία υποβολής της πρότασης.'
    ], 500);
}