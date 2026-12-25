<?php
/**
 * Τα κομμάτια της ζωντανής συνεδρίας (#96) που ξαναζωγραφίζονται κάθε 5":
 * τα chips των παικτών, οι γραμμές του πίνακα «Πρόοδος ομάδας» και η κατάταξη.
 * Τα χρησιμοποιούν η σελίδα (session.php) και το api/session-live.php, ώστε το HTML να είναι ένα.
 */

/** Τα chips με τα ψευδώνυμα, με ✕ για αφαίρεση (το ✕ ανοίγει το #remove-participant) */
function render_session_chips(array $participants, bool $removable): string
{
    if (!$participants) {
        return '<p class="session__wait">Περιμένουμε τους ντετέκτιβ…</p>';
    }
    ob_start(); ?>
<ul class="session__chips">
  <?php foreach ($participants as $p): ?>
    <li class="session__chip">
      <?= e($p['nickname']) ?>
      <?php if ($removable): ?>
        <button class="session__remove" type="button"
                data-open="remove-participant"
                data-id="<?= (int) $p['id'] ?>"
                data-name="<?= e($p['nickname']) ?>"
                aria-label="Αφαίρεση <?= e($p['nickname']) ?>">✕</button>
      <?php endif; ?>
    </li>
  <?php endforeach; ?>
</ul>
<?php
    return ob_get_clean();
}

/** Οι γραμμές του πίνακα: ένας κύκλος ανά στήλη, με την κατάσταση του παίκτη στο τέλος */
function render_session_rows(array $progress, array $columns): string
{
    $words = [
        'done'    => 'βρέθηκε',
        'current' => 'το λύνει τώρα',
        'stuck'   => 'κολλημένος',
        'wrong'   => 'λάθος',
        'todo'    => 'δεν έφτασε ακόμα',
    ];
    ob_start();
    foreach ($progress as $row): ?>
<tr>
  <th scope="row">
    <?= e($row['nickname']) ?>
    <?php if ($row['state']['label'] !== ''): ?>
      <!-- στο κινητό η στήλη «κατάσταση» κρύβεται: φαίνεται εδώ, δίπλα στο όνομα -->
      <small class="session__tag session__tag--<?= e($row['state']['tone']) ?>"><?= e($row['state']['label']) ?></small>
    <?php endif; ?>
  </th>
  <?php foreach ($row['cells'] as $i => $cell): ?>
    <?php
      $label = $columns[$i] ?? '';
      $miss  = $row['misses'][$i] ?? 0;               // λάθος απαντήσεις στον γρίφο που λύνει τώρα
      $text  = $label . ': ' . $words[$cell] . ($miss ? ', ' . $miss . ($miss === 1 ? ' λάθος απάντηση' : ' λάθος απαντήσεις') : '');
    ?>
    <td data-label="<?= e(mb_strimwidth($label, 0, 10, '…')) ?>">
      <span class="session__dot session__dot--<?= e($cell) ?>" role="img" aria-label="<?= e($text) ?>" title="<?= e($text) ?>"><?php if ($miss): ?><span class="session__miss" aria-hidden="true"><?= $miss > 9 ? '9+' : $miss ?></span><?php endif; ?></span>
    </td>
  <?php endforeach; ?>
  <td class="session__state session__state--<?= e($row['state']['tone']) ?>"><?= e($row['state']['label']) ?></td>
</tr>
<?php endforeach;
    return ob_get_clean();
}

/**
 * Η κατάταξη της συνεδρίας (mockup 15, «Αυτή η συνεδρία»): οι τρεις πρώτοι σε polaroid και ο πίνακας.
 * Με τις κλάσεις του leaderboard.css, για να μοιάζει με τον Πίνακα Τιμής.
 * $me: ο συμμετέχων που βλέπει τη σελίδα (κόκκινη γραμμή «Εσύ»), ή null για τον Συγγραφέα.
 */
function render_session_ranking(array $ranking, ?int $me = null): string
{
    $podium = array_values(array_filter($ranking, static fn(array $r): bool => $r['rank'] !== null && $r['rank'] <= 3));
    ob_start(); ?>
<div class="leaderboard-content session-ranking">
  <?php if ($podium): ?>
    <div class="leaderboard-podium-col">
      <div class="leaderboard-podium" aria-label="Κορυφαίοι ντετέκτιβ">
        <?php foreach ([1, 0, 2] as $slot): ?>
          <?php if (!isset($podium[$slot])) { echo '<span></span>'; continue; } ?>
          <?php $p = $podium[$slot]; $place = $p['rank']; ?>
          <figure class="polaroid paper paper--white <?= [1 => '', 2 => 'paper--tilt-left', 3 => 'paper--tilt-right'][$place] ?> leaderboard-card leaderboard-card--rank-<?= $place ?>">
            <span class="rank-badge rank-badge--<?= $place ?>" aria-label="Θέση <?= $place ?>"><?= $place ?></span>
            <div class="leaderboard-avatar" aria-hidden="true">🕵️</div>
            <figcaption>
              <div class="leaderboard-card__name"><?= e($p['nickname']) ?></div>
              <div class="leaderboard-card__stats">
                <div><strong><?= (int) $p['score'] ?></strong> πόντοι</div>
                <div><?= e(format_seconds((int) $p['seconds'])) ?></div>
              </div>
            </figcaption>
          </figure>
        <?php endforeach; ?>
      </div>
      <p class="leaderboard-best-badge">Καλύτερος ντετέκτιβ: <?= e($podium[0]['nickname']) ?></p>
    </div>
  <?php endif; ?>

  <div class="leaderboard-table-col">
    <div class="paper paper--white table-wrap leaderboard-table-wrap">
      <table class="table leaderboard-table">
        <caption class="visually-hidden">Κατάταξη συνεδρίας</caption>
        <thead>
          <tr>
            <th scope="col">#</th>
            <th scope="col">Ντετέκτιβ</th>
            <th scope="col">Αποτέλεσμα</th>
            <th scope="col">Χρόνος</th>
            <th scope="col">Πόντοι</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($ranking as $r): ?>
            <?php $mine = $me !== null && $r['participant_id'] === $me; ?>
            <tr<?= $mine ? ' class="session-ranking__me" aria-current="true"' : '' ?>>
              <td class="table__num">
                <?php if ($r['rank'] !== null): ?>
                  <span class="rank-badge<?= $r['rank'] <= 3 ? ' rank-badge--' . $r['rank'] : ' rank-badge--plain' ?>"><?= $r['rank'] ?></span>
                <?php else: ?>—<?php endif; ?>
              </td>
              <td class="leaderboard-player"><?= $mine ? 'Εσύ (' . e($r['nickname']) . ')' : e($r['nickname']) ?></td>
              <td>
                <?php if ($r['status'] === 'completed'): ?>
                  <span class="leaderboard-status leaderboard-status--solved">ΛΥΘΗΚΕ</span>
                <?php elseif ($r['status'] === 'in_progress'): ?>
                  <em class="session-ranking__playing">παίζει…</em>
                <?php elseif ($r['status'] === null): ?>
                  <em class="session-ranking__playing">δεν ξεκίνησε</em>
                <?php else: ?>
                  <span class="leaderboard-status session-ranking__failed">ΑΝΕΞΙΧΝ.</span>
                <?php endif; ?>
              </td>
              <td class="table__num leaderboard-time"><?= $r['seconds'] !== null ? e(format_seconds($r['seconds'])) : '—' ?></td>
              <td class="table__num leaderboard-score"><?= $r['score'] ?? ($r['seconds'] !== null ? 0 : '—') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php
    return ob_get_clean();
}
