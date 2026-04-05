<?php
// ============================================================
// student/partials/footer.php — Student View Footer
// ============================================================
?>

<!-- Media Modal -->
<div class="media-modal-overlay" id="media-modal">
  <div class="media-modal">
    <div class="media-modal-header">
      <span class="media-modal-title" id="media-modal-title"></span>
      <button class="media-modal-close" onclick="MediaModal.close()">✕</button>
    </div>
    <div class="media-modal-body" id="media-modal-body"></div>
  </div>
</div>

<!-- Site Footer -->
<footer class="site-footer">
  <p>© <?= date('Y') ?> <?= APP_NAME ?> · <a href="<?= APP_URL ?>/admin/login.php">Admin</a></p>
</footer>

<script src="<?= APP_URL ?>/assets/js/student.js"></script>
</body>
</html>
