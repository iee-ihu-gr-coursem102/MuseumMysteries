<?php
/**
 * Τι έμαθες (mockup 12): τα πραγματικά εκθέματα πίσω από τα στοιχεία της υπόθεσης, με τον ρόλο τους στο μυστήριο.
 * Issue #68 · ΠΑ-15 · styleguide ενότητα 14 (κορνίζα έργου)
 *
 * Εδώ καταλήγουν και το «Τι έμαθες» της solved.php και το «Δες τη λύση» της unsolved.php (#solution).
 */
require_once __DIR__ . '/../../includes/bootstrap.php';
require_once APP_ROOT . '/backend/includes/game.php';
$case = require_case();

$escape = $case['escape'];   // escape room: ίδια σελίδα, άλλο σκηνικό (σκοτεινό ξύλο, ορείχαλκος)

$pageTitle = 'Τι έμαθες · ' . $case['title'];
require APP_ROOT . '/backend/includes/header.php';
?>
<section class="learned <?= $escape ? 'learned--escape' : 'paper paper--aged' ?>">
  <header class="learned__head">
    <h1 class="learned__title"><?= $escape ? 'Το δωμάτιο ήταν φανταστικό. Ό,τι κρυβόταν πίσω από τα λουκέτα είναι αληθινό.' : 'Η ιστορία ήταν φανταστική. Τα αντικείμενα είναι αληθινά.' ?></h1>
    <p class="learned__lead">Αυτά τα <?= count($case['evidence']) ?> εκθέματα βρίσκονται σε ευρωπαϊκά μουσεία και αρχεία, μέσω Europeana.</p>

    <!-- Η λύση: κλειστή (spoiler). Η unsolved.php στέλνει εδώ με #solution και ο browser την ανοίγει μόνος του -->
    <details class="learned__solution" id="solution">
      <summary><?= $escape ? 'Οι κωδικοί των λουκέτων' : 'Η λύση της υπόθεσης' ?></summary>
      <p><?= e($case['solution']) ?></p>
    </details>
  </header>

  <ol class="learned__list">
    <?php foreach ($case['evidence'] as $i => $evidence): ?>
      <li class="learned__item">
        <figure class="object-frame learned__frame">
          <img src="<?= url($evidence['image']) ?>" alt="<?= e($evidence['object']) ?>">
          <figcaption><?= $escape ? 'Έκθεμα' : 'Στοιχείο' ?> <?= $i + 1 ?> · Πηγή: Europeana</figcaption>
        </figure>

        <article class="learned__card">
          <h2 class="learned__name"><?= e($evidence['title']) ?></h2>
          <p class="learned__object"><?= e($evidence['object']) ?></p>
          <p class="learned__meaning"><span><?= $escape ? 'Στο δωμάτιο:' : 'Στο μυστήριο:' ?></span> <?= e($evidence['meaning']) ?></p>
          <p class="learned__links">
            <a href="<?= e($evidence['europeana']) ?>" target="_blank" rel="noopener">Δες το στο Europeana ↗</a>
            <!-- Η «Συλλογή μου» έρχεται με δικό της issue -->
            <button class="learned__save" type="button" disabled title="Σύντομα">♡ Αποθήκευση</button>
          </p>
        </article>
      </li>
    <?php endforeach; ?>
  </ol>

  <?php
    // Ελέγχουμε αν ο χρήστης είναι συνδεδεμένος για να δούμε αν έχει δικαίωμα αξιολόγησης
    $reviewUser = current_user();
    $existingRating = null; // Θα κρατήσει την προηγούμενη βαθμολογία (1-5) αν υπάρχει ήδη
    $canRate = false;        // Επιτρέπεται η αξιολόγηση μόνο μετά από ολοκληρωμένη προσπάθεια

    if ($reviewUser !== null) {
        $pdoReview = db(); // Παίρνουμε το PDO connection της εφαρμογής

        // Επιβεβαιώνουμε ότι ο παίκτης έχει τουλάχιστον μία ολοκληρωμένη προσπάθεια στο σενάριο
        $stmtCanRate = $pdoReview->prepare(
            "SELECT 1
              FROM game_attempts
              WHERE scenario_id = :scenario_id
                AND user_id = :user_id
                AND status = 'completed'
              LIMIT 1"
        );
        $stmtCanRate->execute([
            ':scenario_id' => (int) $case['id'],
            ':user_id'     => (int) $reviewUser['id'],
        ]);
        $canRate = (bool) $stmtCanRate->fetchColumn();

        // Αν μπορεί να βαθμολογήσει, φορτώνουμε τυχόν υπάρχουσα βαθμολογία του (λόγω UNIQUE user_id, scenario_id)
        if ($canRate) {
            $stmtRating = $pdoReview->prepare(
                "SELECT rating
                  FROM ratings
                  WHERE scenario_id = :scenario_id
                    AND user_id = :user_id
                  LIMIT 1"
            );
            $stmtRating->execute([
                ':scenario_id' => (int) $case['id'],
                ':user_id'     => (int) $reviewUser['id'],
            ]);
            $val = $stmtRating->fetchColumn();
            if ($val !== false) {
                $existingRating = (int) $val; // Προεπιλογή του αντίστοιχου radio button (1-5)
            }
        }
    }
    ?>
    <!-- Ενότητα αξιολόγησης (ΚΟ-06: 1-5 αστέρια, ΚΟ-07: σχόλιο) -->
    <section class="learned__review" id="review-form" aria-labelledby="review-title">
      <h2 id="review-title">Βαθμολόγησε το σενάριο</h2>

      <?php if ($reviewUser === null): ?>
        <!-- Αν δεν είναι συνδεδεμένος, δεν δείχνουμε φόρμα -->
        <p>Συνδέσου για να αφήσεις βαθμολογία (1–5 αστέρια) και σχόλιο.</p>
      <?php elseif (!$canRate): ?>
        <!-- Αν δεν έχει ολοκληρώσει την υπόθεση, κρατάμε την αξιολόγηση κλειστή -->
        <p>Η αξιολόγηση ξεκλειδώνει αφού ολοκληρώσεις την υπόθεση.</p>
      <?php else: ?>
        <!-- Υποβολή POST στο action που κάνει upsert στο ratings και insert στο comments -->
        <form class="review-form" method="post" action="<?= e(url('backend/actions/rate-scenario.php')) ?>">
          <!-- Κρυφό ID σεναρίου για έλεγχο στο backend -->
          <input type="hidden" name="scenario_id" value="<?= (int) $case['id'] ?>">

          <!-- Επιλογή 1-5 αστεριών -->
          <fieldset class="review-form__fieldset">
            <legend class="review-form__legend">Βαθμολογία (1–5 αστέρια)</legend>
            <div class="review-form__stars" role="radiogroup" aria-label="Βαθμολογία από 1 έως 5 αστέρια">
              <?php for ($star = 1; $star <= 5; $star++): ?>
                <label class="review-form__star">
                  <input
                    type="radio"
                    name="rating"
                    value="<?= $star ?>"
                    <?= $existingRating === $star ? 'checked' : '' ?>
                    required
                  >
                  <span><?= $star ?> ★</span>
                </label>
              <?php endfor; ?>
            </div>
          </fieldset>

          <!-- Προαιρετικό πεδίο σχολίου με όριο 1.000 χαρακτήρων -->
          <div class="review-form__field">
            <label class="review-form__label" for="review-comment">Σχόλιο (προαιρετικό)</label>
            <textarea
              id="review-comment"
              name="comment"
              class="review-form__textarea"
              rows="4"
              maxlength="1000"
              placeholder="Γράψε τις εντυπώσεις σου από το σενάριο..."
            ></textarea>
          </div>

          <!-- Το κείμενο του κουμπιού αλλάζει ανάλογα με το αν υπάρχει ήδη βαθμολογία -->
          <div class="review-form__actions">
            <button type="submit" class="btn btn--primary">
              <?= $existingRating !== null ? 'Ενημέρωση αξιολόγησης' : 'Υποβολή αξιολόγησης' ?>
            </button>
          </div>
        </form>
      <?php endif; ?>
    </section>

  <footer class="learned__foot">
    <aside class="hint-note learned__fact">
      <p class="hint-note__label">Ήξερες ότι;</p>
      <p class="hint-note__text"><?= e($case['did_you_know']) ?></p>
    </aside>
    <nav class="learned__actions" aria-label="Μετά την υπόθεση">
      <a class="btn btn--secondary" href="<?= url('backend/pages/leaderboard.php?id=' . $case['id']) ?>">Leaderboard</a>
      <a class="btn btn--secondary" href="<?= url('backend/pages/catalog.php') ?>"><?= $escape ? 'Άλλο δωμάτιο' : 'Άλλη υπόθεση' ?></a>
    </nav>
  </footer>
</section>
<?php require APP_ROOT . '/backend/includes/footer.php'; ?>