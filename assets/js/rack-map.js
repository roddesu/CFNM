/* ============================================================
   CFNM — Rack Map Module
   Requires: app.js
   ============================================================ */

document.addEventListener('DOMContentLoaded', () => {
  loadRooms();
  document.getElementById('room-select')?.addEventListener('change', function () {
    if (this.value) loadRackMap(this.value);
    else document.getElementById('rack-container').innerHTML = emptyState('Select a room to view its rack map');
  });
});

async function loadRooms() {
  const json = await apiGet('api/rooms.php');
  const sel  = document.getElementById('room-select');
  if (!sel || !json.success) return;

  json.data.forEach(r => {
    const opt = document.createElement('option');
    opt.value       = r.id;
    opt.textContent = `${r.name} (${r.floor} floor) — ${r.occupied_slots}/${r.slot_count} slots`;
    sel.appendChild(opt);
  });

  // Auto-load first room
  if (json.data.length) {
    sel.value = json.data[0].id;
    loadRackMap(json.data[0].id);
  }
}

async function loadRackMap(roomId) {
  const container = document.getElementById('rack-container');
  container.innerHTML = `<div style="padding:40px;color:var(--text3)">${spinner()} Loading rack…</div>`;

  const json = await apiGet(`api/rooms.php?room_id=${roomId}`);
  if (!json.success) {
    container.innerHTML = emptyState('Failed to load rack data');
    return;
  }

  container.innerHTML = '';

  // Group slots by rack_id
  const racks = {};
  json.slots.forEach(slot => {
    if (!racks[slot.rack_id]) racks[slot.rack_id] = [];
    racks[slot.rack_id].push(slot);
  });

  if (Object.keys(racks).length === 0) {
    container.innerHTML = emptyState('No racks configured for this room');
    return;
  }

  // Update room info
  const infoEl = document.getElementById('room-info');
  if (infoEl) {
    infoEl.textContent = `${json.room.name} — ${json.room.floor} Floor`;
    if (json.room.description) infoEl.title = json.room.description;
  }

  Object.entries(racks).forEach(([rackId, slots]) => {
    const col = buildRackColumn(rackId, slots, roomId, json.slots);
    container.appendChild(col);
  });
}

function buildRackColumn(rackId, slots, roomId, allSlots) {
  const col = document.createElement('div');
  col.className = 'rack-column';

  // Find max slot number
  const maxSlot = Math.max(...slots.map(s => s.slot_number), 8);

  col.innerHTML = `<div class="rack-header">📦 ${escapedHtml(rackId)}</div>`;

  // Build indexed map
  const slotMap = {};
  slots.forEach(s => { slotMap[s.slot_number] = s; });

  for (let i = 1; i <= maxSlot; i++) {
    const slot = slotMap[i];
    const div  = document.createElement('div');

    if (slot?.equipment_id) {
      const isActive = parseInt(slot.is_active);
      div.className = `rack-slot ${isActive ? 'occupied' : 'slot-inactive'}`;
      div.innerHTML = `
        <span class="slot-num">${i}</span>
        <span class="slot-name" title="${escapedHtml(slot.unit_name)}">${escapedHtml(slot.unit_name)}</span>
        <span class="slot-brand">${escapedHtml(slot.brand)}</span>
        ${isActive ? '' : '<span class="badge badge-inactive" style="font-size:.65rem">Off</span>'}
      `;
      div.addEventListener('click', () => showEquipmentPopover(slot));
    } else {
      div.className = 'rack-slot empty';
      div.innerHTML = `<span class="slot-num">${i}</span><span class="slot-brand">— empty —</span>`;
      div.addEventListener('click', () => showAssignModal(roomId, rackId, i));
    }
    col.appendChild(div);
  }
  return col;
}

function showEquipmentPopover(slot) {
  const modal = document.getElementById('equip-detail-modal');
  if (!modal) return;

  document.getElementById('popover-title').textContent    = slot.unit_name;
  document.getElementById('popover-brand').textContent    = slot.brand;
  document.getElementById('popover-port').textContent     = slot.port_type_name || '—';
  document.getElementById('popover-status').innerHTML     = badgeHtml(parseInt(slot.is_active) ? 'active' : 'inactive');
  document.getElementById('popover-assigned').textContent = formatDate(slot.assigned_at);

  const qrImg = document.getElementById('popover-qr');
  if (slot.qr_code_path) {
    qrImg.src   = `/${slot.qr_code_path}`;
    qrImg.style.display = 'block';
  } else {
    qrImg.style.display = 'none';
  }

  // Load last inventory
  apiGet(`api/inventory.php?equipment_id=${slot.equipment_id}&date_from=2000-01-01&date_to=2099-12-31`).then(json => {
    const el = document.getElementById('popover-last-log');
    if (!el) return;
    if (json.data?.length) {
      const r = json.data[0];
      el.innerHTML = `<div class="scan-result-row"><span class="scan-result-key">Qty</span>${r.quantity}</div>
                      <div class="scan-result-row"><span class="scan-result-key">Ports</span>${r.port_count}</div>
                      <div class="scan-result-row"><span class="scan-result-key">Logged</span>${formatDate(r.logged_at)}</div>
                      <div class="scan-result-row"><span class="scan-result-key">By</span>${escapedHtml(r.logged_by || '—')}</div>`;
    } else {
      el.innerHTML = '<p style="color:var(--text3);font-size:.85rem">No scan history</p>';
    }
  });

  // Unassign button
  document.getElementById('btn-unassign').onclick = async () => {
    const ok = await confirmDialog(`Unassign "${slot.unit_name}" from ${slot.rack_id} slot ${slot.slot_number}?`);
    if (!ok) return;
    const res = await apiPost('api/rooms.php', {
      action: 'unassign',
      room_id: slot.room_id || document.getElementById('room-select').value,
      rack_id: slot.rack_id,
      slot_number: slot.slot_number,
    });
    if (res.success) {
      toast('Slot unassigned', 'success');
      closeModal('equip-detail-modal');
      loadRackMap(document.getElementById('room-select').value);
    } else {
      toast('Failed to unassign', 'error');
    }
  };

  openModal('equip-detail-modal');
}

// ── Assign modal ─────────────────────────────────────────────

let _assignContext = {};

function showAssignModal(roomId, rackId, slotNum) {
  _assignContext = { roomId, rackId, slotNum };
  document.getElementById('assign-slot-label').textContent = `${rackId} / Slot ${slotNum}`;

  // Load active equipment into select
  apiGet('api/equipment.php?active=1').then(json => {
    const sel = document.getElementById('assign-equipment-select');
    sel.innerHTML = '<option value="">— Select equipment —</option>';
    json.data?.forEach(e => {
      const opt = document.createElement('option');
      opt.value       = e.id;
      opt.textContent = `${e.unit_name} (${e.brand})`;
      sel.appendChild(opt);
    });
  });

  openModal('assign-modal');
}

async function submitAssign() {
  const equipment_id = document.getElementById('assign-equipment-select').value;
  if (!equipment_id) { toast('Select an equipment', 'warning'); return; }

  const { roomId, rackId, slotNum } = _assignContext;
  const res = await apiPost('api/rooms.php', {
    action: 'assign',
    room_id: roomId,
    rack_id: rackId,
    slot_number: slotNum,
    equipment_id,
  });

  if (res.success) {
    toast('Equipment assigned!', 'success');
    closeModal('assign-modal');
    loadRackMap(roomId);
  } else {
    toast(res.error ?? 'Failed to assign', 'error');
  }
}
