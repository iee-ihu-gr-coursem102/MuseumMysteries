
<?php

require_once __DIR__ . '/../includes/bootstrap.php';
require_role('creator');

$pageTitle = 'Αρχείο Μουσείου';
$activeNav = 'archive';

require APP_ROOT . '/backend/includes/header.php';
?>

<section class="corkboard museum-archive">

    <h1>Αρχείο Μουσείου</h1>
    <p>Αναζήτηση αντικειμένων πολιτιστικής κληρονομιάς στη Europeana.</p>

    <form id="archive-search-form"
          data-endpoint="<?= e(url('backend/europeana/search.php')) ?>">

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

</section>

<script src="<?= url('frontend/js/archive.js') ?>" defer></script>

<?php require APP_ROOT . '/backend/includes/footer.php'; ?>
