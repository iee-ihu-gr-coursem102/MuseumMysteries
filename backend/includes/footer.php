</main>
<?php if (($layout ?? 'default') === 'default'): ?>
<!-- Footer: μόνο στις κανονικές σελίδες (όχι στο παιχνίδι, όχι στις «bare») -->
<footer class="site-footer">
  <p class="site-footer__motto">Κάθε έργο κρύβει ένα μυστικό.</p>
  <nav class="site-footer__links" aria-label="Σύνδεσμοι υποσέλιδου">
    <a href="<?= url('backend/pages/help.php') ?>">Βοήθεια</a>
    <a href="<?= url('backend/pages/about.php') ?>">Σχετικά</a>
    <a href="https://www.europeana.eu" target="_blank" rel="noopener">Έργα από την Europeana ↗</a>
    <a href="<?= e(url('backend/pages/api-docs.php')) ?>">API</a>
  </nav>
  <p class="site-footer__meta">© <?= date('Y') ?> Museum Mysteries · Εργασία ΜΒ101 · ΔΙΠΑΕ</p>


<!-- Κοινό modal αναφοράς προβλήματος (συμβατό με το data-open="report-modal" του main.js) -->
<dialog id="report-modal" class="modal" aria-labelledby="report-modal-title">
  <form method="post" action="<?= e(url('backend/actions/report-scenario.php')) ?>" class="report-form modal__body">
    <div class="modal__head">
      <h2 id="report-modal-title">Αναφορά προβλήματος</h2>
      <button type="button" class="link-button" data-close-report-modal aria-label="Κλείσιμο">✕</button>
    </div>

    <?php if (function_exists('csrf_field')): ?>
      <?= csrf_field() ?>
    <?php elseif (!empty($_SESSION['csrf_token'])): ?>
      <input type="hidden" name="csrf_token" value="<?= e((string) $_SESSION['csrf_token']) ?>">
    <?php endif; ?>

    <!-- Ενημερώνεται από το data-scenario-id του κουμπιού που άνοιξε το modal -->
    <input type="hidden" name="scenario_id" id="report-modal-scenario-id" value="">
    <!-- Η σελίδα που ήμασταν, χωρίς τον φάκελο της εφαρμογής (π.χ. backend/pages/game/solved.php?id=1) -->
    <?php $basePath = rtrim((string) parse_url(url(''), PHP_URL_PATH), '/'); ?>
    <input type="hidden" name="return_to" value="<?= e(ltrim(substr($_SERVER['REQUEST_URI'] ?? '', strlen($basePath)), '/')) ?>">

    <div class="report-form__field">
      <label for="report-category" class="report-form__label">Είδος προβλήματος</label>
      <select id="report-category" name="category" class="report-form__select">
        <option value="">— Επιλογή (προαιρετικό) —</option>
        <option value="puzzle_answer">Λάθος απάντηση σε γρίφο</option>
        <option value="evidence_image">Λάθος στοιχείο ή εικόνα</option>
        <option value="solution">Λάθος στη λύση</option>
        <option value="other">Άλλο</option>
      </select>
    </div>

    <div class="report-form__field">
      <label for="report-reason" class="report-form__label">Περιγραφή προβλήματος</label>
      <textarea id="report-reason"
                name="reason"
                rows="3"
                required
                minlength="5"
                maxlength="1000"
                class="report-form__textarea"
                placeholder="Π.χ. λάθος απάντηση ή αναντιστοιχία στοιχείου..."></textarea>
    </div>

    <div class="report-form__actions">
      <button type="button" class="btn btn--secondary btn--sm" data-close-report-modal>Ακύρωση</button>
      <button type="submit" class="btn btn--primary btn--sm">Υποβολή αναφοράς</button>
    </div>
  </form>
</dialog>

<script>
  (() => {
    const dialog = document.getElementById('report-modal');
    if (!dialog) return;
    const scenarioInput = document.getElementById('report-modal-scenario-id');

    // Συγχρονίζουμε το scenario_id όταν πατιέται κουμπί με data-open="report-modal"
    document.querySelectorAll('[data-open="report-modal"]').forEach((btn) => {
      btn.addEventListener('click', () => {
        if (scenarioInput && btn.dataset.scenarioId) {
          scenarioInput.value = btn.dataset.scenarioId;
        }
      });
    });

    dialog.querySelectorAll('[data-close-report-modal]').forEach((btn) => {
      btn.addEventListener('click', () => dialog.close());
    });

    // Αποστολή με fetch: η σελίδα δεν ξαναφορτώνει (η εφημερίδα δεν ξαναπέφτει) και ο παίκτης μένει εκεί που ήταν
    const form = dialog.querySelector('form');
    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      const submit = form.querySelector('[type="submit"]');
      submit.disabled = true;
      try {
        const res  = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' } });
        const data = await res.json();
        if (!res.ok || !data.ok) throw new Error(data.message);
        form.reset();
        dialog.close();
        showToast(data.message, 'success');
      } catch (err) {
        showToast(err.message || 'Η αναφορά δεν στάλθηκε. Δοκίμασε ξανά.', 'error');
      } finally {
        submit.disabled = false;
      }
    });

    // Μικρό μήνυμα κάτω δεξιά, με τα χρώματα των flash
    function showToast(text, type) {
      const toast = document.createElement('p');
      toast.className = `flash flash--${type} report-toast`;
      toast.setAttribute('role', 'status');
      toast.textContent = text;
      document.body.append(toast);
      setTimeout(() => toast.remove(), 4000);
    }
  })();
</script>
</footer>
<?php endif; ?>
<?php if ($guide = current_guide()): ?>
<!-- Οδηγός της οθόνης (ΕΜ-24, ΕΜ-25): τα βήματα από το guides.php, για το guide.js -->
<?php if (($layout ?? 'default') === 'bare'): ?>
<!-- Οθόνες χωρίς μπάρα (συνεδρία, είσοδος με κωδικό): ο οδηγός ξανά από κουμπί κάτω δεξιά -->
<button class="help-btn help-btn--float" type="button" data-guide-open aria-label="Οδηγός αυτής της οθόνης" title="Οδηγός αυτής της οθόνης"><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 4 3 6v14l6-2 6 2 6-2V4l-6 2-6-2z"/><path d="M9 4v14M15 6v14"/></svg></button>
<?php endif; ?>
<script type="application/json" id="guide-data"><?= json_encode($guide, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<script src="<?= url('frontend/js/guide.js?v=' . filemtime(APP_ROOT . '/frontend/js/guide.js')) ?>" defer></script>
<?php endif; ?>
</body>
</html>
