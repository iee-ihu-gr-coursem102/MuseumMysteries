<?php
declare(strict_types=1);

/**
 * Editor: Βήμα 4 — Ύποπτοι, δράστης & στοιχεία ενοχής (Mockup 28)
 */
require_once __DIR__ . '/../includes/bootstrap.php';

require_role('creator');
$authorId   = (int) current_user()['id'];
$scenarioId = isset($_GET['id']) ? (int) $_GET['id'] : 0;