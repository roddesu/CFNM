<?php
require_once BASE_PATH . '/config/database.php';

$page_title = 'Inventory Log';
$page_slug  = 'inventory-log';

$rooms = db_rows("SELECT id, name FROM rooms ORDER BY name");

require_once BASE_PATH . '/includes/header.php';
?>

<!-- Filter bar -->
<div class="filter-bar">
  <div class="form-group">
    <label class="form-label">Date From</label>
    <input class="form-control" type="date" id="f-date-from" value="<?= date('Y-m-d', strtotime('-30 days')) ?>">
  </div>
  <div class="form-group">
    <label class="form-label">Date To</label>
    <input class="form-control" type="date" id="f-date-to" value="<?= date('Y-m-d') ?>">
  </div>
  <div class="form-group">
    <label class="form-label">Status</label>
    <select class="form-control" id="f-status">
      <option value="all">All</option>
      <option value="active">Active</option>
      <option value="inactive">Inactive</option>
    </select>
  </div>
  <div class="form-group">
    <label class="form-label">Room</label>
    <select class="form-control" id="f-room">
      <option value="">All Rooms</option>
      <?php foreach ($rooms as $r): ?>
      <option value="<?= $r['id'] ?>"><?= htmlspecialchars($r['name']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="search-box" style="align-self:flex-end">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
    <input class="form-control" type="text" id="f-search" placeholder="Search unit / brand…">
  </div>
  <div style="align-self:flex-end;display:flex;gap:8px">
    <button class="btn btn-primary btn-sm" onclick="loadInventory()">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:14px;height:14px"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 11-2.12-9.36L23 10"/></svg>
      Apply
    </button>
    <a id="export-btn" class="btn btn-secondary btn-sm" target="_blank">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:14px;height:14px"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
      Export CSV
    </a>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <span class="card-title">Inventory Records</span>
    <span id="inv-total" class="text-muted text-sm">Loading…</span>
  </div>
  <div class="table-wrapper table-responsive">
    <table id="inv-table">
      <thead>
        <tr>
          <th>Unit Name</th>
          <th>Brand</th>
          <th>Port Type</th>
          <th>Quantity</th>
          <th>Port Count</th>
          <th>Room</th>
          <th>Rack Slot</th>
          <th>Logged At</th>
          <th>Logged By</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody id="inv-tbody">
        <tr><td colspan="10" class="text-center" style="padding:32px"><span class="spinner"></span></td></tr>
      </tbody>
    </table>
  </div>
  <div id="inv-pagination"></div>
</div>

<script>
let invPage = 1;

function buildUrl(page = 1, format = 'json') {
  const p = new URLSearchParams({
    date_from: document.getElementById('f-date-from').value,
    date_to:   document.getElementById('f-date-to').value,
    status:    document.getElementById('f-status').value,
    room_id:   document.getElementById('f-room').value,
    search:    document.getElementById('f-search').value,
    page, format,
  });
  return `api/inventory.php?${p}`;
}

async function loadInventory(page = 1) {
  invPage = page;
  const tbody  = document.getElementById('inv-tbody');
  tbody.innerHTML = `<tr><td colspan="10" class="text-center" style="padding:24px">${spinner()}</td></tr>`;

  // Update CSV export link
  document.getElementById('export-btn').href = buildUrl(1, 'csv');

  const json = await apiGet(buildUrl(page));
  document.getElementById('inv-total').textContent = `${json.total ?? 0} records`;

  if (!json.success || !json.data.length) {
    tbody.innerHTML = `<tr><td colspan="10">${emptyState('No inventory records for this period')}</td></tr>`;
    document.getElementById('inv-pagination').innerHTML = '';
    return;
  }

  tbody.innerHTML = json.data.map(r => `
    <tr>
      <td><strong>${escapedHtml(r.unit_name)}</strong></td>
      <td>${escapedHtml(r.brand)}</td>
      <td>${r.port_type_name ? `<span class="badge badge-port">${escapedHtml(r.port_type_name)}</span>` : '—'}</td>
      <td><strong>${r.quantity}</strong></td>
      <td>${r.port_count}</td>
      <td>${r.room_name ? escapedHtml(r.room_name) : '—'}</td>
      <td><span class="tag">${escapedHtml(r.rack_slot || '—')}</span></td>
      <td style="white-space:nowrap">${formatDate(r.logged_at)}</td>
      <td>${escapedHtml(r.logged_by || '—')}</td>
      <td>${badgeHtml(r.status)}</td>
    </tr>
  `).join('');

  document.getElementById('inv-pagination').innerHTML =
    buildPagination(json.page, json.pages, 'loadInventory');
}

['f-date-from','f-date-to','f-status','f-room'].forEach(id =>
  document.getElementById(id).addEventListener('change', () => loadInventory(1))
);
document.getElementById('f-search').addEventListener('input', debounce(() => loadInventory(1), 350));

loadInventory();
</script>

<?php require_once BASE_PATH . '/includes/footer.php'; ?>
