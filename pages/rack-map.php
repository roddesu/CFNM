<?php
require_once BASE_PATH . '/config/database.php';

$page_title = 'Rack Map';
$page_slug  = 'rack-map';

require_once BASE_PATH . '/includes/header.php';
?>

<div class="card mb-20">
  <div class="card-header">
    <div class="flex gap-12" style="align-items:center">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:20px;height:20px;color:var(--accent3)"><rect x="2" y="2" width="20" height="8" rx="2"/><rect x="2" y="14" width="20" height="8" rx="2"/><line x1="6" y1="6" x2="6.01" y2="6"/><line x1="6" y1="18" x2="6.01" y2="18"/></svg>
      <select class="form-control" id="room-select" style="width:auto;min-width:260px">
        <option value="">— Select a room —</option>
      </select>
      <span id="room-info" style="color:var(--text2);font-size:.85rem"></span>
    </div>
    <div class="flex gap-8">
      <button class="btn btn-primary btn-sm" onclick="showAddRackModal()">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:14px;height:14px"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        Add Rack
      </button>
    </div>
  </div>

  <!-- Legend -->
  <div class="flex gap-12 mt-16 mb-16" style="flex-wrap:wrap">
    <div class="flex gap-8" style="align-items:center">
      <div style="width:16px;height:16px;background:var(--slot-active-bg);border:1px solid var(--slot-active-border);border-radius:3px"></div>
      <span class="text-sm text-muted">Occupied (Active)</span>
    </div>
    <div class="flex gap-8" style="align-items:center">
      <div style="width:16px;height:16px;background:var(--slot-inactive-bg);border:1px solid var(--slot-inactive-border);border-radius:3px"></div>
      <span class="text-sm text-muted">Occupied (Inactive)</span>
    </div>
    <div class="flex gap-8" style="align-items:center">
      <div style="width:16px;height:16px;background:var(--slot-empty-bg);border:1px solid var(--border);border-radius:3px;"></div>
      <span class="text-sm text-muted">Empty</span>
    </div>
  </div>

  <div class="rack-container" id="rack-container">
    <div style="padding:40px;color:var(--text3);text-align:center;width:100%">Select a room above to view its rack layout</div>
  </div>
</div>

<!-- Equipment detail modal -->
<div class="modal-overlay" id="equip-detail-modal">
  <div class="modal modal-lg">
    <div class="modal-header">
      <span class="modal-title" id="popover-title">Equipment Detail</span>
      <button class="modal-close" onclick="closeModal('equip-detail-modal')">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
    </div>
    <div class="modal-body">
      <div class="row g-3">
        <div class="col-md-6">
          <div class="scan-result-row mb-16"><span class="scan-result-key">Brand</span><strong id="popover-brand"></strong></div>
          <div class="scan-result-row mb-16"><span class="scan-result-key">Port Type</span><span id="popover-port"></span></div>
          <div class="scan-result-row mb-16"><span class="scan-result-key">Status</span><span id="popover-status"></span></div>
          <div class="scan-result-row mb-16"><span class="scan-result-key">Assigned</span><span id="popover-assigned"></span></div>
          <div style="margin-top:20px">
            <p style="font-size:.8rem;font-weight:600;color:var(--text2);margin-bottom:8px;text-transform:uppercase;letter-spacing:.5px">Last Inventory Entry</p>
            <div id="popover-last-log"></div>
          </div>
        </div>
        <div class="col-md-6" style="text-align:center">
          <p style="font-size:.8rem;color:var(--text2);margin-bottom:8px">QR Code</p>
          <img id="popover-qr" src="" alt="QR Code" style="max-width:160px;background:#fff;padding:8px;border-radius:var(--radius-sm);border:1px solid var(--border)">
        </div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-danger btn-sm" id="btn-unassign">Unassign from Slot</button>
      <button class="btn btn-secondary" onclick="closeModal('equip-detail-modal')">Close</button>
    </div>
  </div>
</div>

<!-- Assign modal -->
<div class="modal-overlay" id="assign-modal">
  <div class="modal" style="max-width:420px">
    <div class="modal-header">
      <span class="modal-title">Assign Equipment</span>
      <button class="modal-close" onclick="closeModal('assign-modal')">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
    </div>
    <div class="modal-body">
      <p class="text-muted text-sm mb-16">Slot: <strong id="assign-slot-label"></strong></p>
      <div class="form-group">
        <label class="form-label">Select Equipment</label>
        <select class="form-control" id="assign-equipment-select">
          <option value="">— Loading… —</option>
        </select>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="closeModal('assign-modal')">Cancel</button>
      <button class="btn btn-primary" onclick="submitAssign()">Assign</button>
    </div>
  </div>
</div>

<!-- Add Rack modal -->
<div class="modal-overlay" id="add-rack-modal">
  <div class="modal" style="max-width:400px">
    <div class="modal-header">
      <span class="modal-title">Add Rack Slots</span>
      <button class="modal-close" onclick="closeModal('add-rack-modal')">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
    </div>
    <div class="modal-body">
      <div class="alert alert-info" style="margin-bottom:16px">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
        <span>This will add 12 slots to the selected room</span>
      </div>
      <div class="form-group">
        <label class="form-label">Rack ID</label>
        <input class="form-control" type="text" id="new-rack-id" placeholder="e.g. RACK-C" style="text-transform:uppercase">
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="closeModal('add-rack-modal')">Cancel</button>
      <button class="btn btn-primary" onclick="addRack()">Add Rack</button>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  loadRooms();
  
  document.getElementById('room-select').addEventListener('change', (e) => {
    const roomId = e.target.value;
    if (roomId) {
      loadRackMap(roomId);
    } else {
      document.getElementById('rack-container').innerHTML = '<div style="padding:40px;color:var(--text3);text-align:center;width:100%">Select a room above to view its rack layout</div>';
      document.getElementById('room-info').textContent = '';
    }
  });
});

async function loadRooms() {
  try {
    const res = await fetch('api/rooms.php?action=list');
    const data = await res.json();
    if (data.success) {
      const sel = document.getElementById('room-select');
      (data.data || data.rooms).forEach(r => {
        const opt = document.createElement('option');
        opt.value = r.id;
        opt.textContent = r.name;
        sel.appendChild(opt);
      });
    }
  } catch (e) { console.error(e); }
}

async function loadRackMap(roomId) {
  const container = document.getElementById('rack-container');
  container.innerHTML = '<div class="text-center p-20">Loading map...</div>';
  
  try {
    const res = await fetch(`api/rooms.php?action=map&room_id=${roomId}`);
    const data = await res.json();
    
    if (data.success) {
      renderMap(data.racks);
      const totalSlots = Object.values(data.racks).reduce((acc, r) => acc + r.length, 0);
      const rackCount = Object.keys(data.racks).length;
      document.getElementById('room-info').textContent = `${rackCount} Racks • ${totalSlots} Slots`;
    } else {
      container.innerHTML = '<div class="text-center text-danger">Failed to load map</div>';
    }
  } catch (e) {
    console.error(e);
    container.innerHTML = '<div class="text-center text-danger">Error loading map</div>';
  }
}

function renderMap(racks) {
  const container = document.getElementById('rack-container');
  container.innerHTML = '';
  container.style.display = 'flex';
  container.style.gap = '16px';
  container.style.overflowX = 'auto';
  container.style.paddingBottom = '16px';

  for (const [rackId, slots] of Object.entries(racks)) {
    const col = document.createElement('div');
    col.style.minWidth = '220px';
    
    const header = document.createElement('div');
    header.className = 'text-center font-bold mb-8';
    header.textContent = rackId;
    col.appendChild(header);

    const list = document.createElement('div');
    list.className = 'flex flex-col gap-4';
    
    // Sort descending (U12 at top, U1 at bottom)
    slots.sort((a, b) => b.slot_number - a.slot_number);

    slots.forEach(slot => {
      const item = document.createElement('div');
      item.className = 'p-8 border rounded text-sm cursor-pointer';
      
      if (slot.equipment_id) {
        // Occupied
        const active = slot.status === 'active';
        item.style.background = active ? 'var(--slot-active-bg)' : 'var(--slot-inactive-bg)';
        item.style.borderColor = active ? 'var(--slot-active-border)' : 'var(--slot-inactive-border)';
        item.innerHTML = `<strong>U${slot.slot_number}</strong>: ${slot.equipment_name}`;
        item.onclick = () => openSlotDetails(slot);
      } else {
        // Empty
        item.style.background = 'var(--slot-empty-bg)';
        item.innerHTML = `U${slot.slot_number}`;
      }
      list.appendChild(item);
    });
    
    col.appendChild(list);
    container.appendChild(col);
  }
}

function openSlotDetails(slot) {
  document.getElementById('popover-title').textContent = slot.equipment_name || 'Details';
  document.getElementById('popover-brand').textContent = slot.brand || '-';
  document.getElementById('popover-port').textContent = slot.port_type || '-';
  document.getElementById('popover-status').textContent = slot.status || '-';
  document.getElementById('popover-assigned').textContent = `${slot.rack_id} - U${slot.slot_number}`;
  
  const qr = document.getElementById('popover-qr');
  if (slot.qr_code) {
    qr.src = slot.qr_code;
    qr.style.display = 'block';
  } else {
    qr.style.display = 'none';
  }

  document.getElementById('btn-unassign').onclick = async () => {
    if(!confirm('Unassign equipment from this slot?')) return;
    const res = await apiPost('api/rooms.php', {
        action: 'unassign',
        room_id: document.getElementById('room-select').value,
        rack_id: slot.rack_id,
        slot_number: slot.slot_number
    });
    if(res.success) { toast('Unassigned', 'success'); closeModal('equip-detail-modal'); loadRackMap(document.getElementById('room-select').value); }
    else { toast(res.error || 'Failed', 'error'); }
  };

  openModal('equip-detail-modal');
}

let currentAssignSlot = null;

function openAssignModal(slot) {
  currentAssignSlot = slot;
  document.getElementById('assign-slot-label').textContent = `${slot.rack_id} - U${slot.slot_number}`;
  
  const select = document.getElementById('assign-equipment-select');
  select.innerHTML = '<option value="">— Loading… —</option>';
  
  openModal('assign-modal');

  // Fetch unassigned equipment
  fetch('api/rooms.php?action=unassigned_equipment')
    .then(res => res.json())
    .then(data => {
      select.innerHTML = '<option value="">— Select Equipment —</option>';
      if (data.success && data.data) {
        if (data.data.length === 0) {
            select.innerHTML = '<option value="" disabled>No unassigned equipment</option>';
        } else {
            data.data.forEach(equip => {
                const opt = document.createElement('option');
                opt.value = equip.id;
                opt.textContent = `${equip.unit_name} (${equip.brand || 'N/A'})`;
                select.appendChild(opt);
            });
        }
      }
    })
    .catch(e => {
      console.error(e);
      select.innerHTML = '<option value="">Failed to load</option>';
    });
}

async function submitAssign() {
  if (!currentAssignSlot) return;

  const equipmentId = document.getElementById('assign-equipment-select').value;
  if (!equipmentId) {
    toast('Please select equipment to assign', 'warning');
    return;
  }

  const res = await apiPost('api/rooms.php', {
    action: 'assign',
    room_id: document.getElementById('room-select').value,
    rack_id: currentAssignSlot.rack_id,
    slot_number: currentAssignSlot.slot_number,
    equipment_id: equipmentId
  });

  if (res.success) {
    toast('Equipment assigned successfully', 'success');
    closeModal('assign-modal');
    loadRackMap(document.getElementById('room-select').value);
  } else {
    toast(res.error || 'Failed to assign equipment', 'error');
  }
}

function showAddRackModal() {
  const roomId = document.getElementById('room-select').value;
  if (!roomId) { toast('Select a room first', 'warning'); return; }
  openModal('add-rack-modal');
}

async function addRack() {
  const roomId = document.getElementById('room-select').value;
  const rackId = document.getElementById('new-rack-id').value.trim().toUpperCase();
  if (!rackId) { toast('Enter a rack ID', 'warning'); return; }

  const res = await apiPost('api/rooms.php', {
    action: 'add_rack',
    room_id: roomId,
    rack_id: rackId,
    slots: 12, // Hardcoded to 12 as per the modal's info text
  });

  closeModal('add-rack-modal');
  if (res.success) {
    toast(`${rackId} added with ${res.added || '12'} slots`, 'success');
    loadRackMap(roomId);
    document.getElementById('new-rack-id').value = '';
  } else {
    toast(res.error || 'Failed to add rack', 'error');
  }
}
</script>

<?php require_once BASE_PATH . '/includes/footer.php'; ?>
