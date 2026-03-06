<?php
require_once BASE_PATH . '/config/database.php';

$page_title = 'QR Scanner';
$page_slug  = 'scanner';

$rooms = db_rows("SELECT id, name FROM rooms ORDER BY name");

require_once BASE_PATH . '/includes/header.php';
?>

<div class="scanner-layout">
  <!-- Left: Camera + Controls -->
  <div>
    <div class="card" style="margin-bottom:16px">
      <div class="card-header">
        <span class="card-title">Camera Feed</span>
        <div class="flex gap-8">
          <button class="btn btn-primary btn-sm" id="btn-start-scan">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:15px;height:15px"><polyline points="7 3 3 3 3 7"/><polyline points="17 3 21 3 21 7"/><polyline points="7 21 3 21 3 17"/><polyline points="17 21 21 21 21 17"/><rect x="7" y="7" width="10" height="10" rx="1"/></svg>
            Start Scanner
          </button>
          <button class="btn btn-danger btn-sm" id="btn-stop-scan" style="display:none">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:15px;height:15px"><rect x="6" y="6" width="12" height="12" rx="2"/></svg>
            Stop
          </button>
        </div>
      </div>

      <div class="scanner-camera-wrap">
        <video id="scanner-video" autoplay playsinline muted></video>
        <div class="scanner-overlay">
          <div class="scanner-crosshair"></div>
        </div>
        <div class="scanner-status" id="scan-status">Click "Start Scanner" to begin</div>
      </div>
    </div>

    <!-- Scan result -->
    <div class="card" style="margin-bottom:16px">
      <div class="card-header"><span class="card-title">Scan Result</span></div>
      <div class="scan-result idle" id="scan-result">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="width:40px;height:40px;color:var(--text3)"><path d="M3 7V5a2 2 0 012-2h2"/><path d="M17 3h2a2 2 0 012 2v2"/><path d="M21 17v2a2 2 0 01-2 2h-2"/><path d="M7 21H5a2 2 0 01-2-2v-2"/></svg>
        <p style="color:var(--text3);margin-top:8px">Awaiting scan…</p>
      </div>
    </div>

    <!-- Scan fields -->
    <div class="card">
      <div class="card-header"><span class="card-title">Inventory Update Fields</span></div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Quantity</label>
          <input class="form-control" type="number" id="f-quantity" value="1" min="0">
        </div>
        <div class="form-group">
          <label class="form-label">Port Count</label>
          <input class="form-control" type="number" id="f-port-count" value="0" min="0">
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Room</label>
          <select class="form-control" id="f-room">
            <option value="">— Select room —</option>
            <?php foreach ($rooms as $r): ?>
            <option value="<?= $r['id'] ?>"><?= htmlspecialchars($r['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Rack Slot</label>
          <input class="form-control" type="text" id="f-rack-slot" placeholder="e.g. RACK-A / Slot 5">
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Logged By</label>
        <input class="form-control" type="text" id="f-logged-by" placeholder="Your name" value="Field User">
      </div>
      <div class="form-group">
        <label class="form-label">Notes</label>
        <textarea class="form-control" id="f-notes" rows="2" placeholder="Optional notes…"></textarea>
      </div>
    </div>
  </div>

  <!-- Right: Recent scans -->
  <div class="card" style="height:fit-content">
    <div class="card-header">
      <span class="card-title">Recent Scans</span>
      <span id="scan-count" class="badge badge-active">0</span>
    </div>
    <div class="table-wrapper">
      <table>
        <thead>
          <tr>
            <th>Unit Name</th>
            <th>Brand</th>
            <th>Qty</th>
            <th>Ports</th>
            <th>Time</th>
          </tr>
        </thead>
        <tbody id="recent-scans-list">
          <tr><td colspan="5" class="text-center text-muted" style="padding:24px">No scans yet</td></tr>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
// Track scan count
const _origAppend = window.appendRecentScan ?? null;
window.appendRecentScan = function(json) {
  // Remove "no scans yet" placeholder
  const list = document.getElementById('recent-scans-list');
  if (list.firstElementChild?.colSpan) list.innerHTML = '';

  // Update count badge
  const cnt = document.getElementById('scan-count');
  cnt.textContent = parseInt(cnt.textContent||0) + 1;

  // Let scanner.js do its thing
  if (_origAppend) _origAppend(json);
  else {
    const e  = json.equipment;
    const li = document.createElement('tr');
    li.innerHTML = `
      <td><strong>${escapedHtml(e.unit_name)}</strong></td>
      <td>${escapedHtml(e.brand)}</td>
      <td>${json.logged?.quantity ?? 1}</td>
      <td>${json.logged?.port_count ?? 0}</td>
      <td>${new Date().toLocaleTimeString()}</td>
    `;
    list.prepend(li);
    while (list.children.length > 10) list.lastChild.remove();
  }
};
</script>

<?php require_once BASE_PATH . '/includes/footer.php'; ?>
