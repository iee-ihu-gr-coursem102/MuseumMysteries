<?php

require_once __DIR__ . '/../includes/bootstrap.php';
require_role('creator');

$pageTitle = 'Αρχείο Μουσείου';
$activeNav = 'archive';

require APP_ROOT . '/backend/includes/header.php';
?>

<style>
.museum-archive .archive-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 20px;
    align-items: start;
}

.museum-archive .archive-card {
    width: 100%;
    box-sizing: border-box;
    min-width: 0;
    padding: 10px 10px 16px;
}

.museum-archive .archive-card img,
.museum-archive .polaroid__blank {
    aspect-ratio: 16 / 9;
}

.museum-archive .archive-metadata {
    font-size: 14px;
    overflow-wrap: anywhere;
}

.museum-archive .archive-metadata p {
    margin: 6px 0;
}

@media (max-width: 1000px) {
    .museum-archive .archive-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 600px) {
    .museum-archive .archive-grid {
        grid-template-columns: 1fr;
    }
}

.museum-archive h1 {
    font-size: 26px;
    font-weight: bold;
    margin-bottom: 8px;
}

.museum-archive .archive-search-row {
    display: flex;
    gap: 15px;
    margin: 20px 0;
}

.museum-archive .archive-search-row input {
    flex: 1;
    min-width: 0;
    padding: 12px 16px;
    font-size: 16px;
    border: 1px solid #c5b69d;
    border-radius: 4px;
    background: #fffdf7;
}

.museum-archive .archive-search-row button {
    background: #b63827;
    color: white;
    padding: 12px 30px;
    border: none;
    border-radius: 4px;
    font-size: 16px;
    font-weight: bold;
    cursor: pointer;
}

.museum-archive .archive-filters {
    display: flex;
    flex-wrap: wrap;
    gap: 16px;
    align-items: flex-end;
    margin-bottom: 20px;
}

.museum-archive .archive-filters label {
    display: flex;
    flex-direction: column;
    gap: 6px;
    font-size: 14px;
}

.museum-archive .archive-filters input:not([type="checkbox"]),
.museum-archive .archive-filters select {
    padding: 10px;
    font-size: 14px;
    border: 1px solid #c5b69d;
    border-radius: 4px;
    background: #fffdf7;
}

.museum-archive .archive-filters label:last-child {
    flex-direction: row;
    align-items: center;
    padding-bottom: 10px;
}

.museum-archive #archive-count {
    margin: 16px 0;
    font-weight: bold;
}

.museum-archive .archive-completeness {
    display: flex;
    align-items: center;
    gap: 5px;
    margin-top: 12px;
}

.museum-archive .archive-dot {
    display: inline-block;
    width: 10px;
    height: 10px;
    border-radius: 50%;
}

.museum-archive .archive-dot--present {
    background: #368b45;
}

.museum-archive .archive-dot--missing {
    background: #c5bda9;
}

.museum-archive #archive-pagination {
    display: flex;
    justify-content: center;
    align-items: center;
    flex-wrap: wrap;
    gap: 16px;
    margin-top: 30px;
}

.museum-archive #archive-pagination button {
    background: #b63827;
    color: white;
    border: none;
    border-radius: 4px;
    padding: 10px 20px;
    font-size: 14px;
    cursor: pointer;
}

.museum-archive #archive-pagination button:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

.museum-archive #archive-pagination span {
    font-weight: bold;
}

</style>

<section class="corkboard museum-archive">

    <h    <h1>Αρχείο Μουσείου</h1>
    <p>Αναζήτηση αντικειμένων πολιτιστικής κληρονομιάς στη Europeana.</p>

    <form id="archive-search-form">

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

    <p id="archive-count"></p>

    <div id="archive-results" class="archive-grid"></div>

    <nav id="archive-pagination"
         aria-label="Σελιδοποίηση αποτελεσμάτων"></nav>

</section>
<script>
const archiveForm = document.getElementById('archive-search-form');
const archiveMessage = document.getElementById('archive-message');
const archiveResults = document.getElementById('archive-results');
const archiveCount = document.getElementById('archive-count');
const archivePagination =
    document.getElementById('archive-pagination');

let archiveSearchParams = null;

async function searchArchive(page = 1) {

        if (archiveSearchParams === null) {
        archiveSearchParams =
            new URLSearchParams(new FormData(archiveForm));
    }

    const params = new URLSearchParams(archiveSearchParams);
    params.set('page', page);

    archivePagination.replaceChildren();
    archiveMessage.textContent = 'Αναζήτηση εκθεμάτων...';
    archiveResults.replaceChildren();
    archiveCount.textContent = '';

    try {
        const response = await fetch(
            '../europeana/search.php?' + params.toString()
        );

        const data = await response.json();

        if (!response.ok || !data.success) {
            archiveMessage.textContent =
                data.message || 'Αποτυχία αναζήτησης.';
            return;
        }

        archiveMessage.textContent = data.message || '';

        archiveCount.textContent =
            'Συνολικά αποτελέσματα: ' + data.totalResults;

                // Εμφάνιση εκθεμάτων σε polaroid.
        data.items.forEach(function (item) {

            const card = document.createElement('figure');
            card.className = 'paper paper--white polaroid archive-card';

            const photo = document.createElement('div');
            photo.className = 'polaroid__photo';

            function showPlaceholder() {
                const placeholder = document.createElement('div');
                placeholder.className = 'polaroid__blank';
                placeholder.textContent = '?';
                photo.replaceChildren(placeholder);
            }

            if (item.image_url) {
                const image = document.createElement('img');
                image.src = item.image_url;
                image.alt = item.title || 'Έκθεμα μουσείου';
                image.loading = 'lazy';

                image.addEventListener('error', showPlaceholder);

                photo.appendChild(image);
            } else {
                showPlaceholder();
            }

            const caption = document.createElement('figcaption');
            caption.textContent = item.title || 'Χωρίς τίτλο';

            const metadata = document.createElement('div');
            metadata.className = 'archive-metadata';

            const creator = document.createElement('p');
            creator.textContent =
                item.creator || 'Άγνωστος δημιουργός';

            const date = document.createElement('p');
            date.textContent =
                item.date_text || 'Άγνωστη χρονολογία';

            metadata.append(creator, date);
            const completeness = document.createElement('div');
            completeness.className = 'archive-completeness';

            const fields = [
                ['Δημιουργός', item.creator],
                ['Χρονολογία', item.date_text],
                ['Εικόνα', item.image_url]
            ];

            fields.forEach(function ([label, value]) {
                const dot = document.createElement('span');

                dot.className = value
                    ? 'archive-dot archive-dot--present'
                    : 'archive-dot archive-dot--missing';

                dot.title = label + ': ' +
                    (value ? 'Διαθέσιμο' : 'Λείπει');

                dot.setAttribute('aria-label', dot.title);

                completeness.appendChild(dot);
            });

            metadata.appendChild(completeness);

            card.append(photo, caption, metadata);

            archiveResults.appendChild(card);
        });

        // Σελιδοποίηση αποτελεσμάτων.
        const totalPages = Math.min(
            50,
            Math.ceil(data.totalResults / 20)
        );

        if (totalPages > 1) {
            const previous = document.createElement('button');
            previous.textContent = '« Προηγούμενη';
            previous.disabled = page <= 1;
            previous.addEventListener('click', function () {
                searchArchive(page - 1);
            });

            const pageInfo = document.createElement('span');
            pageInfo.textContent =
                'Σελίδα ' + page + ' από ' + totalPages;

            const next = document.createElement('button');
            next.textContent = 'Επόμενη »';
            next.disabled = page >= totalPages;
            next.addEventListener('click', function () {
                searchArchive(page + 1);
            });

            archivePagination.append(previous, pageInfo, next);
        }

    } catch (error) {
        archiveMessage.textContent =
            'Αδυναμία επικοινωνίας με τον server.';
    }
}

archiveForm.addEventListener('submit', function (event) {
    event.preventDefault();
    archiveSearchParams = null;
    searchArchive(1);
});
</script>

<?php require APP_ROOT . '/backend/includes/footer.php'; ?>