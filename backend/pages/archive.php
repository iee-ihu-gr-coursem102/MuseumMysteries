<?php

require_once __DIR__ . '/../includes/bootstrap.php';
require_role('creator');
require_once __DIR__ . '/../includes/metadata-corrections.php';

if (empty($_SESSION['metadata_correction_token'])) {
    $_SESSION['metadata_correction_token'] = bin2hex(random_bytes(32));
}

if (empty($_SESSION['collection_csrf_token'])) {
    $_SESSION['collection_csrf_token'] = bin2hex(random_bytes(32));
}

$pageTitle = 'Αρχείο Μουσείου';
$activeNav = 'archive';

require APP_ROOT . '/backend/includes/header.php';
?>

<section class="corkboard museum-archive">

    <h1>Αρχείο Μουσείου</h1>
    <p>Αναζήτηση αντικειμένων πολιτιστικής κληρονομιάς στη Europeana.</p>

        <form id="archive-search-form"
        data-collection-endpoint="<?= e(url('backend/api/save-collection.php')) ?>"
        data-collection-token="<?= e($_SESSION['collection_csrf_token']) ?>"
        data-endpoint="<?= e(url('backend/europeana/search.php')) ?>"
        data-record-endpoint="<?= e(url('backend/europeana/record.php')) ?>"
        data-collection-page="<?= e(url('backend/pages/collection.php')) ?>">

        <div class="archive-search-row">
            <input
                type="search"
                name="q"
                id="archive-query"
                placeholder="π.χ. Paris 1890"
                aria-label="Αναζήτηση εκθεμάτων"
                required
            >

            <button type="submit">Αναζήτηση</button>
        </div>

        <div class="archive-filters">

            <label>
                Από έτος
                <input type="number" name="year_from"
                       min="1" max="9999" placeholder="1850">
            </label>

            <label>
                Έως έτος
                <input type="number" name="year_to"
                       min="1" max="9999" placeholder="1900">
            </label>

            <label>
                Τύπος
                <select name="type">
                    <option value="">Όλοι οι τύποι</option>
                    <option value="IMAGE">Εικόνα</option>
                    <option value="TEXT">Κείμενο</option>
                    <option value="SOUND">Ήχος</option>
                    <option value="VIDEO">Βίντεο</option>
                    <option value="3D">3D αντικείμενο</option>
                </select>
            </label>

            <label>
                Χώρα / Τόπος
                <input type="text" name="country"
                       placeholder="π.χ. France">
            </label>

            <label>
                <input type="checkbox" name="complete" value="1">
                Μόνο με πλήρη στοιχεία
            </label>

        </div>

    </form>

    <div id="archive-message" role="status"></div>

    <div class="archive-results-header">

        <p id="archive-count"></p>

        <div class="archive-legend" aria-label="Υπόμνημα πληρότητας">
            <span class="archive-legend-item">
                <span class="archive-legend-dots" aria-hidden="true">
                    <span class="archive-dot archive-dot--present"></span>
                    <span class="archive-dot archive-dot--present"></span>
                    <span class="archive-dot archive-dot--present"></span>
                </span>
                πλήρη στοιχεία
            </span>

            <span class="archive-legend-separator" aria-hidden="true">·</span>

            <span class="archive-legend-item">
                <span class="archive-warning" aria-hidden="true">⚠</span>
                λείπει χρονιά/τόπος
            </span>
        </div>

    </div>

    <div id="archive-results" class="archive-grid"></div>

    <nav id="archive-pagination"
         aria-label="Σελιδοποίηση αποτελεσμάτων"></nav>

    <!-- Φάκελος αντικειμένου - Mockup 20 -->
    <dialog id="artifact-dialog"
            class="artifact-dialog"
            aria-labelledby="artifact-dialog-title">

        <div class="artifact-dialog-header">
            <h2 id="artifact-dialog-title">Φάκελος Αντικειμένου</h2>

            <button type="button" id="artifact-close"
                    aria-label="Κλείσιμο">×</button>
        </div>

        <p id="artifact-message" role="status"></p>

        <div id="artifact-content" class="artifact-content" hidden>

            <div class="artifact-visual">

                <div id="artifact-viewer" class="artifact-viewer">
                    <img id="artifact-image" alt="Εικόνα εκθέματος">
                </div>

                <div class="artifact-zoom-controls">
                    <button type="button" id="artifact-zoom-in"
                            aria-label="Μεγέθυνση">+</button>

                    <button type="button" id="artifact-zoom-out"
                            aria-label="Σμίκρυνση">−</button>

                    <button type="button" id="artifact-fullscreen">
                        Πλήρης οθόνη
                    </button>
                </div>

                <p id="artifact-image-status" role="status"></p>

            </div>

            <div class="artifact-details">

                <h3 id="artifact-title"></h3>

  <button type="button" id="artifact-save"
        class="archive-save-button artifact-save-button">
    + Στη συλλογή μου
  </button>

                <dl>
                    <dt>Δημιουργός</dt>
                    <dd id="artifact-creator"></dd>

                    <dt>Χρονολογία</dt>
                    <dd id="artifact-date"></dd>

                    <dt>Μουσείο / Φορέας</dt>
                    <dd id="artifact-museum"></dd>

                    <dt>Τόπος</dt>
                    <dd id="artifact-place"></dd>

                    <dt>Τύπος αντικειμένου</dt>
                    <dd id="artifact-type"></dd>
                </dl>

                <h4>Περιγραφή</h4>
                <p id="artifact-description"></p>

                <h4>Πηγή</h4>
                <p id="artifact-source"></p>

                <h4>Δικαιώματα χρήσης</h4>
                <p id="artifact-rights"></p>
				<details id="artifact-correction-panel" class="artifact-correction">
    <summary>Πρότεινε διόρθωση μεταδεδομένων</summary>

    <form id="artifact-correction-form"
          method="post"
          data-endpoint="<?= e(url('backend/api/metadata-corrections.php')) ?>"
          data-token="<?= e($_SESSION['metadata_correction_token']) ?>">

        <input type="hidden" name="europeana_id">

        <div class="field">
            <label for="correction-field">Πεδίο διόρθωσης</label>

            <select id="correction-field" name="field_name" class="input input--select" required>
                <?php foreach (metadata_correction_fields() as $key => $field): ?>
                    <option value="<?= e($key) ?>"
                            data-max="<?= (int) $field['max'] ?>"
                            <?= $key === 'date_text' ? 'selected' : '' ?>>
                        <?= e($field['label']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <p id="artifact-correction-current"></p>

        <div class="field">
            <label for="correction-value">Προτεινόμενη τιμή</label>

            <textarea id="correction-value" class="input"
                      placeholder="Γράψε τη σωστή τιμή…"
                      name="proposed_value"
                      rows="3"
                      maxlength="100"
                      aria-describedby="artifact-correction-current"
                      required></textarea>
        </div>

        <button type="submit" class="btn btn--primary">
            Υποβολή πρότασης
        </button>

        <p id="artifact-correction-message" role="status"></p>

    </form>
</details>

            </div>

        </div>

    </dialog>

</section>

<script src="<?= e(url('frontend/js/vendor/openseadragon.min.js')) ?>" defer></script>
<script src="<?= url('frontend/js/archive.js') ?>" defer></script>
<script src="<?= e(url('frontend/js/metadata-corrections.js')) ?>" defer></script>

<?php require APP_ROOT . '/backend/includes/footer.php'; ?>