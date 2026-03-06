<?php
require_once BASE_PATH . '/config/database.php';

$page_title = 'Dashboard';
$page_slug  = 'dashboard';

// Stats
$total_equip    = db_count("SELECT COUNT(*) FROM equipment");
$active_equip   = db_count("SELECT COUNT(*) FROM equipment WHERE is_active = 1");
$inactive_equip = db_count("SELECT COUNT(*) FROM equipment WHERE is_active = 0");
$scans_today    = db_count("SELECT COUNT(*) FROM inventory_log WHERE DATE(logged_at) = CURDATE()");

// Recent activity
$recent_activity = db_rows(
    "SELECT al.*, e.unit_name, e.brand
     FROM activity_log al
     LEFT JOIN equipment e ON e.id = al.equipment_id
     ORDER BY al.performed_at DESC LIMIT 10"
);

// Recent scans
$recent_scans = db_rows(
    "SELECT il.*, e.unit_name, e.brand, r.name AS room_name
     FROM inventory_log il
     JOIN equipment e ON e.id = il.equipment_id
     LEFT JOIN rooms r ON r.id = il.room_id
     ORDER BY il.logged_at DESC LIMIT 5"
);

require_once BASE_PATH . '/includes/header.php';
?>

<!-- Stat cards -->
<div class="stat-grid">
  <div class="stat-card">
    <div class="stat-label">Total Equipment</div>
    <div class="stat-value"><?= $total_equip ?></div>
    <div class="stat-sub">All registered items</div>
    <svg class="stat-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="8" rx="2"/><rect x="2" y="14" width="20" height="8" rx="2"/><line x1="6" y1="6" x2="6.01" y2="6"/><line x1="6" y1="18" x2="6.01" y2="18"/></svg>
  </div>
  <div class="stat-card" style="--glow:rgba(63,185,80,0.2)">
    <div class="stat-label">Active</div>
    <div class="stat-value" style="color:var(--success)"><?= $active_equip ?></div>
    <div class="stat-sub">Operational units</div>
    <svg class="stat-icon" style="color:var(--success)" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
  </div>
  <div class="stat-card" style="--glow:rgba(248,81,73,0.2)">
    <div class="stat-label">Inactive</div>
    <div class="stat-value" style="color:var(--error)"><?= $inactive_equip ?></div>
    <div class="stat-sub">Decommissioned units</div>
    <svg class="stat-icon" style="color:var(--error)" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
  </div>
  <div class="stat-card" style="--glow:rgba(210,153,34,0.2)">
    <div class="stat-label">Scans Today</div>
    <div class="stat-value" style="color:var(--warning)"><?= $scans_today ?></div>
    <div class="stat-sub"><?= date('d M Y') ?></div>
    <svg class="stat-icon" style="color:var(--warning)" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="7 3 3 3 3 7"/><polyline points="17 3 21 3 21 7"/><polyline points="7 21 3 21 3 17"/><polyline points="17 21 21 21 21 17"/><rect x="7" y="7" width="10" height="10" rx="1"/></svg>
  </div>
</div>

<!-- Quick access -->
<div class="d-flex flex-wrap gap-2 mb-4">
  <a href="?page=register-equipment" class="btn btn-primary">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/></svg>
    Register Equipment
  </a>
  <a href="?page=scanner" class="btn btn-secondary">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="7 3 3 3 3 7"/><polyline points="17 3 21 3 21 7"/><polyline points="7 21 3 21 3 17"/><polyline points="17 21 21 21 21 17"/><rect x="7" y="7" width="10" height="10" rx="1"/></svg>
    Open Scanner
  </a>
  <a href="?page=rack-map" class="btn btn-secondary">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="8" rx="2"/><rect x="2" y="14" width="20" height="8" rx="2"/></svg>
    Rack Map
  </a>
</div>

<div class="row g-3">
  <!-- Recent Activity -->
  <div class="col-md-6"><div class="card">
    <div class="card-header">
      <span class="card-title">Recent Activity</span>
      <a href="?page=activity-log" class="btn btn-secondary btn-sm">View All</a>
    </div>
    <?php if ($recent_activity): ?>
    <div class="table-wrapper table-responsive">
      <table>
        <thead>
          <tr><th>Equipment</th><th>Action</th><th>When</th></tr>
        </thead>
        <tbody>
          <?php foreach ($recent_activity as $a): ?>
          <tr>
            <td>
              <div style="font-weight:500"><?= htmlspecialchars($a['unit_name'] ?? '(deleted)') ?></div>
              <?php if ($a['brand']): ?>
              <div style="font-size:.75rem;color:var(--text2)"><?= htmlspecialchars($a['brand']) ?></div>
              <?php endif; ?>
            </td>
            <td><?php
              $badge_map = ['add'=>'badge-add','delete'=>'badge-delete','rename'=>'badge-rename','update'=>'badge-update'];
              $cls = $badge_map[$a['action_type']] ?? 'badge';
            ?><span class="badge <?= $cls ?>"><?= ucfirst($a['action_type']) ?></span></td>
            <td style="white-space:nowrap;font-size:.8rem;color:var(--text2)">
              <?= date('M d, H:i', strtotime($a['performed_at'])) ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php else: ?>
    <div class="empty-state" style="padding:32px">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="width:36px;height:36px"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/></svg>
      <p>No activity yet</p>
    </div>
    <?php endif; ?>
  </div></div>

  <!-- Recent Scans -->
  <div class="col-md-6"><div class="card">
    <div class="card-header">
      <span class="card-title">Recent Scans</span>
      <a href="?page=inventory-log" class="btn btn-secondary btn-sm">View All</a>
    </div>
    <?php if ($recent_scans): ?>
    <div class="table-wrapper table-responsive">
      <table>
        <thead>
          <tr><th>Equipment</th><th>Qty</th><th>Room</th><th>When</th></tr>
        </thead>
        <tbody>
          <?php foreach ($recent_scans as $s): ?>
          <tr>
            <td>
              <div style="font-weight:500"><?= htmlspecialchars($s['unit_name']) ?></div>
              <div style="font-size:.75rem;color:var(--text2)"><?= htmlspecialchars($s['brand']) ?></div>
            </td>
            <td><strong><?= $s['quantity'] ?></strong></td>
            <td><?= htmlspecialchars($s['room_name'] ?? '—') ?></td>
            <td style="white-space:nowrap;font-size:.8rem;color:var(--text2)">
              <?= date('M d, H:i', strtotime($s['logged_at'])) ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php else: ?>
    <div class="empty-state" style="padding:32px">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="width:36px;height:36px"><polyline points="7 3 3 3 3 7"/><polyline points="17 3 21 3 21 7"/></svg>
      <p>No scans recorded yet</p>
    </div>
    <?php endif; ?>
  </div></div>
</div>

<?php require_once BASE_PATH . '/includes/footer.php'; ?>
