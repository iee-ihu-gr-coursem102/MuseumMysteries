<?php
declare(strict_types=1);

/**
 * Κριτικές παικτών για ένα σενάριο (ΚΟ-09): μόνο ο Συγγραφέας του σεναρίου.
 * Μέσος όρος, πόσοι έδωσαν 1–5 αστέρια, και τα σχόλια με τη βαθμολογία του καθενός.
 */
require_once __DIR__ . '/../includes/bootstrap.php';

require_role('creator');
$authorId   = (int) current_user()['id'];
$scenarioId = (int) ($_GET['id'] ?? 0);

$stmt = db()->prepare('SELECT id, title, type, creator_id FROM scenarios WHERE id = ?');
$stmt->execute([$scenarioId]);
$scenario = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$scenario || (int) $scenario['creator_id'] !== $authorId) {
    flash('error', 'Βλέπεις κριτικές μόνο για δικά σου σενάρια.');
    redirect('backend/pages/scenario-edit.php');
}

// Πόσοι έδωσαν 1, 2, … 5 αστέρια
$stmt = db()->prepare('SELECT rating, COUNT(*) FROM ratings WHERE scenario_id = ? GROUP BY rating');
$stmt->execute([$scenarioId]);
$counts = array_fill(1, 5, 0);
foreach ($stmt->fetchAll(PDO::FETCH_KEY_PAIR) as $stars => $n) {
    $counts[(int) $stars] = (int) $n;
}
$total   = array_sum($counts);
$average = $total ? array_sum(array_map(fn($s) => $s * $counts[$s], array_keys($counts))) / $total : 0;

// Τα σχόλια, με τα αστέρια που έδωσε ο ίδιος παίκτης (αν έδωσε)
$stmt = db()->prepare(
    'SELECT c.body, c.created_at, u.username, r.rating
       FROM comments AS c
       JOIN users AS u        ON u.id = c.user_id
       LEFT JOIN ratings AS r ON r.user_id = c.user_id AND r.scenario_id = c.scenario_id
      WHERE c.scenario_id = ?
      ORDER BY c.created_at DESC, c.id DESC'
);
$stmt->execute([$scenarioId]);
$comments = $stmt->fetchAll(PDO::FETCH_ASSOC);

/** ★★★★☆ με τα σβηστά πιο αχνά */
$stars = fn(int $n): string => '<span class="reviews__stars" aria-label="' . $n . ' από 5">'
    . str_repeat('★', $n) . '<span class="reviews__stars-off">' . str_repeat('★', 5 - $n) . '</span></span>';

$pageTitle = 'Κριτικές · ' . $scenario['title'];
require APP_ROOT . '/backend/includes/header.php';
?>

<section class="reviews" aria-labelledby="reviews-title">
  <header class="reviews__head">
    <a class="reviews__back" href="<?= e(url('backend/pages/scenario-edit.php?id=' . $scenarioId)) ?>">← Στο σενάριο</a>
    <h1 class="reviews__title" id="reviews-title">Κριτικές παικτών <span>· <?= e($scenario['title']) ?></span></h1>
  </header>

  <div class="reviews__layout">
    <!-- Σύνοψη: μέσος όρος και πόσοι έδωσαν τι -->
    <aside class="paper paper--aged reviews__summary" aria-label="Σύνοψη αξιολογήσεων">
      <p class="reviews__average"><?= $total ? number_format($average, 1, ',', '') : '—' ?></p>
      <?= $stars((int) round($average)) ?>
      <p class="reviews__total"><?= $total ?> <?= $total === 1 ? 'αξιολόγηση' : 'αξιολογήσεις' ?> · <?= count($comments) ?> <?= count($comments) === 1 ? 'σχόλιο' : 'σχόλια' ?></p>

      <ul class="reviews__bars">
        <?php for ($s = 5; $s >= 1; $s--): ?>
          <li>
            <span><?= $s ?>★</span>
            <span class="reviews__bar"><span style="width: <?= $total ? round($counts[$s] / $total * 100) : 0 ?>%"></span></span>
            <span><?= $counts[$s] ?></span>
          </li>
        <?php endfor; ?>
      </ul>
    </aside>

    <!-- Τα σχόλια, σαν σημειώματα καρφιτσωμένα στον φάκελο -->
    <div class="reviews__list">
      <?php if (!$comments): ?>
        <p class="paper reviews__empty">Δεν υπάρχουν ακόμη σχόλια. Θα εμφανιστούν εδώ όταν οι παίκτες τελειώσουν την υπόθεση και γράψουν τη γνώμη τους.</p>
      <?php endif; ?>

      <?php foreach ($comments as $c): ?>
        <article class="paper paper--white reviews__card">
          <header class="reviews__card-head">
            <strong><?= e($c['username']) ?></strong>
            <?= $c['rating'] !== null ? $stars((int) $c['rating']) : '' ?>
            <time datetime="<?= e($c['created_at']) ?>"><?= e(date('d/m/Y', strtotime($c['created_at']))) ?></time>
          </header>
          <p class="reviews__body"><?= nl2br(e($c['body'])) ?></p>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php require APP_ROOT . '/backend/includes/footer.php'; ?>