/* ============================================================
   CFNM — QR Scanner Module
   Requires: jsQR, app.js
   ============================================================ */

let scanVideo    = null;
let scanCanvas   = null;
let scanCtx      = null;
let scanStream   = null;
let scanning     = false;
let scanPaused   = false;
let frameReqId   = null;

document.addEventListener('DOMContentLoaded', () => {
  scanVideo  = document.getElementById('scanner-video');
  scanCanvas = document.getElementById('scanner-canvas');
  if (!scanCanvas) {
    scanCanvas = document.createElement('canvas');
    scanCanvas.id = 'scanner-canvas';
    scanCanvas.style.display = 'none';
    document.body.appendChild(scanCanvas);
  }
  scanCtx = scanCanvas.getContext('2d');

  document.getElementById('btn-start-scan')?.addEventListener('click', startScanner);
  document.getElementById('btn-stop-scan')?.addEventListener('click', stopScanner);
});

async function startScanner() {
  if (scanning) return;
  const statusEl = document.getElementById('scan-status');
  if (statusEl) statusEl.textContent = 'Requesting camera access…';

  try {
    scanStream = await navigator.mediaDevices.getUserMedia({
      video: { facingMode: 'environment', width: { ideal: 1280 }, height: { ideal: 720 } }
    });
    scanVideo.srcObject = scanStream;
    await scanVideo.play();
    scanning = true;
    scanPaused = false;

    document.getElementById('btn-start-scan').style.display = 'none';
    document.getElementById('btn-stop-scan').style.display  = 'inline-flex';

    if (statusEl) statusEl.textContent = 'Scanning… point camera at QR code';
    setScanResult('idle', null);
    frameReqId = requestAnimationFrame(scanFrame);
  } catch (err) {
    if (statusEl) statusEl.textContent = 'Camera access denied';
    toast('Camera access denied: ' + err.message, 'error');
  }
}

function stopScanner() {
  scanning = false;
  if (frameReqId) { cancelAnimationFrame(frameReqId); frameReqId = null; }
  if (scanStream) {
    scanStream.getTracks().forEach(t => t.stop());
    scanStream = null;
  }
  if (scanVideo) scanVideo.srcObject = null;

  document.getElementById('btn-start-scan').style.display = 'inline-flex';
  document.getElementById('btn-stop-scan').style.display  = 'none';

  const statusEl = document.getElementById('scan-status');
  if (statusEl) statusEl.textContent = 'Scanner stopped';
}

function scanFrame() {
  if (!scanning) return;
  if (scanPaused) {
    frameReqId = requestAnimationFrame(scanFrame);
    return;
  }

  if (scanVideo.readyState === HTMLMediaElement.HAVE_ENOUGH_DATA) {
    scanCanvas.width  = scanVideo.videoWidth;
    scanCanvas.height = scanVideo.videoHeight;
    scanCtx.drawImage(scanVideo, 0, 0);

    const imageData = scanCtx.getImageData(0, 0, scanCanvas.width, scanCanvas.height);
    const code = jsQR(imageData.data, imageData.width, imageData.height, {
      inversionAttempts: 'dontInvert',
    });

    if (code && code.data) {
      handleScan(code.data);
      return; // don't request next frame until handleScan resumes
    }
  }
  frameReqId = requestAnimationFrame(scanFrame);
}

async function handleScan(rawData) {
  scanPaused = true;

  // Client-side prefix check for instant feedback
  if (!rawData.startsWith('CFNM:EQUIP:')) {
    setScanResult('error', {
      title:   'Invalid QR Code',
      message: 'This QR code does not belong to CFNM.',
      reason:  'invalid_qr',
    });
    toast('Invalid QR code', 'error');
    resumeAfter(3000);
    return;
  }

  const statusEl = document.getElementById('scan-status');
  if (statusEl) statusEl.textContent = 'QR detected — verifying…';

  const form = new FormData();
  form.append('qr_data',   rawData);
  form.append('quantity',  document.getElementById('f-quantity')?.value   ?? '1');
  form.append('port_count',document.getElementById('f-port-count')?.value ?? '0');
  form.append('room_id',   document.getElementById('f-room')?.value       ?? '');
  form.append('rack_slot', document.getElementById('f-rack-slot')?.value  ?? '');
  form.append('logged_by', document.getElementById('f-logged-by')?.value  ?? 'Field User');
  form.append('notes',     document.getElementById('f-notes')?.value      ?? '');
  form.append('_token',    CSRF);

  try {
    const res  = await fetch('api/scan.php', { method: 'POST', body: form });
    const json = await res.json();

    if (json.success) {
      setScanResult('success', json);
      appendRecentScan(json);
      toast(`Scanned: ${json.equipment.unit_name}`, 'success');
      if (statusEl) statusEl.textContent = 'Scan successful!';
    } else {
      setScanResult('error', json);
      toast(json.message ?? 'Scan failed', 'error');
      if (statusEl) statusEl.textContent = 'Scan failed — ' + (json.reason ?? '');
    }
  } catch (err) {
    setScanResult('error', { title: 'Network Error', message: err.message });
    toast('Network error: ' + err.message, 'error');
  }

  resumeAfter(3500);
}

function resumeAfter(ms) {
  setTimeout(() => {
    scanPaused = false;
    if (scanning) {
      frameReqId = requestAnimationFrame(scanFrame);
      const statusEl = document.getElementById('scan-status');
      if (statusEl) statusEl.textContent = 'Scanning… point camera at QR code';
    }
  }, ms);
}

function setScanResult(state, data) {
  const el = document.getElementById('scan-result');
  if (!el) return;

  if (state === 'idle') {
    el.className = 'scan-result idle';
    el.innerHTML = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="width:40px;height:40px;color:var(--text3)"><path d="M3 7V5a2 2 0 012-2h2"/><path d="M17 3h2a2 2 0 012 2v2"/><path d="M21 17v2a2 2 0 01-2 2h-2"/><path d="M7 21H5a2 2 0 01-2-2v-2"/></svg><p style="color:var(--text3);margin-top:8px">Awaiting scan…</p>`;
    return;
  }

  if (state === 'success') {
    const e = data.equipment;
    const l = data.logged;
    el.className = 'scan-result success';
    el.innerHTML = `
      <div class="scan-result-title" style="color:var(--success)">✓ Equipment Found</div>
      <div class="scan-result-row"><span class="scan-result-key">Unit Name</span><strong>${escapedHtml(e.unit_name)}</strong></div>
      <div class="scan-result-row"><span class="scan-result-key">Brand</span>${escapedHtml(e.brand)}</div>
      ${e.port_type_name ? `<div class="scan-result-row"><span class="scan-result-key">Port Type</span>${escapedHtml(e.port_type_name)}</div>` : ''}
      <div class="scan-result-row"><span class="scan-result-key">Quantity</span>${l.quantity}</div>
      <div class="scan-result-row"><span class="scan-result-key">Port Count</span>${l.port_count}</div>
      <div class="scan-result-row"><span class="scan-result-key">Logged By</span>${escapedHtml(l.logged_by)}</div>
    `;
    return;
  }

  // error
  el.className = 'scan-result error';
  const reason  = data.reason ?? 'error';
  const message = data.message ?? 'Unknown error';
  const titles  = { invalid_qr:'Invalid QR Code', not_found:'Equipment Not Found', inactive:'Equipment Inactive' };
  el.innerHTML = `
    <div class="scan-result-title" style="color:var(--error)">✕ ${escapedHtml(titles[reason] ?? 'Scan Failed')}</div>
    <div style="font-size:.85rem;color:var(--text2);margin-top:6px">${escapedHtml(message)}</div>
  `;
}

function appendRecentScan(json) {
  const list = document.getElementById('recent-scans-list');
  if (!list) return;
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
  // Keep only last 10
  while (list.children.length > 10) list.lastChild.remove();
}
