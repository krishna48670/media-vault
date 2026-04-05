<?php
// ============================================================
// admin/partials/footer.php — Shared Admin Footer
// ============================================================
?>
    </div><!-- .page-body -->
  </main><!-- .main-content -->
</div><!-- .admin-layout -->

<!-- Global Confirm Modal -->
<div class="modal-overlay" id="confirm-modal">
  <div class="modal" style="max-width:400px">
    <div class="modal-header">
      <span class="modal-title">Confirm Action</span>
      <button class="modal-close" onclick="App.modal.close('confirm-modal')">✕</button>
    </div>
    <div class="modal-body">
      <p id="confirm-message" style="color:var(--text-secondary);font-size:0.9rem"></p>
    </div>
    <div class="modal-footer">
      <button class="btn btn-outline btn-sm" onclick="App.modal.close('confirm-modal')">Cancel</button>
      <button class="btn btn-danger btn-sm" id="confirm-ok-btn">Delete</button>
    </div>
  </div>
</div>

<script src="<?= APP_URL ?>/assets/js/admin.js"></script>
</body>
</html>
