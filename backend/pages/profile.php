<?php
declare(strict_types=1);

/**
 * Σελίδα προφίλ ντετέκτιβ (ΚΟ-19, ΚΟ-20 · Mockup 07).
 * Απαιτεί σύνδεση χρήστη και εμφανίζει:
 * - Ταυτότητα & βαθμό ντετέκτιβ + πρόοδο προς τον επόμενο βαθμό
 * - Στατιστικά (λύσεις ανά τύπο, πόντους, καλύτερο χρόνο)
 * - Διακρίσεις (ξεκλείδωτες / κλειδωμένες με μετρητή X από Y)
 * - Πρόσφατες υποθέσεις
 */

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/profile.php';

// Αν ο χρήστης δεν είναι συνδεδεμένος, τον στέλνουμε στη σωστή σελίδα login
$user = current_user();
if ($user === null) {
    flash('error', 'Πρέπει να συνδεθείτε για να δείτε τον φάκελο ντετέκτιβ.');
    redirect('backend/pages/login.php');
}

$userId = (int) $user['id'];
$pdo    = db();

// Συγχρονίζουμε τις διακρίσεις πριν την ανάγνωση (ασφαλές και χωρίς διπλότυπα)
sync_user_achievements($pdo, $userId);

// Ανάκτηση δεδομένων προφίλ
$stats        = get_user_profile_stats($pdo, $userId);
$rank         = calculate_detective_rank($stats['total_points']);
$achievements = get_user_achievements($pdo, $userId);
$recentGames  = get_user_recent_attempts($pdo, $userId, 5);

// Υπολογισμός μετρητή ξεκλείδωτων διακρίσεων (π.χ. 4 από 12)
$unlockedCount = 0;
foreach ($achievements as $ach) {
    if (!empty($ach['unlocked'])) {
        $unlockedCount++;
    }
}
$totalAchievements = count($achievements);

// Χάρτης ελληνικών ετικετών για κατάσταση προσπάθειας
$statusLabels = [
    'completed'   => 'ΛΥΘΗΚΕ',
    'in_progress' => 'ΣΕ ΕΞΕΛΙΞΗ',
    'abandoned'   => 'ΕΓΚΑΤΑΛΕΙΦΘΗΚΕ',
    'failed'      => 'ΑΝΕΞΙΧΝ.',
];

$pageTitle = 'Φάκελος Ντετέκτιβ';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="profile-page">
    <section class="profile-dossier paper paper--kraft folder folder--labeled" aria-label="Φάκελος ντετέκτιβ">
        <p class="folder__tab">Φάκελος ντετέκτιβ</p>
        <div class="profile-layout">
            <!-- Αριστερή στήλη: Ταυτότητα Ντετέκτιβ με φωτογραφία -->
            <aside class="profile-identity">
                <div class="profile-identity__banner">ΤΑΥΤΟΤΗΤΑ ΝΤΕΤΕΚΤΙΒ</div>

                <div class="profile-identity__body">
                    <div class="profile-avatar-row">
                        <?php
                        // Ασφαλής επιλογή φωτογραφίας χρήστη ή κλασικού πορτρέτου ντετέκτιβ
                        $avatarUrl = !empty($user['avatar_url'])
                            ? (string) $user['avatar_url']
                            : url('frontend/img/detective-placeholder.svg');
                        ?>
                        <img
                            class="profile-avatar"
                            src="<?= htmlspecialchars($avatarUrl, ENT_QUOTES, 'UTF-8') ?>"
                            alt="Φωτογραφία ταυτότητας ντετέκτιβ"
                        >
                        <span class="stamp-active">ΕΝΕΡΓΗ</span>

                        <div class="profile-avatar-meta">
                            <span class="profile-meta-label">Ψευδώνυμο</span>
                            <p class="profile-username">
                                <?= htmlspecialchars((string) ($user['username'] ?? $user['email'] ?? 'user'), ENT_QUOTES, 'UTF-8') ?>
                            </p>

                            <span class="profile-meta-label">Βαθμός</span>
                            <p class="profile-rank-title">
                                <?= htmlspecialchars($rank['current_title'], ENT_QUOTES, 'UTF-8') ?>
                            </p>
                        </div>
                    </div>

                    <?php if ($rank['next_title'] !== null): ?>
                        <p class="profile-next-rank">
                            Επόμενος βαθμός: <strong><?= htmlspecialchars($rank['next_title'], ENT_QUOTES, 'UTF-8') ?></strong>
                        </p>
                        <div class="profile-progress" role="progressbar" aria-valuenow="<?= (int) $rank['progress_pct'] ?>" aria-valuemin="0" aria-valuemax="100">
                            <div class="profile-progress__bar" style="width: <?= (int) $rank['progress_pct'] ?>%;"></div>
                        </div>
                        <p class="profile-progress__caption">
                            <?= number_format((int) $stats['total_points'], 0, ',', '.') ?> / <?= number_format((int) $rank['next_min'], 0, ',', '.') ?> πόντοι
                        </p>
                    <?php else: ?>
                        <p class="profile-next-rank">Έχετε φτάσει στον ανώτατο βαθμό.</p>
                    <?php endif; ?>

                    <div class="profile-identity__actions">
                        <a class="profile-btn profile-btn--ghost" href="<?= htmlspecialchars(url('backend/pages/catalog.php'), ENT_QUOTES, 'UTF-8') ?>">Κατάλογος</a>
                        <a class="profile-btn profile-btn--danger" href="<?= htmlspecialchars(url('backend/pages/archive.php'), ENT_QUOTES, 'UTF-8') ?>">Ιστορικό</a>
                    </div>
                </div>
            </aside>

            <!-- Δεξιά στήλη: Στατιστικά, Επίδοση ανά σενάριο, Διακρίσεις, Πρόσφατες υποθέσεις -->
            <div class="profile-content">
                <section class="profile-section">
                    <div class="profile-section__header">
                        <h2>Στατιστικά</h2>
                    </div>
                    <div class="profile-stats-grid">
                        <div class="stat-card">
                            <span class="stat-card__value"><?= (int) ($stats['mysteries_solved'] ?? 0) ?></span>
                            <span class="stat-card__label">φόνοι λύθηκαν</span>
                        </div>
                        <div class="stat-card">
                            <span class="stat-card__value"><?= (int) ($stats['escapes_solved'] ?? 0) ?></span>
                            <span class="stat-card__label">escape rooms</span>
                        </div>
                        <div class="stat-card">
                            <span class="stat-card__value stat-card__value--accent"><?= number_format((int) ($stats['total_points'] ?? 0), 0, ',', '.') ?></span>
                            <span class="stat-card__label">πόντοι</span>
                        </div>
                        <div class="stat-card">
                            <span class="stat-card__value"><?= htmlspecialchars(format_duration_mmss($stats['best_seconds'] ?? null), ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="stat-card__label">καλύτερος χρόνος</span>
                        </div>
                    </div>
                </section>

                <?php
                // Συγκέντρωση μέγιστου σκορ και λύσεων ανά σενάριο από τις πρόσφατες προσπάθειες
                $scenarioScores   = [];
                $maxScenarioScore = 0;

                $recentGames = is_array($recentGames ?? null) ? $recentGames : [];
                foreach ($recentGames as $game) {
                    $title = trim((string) ($game['title'] ?? ''));
                    if ($title === '') {
                        continue;
                    }

                    $score  = max(0, (int) ($game['score'] ?? 0));
                    $status = (string) ($game['status'] ?? '');

                    if (!isset($scenarioScores[$title])) {
                        $scenarioScores[$title] = [
                            'title'    => $title,
                            'score'    => $score,
                            'attempts' => 1,
                            'solved'   => $status === 'completed' ? 1 : 0,
                        ];
                    } else {
                        $scenarioScores[$title]['score'] = max($scenarioScores[$title]['score'], $score);
                        $scenarioScores[$title]['attempts']++;
                        if ($status === 'completed') {
                            $scenarioScores[$title]['solved']++;
                        }
                    }

                    if ($scenarioScores[$title]['score'] > $maxScenarioScore) {
                        $maxScenarioScore = $scenarioScores[$title]['score'];
                    }
                }
                ?>

                <?php if ($scenarioScores !== []): ?>
                    <section class="profile-section">
                        <div class="profile-section__header">
                            <h2>Επίδοση ανά σενάριο</h2>
                        </div>
                        <div class="scenario-chart" role="list">
                            <?php foreach ($scenarioScores as $row): ?>
                                <?php
                                $pct = $maxScenarioScore > 0
                                    ? (int) round(($row['score'] / $maxScenarioScore) * 100)
                                    : 0;
                                ?>
                                <div class="scenario-chart__row" role="listitem">
                                    <div class="scenario-chart__head">
                                        <span class="scenario-chart__title">
                                            <?= htmlspecialchars($row['title'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                        <span class="scenario-chart__meta">
                                            <?= (int) $row['score'] ?> π. · <?= (int) $row['solved'] ?>/<?= (int) $row['attempts'] ?> λύσεις
                                        </span>
                                    </div>
                                    <div class="scenario-chart__track">
                                        <div class="scenario-chart__fill" style="width: <?= $pct ?>%;"></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endif; ?>

                <section class="profile-section">
                    <div class="profile-section__header">
                        <h2>Διακρίσεις</h2>
                        <span class="profile-counter"><?= (int) $unlockedCount ?> από <?= (int) $totalAchievements ?></span>
                    </div>

                    <?php if ($achievements === []): ?>
                        <p class="profile-empty">Δεν έχουν οριστεί ακόμη διακρίσεις.</p>
                    <?php else: ?>
                        <ul class="achievements-grid">
                            <?php
                            // Αντιστοίχιση κωδικού διάκρισης σε εικονίδιο για ξεκλείδωτα μετάλλια
                            $medalIcons = [
                                'first_case'   => '🔍',
                                'no_hints'     => '🚫',
                                'speedrun'     => '⏱',
                                'great_escape' => '🚪',
                            ];

                            foreach ($achievements as $ach):
                                $code     = (string) ($ach['code'] ?? $ach['slug'] ?? '');
                                $unlocked = !empty($ach['unlocked']);

                                // Εμφάνιση εικονιδίου διάκρισης όταν είναι ξεκλείδωτο, αλλιώς λουκέτο
                                $icon = $unlocked ? ($medalIcons[$code] ?? '★') : '🔒';

                                // Ανάγνωση και μορφοποίηση ημερομηνίας απονομής (d/m/Y) μόνο για ξεκλείδωτα σήματα
                                $awardedRaw       = $ach['awarded_at'] ?? $ach['unlocked_at'] ?? null;
                                $awardedFormatted = '';
                                if ($unlocked && !empty($awardedRaw)) {
                                    $ts = strtotime((string) $awardedRaw);
                                    if ($ts !== false) {
                                        $awardedFormatted = date('d/m/Y', $ts);
                                    }
                                }

                                // Κείμενο tooltip για προσβασιμότητα / hover
                                $tooltip = $awardedFormatted !== ''
                                    ? 'Ξεκλειδώθηκε: ' . $awardedFormatted
                                    : ($unlocked ? 'Ξεκλειδωμένο' : 'Κλειδωμένο');
                            ?>
                                <li class="badge-medal <?= $unlocked ? 'is-unlocked' : 'is-locked' ?>"
                                    title="<?= htmlspecialchars($tooltip, ENT_QUOTES, 'UTF-8') ?>">
                                    <span class="badge-medal__circle" aria-hidden="true"><?= $icon ?></span>
                                    <span class="badge-medal__title">
                                        <?= htmlspecialchars((string) ($ach['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                    <?php if ($awardedFormatted !== ''): ?>
                                        <!-- Διακριτική ετικέτα ημερομηνίας κάτω από τον τίτλο -->
                                        <span class="badge-medal__date"><?= htmlspecialchars($awardedFormatted, ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </section>

                <section class="profile-section">
                    <div class="profile-section__header">
                        <h2>Πρόσφατες υποθέσεις</h2>
                        <a class="profile-archive-link" href="<?= htmlspecialchars(url('backend/pages/archive.php'), ENT_QUOTES, 'UTF-8') ?>">Δες όλο το ιστορικό →</a>
                    </div>

                    <?php if ($recentGames === []): ?>
                        <p class="profile-empty">Δεν έχετε ακόμη καταγεγραμμένες προσπάθειες.</p>
                    <?php else: ?>
                        <ul class="recent-games">
                            <?php foreach ($recentGames as $game): ?>
                                <?php
                                $statusKey  = (string) ($game['status'] ?? '');
                                $statusText = $statusLabels[$statusKey] ?? strtoupper($statusKey);
                                $typeText   = ($game['type'] ?? '') === 'escape_room' ? 'ESCAPE' : 'ΦΟΝΟΣ';
                                $badgeClass = $statusKey === 'completed' ? 'badge-status--solved' : 'badge-status--failed';
                                ?>
                                <li class="recent-games__item">
                                    <?php
                                    $rawCover = trim((string) ($game['cover_image'] ?? ''));
                                    $coverUrl = $rawCover !== ''
                                        ? (preg_match('#^(https?://|/)#i', $rawCover) ? $rawCover : url($rawCover))
                                        : url('frontend/img/detective-placeholder.svg');
                                    $safeCoverCss = htmlspecialchars(
                                        str_replace(["'", '(', ')'], ['%27', '%28', '%29'], $coverUrl),
                                        ENT_QUOTES,
                                        'UTF-8'
                                    );
                                    ?>
                                    <div class="recent-games__thumb" aria-hidden="true" style="background-image: url('<?= $safeCoverCss ?>');"></div>
                                    <div class="recent-games__info">
                                        <span class="recent-games__title"><?= htmlspecialchars((string) $game['title'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <span class="recent-games__type"><?= htmlspecialchars($typeText, ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <div class="recent-games__meta">
                                        <span class="badge-status <?= $badgeClass ?>"><?= htmlspecialchars($statusText, ENT_QUOTES, 'UTF-8') ?></span>
                                        <span><?= htmlspecialchars(format_duration_mmss(isset($game['elapsed_seconds']) ? (int) $game['elapsed_seconds'] : null), ENT_QUOTES, 'UTF-8') ?></span>
                                        <strong class="recent-games__score"><?= (int) ($game['score'] ?? 0) ?> π.</strong>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </section>
            </div>
    </section>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>