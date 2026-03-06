<?php
require_once BASE_PATH . '/config/database.php';

$page_title = 'Equipment Hub';
$page_slug  = 'equipment-hub';

require_once BASE_PATH . '/includes/header.php';
?>

<div class="card mb-20">
  <div class="card-header">
    <span class="card-title">Equipment Hub</span>
    <span class="text-muted text-sm" id="hub-count">Loading…</span>
  </div>
  <div class="flex gap-12 mb-20" style="flex-wrap:wrap;align-items:center">
    <div class="search-box" style="flex:1;min-width:240px">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
      <input class="form-control" type="text" id="hub-search" placeholder="Search by name, brand, description, or port type…">
    </div>
    <select class="form-control" id="hub-status" style="width:auto;min-width:140px">
      <option value="">All Status</option>
      <option value="1">Active Only</option>
      <option value="0">Inactive Only</option>
    </select>
  </div>
  <div class="hub-grid" id="hub-grid">
    <div style="grid-column:1/-1;text-align:center;padding:40px;color:var(--text3)"><span class="spinner"></span></div>
  </div>
</div>

<!-- Detail modal -->
<div class="modal-overlay" id="hub-detail-modal">
  <div class="modal modal-lg">
    <div class="modal-header">
      <span class="modal-title" id="detail-title">Equipment Details</span>
      <button class="modal-close" onclick="closeModal('hub-detail-modal')">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
    </div>
    <div class="modal-body">
      <div class="row g-3 mb-3">
        <div class="col-md-6">
          <div class="scan-result-row" style="margin-bottom:12px"><span class="scan-result-key">Brand</span><strong id="detail-brand"></strong></div>
          <div class="scan-result-row" style="margin-bottom:12px"><span class="scan-result-key">Port Type</span><span id="detail-port"></span></div>
          <div class="scan-result-row" style="margin-bottom:12px"><span class="scan-result-key">Status</span><span id="detail-status"></span></div>
          <div class="scan-result-row" style="margin-bottom:12px"><span class="scan-result-key">Registered</span><span id="detail-created"></span></div>
          <div style="margin-top:16px">
            <p style="font-size:.8rem;font-weight:600;color:var(--text2);margin-bottom:6px;text-transform:uppercase;letter-spacing:.5px">Description</p>
            <p id="detail-description" style="color:var(--text2);font-size:.875rem;line-height:1.6"></p>
          </div>
        </div>
        <div class="col-md-6" style="text-align:center">
          <p style="font-size:.8rem;color:var(--text2);margin-bottom:8px">QR Code</p>
          <img id="detail-qr" src="" alt="QR Code" style="max-width:180px;background:#fff;padding:8px;border-radius:var(--radius-sm);border:1px solid var(--border)">
          <div style="margin-top:10px">
            <a id="detail-qr-download" class="btn btn-secondary btn-sm" download>
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:13px;height:13px"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
              Download QR
            </a>
          </div>
        </div>
      </div><!-- /.row -->

      <!-- Inventory history -->
      <div style="margin-bottom:16px">
        <p style="font-size:.8rem;font-weight:600;color:var(--text2);margin-bottom:8px;text-transform:uppercase;letter-spacing:.5px">Recent Inventory Entries</p>
        <div class="table-wrapper table-responsive">
          <table>
            <thead>
              <tr><th>Qty</th><th>Ports</th><th>Room</th><th>Rack Slot</th><th>Logged At</th><th>Logged By</th></tr>
            </thead>
            <tbody id="detail-inv-tbody"></tbody>
          </table>
        </div>
      </div>

      <!-- Activity history -->
      <div>
        <p style="font-size:.8rem;font-weight:600;color:var(--text2);margin-bottom:8px;text-transform:uppercase;letter-spacing:.5px">Activity History</p>
        <div class="table-wrapper table-responsive">
          <table>
            <thead>
              <tr><th>Action</th><th>Timestamp</th><th>By</th></tr>
            </thead>
            <tbody id="detail-act-tbody"></tbody>
          </table>
        </div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="closeModal('hub-detail-modal')">Close</button>
    </div>
  </div>
</div>

<script>
async function loadEquipmentCards() {
  const search = document.getElementById('hub-search').value;
  const active = document.getElementById('hub-status').value;
  let url = `api/equipment.php?`;
  if (search) url += `search=${encodeURIComponent(search)}&`;
  if (active !== '') url += `active=${active}&`;

  const json = await apiGet(url);
  const grid  = document.getElementById('hub-grid');

  document.getElementById('hub-count').textContent = `${json.total ?? 0} items`;

  if (!json.success || !json.data.length) {
    grid.innerHTML = `<div style="grid-column:1/-1">${emptyState('No equipment found')}</div>`;
    return;
  }

  grid.innerHTML = json.data.map(e => `
    <div class="hub-card">
      <div class="hub-card-top">
        ${e.qr_code_path
          ? `<img class="hub-qr-thumb" src="${BASE_URL}/${e.qr_code_path}" onerror="this.src=''" alt="QR">`
          : `<div class="hub-qr-thumb" style="display:flex;align-items:center;justify-content:center;color:var(--text3)"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:28px;height:28px"><polyline points="7 3 3 3 3 7"/><polyline points="17 3 21 3 21 7"/><polyline points="7 21 3 21 3 17"/><polyline points="17 21 21 21 21 17"/><rect x="7" y="7" width="10" height="10" rx="1"/></svg></div>`
        }
        <div>
          <div class="hub-card-name">${escapedHtml(e.unit_name)}</div>
          <div class="hub-card-brand">${escapedHtml(e.brand)}</div>
        </div>
      </div>
      <div class="hub-card-desc">${escapedHtml(e.description || 'No description provided.')}</div>
      <div class="hub-card-footer">
        ${badgeHtml(e.is_active ? 'active' : 'inactive')}
        ${e.port_type_name ? `<span class="badge badge-port">${escapedHtml(e.port_type_name)}</span>` : ''}
        <button class="btn btn-secondary btn-sm" style="margin-left:auto" onclick="viewDetail(${e.id})">View Details</button>
      </div>
    </div>
  `).join('');
}

async function viewDetail(id) {
  const json = await apiGet(`api/equipment.php?id=${id}`);
  if (!json.success) { toast('Failed to load equipment', 'error'); return; }
  const e = json.data;

  document.getElementById('detail-title').textContent       = e.unit_name;
  document.getElementById('detail-brand').textContent       = e.brand;
  document.getElementById('detail-port').textContent        = e.port_type_name || '—';
  document.getElementById('detail-status').innerHTML        = badgeHtml(e.is_active ? 'active' : 'inactive');
  document.getElementById('detail-created').textContent     = formatDate(e.created_at);
  document.getElementById('detail-description').textContent = e.description || '—';

  const qrSrc = e.qr_code_path ? `${BASE_URL}/${e.qr_code_path}` : '';
  document.getElementById('detail-qr').src              = qrSrc;
  document.getElementById('detail-qr-download').href    = qrSrc;
  document.getElementById('detail-qr-download').download = `qr-${e.unit_name}.png`;

  // Load inventory
  const invJson = await apiGet(`api/inventory.php?equipment_id=${id}&date_from=2000-01-01&date_to=2099-12-31`);
  const invTbody = document.getElementById('detail-inv-tbody');
  if (invJson.data?.length) {
    invTbody.innerHTML = invJson.data.slice(0,5).map(r => `
      <tr>
        <td>${r.quantity}</td>
        <td>${r.port_count}</td>
        <td>${escapedHtml(r.room_name || '—')}</td>
        <td>${escapedHtml(r.rack_slot || '—')}</td>
        <td>${formatDate(r.logged_at)}</td>
        <td>${escapedHtml(r.logged_by || '—')}</td>
      </tr>
    `).join('');
  } else {
    invTbody.innerHTML = `<tr><td colspan="6" class="text-muted text-center" style="padding:12px">No entries</td></tr>`;
  }

  // Load activity
  const actJson = await apiGet(`api/activity.php?equipment_id=${id}&date_from=2000-01-01&date_to=2099-12-31`);
  const actTbody = document.getElementById('detail-act-tbody');
  if (actJson.data?.length) {
    actTbody.innerHTML = actJson.data.slice(0,5).map(r => `
      <tr>
        <td>${badgeHtml(r.action_type)}</td>
        <td>${formatDate(r.performed_at)}</td>
        <td>${escapedHtml(r.performed_by || '—')}</td>
      </tr>
    `).join('');
  } else {
    actTbody.innerHTML = `<tr><td colspan="3" class="text-muted text-center" style="padding:12px">No activity</td></tr>`;
  }

  openModal('hub-detail-modal');
}

// Inline BASE_URL for card images
const BASE_URL = '<?= BASE_URL ?>';

document.getElementById('hub-search').addEventListener('input', debounce(loadEquipmentCards, 350));
document.getElementById('hub-status').addEventListener('change', loadEquipmentCards);

loadEquipmentCards();
</script>

<?php require_once BASE_PATH . '/includes/footer.php'; ?>
