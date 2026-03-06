  </div><!-- .page-content -->
</div><!-- .main-wrapper -->

<!-- Sidebar backdrop -->
<div class="sidebar-backdrop" id="sidebarBackdrop" onclick="toggleSidebar()"></div>

<!-- Toast container -->
<div class="toast-container" id="toastContainer"></div>

<!-- Confirm modal -->
<div class="modal-overlay" id="confirmModal">
  <div class="modal" style="max-width:420px">
    <div class="modal-header">
      <span class="modal-title" id="confirmTitle">Confirm Action</span>
      <button class="modal-close" onclick="closeConfirm()">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
    </div>
    <div class="modal-body">
      <p id="confirmMessage" style="color:var(--text2);font-size:.9rem;"></p>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="closeConfirm()">Cancel</button>
      <button class="btn btn-danger" id="confirmOkBtn">Confirm</button>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<style>
/* Bootstrap component dark overrides — vars defined in style.css */
body { background-color: var(--bg); color: var(--text); }
.card, .modal-overlay .modal { background-color: var(--surface); border-color: var(--border); color: var(--text); }
.card-header, .modal-header, .modal-footer { border-color: var(--border); }
.form-control, .form-select, input { background-color: var(--surface2) !important; border-color: var(--border) !important; color: var(--text) !important; }
.text-muted { color: var(--text2) !important; }
</style>
</body>
</html>
