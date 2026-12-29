<?php
declare(strict_types=1);

/**
 * Επιστρέφει ποια βήματα του editor σεναρίου (1–3) θεωρούνται ολοκληρωμένα
 * ώστε τα ✓ στις καρτέλες να υπολογίζονται από ένα σημείο (#186).
 */
function scenario_steps_done(int $scenarioId): array
{
    $done = [1 => false, 2 => false, 3 => false];
    if ($scenarioId <= 0) {
        return $done;
    }

    $pdo = db();

    // Βήμα 1: βασικά στοιχεία & τύπος σεναρίου
    $stmt = $pdo->prepare(
        'SELECT title, type, difficulty FROM scenarios WHERE id = :id LIMIT 1'
    );
    $stmt->execute([':id' => $scenarioId]);
    $scenario = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$scenario) {
        return $done;
    }

    $title = trim((string) ($scenario['title'] ?? ''));
    $done[1] = ($title !== '' && $title !== 'Πρόχειρο χωρίς τίτλο');

    // Βήμα 2: ιστορία, λύση και (για σενάρια φόνου) ερώτηση υπόθεσης
    $storyStmt = $pdo->prepare(
        'SELECT type, story, question, solution FROM scenarios WHERE id = :id LIMIT 1'
    );
    $storyStmt->execute([':id' => $scenarioId]);
    $storyRow = $storyStmt->fetch(PDO::FETCH_ASSOC) ?: [];

    $scenarioType = (string) ($storyRow['type'] ?? ($scenario['type'] ?? ''));
    $done[2] = trim((string) ($storyRow['story'] ?? '')) !== ''
        && trim((string) ($storyRow['solution'] ?? '')) !== ''
        && ($scenarioType === 'escape_room' || trim((string) ($storyRow['question'] ?? '')) !== '');

    // Βήμα 3: τουλάχιστον 1 στοιχείο/γρίφος με εκφώνηση/απάντηση
    $clueStmt = $pdo->prepare(
        'SELECT COUNT(*) FROM puzzles WHERE scenario_id = :id'
    );
    $clueStmt->execute([':id' => $scenarioId]);
    $done[3] = (int) $clueStmt->fetchColumn() > 0;
    
    return $done;
}