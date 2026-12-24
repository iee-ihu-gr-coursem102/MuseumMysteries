<?php
declare(strict_types=1);

/**
 * Κοινός μηχανισμός αξιολόγησης σεναρίου (ΚΟ-06, ΚΟ-07).
 *
 * Χρησιμοποιείται στις ίδιες τρεις οθόνες ώστε να διαβάζουν και να γράφουν
 * την ίδια βαθμολογία (1–5 αστέρια) χωρίς διπλότυπες φόρμες:
 * - solved / unsolved (εφημερίδα): μόνο αστέρια με αυτόματο submit στο κλικ
 * - learned («Τι έμαθες»): μεγάλα αστέρια + πεδίο σχολίου + κουμπί αποθήκευσης/ενημέρωσης
 */

/**
 * Επιστρέφει την κατάσταση αξιολόγησης του τρέχοντος χρήστη για ένα σενάριο:
 * - logged: αν είναι συνδεδεμένος
 * - can: αν έχει φτάσει στο τέλος της υπόθεσης (status IN ('completed', 'failed'))
 * - rating: υπάρχουσα βαθμολογία 1–5 ή null
 * - comment: τελευταίο αποθηκευμένο σχόλιο του χρήστη ή κενό string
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

    // Αν δεν υπάρχει ενεργή συνεδρία, δεν εκτελούμε ερωτήματα στη βάση
    if ($user === null) {
        return $state;
    }

    $userId = (int) $user['id'];
    $pdo = db();

    // Επιτρέπουμε αξιολόγηση σε όποιον έφτασε στο τέλος (είτε έλυσε την υπόθεση είτε απέτυχε)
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

    // Ανάκτηση τυχόν προηγούμενης βαθμολογίας του χρήστη για το σενάριο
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

    // Παίρνουμε το πιο πρόσφατο σχόλιο ώστε να προσυμπληρώνεται στο «Τι έμαθες»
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
 * Αποδίδει το HTML της κοινής φόρμας αξιολόγησης.
 *
 * @param array  $case Πληροφορίες σεναρίου (αναμένεται τουλάχιστον το 'id')
 * @param string $page 'solved', 'unsolved' ή 'learned'
 */
function render_rating(array $case, string $page): string
{
    // Περιορίζουμε το $page σε επιτρεπόμενες τιμές για ασφαλές return URL και IDs
    $allowedPages = ['solved', 'unsolved', 'learned'];
    if (!in_array($page, $allowedPages, true)) {
        $page = 'learned';
    }

    $scenarioId = (int) ($case['id'] ?? 0);
    $state = rating_state($scenarioId);
    $full = ($page === 'learned');

    // Λεκτικές ετικέτες για tooltip και ανακεφαλαίωση βαθμολογίας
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

                <!-- Στο HTML δηλώνουμε 5→1 ώστε το CSS row-reverse να εμφανίζει 1→5 και να βάφει σωστά τα αστέρια -->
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
                            >
                            <label
                                for="<?= e($inputId) ?>"
                                title="<?= e($words[$s]) ?>"
                                style="--i: <?= 5 - $s ?>;"
                            >★</label>
                        <?php endfor; ?>
                    </div>
                </fieldset>

                <!-- Πάντα στη σελίδα (κρυφό αν δεν έχει βαθμολογήσει), για να το γεμίζει το rating.js -->
                <p class="review__saved" aria-live="polite"<?= $state['rating'] === null ? ' hidden' : '' ?>>
                    <?php if ($state['rating'] !== null): ?>
                        Έδωσες <?= (int) $state['rating'] ?> από 5 · <?= e($words[$state['rating']]) ?>
                    <?php endif; ?>
                </p>

                <?php if ($full): ?>
                    <!-- Στο «Τι έμαθες» εμφανίζεται και το σχόλιο (προσυμπληρωμένο αν υπάρχει) -->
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
                    <!-- Στην εφημερίδα δίνουμε γρήγορο σύνδεσμο προς το «Τι έμαθες» αν δεν έχει γραφτεί σχόλιο -->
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