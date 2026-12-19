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
</body>
</html>
