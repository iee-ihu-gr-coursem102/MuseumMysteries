<?php
declare(strict_types=1);

/**
 * Κοινός μηχανισμός αξιολόγησης σεναρίου (ΚΟ-06, ΚΟ-07).
 *
 * Εξασφαλίζει ότι η εφημερίδα (solved.php, unsolved.php) και το «Τι έμαθες»
 * (learned.php) διαβάζουν και αποθηκεύουν την ίδια βαθμολογία (1–5 αστέρια)
 * μέσω μιας ενιαίας φόρμας.
 */

/**
 * Επιστρέφει την τρέχουσα κατάσταση αξιολόγησης του χρήστη για ένα σενάριο:
 * - logged: αν υπάρχει ενεργή σύνδεση
 * - can: αν έχει φτάσει στο τέλος της υπόθεσης ('completed' ή 'failed')
 * - rating: υπάρχουσα βαθμολογία 1–5 ή null
 * - comment: τελευταίο αποθηκευμένο σχόλιο ή κενό string
 */
function rating_state(int $scenarioId): array
{
    $user = current_user();
    $state = [
        'logged'  => $user !== null,
        'can'     => false,
        'rating'  => null,
        'comment' => '',
    ];

    if ($user === null) {
        return $state;
    }

    $userId = (int) $user['id'];
    $pdo = db();

    // Επιτρέπεται σε όποιον έφτασε στο τέλος της υπόθεσης (είτε τη λύσε είτε απέτυχε)
    $stmtAttempt = $pdo->prepare(
        "SELECT 1
         FROM game_attempts
         WHERE scenario_id = :scenario_id
           AND user_id = :user_id
           AND status IN ('completed', 'failed')
         LIMIT 1"
    );
    $stmtAttempt->execute([
        ':scenario_id' => $scenarioId,
        ':user_id'     => $userId,
    ]);
    $state['can'] = (bool) $stmtAttempt->fetchColumn();

    if (!$state['can']) {
        return $state;
    }

    // Φόρτωση τυχόν υπάρχουσας βαθμολογίας (λόγω UNIQUE user_id, scenario_id)
    $stmtRating = $pdo->prepare(
        'SELECT rating
         FROM ratings
         WHERE scenario_id = :scenario_id
           AND user_id = :user_id
         LIMIT 1'
    );
    $stmtRating->execute([
        ':scenario_id' => $scenarioId,
        ':user_id'     => $userId,
    ]);
    $rating = $stmtRating->fetchColumn();
    $state['rating'] = $rating !== false ? (int) $rating : null;

    // Προσυμπλήρωση του πιο πρόσφατου σχολίου για ενημέρωση στο «Τι έμαθες»
    $stmtComment = $pdo->prepare(
        'SELECT body
         FROM comments
         WHERE scenario_id = :scenario_id
           AND user_id = :user_id
         ORDER BY id DESC
         LIMIT 1'
    );
    $stmtComment->execute([
        ':scenario_id' => $scenarioId,
        ':user_id'     => $userId,
    ]);
    $state['comment'] = (string) ($stmtComment->fetchColumn() ?: '');

    return $state;
}

/**
 * Αποδίδει την κοινή φόρμα αξιολόγησης.
 *
 * @param array  $case Πληροφορίες σεναρίου (αναμένεται το 'id')
 * @param string $page 'solved', 'unsolved' (auto-submit στα αστέρια) ή 'learned' (+ σχόλιο)
 */
function render_rating(array $case, string $page): string
{
    $allowedPages = ['solved', 'unsolved', 'learned'];
    if (!in_array($page, $allowedPages, true)) {
        $page = 'learned';
    }

    $scenarioId = (int) ($case['id'] ?? 0);
    $state = rating_state($scenarioId);
    $full = ($page === 'learned');

    // Λεκτικές ετικέτες βαθμολογίας για tooltip και ένδειξη αποθηκευμένης τιμής
    $words = [
        1 => 'Δεν μου άρεσε',
        2 => 'Μέτριο',
        3 => 'Καλό',
        4 => 'Πολύ καλό',
        5 => 'Τέλειο!',
    ];

    ob_start();
    ?>
    <section
        class="review<?= $full ? ' review--full paper paper--white' : '' ?>"
        id="review"
        aria-labelledby="review-title-<?= e($page) ?>"
    >
        <h2 class="review__title" id="review-title-<?= e($page) ?>">Αξιολόγησε την υπόθεση</h2>

        <?php if (!$state['logged']): ?>
            <p class="review__note">Συνδέσου για να αφήσεις βαθμολογία και σχόλιο.</p>
        <?php elseif (!$state['can']): ?>
            <p class="review__note">Η αξιολόγηση ανοίγει όταν φτάσεις στο τέλος της υπόθεσης.</p>
        <?php else: ?>
            <!-- Εφημερίδα: data-autosave → τα αστέρια σώζονται με fetch (frontend/js/rating.js), χωρίς να ξαναφορτώσει η σελίδα -->
            <form class="review__form" method="post" action="<?= e(url('backend/actions/rate-scenario.php')) ?>"<?= $full ? '' : ' data-autosave' ?>>
                <input type="hidden" name="scenario_id" value="<?= $scenarioId ?>">
                <input type="hidden" name="return" value="<?= e($page) ?>">

                <!-- 5→1 στο DOM ώστε το CSS row-reverse να εμφανίζει 1→5 και να βάφει τα αστέρια -->
                <fieldset class="rating review__rating">
                    <legend class="visually-hidden">Βαθμολογία από 1 έως 5</legend>
                    <div class="rating__stars">
                        <?php for ($s = 5; $s >= 1; $s--): ?>
                            <?php $inputId = 'star-' . $page . '-' . $s; ?>
                            <input
                                class="visually-hidden"
                                type="radio"
                                name="rating"
                                id="<?= e($inputId) ?>"
                                value="<?= $s ?>"
                                <?= $state['rating'] === $s ? 'checked' : '' ?>
                                required
                                <?= $full ? '' : 'onchange="this.form.submit()"' ?>
                            >
                            <label
                                for="<?= e($inputId) ?>"
                                title="<?= e($words[$s]) ?>"
                                style="--i: <?= 5 - $s ?>;"
                            >★</label>
                        <?php endfor; ?>
                    </div>
                </fieldset>

                <?php if ($state['rating'] !== null): ?>
                    <p class="review__saved">
                        Έδωσες <?= (int) $state['rating'] ?> από 5 · <?= e($words[$state['rating']]) ?>
                    </p>
                <?php endif; ?>

                <?php if ($full): ?>
                    <!-- Στο «Τι έμαθες» εμφανίζεται και το πεδίο σχολίου (έως 1.000 χαρακτήρες) -->
                    <label class="review__label" for="review-comment">
                        Σχόλιο για τον Συγγραφέα <small>(προαιρετικό)</small>
                    </label>
                    <textarea
                        class="input review__comment"
                        id="review-comment"
                        name="comment"
                        rows="3"
                        maxlength="1000"
                        placeholder="Τι σου άρεσε; Κάτι ήταν δύσκολο ή μπερδεμένο;"
                    ><?= e($state['comment']) ?></textarea>

                    <div class="review__actions">
                        <button class="btn btn--primary" type="submit">
                            <?= $state['rating'] !== null ? 'Ενημέρωση' : 'Αποθήκευση' ?>
                        </button>
                    </div>
                <?php elseif ($state['comment'] === ''): ?>
                    <!-- Στην εφημερίδα δίνουμε σύνδεσμο προς το «Τι έμαθες» αν δεν έχει γραφτεί σχόλιο -->
                    <p class="review__more">
                        <a href="<?= e(url('backend/pages/game/learned.php?id=' . $scenarioId . '#review')) ?>">
                            Θες να γράψεις και σχόλιο;
                        </a>
                    </p>
                <?php endif; ?>
            </form>
        <?php endif; ?>
    </section>
    <?php
    return (string) ob_get_clean();
}