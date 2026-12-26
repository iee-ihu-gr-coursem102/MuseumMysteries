<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/scenario-json.php';

require_role('admin');

$_SESSION['mode'] = 'admin';

if (empty($_SESSION['scenario_import_token'])) {
    $_SESSION['scenario_import_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $token = $_POST['csrf_token'] ?? '';

        if (!is_string($token) ||
            !hash_equals($_SESSION['scenario_import_token'], $token)) {
            throw new InvalidArgumentException(
                'Μη έγκυρο αίτημα. Δοκίμασε ξανά.'
            );
        }

        $file = $_FILES['scenario_file'] ?? null;

        if (!is_array($file) ||
            ($file['error'] ?? null) !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException(
                'Επίλεξε ένα έγκυρο αρχείο JSON.'
            );
        }

        if (strtolower(pathinfo(
            $file['name'],
            PATHINFO_EXTENSION
        )) !== 'json') {
            throw new InvalidArgumentException(
                'Επιτρέπονται μόνο αρχεία .json.'
            );
        }

        // Μέγιστο μέγεθος αρχείου: 2 MB.
        if ($file['size'] > 2 * 1024 * 1024) {
            throw new InvalidArgumentException(
                'Το αρχείο δεν πρέπει να ξεπερνά τα 2 MB.'
            );
        }

        if (!is_uploaded_file($file['tmp_name'])) {
            throw new InvalidArgumentException(
                'Μη έγκυρη μεταφόρτωση αρχείου.'
            );
        }

        $content = file_get_contents($file['tmp_name']);

        if ($content === false) {
            throw new InvalidArgumentException(
                'Δεν ήταν δυνατή η ανάγνωση του αρχείου.'
            );
        }

        $data = json_decode(
            $content,
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        if (!is_array($data) || array_is_list($data)) {
            throw new InvalidArgumentException(
                'Το JSON δεν περιέχει έγκυρο σενάριο.'
            );
        }

        $creatorId = (int) (current_user()['id'] ?? 0);

        $scenarioId = import_scenario_data($data, $creatorId);

        flash(
            'success',
            'Το σενάριο εισήχθη και μπήκε στην ουρά ελέγχου.'
        );

    } catch (JsonException $e) {
        flash('error', 'Το αρχείο δεν είναι έγκυρο JSON.');

    } catch (InvalidArgumentException $e) {
        foreach (explode("\n", $e->getMessage()) as $message) {
            flash('error', $message);
        }

    } catch (Throwable $e) {
        error_log($e->getMessage());

        flash(
            'error',
            'Η εισαγωγή απέτυχε. Δεν αποθηκεύτηκε μισό σενάριο.'
        );
    }

    redirect('backend/pages/admin/scenarios.php' . (isset($scenarioId) ? '?id=' . $scenarioId : ''));
}

redirect('backend/pages/admin/scenarios.php');
