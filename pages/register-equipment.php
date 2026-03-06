<?php
require_once BASE_PATH . '/config/database.php';

$page_title = 'Register Equipment';
$page_slug  = 'register-equipment';

$port_types = db_rows("SELECT * FROM port_types ORDER BY name");

require_once BASE_PATH . '/includes/header.php';
?>

<div class="row g-3 align-items-start">
  <!-- Registration form -->
  <div class="col-md-6"><div class="card">
    <div class="card-header">
      <span class="card-title">Register New Equipment</span>
    </div>

    <form id="register-form">
      <div class="form-group">
        <label class="form-label" for="unit_name">Unit Name <span style="color:var(--error)">*</span></label>
        <input class="form-control" type="text" id="unit_name" name="unit_name" placeholder="e.g. Cisco Catalyst 2960-X" required>
      </div>
      <div class="form-group">
        <label class="form-label" for="brand">Brand <span style="color:var(--error)">*</span></label>
        <input class="form-control" type="text" id="brand" name="brand" placeholder="e.g. Cisco Systems" required>
      </div>
      <div class="form-group">
        <label class="form-label" for="port_type_id">Port Type</label>
        <select class="form-control" id="port_type_id" name="port_type_id">
          <option value="">— Select port type —</option>
          <?php foreach ($port_types as $pt): ?>
          <option value="<?= $pt['id'] ?>"><?= htmlspecialchars($pt['name']) ?> — <?= htmlspecialchars($pt['description']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label" for="description">Description</label>
        <textarea class="form-control" id="description" name="description" rows="3" placeholder="Technical specifications, notes, location details…"></textarea>
      </div>
      <div class="form-group">
        <label class="form-label" for="performed_by">Registered By</label>
        <input class="form-control" type="text" id="performed_by" name="performed_by" placeholder="Your name">
      </div>
      <div id="form-error" class="alert alert-error" style="display:none"></div>
      <button type="submit" class="btn btn-primary w-full" id="submit-btn">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/></svg>
        Register Equipment
      </button>
    </form>

    <!-- QR code preview (hidden until registration) -->
    <div id="qr-section" class="qr-section" style="display:none">
      <p style="color:var(--text2);font-size:.85rem;margin-bottom:12px">QR Code generated — print and attach to hardware</p>
      <img id="qr-preview" src="" alt="QR Code">
      <div style="margin-top:12px;display:flex;gap:8px;justify-content:center">
        <a id="qr-download" class="btn btn-secondary btn-sm" download>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
          Download QR
        </a>
      </div>
    </div>
  </div></div>

  <!-- Equipment list -->
  <div class="col-md-6"><div class="card">
    <div class="card-header">
      <span class="card-title">All Equipment</span>
      <div class="flex gap-8">
        <select class="form-control" id="filter-active" style="width:auto;padding:5px 10px;font-size:.8rem">
          <option value="">All</option>
          <option value="1">Active</option>
          <option value="0">Inactive</option>
        </select>
        <div class="search-box" style="min-width:160px">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
          <input class="form-control" type="text" id="search-equipment" placeholder="Search…">
        </div>
      </div>
    </div>
    <div class="table-wrapper table-responsive">
      <table>
        <thead>
          <tr>
            <th>Unit Name</th>
            <th>Brand</th>
            <th>Port Type</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody id="equipment-tbody">
          <tr><td colspan="5" class="text-center text-muted" style="padding:24px"><span class="spinner"></span></td></tr>
        </tbody>
      </table>
    </div>
    <div id="equip-pagination"></div>
  </div></div>
</div>

<!-- Edit Modal -->
<div class="modal-overlay" id="edit-modal">
  <div class="modal">
    <div class="modal-header">
      <span class="modal-title">Edit Equipment</span>
      <button class="modal-close" onclick="closeModal('edit-modal')">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
    </div>
    <div class="modal-body">
      <form id="edit-form">
        <input type="hidden" id="edit-id" name="id">
        <input type="hidden" name="action" value="update">
        <div class="form-group">
          <label class="form-label">Unit Name</label>
          <input class="form-control" type="text" id="edit-unit-name" name="unit_name" required>
        </div>
        <div class="form-group">
          <label class="form-label">Brand</label>
          <input class="form-control" type="text" id="edit-brand" name="brand" required>
        </div>
        <div class="form-group">
          <label class="form-label">Port Type</label>
          <select class="form-control" id="edit-port-type" name="port_type_id">
            <option value="">— None —</option>
            <?php foreach ($port_types as $pt): ?>
            <option value="<?= $pt['id'] ?>"><?= htmlspecialchars($pt['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Description</label>
          <textarea class="form-control" id="edit-description" name="description" rows="3"></textarea>
        </div>
      </form>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="closeModal('edit-modal')">Cancel</button>
      <button class="btn btn-primary" onclick="submitEdit()">Save Changes</button>
    </div>
  </div>
</div>

<script>
let equipPage = 1;

async function loadEquipmentTable() {
  const active = document.getElementById('filter-active').value;
  const search = document.getElementById('search-equipment').value;
  let url = `api/equipment.php?`;
  if (active !== '') url += `active=${active}&`;
  if (search)        url += `search=${encodeURIComponent(search)}&`;

  const json = await apiGet(url);
  const tbody = document.getElementById('equipment-tbody');

  if (!json.success || !json.data.length) {
    tbody.innerHTML = `<tr><td colspan="5">${emptyState('No equipment found')}</td></tr>`;
    return;
  }

  tbody.innerHTML = json.data.map(e => `
    <tr>
      <td>
        <div style="font-weight:600">${escapedHtml(e.unit_name)}</div>
        <div style="font-size:.75rem;color:var(--text2)">${escapedHtml(e.description || '').substring(0,60)}${(e.description||'').length>60?'…':''}</div>
      </td>
      <td>${escapedHtml(e.brand)}</td>
      <td>${e.port_type_name ? `<span class="badge badge-port">${escapedHtml(e.port_type_name)}</span>` : '—'}</td>
      <td>${badgeHtml(e.is_active ? 'active' : 'inactive')}</td>
      <td>
        <div class="flex gap-8">
          <button class="btn btn-icon" title="View QR" onclick="viewQr(${e.id},'${escapedHtml(e.unit_name)}')">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="7 3 3 3 3 7"/><polyline points="17 3 21 3 21 7"/><polyline points="7 21 3 21 3 17"/><polyline points="17 21 21 21 21 17"/><rect x="7" y="7" width="10" height="10" rx="1"/></svg>
          </button>
          <button class="btn btn-icon" title="Edit" onclick="openEditModal(${e.id},'${escapedHtml(e.unit_name)}','${escapedHtml(e.brand)}','${escapedHtml(e.description||'')}',${e.port_type_id||'null'})">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
          </button>
          ${e.is_active
            ? `<button class="btn btn-icon btn-danger" title="Deactivate" onclick="deactivate(${e.id},'${escapedHtml(e.unit_name)}')">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/></svg>
               </button>`
            : `<button class="btn btn-icon btn-success" title="Reactivate" onclick="reactivate(${e.id})">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 11-2.12-9.36L23 10"/></svg>
               </button>`
          }
        </div>
      </td>
    </tr>
  `).join('');
}

function openEditModal(id, name, brand, desc, portId) {
  document.getElementById('edit-id').value          = id;
  document.getElementById('edit-unit-name').value   = name;
  document.getElementById('edit-brand').value       = brand;
  document.getElementById('edit-description').value = desc;
  document.getElementById('edit-port-type').value   = portId ?? '';
  openModal('edit-modal');
}

async function submitEdit() {
  const form = document.getElementById('edit-form');
  const json = await apiPost('api/equipment.php', new FormData(form));
  if (json.success) {
    toast('Equipment updated!', 'success');
    closeModal('edit-modal');
    loadEquipmentTable();
  } else {
    toast(json.error ?? 'Update failed', 'error');
  }
}

async function deactivate(id, name) {
  const ok = await confirmDialog(`Deactivate "${name}"? It will be marked as Inactive and removed from active operations.`, 'Deactivate Equipment');
  if (!ok) return;
  const json = await apiPost('api/equipment.php', { action:'deactivate', id });
  if (json.success) { toast('Equipment deactivated', 'success'); loadEquipmentTable(); }
  else toast(json.error ?? 'Failed', 'error');
}

async function reactivate(id) {
  const json = await apiPost('api/equipment.php', { action:'activate', id });
  if (json.success) { toast('Equipment reactivated!', 'success'); loadEquipmentTable(); }
  else toast(json.error ?? 'Failed', 'error');
}

// QR modal
function viewQr(id, name) {
  const preview = document.getElementById('qr-preview');
  preview.src = `api/qr.php?equipment_id=${id}&t=${Date.now()}`;
  document.getElementById('qr-section').style.display = 'block';
  document.getElementById('qr-download').href = preview.src;
  document.getElementById('qr-download').download = `qr-${name}.png`;
  window.scrollTo({top: document.getElementById('qr-section').offsetTop - 20, behavior:'smooth'});
}

// Registration form
document.getElementById('register-form').addEventListener('submit', async e => {
  e.preventDefault();
  const btn = document.getElementById('submit-btn');
  btn.disabled = true;
  btn.innerHTML = spinner() + ' Registering…';

  const errEl = document.getElementById('form-error');
  errEl.style.display = 'none';

  const json = await apiPost('api/equipment.php', new FormData(e.target));

  btn.disabled = false;
  btn.innerHTML = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/></svg> Register Equipment`;

  if (json.success) {
    toast('Equipment registered successfully!', 'success');
    e.target.reset();

    if (json.qr_code_url) {
      const qrSection  = document.getElementById('qr-section');
      const qrPreview  = document.getElementById('qr-preview');
      const qrDownload = document.getElementById('qr-download');
      qrPreview.src    = json.qr_code_url + '?t=' + Date.now();
      qrDownload.href  = json.qr_code_url;
      qrSection.style.display = 'block';
    } else {
      toast('Warning: QR generation failed. You can regenerate it later.', 'warning');
    }
    loadEquipmentTable();
  } else {
    errEl.textContent    = json.error ?? 'Registration failed';
    errEl.style.display  = 'flex';
  }
});

// Filters
document.getElementById('filter-active').addEventListener('change', loadEquipmentTable);
document.getElementById('search-equipment').addEventListener('input', debounce(loadEquipmentTable, 350));

// Init
loadEquipmentTable();
</script>

<?php require_once BASE_PATH . '/includes/footer.php'; ?>
