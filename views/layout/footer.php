<?php
/**
 * ProShell ERP – Footer / Closing Tags
 */
?>
  <!-- Global JS -->
  <script src="<?= BASE_URL ?>/public/assets/js/app.js"></script>
  <?php if (isset($extraJs)): ?>
    <?= $extraJs ?>
  <?php endif; ?>
</body>
</html>
