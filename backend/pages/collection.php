<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/collection.php';

require_role('creator');

$user = current_user();
$creatorId = (int) ($user['id'] ?? 0);

if ($creatorId <= 0) {
    http_response_code(403);
    exit('Μη έγκυρος χρήστης.');
}

$pageTitle = 'Η συλλογή μου';
$activeNav = 'collection';

$artifacts = [];
$scenarios = [];
$scenarioMap = [];
$loadError = false;

$filter = $_GET['filter'] ?? 'all';

if (!is_string($filter)) {
    $filter = 'all';
}

try {
    $artifacts = fetch_creator_collection($creatorId);
    $scenarios = fetch_collection_scenarios($creatorId);
    $links = fetch_collection_scenario_links($creatorId);

    foreach ($links as $link) {
        $scenarioMap[(int) $link['artifact_id']][] =
            (int) $link['scenario_id'];
    }

} catch (Throwable $e) {
    error_log($e->getMessage());
    $loadError = true;
}

$filters = ['all' => 'Όλα'];

foreach ($scenarios as $scenario) {
    $filters['scenario-' . $scenario['id']] =
        $scenario['title'];
}

$filters['unused'] = 'Δεν χρησιμοποιούνται';
$filters['incomplete'] = 'Θέλουν διόρθωση';

if (!array_key_exists($filter, $filters)) {
    $filter = 'all';
}

$artifactCount = count($artifacts);

// Φιλτράρισμα της προσωπικής συλλογής.
$visibleArtifacts = array_filter(
    $artifacts,
    function ($artifact) use ($filter, $scenarioMap) {

        $scenarioIds =
            $scenarioMap[(int) $artifact['id']] ?? [];

        if ($filter === 'unused') {
            return empty($scenarioIds);
        }

        if ($filter === 'incomplete') {
            return trim((string) $artifact['date_text']) === ''
                || trim((string) $artifact['place']) === '';
        }

        if (strpos($filter, 'scenario-') === 0) {
            $scenarioId = (int) substr($filter, 9);

            return in_array($scenarioId, $scenarioIds, true);
        }

        return true;
    }
);

require APP_ROOT . '/backend/includes/header.php';
?>

<section class="museum-collection collection-page">

    <div class="collection-header">
        <h1>Η ΣΥΛΛΟΓΗ ΜΟΥ</h1>

        <?php if (!$loadError): ?>
            <p class="collection-count">
                <?= $artifactCount ?>
                <?= $artifactCount === 1
                    ? 'αποθηκευμένο αντικείμενο'
                    : 'αποθηκευμένα αντικείμενα' ?>
            </p>
        <?php endif; ?>
    </div>

    <?php if (!$loadError): ?>

        <nav class="collection-filters"
             aria-label="Φίλτρα συλλογής">

            <?php foreach ($filters as $key => $label): ?>

                <a
                    class="collection-filter<?= $filter === $key
                        ? ' is-active' : '' ?>"
                    href="?filter=<?= e($key) ?>"
                    <?= $filter === $key
                        ? 'aria-current="true"' : '' ?>
                >
                    <?= e($label) ?>
                </a>

            <?php endforeach; ?>

        </nav>

    <?php endif; ?>

    <?php if ($loadError): ?>

        <p role="alert">
            Δεν ήταν δυνατή η φόρτωση της συλλογής.
        </p>

    <?php elseif (empty($artifacts)): ?>

        <div class="paper paper--white collection-empty">
            <h2>Η συλλογή σου είναι ακόμη άδεια.</h2>
            <p>
                Αναζήτησε αντικείμενα στο Αρχείο Μουσείου
                και πρόσθεσέ τα στη συλλογή σου.
            </p>
        </div>

    <?php elseif (empty($visibleArtifacts)): ?>

        <div class="paper paper--white collection-empty">
            <p>Δεν υπάρχουν αντικείμενα για αυτό το φίλτρο.</p>
        </div>

    <?php else: ?>

        <div class="corkboard collection-board">

            <div class="collection-grid">

                <?php foreach ($visibleArtifacts as $artifact): ?>

                    <?php
                    $scenarioCount = count(
                        $scenarioMap[(int) $artifact['id']] ?? []
                    );
                    ?>

                   <?php
                   // Πάτημα στην κάρτα: ο φάκελος του εκθέματος στο Αρχείο (στοιχεία, εικόνα, πρόταση διόρθωσης)
                   $openUrl = url('backend/pages/archive.php?' . http_build_query([
                       'open' => (string) $artifact['europeana_id'],
                       'from' => 'collection',
                   ]));
                   ?>
                   <figure class="paper paper--white polaroid collection-card">
                      <span class="pin" aria-hidden="true"></span>
                      <a class="collection-card__open" href="<?= e($openUrl) ?>"
                         aria-label="Άνοιγμα φακέλου: <?= e($artifact['title']) ?>"></a>

                       <div class="polaroid__photo collection-photo">
                            <?php
                            $imageUrl = $artifact['image_url'] ?? '';
                            $scheme = parse_url($imageUrl, PHP_URL_SCHEME);
                            // Στη συλλογή η μικρογραφία της Europeana (υπολογίζεται από τη μεγάλη εικόνα).
                            // Στη βάση μένει η μεγάλη, που τη θέλει το παιχνίδι (κορνίζες, μεγέθυνση).
                            $thumbUrl = 'https://api.europeana.eu/thumbnail/v3/400/' . md5($imageUrl);
                            ?>

                            <?php if (in_array($scheme, ['http', 'https'], true)): ?>

                                <img
                                    src="<?= e($thumbUrl) ?>"
                                    data-full="<?= e($imageUrl) ?>"
                                    alt="<?= e($artifact['title']) ?>"
                                    loading="lazy"
                                    onerror="this.onerror = null; this.src = this.dataset.full;"
                                >

                            <?php else: ?>

                                <div class="polaroid__blank collection-no-image">
                                    ?
                                </div>

                            <?php endif; ?>

                        </div>

                        <figcaption>

                            <h3><?= e($artifact['title']) ?></h3>

                            <p>
                                <?= e($artifact['creator'] ?: 'Άγνωστος δημιουργός') ?>
                            </p>

                            <p>
                                <?= e($artifact['date_text'] ?: 'Άγνωστη χρονολογία') ?>
                            </p>

                            <div class="collection-status">

                                <?php if ($scenarioCount === 0): ?>

                                    Δεν χρησιμοποιείται

                                <?php elseif ($scenarioCount === 1): ?>

                                    Σε 1 σενάριο

                                <?php else: ?>

                                    Σε <?= $scenarioCount ?> σενάρια

                                <?php endif; ?>

                            </div>

                            <?php if (
                                trim((string) $artifact['date_text']) === ''
                                || trim((string) $artifact['place']) === ''
                            ): ?>

                                <div class="collection-status needs-correction">
                                    Θέλει συμπλήρωση στοιχείων
                                </div>

                            <?php endif; ?>

                        </figcaption>

                    </figure>

                <?php endforeach; ?>

            </div>

        </div>

    <?php endif; ?>

    <div class="collection-note paper">
        <p>
            Στο βήμα 3 του νέου σεναρίου τα αντικείμενα
            της συλλογής εμφανίζονται πρώτα για να
            τα σύρεις σε θέσεις.
        </p>
    </div>

    <div class="collection-actions">

        <a href="<?= e(url('backend/pages/archive.php')) ?>">
            Αναζήτηση στο αρχείο
        </a>

    </div>

</section>

<?php require APP_ROOT . '/backend/includes/footer.php'; ?>
