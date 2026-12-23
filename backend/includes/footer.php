</main>
<?php if (($layout ?? 'default') === 'default'): ?>
<!-- Footer: μόνο στις κανονικές σελίδες (όχι στο παιχνίδι, όχι στις «bare») -->
<footer class="site-footer">
  <p class="site-footer__motto">Κάθε έργο κρύβει ένα μυστικό.</p>
  <nav class="site-footer__links" aria-label="Σύνδεσμοι υποσέλιδου">
    <a href="<?= url('backend/pages/help.php') ?>">Βοήθεια</a>
    <a href="https://www.europeana.eu" target="_blank" rel="noopener">Έργα από την Europeana ↗</a>
    <a href="<?= e(url('backend/pages/api-docs.php')) ?>">API</a>
  </nav>
  <p class="site-footer__meta">© <?= date('Y') ?> Museum Mysteries · Εργασία ΜΒ101 · ΔΙΠΑΕ</p>
</footer>
<?php endif; ?>
<?php if ($guide = current_guide()): ?>
<!-- Οδηγός της οθόνης (ΕΜ-24, ΕΜ-25): τα βήματα από το guides.php, για το guide.js -->
<script type="application/json" id="guide-data"><?= json_encode($guide, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<script src="<?= url('frontend/js/guide.js?v=' . filemtime(APP_ROOT . '/frontend/js/guide.js')) ?>" defer></script>
<?php endif; ?>
</body>
</html>
