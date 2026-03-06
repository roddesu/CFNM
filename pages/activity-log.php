<?php
require_once BASE_PATH . '/config/database.php';

$page_title = 'Activity Log';
$page_slug  = 'activity-log';

require_once BASE_PATH . '/includes/header.php';
?>

<!-- Filter bar -->
<div class="filter-bar">
  <div class="form-group">
    <label class="form-label">Action Type</label>
    <select class="form-control" id="f-action">
      <option value="all">All Actions</option>
      <option value="add">Add</option>
      <option value="rename">Rename</option>
      <option value="update">Update</option>
      <option value="delete">Delete</option>
    </select>
  </div>
  <div class="form-group">
    <label class="form-label">Date From</label>
    <input class="form-control" type="date" id="f-date-from" value="<?= date('Y-m-d', strtotime('-30 days')) ?>">
  </div>
  <div class="form-group">
    <label class="form-label">Date To</label>
    <input class="form-control" type="date" id="f-date-to" value="<?= date('Y-m-d') ?>">
  </div>
  <div class="search-box" style="align-self:flex-end">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
    <input class="form-control" type="text" id="f-search" placeholder="Search equipment…">
  </div>
  <button class="btn btn-primary btn-sm" style="align-self:flex-end" onclick="loadActivity()">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:14px;height:14px"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 11-2.12-9.36L23 10"/></svg>
    Apply
  </button>
</div>

<div class="card">
  <div class="card-header">
    <span class="card-title">Activity Records</span>
    <span id="act-total" class="text-muted text-sm">Loading…</span>
  </div>
  <div class="table-wrapper table-responsive">
    <table id="activity-table">
      <thead>
        <tr>
          <th>Timestamp</th>
          <th>Equipment</th>
          <th>Action</th>
          <th>Changed Fields</th>
          <th>Performed By</th>
          <th></th>
        </tr>
      </thead>
      <tbody id="act-tbody">
        <tr><td colspan="6" class="text-center" style="padding:32px"><span class="spinner"></span></td></tr>
      </tbody>
    </table>
  </div>
  <div id="act-pagination"></div>
</div>

<script>
let actPage = 1;

function buildUrl(page = 1) {
  const p = new URLSearchParams({
    action_type: document.getElementById('f-action').value,
    date_from:   document.getElementById('f-date-from').value,
    date_to:     document.getElementById('f-date-to').value,
    search:      document.getElementById('f-search').value,
    page,
  });
  return `api/activity.php?${p}`;
}

async function loadActivity(page = 1) {
  actPage = page;
  const tbody = document.getElementById('act-tbody');
  tbody.innerHTML = `<tr><td colspan="6" class="text-center" style="padding:24px">${spinner()}</td></tr>`;

  const json = await apiGet(buildUrl(page));
  document.getElementById('act-total').textContent = `${json.total ?? 0} records`;

  if (!json.success || !json.data.length) {
    tbody.innerHTML = `<tr><td colspan="6">${emptyState('No activity records for this period')}</td></tr>`;
    document.getElementById('act-pagination').innerHTML = '';
    return;
  }

  const rows = json.data.map((r, idx) => {
    const summary = buildChangeSummary(r.action_type, r.old_value, r.new_value);
    return `
      <tr>
        <td style="white-space:nowrap">${formatDate(r.performed_at)}</td>
        <td>
          <strong>${escapedHtml(r.unit_name || '(deleted)')}</strong>
          ${r.brand ? `<div style="font-size:.75rem;color:var(--text2)">${escapedHtml(r.brand)}</div>` : ''}
        </td>
        <td>${badgeHtml(r.action_type)}</td>
        <td style="max-width:220px">${summary}</td>
        <td>${escapedHtml(r.performed_by || '—')}</td>
        <td>
          <button class="btn btn-secondary btn-sm" onclick="toggleDiff(${idx})">Details</button>
        </td>
      </tr>
      <tr id="diff-row-${idx}" class="expand-row" style="display:none">
        <td colspan="6">
          <div class="expand-content">
            ${renderDiff(r.old_value, r.new_value)}
          </div>
        </td>
      </tr>
    `;
  }).join('');

  tbody.innerHTML = rows;
  document.getElementById('act-pagination').innerHTML =
    buildPagination(json.page, json.pages, 'loadActivity');
}

function toggleDiff(idx) {
  const row = document.getElementById(`diff-row-${idx}`);
  row.style.display = row.style.display === 'none' ? 'table-row' : 'none';
}

function buildChangeSummary(action, oldVal, newVal) {
  try {
    const o = typeof oldVal === 'string' ? JSON.parse(oldVal) : (oldVal ?? {});
    const n = typeof newVal === 'string' ? JSON.parse(newVal) : (newVal ?? {});
    const keys = [...new Set([...Object.keys(o), ...Object.keys(n)])];
    const changed = keys.filter(k => JSON.stringify(o[k]) !== JSON.stringify(n[k]));
    if (!changed.length) return '<span class="text-muted">—</span>';
    return changed.map(k => `<span class="tag">${escapedHtml(k)}</span>`).join(' ');
  } catch {
    return '<span class="text-muted">—</span>';
  }
}

['f-action','f-date-from','f-date-to'].forEach(id =>
  document.getElementById(id).addEventListener('change', () => loadActivity(1))
);
document.getElementById('f-search').addEventListener('input', debounce(() => loadActivity(1), 350));

loadActivity();
</script>

<?php require_once BASE_PATH . '/includes/footer.php'; ?>
