(() => {
    const form = document.getElementById('artifact-correction-form');
    const dialog = document.getElementById('artifact-dialog');
    const panel = document.getElementById('artifact-correction-panel');

    if (!form || !dialog || !panel) return;

    const field = document.getElementById('correction-field');
    const value = document.getElementById('correction-value');
    const current = document.getElementById('artifact-correction-current');
    const message = document.getElementById('artifact-correction-message');
    const submit = form.querySelector('button[type="submit"]');

    let artifact = null;
    let generation = 0;

    function showMessage(text, state = '') {
        message.textContent = text;
        message.dataset.state = state;
    }

    function updateCurrentValue() {
        const original = artifact?.[field.value];

        current.textContent = original
            ? 'Υπάρχουσα τιμή: ' + original
            : 'Δεν υπάρχουν διαθέσιμα στοιχεία για αυτό το πεδίο.';

        value.maxLength = Number(
            field.selectedOptions[0]?.dataset.max || 255
        );
    }

    dialog.addEventListener('metadata:artifact', (event) => {
        generation++;
        artifact = event.detail;

        form.reset();
        form.elements.europeana_id.value =
            artifact?.europeana_id || '';

        panel.open = false;
        submit.disabled = !form.elements.europeana_id.value;

        showMessage('');
        updateCurrentValue();
    });

    dialog.addEventListener('close', () => {
        generation++;
        artifact = null;

        form.reset();
        panel.open = false;
        submit.disabled = true;

        showMessage('');
    });

    field.addEventListener('change', () => {
        value.value = '';
        showMessage('');
        updateCurrentValue();
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        if (!artifact || submit.disabled) return;

        const proposedValue = value.value.trim();

        if (!proposedValue) {
            showMessage(
                'Συμπλήρωσε την προτεινόμενη τιμή.',
                'error'
            );
            return;
        }

        const requestGeneration = generation;

        submit.disabled = true;
        showMessage('Υποβολή πρότασης...');

        try {
            const response = await fetch(form.dataset.endpoint, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': form.dataset.token
                },
                body: JSON.stringify({
                    europeana_id: form.elements.europeana_id.value,
                    field_name: field.value,
                    proposed_value: proposedValue
                })
            });

            const data = await response.json();

            if (requestGeneration !== generation) return;

            if (!response.ok || !data.success) {
                showMessage(
                    data.message || 'Η υποβολή απέτυχε.',
                    'error'
                );
                return;
            }

            showMessage(data.message, 'success');
            value.value = '';

        } catch (error) {
            if (requestGeneration === generation) {
                showMessage(
                    'Αδυναμία επικοινωνίας με τον server.',
                    'error'
                );
            }
        } finally {
            if (requestGeneration === generation) {
                submit.disabled = false;
            }
        }
    });

    submit.disabled = true;
})();