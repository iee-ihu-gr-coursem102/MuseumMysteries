<?php
/**
 * Styleguide: όλα τα κοινά στοιχεία σε μία σελίδα, για να τα βλέπει η ομάδα
 * και να αντιγράφει το HTML τους. Κάθε ενότητα γράφει δίπλα στον τίτλο ποιες κλάσεις χρησιμοποιεί.
 * Τα .sg-* είναι ΜΟΝΟ για τη διάταξη αυτής της σελίδας, όχι για την εφαρμογή.
 */
require __DIR__ . '/../includes/bootstrap.php';
?>
<!DOCTYPE html>
<html lang="el">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Styleguide · Museum Mysteries</title>
  <!-- Όλα τα αρχεία CSS, με τη σειρά τους (λίστα: CSS_FILES στο helpers.php) -->
<?= css_links() ?>  <script src="<?= url('frontend/js/main.js') ?>" defer></script>
  <link rel="stylesheet" href="<?= url('frontend/css/styleguide.css') ?>">
</head>
<body>
<?= svg_defs() ?>
  <main class="sg">
    <h1>Styleguide</h1>
    <p class="sg-intro">Τα κοινά στοιχεία του Museum Mysteries. Τα στυλ τους είναι στον φάκελο <code>frontend/css/</code>, ένα αρχείο ανά στοιχείο.</p>

    <?php
      // Οι ενότητες: αρχείο στο backend/pages/styleguide/ => τίτλος. Νέα ενότητα = νέο αρχείο + μία γραμμή εδώ
      $sgSections = [
      '01-paper' => 'Χαρτί',
      '02-kraft-folders' => 'Kraft και φάκελοι',
      '03-cork-polaroid' => 'Φελλός, πινέζες, polaroid, σελοτέιπ',
      '04-stamps' => 'Σφραγίδες',
      '05-buttons' => 'Κουμπιά',
      '06-forms' => 'Φόρμες',
      '07-chips' => 'Φίλτρα (chips)',
      '08-tabs' => 'Καρτέλες',
      '09-case-card' => 'Κάρτα υπόθεσης',
      '10-stats' => 'Στατιστικά',
      '11-modal' => 'Modal',
      '12-table' => 'Πίνακας',
      '13-dark-variants' => 'Chips και πεδία σε σκούρο / kraft φόντο',
      '14-case-objects' => 'Αντικείμενα της υπόθεσης',
      '15-suspect-picker' => 'Επιλογή φιγούρας υπόπτου (οδηγός σεναρίου)',
      '16-progress' => 'Μπάρα προόδου',
      '17-case-file' => 'Μεγάλος φάκελος υπόθεσης (mockup 08: Εισαγωγή υπόθεσης)',
      '18-newspaper' => 'Εφημερίδα (mockups 11: Λύθηκε, 14: Ανεξιχνίαστη)',
      '19-puzzle' => 'Γρίφος και hints (mockup 09)',
      '20-lineup' => 'Κατηγορία: παράταξη υπόπτων (mockup 10)',
      '21-motion' => 'Κίνηση',
      ];
    ?>

    <!-- Περιεχόμενα: links σε κάθε ενότητα -->
    <nav class="sg-toc" aria-label="Περιεχόμενα">
      <ol>
        <?php foreach ($sgSections as $file => $title): ?>
          <li><a href="#<?= e(substr($file, 3)) ?>"><?= e($title) ?></a></li>
        <?php endforeach; ?>
      </ol>
    </nav>

    <?php foreach (array_keys($sgSections) as $file) {
        require __DIR__ . "/styleguide/{$file}.php";
    } ?>
  </main>
</body>
</html>
