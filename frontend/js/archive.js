const archiveForm = document.getElementById('archive-search-form');
const archiveMessage = document.getElementById('archive-message');
const archiveResults = document.getElementById('archive-results');
const archiveCount = document.getElementById('archive-count');
const archivePagination =
    document.getElementById('archive-pagination');

let archiveSearchParams = null;

const savedArtifactIds = new Set();
function markSaveButtons(europeanaId, state) {
    document.querySelectorAll('.archive-save-button').forEach(function (button) {
        if (button.dataset.europeanaId !== europeanaId) {
            return;
        }

        button.disabled = state !== 'idle';
        button.classList.toggle('is-saved', state === 'saved');
        button.textContent = {
            idle: '+ Στη συλλογή μου',
            saving: 'Αποθήκευση...',
            saved: '✓ Στη συλλογή μου'
        }[state];
    });
}

async function saveToCollection(europeanaId) {
    markSaveButtons(europeanaId, 'saving');

    try {
        const response = await fetch(
            archiveForm.dataset.collectionEndpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': archiveForm.dataset.collectionToken
                },
                body: JSON.stringify({ europeana_id: europeanaId })
            }
        );

        const data = await response.json();

        if (!response.ok || !data.success) {
            throw new Error(data.message || 'Αποτυχία αποθήκευσης.');
        }

        savedArtifactIds.add(europeanaId);
        markSaveButtons(europeanaId, 'saved');

    } catch (error) {
        markSaveButtons(europeanaId, 'idle');

        const message = error.message || 'Αποτυχία, δοκίμασε ξανά.';
        archiveMessage.textContent = message;

        if (artifactDialog.open) {
            artifactMessage.textContent = message;
        }
    }
}
async function searchArchive(page = 1) {
    try {
        const collectionResponse = await fetch(
            archiveForm.dataset.collectionEndpoint,
            { cache: 'no-store' }
        );
        const collectionData = await collectionResponse.json();

        if (collectionResponse.ok && collectionData.success) {
            for (const artifact of collectionData.items) {
                savedArtifactIds.add(artifact.europeana_id);
            }
        }
    } catch (error) {
        console.error('Αποτυχία ανάκτησης συλλογής:', error);
    }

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
    'Συνολικά αποτελέσματα: ' +
    Number(data.totalResults).toLocaleString('el-GR');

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

            // Χρονολογία και τόπος στην ίδια γραμμή.
            const dateValue = String(item.date_text ?? '').trim();
            const placeValue = String(
                item.place || item.country || ''
            ).trim();

            const datePlace = document.createElement('p');
            datePlace.className = 'archive-date-place';

            datePlace.textContent =
                (dateValue || '——') + ' · ' + (placeValue || '——');

            datePlace.title = datePlace.textContent;

            metadata.append(creator, datePlace);

            const completeness = document.createElement('div');
            completeness.className = 'archive-completeness';

            const fields = [
                ['Δημιουργός', item.creator],
                ['Χρονολογία', dateValue],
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

            // Προειδοποίηση όταν λείπει χρονιά ή τόπος.
            if (!dateValue || !placeValue) {
                const warning = document.createElement('span');
                warning.className = 'archive-warning';
                warning.textContent = '⚠';

                if (!dateValue && !placeValue) {
                    warning.title = 'Λείπει χρονιά και τόπος';
                } else if (!dateValue) {
                    warning.title = 'Λείπει χρονιά';
                } else {
                    warning.title = 'Λείπει τόπος';
                }

                warning.setAttribute('aria-label', warning.title);

                completeness.appendChild(warning);
            }

            metadata.appendChild(completeness);

            card.append(photo, caption, metadata);

            const saveButton = document.createElement('button');
            saveButton.type = 'button';
            saveButton.className = 'archive-save-button';
            saveButton.textContent = '+ Στη συλλογή μου';
            if (savedArtifactIds.has(item.europeana_id)) {
                saveButton.disabled = true;
                saveButton.textContent = '✓ Στη συλλογή μου';
                saveButton.classList.add('is-saved');
            }
            saveButton.addEventListener('keydown', function (event) {
                event.stopPropagation();
            });

saveButton.dataset.europeanaId = item.europeana_id;

saveButton.addEventListener('click', function (event) {
    event.stopPropagation();
    saveToCollection(item.europeana_id);
});

            card.appendChild(saveButton);
            // Άνοιγμα φακέλου αντικειμένου - Mockup 20.
            card.tabIndex = 0;
            card.setAttribute('role', 'button');
            card.setAttribute('aria-haspopup', 'dialog');
            card.setAttribute(
                'aria-label',
                'Λεπτομέρειες: ' + (item.title || 'Έκθεμα')
            );

            card.addEventListener('click', function () {
                openArtifactDetails(item.europeana_id);
            });

            card.addEventListener('keydown', function (event) {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    openArtifactDetails(item.europeana_id);
                }
            });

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

// Φάκελος αντικειμένου - Mockup 20.
const artifactDialog = document.getElementById('artifact-dialog');
const artifactMessage = document.getElementById('artifact-message');
const artifactContent = document.getElementById('artifact-content');

let artifactRequest = null;

// Κλείσιμο του φακέλου αντικειμένου.
document.getElementById('artifact-close')
    .addEventListener('click', function () {
        artifactDialog.close();
    });

artifactDialog.addEventListener('close', function () {
    if (artifactRequest) {
        artifactRequest.abort();
    }
});

// Ανάκτηση λεπτομερειών από το Record API.
async function openArtifactDetails(recordId) {
        const artifactSave = document.getElementById('artifact-save');

    if (artifactSave) {
        artifactSave.dataset.europeanaId = recordId;

        artifactSave.onclick = function () {
            saveToCollection(recordId);
        };

        markSaveButtons(
            recordId,
            savedArtifactIds.has(recordId) ? 'saved' : 'idle'
        );
        }

    if (artifactRequest) {
        artifactRequest.abort();
    }

    const request = new AbortController();
    artifactRequest = request;

    artifactContent.hidden = true;
    artifactMessage.textContent = 'Φόρτωση στοιχείων αντικειμένου...';

    if (!artifactDialog.open) {
        artifactDialog.showModal();
    }

    try {
        const params = new URLSearchParams({
            id: recordId
        });

        const response = await fetch(
            archiveForm.dataset.recordEndpoint +
            '?' + params.toString(),
            { signal: request.signal }
        );

        const data = await response.json();

        if (request.signal.aborted) {
            return;
        }

        if (!response.ok || !data.success || !data.artifact) {
            artifactMessage.textContent =
                data.message || 'Αποτυχία ανάκτησης στοιχείων.';
            return;
        }

        renderArtifactDetails(data.artifact, data.corrected_fields || []);
		artifactDialog.dispatchEvent(new CustomEvent('metadata:artifact', {
            detail: data.artifact
        }));

        artifactMessage.textContent = '';
        artifactContent.hidden = false;

    } catch (error) {
        if (error.name !== 'AbortError') {
            artifactMessage.textContent =
                'Αδυναμία επικοινωνίας με τον server.';
        }
    }
}

// Εμφάνιση μεταδεδομένων του αντικειμένου.
function renderArtifactDetails(artifact, correctedFields = []) {

    // id στοιχείου → πεδίο του artifact (το ίδιο όνομα με το metadata_corrections.field_name)
    const fields = {
        'artifact-title': 'title',
        'artifact-creator': 'creator',
        'artifact-date': 'date_text',
        'artifact-museum': 'museum',
        'artifact-place': 'place',
        'artifact-type': 'object_type',
        'artifact-description': 'description'
    };

    Object.entries(fields).forEach(function ([id, field]) {
        const element = document.getElementById(id);
        element.textContent =
            artifact[field] || 'Δεν υπάρχουν διαθέσιμα στοιχεία';

        // Εγκεκριμένη διόρθωση της κοινότητας: η ίδια ετικέτα με το «Τι έμαθες»
        if (correctedFields.includes(field)) {
            const tag = document.createElement('span');
            tag.className = 'learned__tag learned__tag--fixed artifact-fixed-tag';
            tag.title = 'Διόρθωση της κοινότητας, εγκεκριμένη από διαχειριστή';
            tag.textContent = '✎ Διόρθωση';
            element.append(' ', tag);
        }
    });

    renderArtifactLink(
        'artifact-source',
        artifact.source_url,
        'Προβολή στην αρχική πηγή'
    );

    renderArtifactLink(
        'artifact-rights',
        artifact.rights,
        formatArtifactRights(artifact.rights)
    );
    loadArtifactImage(artifact);
}

// Ασφαλής εμφάνιση εξωτερικών συνδέσμων.
function renderArtifactLink(id, value, label) {

    const container = document.getElementById(id);
    container.replaceChildren();

    if (!value) {
        container.textContent = 'Δεν υπάρχουν διαθέσιμα στοιχεία';
        return;
    }

    try {
        const address = new URL(value);

        if (!['http:', 'https:'].includes(address.protocol)) {
            container.textContent = value;
            return;
        }

        const link = document.createElement('a');

        link.href = address.href;
        link.textContent = label || value;
        link.target = '_blank';
        link.rel = 'noopener noreferrer';

        container.appendChild(link);

    } catch (error) {
        container.textContent = value;
    }
}

// Προβολή εικόνας και υποστήριξη IIIF.
let artifactViewer = null;

async function loadArtifactImage(artifact) {

    const viewer = document.getElementById('artifact-viewer');
    const status = document.getElementById('artifact-image-status');
    const request = artifactRequest;

    if (artifactViewer) {
        artifactViewer.destroy();
        artifactViewer = null;
    }

    viewer.replaceChildren();
    status.textContent = 'Φόρτωση εικόνας...';

    // Εμφάνιση απλής εικόνας όταν δεν υπάρχει διαθέσιμο IIIF.
    function showFallbackImage() {

        if (request.signal.aborted) {
            return;
        }

        if (artifactViewer) {
            artifactViewer.destroy();
            artifactViewer = null;
        }

        viewer.replaceChildren();

        const image = document.createElement('img');
        image.id = 'artifact-image';
        image.alt = artifact.title || 'Εικόνα εκθέματος';

        const sources = [
            artifact.image_url,
            artifact.thumbnail_url
        ].filter(function (value) {
            return typeof value === 'string' &&
                /^https?:\/\//i.test(value);
        });

        let index = 0;

        function nextImage() {
            if (index < sources.length) {
                image.src = sources[index++];
            } else {
                viewer.textContent = 'Η εικόνα δεν είναι διαθέσιμη.';
                status.textContent = '';
            }
        }

        image.addEventListener('error', nextImage);

        viewer.appendChild(image);
        nextImage();

        if (sources.length) {
            status.textContent = 'Απλή προβολή εικόνας (χωρίς IIIF).';
        }
    }

    if (!artifact.iiif_url || !window.OpenSeadragon) {
        showFallbackImage();
        return;
    }

    try {
        const manifestUrl = new URL(artifact.iiif_url);

        if (!['http:', 'https:'].includes(manifestUrl.protocol)) {
            throw new Error('Μη έγκυρο IIIF URL.');
        }

        const response = await fetch(manifestUrl.href, {
            signal: request.signal
        });

        if (!response.ok) {
            throw new Error('Αποτυχία φόρτωσης IIIF.');
        }

        const manifest = await response.json();

        if (request.signal.aborted) {
            return;
        }

        // Υποστήριξη IIIF Presentation API 2 και 3.
        const resource =
            manifest.sequences?.[0]?.canvases?.[0]
                ?.images?.[0]?.resource
            || manifest.items?.[0]?.items?.[0]
                ?.items?.[0]?.body;

        const service = Array.isArray(resource?.service)
            ? resource.service[0]
            : resource?.service;

        const serviceId = service?.id || service?.['@id'];

        if (!serviceId) {
            showFallbackImage();
            return;
        }

        const infoUrl = new URL(
            serviceId.replace(/\/$/, '') + '/info.json',
            manifestUrl
        );

        if (!['http:', 'https:'].includes(infoUrl.protocol)) {
            throw new Error('Μη έγκυρη υπηρεσία IIIF.');
        }

        artifactViewer = OpenSeadragon({
            id: 'artifact-viewer',
            tileSources: infoUrl.href,
            showNavigationControl: false,
            animationTime: 0.5
        });

        artifactViewer.addHandler('open', function () {
            if (!request.signal.aborted) {
                status.textContent = 'Εικόνα υψηλής ανάλυσης (IIIF).';
            }
        });

        artifactViewer.addHandler('open-failed', function () {
            showFallbackImage();
        });

    } catch (error) {
        if (error.name !== 'AbortError') {
            showFallbackImage();
        }
    }
}

// Μεγέθυνση και σμίκρυνση εικόνας.
function zoomArtifact(factor) {

    if (artifactViewer && artifactViewer.viewport) {
        artifactViewer.viewport.zoomBy(factor);
        artifactViewer.viewport.applyConstraints();
        return;
    }

    // Μεγέθυνση απλής εικόνας όταν δεν υπάρχει IIIF.
    const image = document.getElementById('artifact-image');

    if (!image) {
        return;
    }

    const currentZoom = Number(image.dataset.zoom || 1);

    const newZoom = Math.min(
        4,
        Math.max(1, currentZoom * factor)
    );

    image.dataset.zoom = newZoom;
    image.style.transform = 'scale(' + newZoom + ')';
}

document.getElementById('artifact-zoom-in')
    .addEventListener('click', function () {
        zoomArtifact(1.25);
    });

document.getElementById('artifact-zoom-out')
    .addEventListener('click', function () {
        zoomArtifact(0.8);
    });

// Προβολή εικόνας σε πλήρη οθόνη.
document.getElementById('artifact-fullscreen')
    .addEventListener('click', async function () {

        const viewer = document.getElementById('artifact-viewer');

        try {
            if (document.fullscreenElement) {
                await document.exitFullscreen();
            } else {
                await viewer.requestFullscreen();
            }
        } catch (error) {
            document.getElementById('artifact-image-status')
                .textContent = 'Η πλήρης οθόνη δεν είναι διαθέσιμη.';
        }
    });

// Αποδέσμευση του IIIF viewer κατά το κλείσιμο.
artifactDialog.addEventListener('close', function () {
    if (artifactViewer) {
        artifactViewer.destroy();
        artifactViewer = null;
    }
});
// Σύντομη ονομασία δικαιωμάτων χρήσης.
function formatArtifactRights(rights) {
    if (!rights) {
        return '';
    }

    const value = rights.toLowerCase();

    if (value.includes('creativecommons.org/publicdomain/mark/')) {
        return 'Public Domain';
    }

    if (value.includes('creativecommons.org/publicdomain/zero/')) {
        return 'CC0';
    }

    const cc = value.match(
        /creativecommons\.org\/licenses\/([a-z-]+)\/([\d.]+)/
    );

    if (cc) {
        return 'CC ' + cc[1].toUpperCase() + ' ' + cc[2];
    }

    if (value.includes('rightsstatements.org/vocab/inc/')) {
        return 'In Copyright';
    }

    return rights;
}

// Άνοιγμα φακέλου από τη «Συλλογή μου» (?open=<europeana id>&from=collection):
// ανοίγει κατευθείαν ο φάκελος, και με το κλείσιμο γυρνάμε στη συλλογή.
(function openFromLink() {
    const params = new URLSearchParams(window.location.search);
    const recordId = params.get('open') || '';

    if (!/^\/[0-9]+\/[a-zA-Z0-9_.-]+$/.test(recordId)) {
        return;
    }

    if (params.get('from') === 'collection') {
        savedArtifactIds.add(recordId);              // είναι ήδη στη συλλογή: «✓ Στη συλλογή μου»
        artifactDialog.addEventListener('close', function () {
            window.location.href = archiveForm.dataset.collectionPage;
        }, { once: true });
    }

    openArtifactDetails(recordId);
})();
