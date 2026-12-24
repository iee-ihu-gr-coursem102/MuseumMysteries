<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/collection.php';

// Πρόσβαση μόνο σε συνδεδεμένους δημιουργούς.
$user = current_user();

if (!$user || !has_role('creator')) {
    json_response([
        'success' => false,
        'message' => 'Δεν επιτρέπεται η πρόσβαση.'
    ], 403);
}

$creatorId = (int) ($user['id'] ?? 0);

if ($creatorId <= 0) {
    json_response([
        'success' => false,
        'message' => 'Μη έγκυρος χρήστης.'
    ], 403);
}

try {
    // Ανάκτηση προσωπικής συλλογής.
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        json_response([
            'success' => true,
            'items' => fetch_creator_collection($creatorId)
        ]);
    }

    // Αποθήκευση αντικειμένου.
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: GET, POST');

        json_response([
            'success' => false,
            'message' => 'Μη επιτρεπόμενη μέθοδος.'
        ], 405);
    }

    // Προστασία από αιτήματα CSRF.
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $sessionToken = $_SESSION['collection_csrf_token'] ?? '';

    if ($sessionToken === '' ||
        !hash_equals($sessionToken, $token)) {

        json_response([
            'success' => false,
            'message' => 'Μη έγκυρο αίτημα ασφαλείας.'
        ], 403);
    }

    $data = json_decode(
        file_get_contents('php://input'),
        true
    );

    $europeanaId = $data['europeana_id'] ?? '';

    if (!is_string($europeanaId) ||
        strlen($europeanaId) > 512 ||
        !preg_match('~^/[0-9]+/[a-zA-Z0-9_.-]+$~D', $europeanaId)) {

        json_response([
            'success' => false,
            'message' => 'Μη έγκυρο Europeana ID.'
        ], 400);
    }

    $artifactId = save_collection_artifact(
        $creatorId,
        $europeanaId
    );

    json_response([
        'success' => true,
        'artifact_id' => $artifactId,
        'message' => 'Το αντικείμενο προστέθηκε στη συλλογή σου.'
    ]);

} catch (InvalidArgumentException $e) {

    json_response([
        'success' => false,
        'message' => 'Μη έγκυρα στοιχεία αντικειμένου.'
    ], 400);

} catch (Throwable $e) {

    error_log($e->getMessage());

    json_response([
        'success' => false,
        'message' => 'Αποτυχία αποθήκευσης ή ανάκτησης αντικειμένων.'
    ], 500);
}
