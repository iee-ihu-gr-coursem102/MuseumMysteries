<?php

declare(strict_types=1);

/**
 * Οι καρτέλες των 5 βημάτων του editor σεναρίου (mockups 25–29), κοινές για όλα τα βήματα.
 *
 * - Από οποιοδήποτε βήμα πας σε οποιοδήποτε άλλο, μόλις το σενάριο έχει αποθηκευτεί (έχει id)
 *   και η σελίδα του βήματος υπάρχει.
 * - Το ✓ μπαίνει μόνο όταν το βήμα είναι πραγματικά συμπληρωμένο (scenario_steps_done), όχι πάντα.
 */

/** Η σελίδα κάθε βήματος (το 4 εξαρτάται από τον τύπο: ύποπτοι ή λουκέτα) */
function scenario_step_pages(bool $isEscape): array
{
    return [
        1 => 'backend/pages/scenario-edit.php',
        2 => 'backend/pages/scenario-story.php',
        3 => 'backend/pages/scenario-clues.php',
        4 => $isEscape ? 'backend/pages/scenario-locks.php' : 'backend/pages/scenario-suspects.php',
        5 => 'backend/pages/scenario-publish.php',
    ];
}

/**
 * Ποια βήματα είναι συμπληρωμένα, από τη βάση:
 * 1 τίτλος (όχι το «Πρόχειρο χωρίς τίτλο») · 2 ιστορία (+ ερώτηση στον φόνο)
 * 3 τουλάχιστον ένα στοιχείο και όλα με έκθεμα · 4 τουλάχιστον 2 ύποπτοι και ακριβώς ένας δράστης
 * 5 στάλθηκε για έλεγχο ή δημοσιεύτηκε
 */
function scenario_steps_done(int $scenarioId): array
{
    $done = array_fill(1, 5, false);
    if ($scenarioId <= 0) {
        return $done;
    }

    try {
        $pdo  = db();
        $stmt = $pdo->prepare('SELECT title, type, story, question, publication_status FROM scenarios WHERE id = ?');
        $stmt->execute([$scenarioId]);
        $s = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$s) {
            return $done;
        }
        $isEscape = $s['type'] === 'escape_room';

        $title   = trim((string) $s['title']);
        $done[1] = $title !== '' && $title !== 'Πρόχειρο χωρίς τίτλο';
        $done[2] = trim((string) $s['story']) !== '' && ($isEscape || trim((string) $s['question']) !== '');

        $ev = $pdo->prepare('SELECT COUNT(*) AS total, SUM(artifact_id IS NULL) AS empty FROM evidence WHERE scenario_id = ?');
        $ev->execute([$scenarioId]);
        $e = $ev->fetch(PDO::FETCH_ASSOC);
        $done[3] = (int) $e['total'] > 0 && (int) $e['empty'] === 0;

        if (!$isEscape) {
            $su = $pdo->prepare('SELECT COUNT(*) AS total, SUM(is_culprit) AS culprits FROM suspects WHERE scenario_id = ?');
            $su->execute([$scenarioId]);
            $c = $su->fetch(PDO::FETCH_ASSOC);
            $done[4] = (int) $c['total'] >= 2 && (int) $c['culprits'] === 1;
        }

        $done[5] = in_array($s['publication_status'], ['in_review', 'published'], true);
    } catch (Throwable $e) {
        error_log($e->getMessage());
    }

    return $done;
}

/** Τυπώνει το <nav> με τις καρτέλες. $current = το βήμα της σελίδας (1–5) */
function scenario_tabs(int $scenarioId, bool $isEscape, int $current): void
{
    $labels = [
        1 => '1 Τύπος',
        2 => '2 Ιστορία',
        3 => '3 Στοιχεία &amp; γρίφοι',
        4 => $isEscape ? '4 Λουκέτα' : '4 Ύποπτοι',
        5 => '5 Δημοσίευση',
    ];
    $pages = scenario_step_pages($isEscape);
    $done  = scenario_steps_done($scenarioId);
    ?>
  <nav aria-label="Βήματα οδηγού σεναρίου">
    <ol class="tabs">
      <?php foreach ($labels as $step => $label): ?>
        <?php
          $text = $label . ($done[$step] ? ' ✓' : '');
          // το scenario-edit.js αλλάζει το κείμενο του 4 με τον τύπο (και κρατά το ✓ από το data-done)
          $id   = $step === 4 ? ' id="step-4-tab"' . ($done[4] ? ' data-done' : '') : '';
        ?>
        <li>
          <?php if ($step === $current): ?>
            <span class="tabs__tab"<?= $id ?> aria-current="step"><?= $text ?></span>
          <?php elseif ($scenarioId > 0 && is_file(APP_ROOT . '/' . $pages[$step])): ?>
            <a class="tabs__tab"<?= $id ?> href="<?= e(url($pages[$step] . '?id=' . $scenarioId)) ?>"><?= $text ?></a>
          <?php else: ?>
            <span class="tabs__tab"<?= $id ?>><?= $text ?></span>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ol>
  </nav>
    <?php
}
