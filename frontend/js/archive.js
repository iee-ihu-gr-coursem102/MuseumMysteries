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
    archiveForm.dataset.endpoint + '?' + params.toString()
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