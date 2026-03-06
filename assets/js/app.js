/* ============================================================
   CFNM — Shared Application Utilities
   ============================================================ */

// CSRF token from meta tag
const CSRF = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

// ── API helpers ──────────────────────────────────────────────

async function apiGet(url) {
  try {
    const res = await fetch(url);
    if (!res.ok) return { success: false, error: `HTTP ${res.status}`, data: [] };
    return await res.json();
  } catch (err) {
    return { success: false, error: err.message, data: [] };
  }
}

async function apiPost(url, data = {}) {
  const form = new FormData();
  form.append('_token', CSRF);
  if (data instanceof FormData) {
    data.append('_token', CSRF);
    const res = await fetch(url, { method: 'POST', body: data });
    return res.json();
  }
  for (const [k, v] of Object.entries(data)) {
    if (v !== undefined && v !== null) form.append(k, v);
  }
  const res = await fetch(url, { method: 'POST', body: form });
  return res.json();
}

// ── Toast notifications ──────────────────────────────────────

const icons = {
  success: `<svg class="toast-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>`,
  error:   `<svg class="toast-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>`,
  warning: `<svg class="toast-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>`,
  info:    `<svg class="toast-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>`,
};

function toast(message, type = 'info', duration = 3500) {
  const container = document.getElementById('toastContainer');
  const el = document.createElement('div');
  el.className = `toast ${type}`;
  el.innerHTML = `${icons[type] ?? icons.info}<span class="toast-text">${message}</span>`;
  container.appendChild(el);
  setTimeout(() => {
    el.style.animation = 'fadeOut 0.3s ease forwards';
    setTimeout(() => el.remove(), 300);
  }, duration);
}

// ── Modal helpers ────────────────────────────────────────────

function openModal(id) {
  document.getElementById(id)?.classList.add('open');
}
function closeModal(id) {
  document.getElementById(id)?.classList.remove('open');
}

// Close modal on overlay click
document.addEventListener('click', e => {
  if (e.target.classList.contains('modal-overlay')) {
    e.target.classList.remove('open');
  }
});

// ── Confirm dialog ───────────────────────────────────────────

let _confirmResolve = null;

function confirmDialog(message, title = 'Confirm Action') {
  return new Promise(resolve => {
    _confirmResolve = resolve;
    document.getElementById('confirmTitle').textContent   = title;
    document.getElementById('confirmMessage').textContent = message;
    document.getElementById('confirmOkBtn').onclick = () => {
      closeConfirm();
      resolve(true);
    };
    openModal('confirmModal');
  });
}

function closeConfirm() {
  closeModal('confirmModal');
  if (_confirmResolve) { _confirmResolve(false); _confirmResolve = null; }
}

// ── Utilities ────────────────────────────────────────────────

function debounce(fn, ms = 300) {
  let timer;
  return (...args) => {
    clearTimeout(timer);
    timer = setTimeout(() => fn(...args), ms);
  };
}

function formatDate(str) {
  if (!str) return '—';
  const d = new Date(str);
  return d.toLocaleString('en-PH', {
    year: 'numeric', month: 'short', day: '2-digit',
    hour: '2-digit', minute: '2-digit',
  });
}

function formatDateOnly(str) {
  if (!str) return '—';
  const d = new Date(str);
  return d.toLocaleDateString('en-PH', { year: 'numeric', month: 'short', day: '2-digit' });
}

function badgeHtml(type) {
  const map = {
    add:      ['badge-add',      'Add'],
    delete:   ['badge-delete',   'Delete'],
    rename:   ['badge-rename',   'Rename'],
    update:   ['badge-update',   'Update'],
    active:   ['badge-active',   'Active'],
    inactive: ['badge-inactive', 'Inactive'],
  };
  const [cls, label] = map[type] ?? ['badge', type];
  return `<span class="badge ${cls}">${label}</span>`;
}

function escapedHtml(str) {
  const div = document.createElement('div');
  div.textContent = str ?? '';
  return div.innerHTML;
}

function spinner() {
  return `<span class="spinner"></span>`;
}

// ── JSON Diff renderer ───────────────────────────────────────

function renderDiff(oldVal, newVal) {
  try {
    const o = typeof oldVal === 'string' ? JSON.parse(oldVal) : (oldVal ?? {});
    const n = typeof newVal === 'string' ? JSON.parse(newVal) : (newVal ?? {});
    const keys = new Set([...Object.keys(o), ...Object.keys(n)]);
    let html = '<div class="json-diff">';
    for (const k of keys) {
      if (JSON.stringify(o[k]) !== JSON.stringify(n[k])) {
        if (k in o) html += `<div><span class="diff-key">${escapedHtml(k)}</span>: <span class="diff-old">- ${escapedHtml(String(o[k]))}</span></div>`;
        if (k in n) html += `<div><span class="diff-key">${escapedHtml(k)}</span>: <span class="diff-new">+ ${escapedHtml(String(n[k]))}</span></div>`;
      }
    }
    html += '</div>';
    return html || '<div class="json-diff text-muted">No changes</div>';
  } catch {
    return '<div class="json-diff text-muted">—</div>';
  }
}

// ── Pagination builder ───────────────────────────────────────

function buildPagination(current, total, onClick) {
  if (total <= 1) return '';
  let html = '<div class="pagination">';
  const prev = current - 1;
  const next = current + 1;

  html += `<button class="page-btn" ${current===1?'disabled':''} onclick="(${onClick})(${prev})">&lsaquo;</button>`;

  const range = [];
  for (let i = Math.max(1, current-2); i <= Math.min(total, current+2); i++) range.push(i);
  if (range[0] > 1) { html += `<button class="page-btn" onclick="(${onClick})(1)">1</button>`; if (range[0]>2) html += `<span class="page-btn">…</span>`; }
  for (const p of range) html += `<button class="page-btn ${p===current?'active':''}" onclick="(${onClick})(${p})">${p}</button>`;
  if (range[range.length-1] < total) { if (range[range.length-1]<total-1) html += `<span class="page-btn">…</span>`; html += `<button class="page-btn" onclick="(${onClick})(${total})">${total}</button>`; }

  html += `<button class="page-btn" ${current===total?'disabled':''} onclick="(${onClick})(${next})">&rsaquo;</button>`;
  html += '</div>';
  return html;
}

// ── Sidebar toggle ───────────────────────────────────────────

function toggleSidebar() {
  const sidebar  = document.getElementById('sidebar');
  const backdrop = document.getElementById('sidebarBackdrop');
  const isOpen   = sidebar.classList.contains('open');
  sidebar.classList.toggle('open', !isOpen);
  backdrop.classList.toggle('open', !isOpen);
}

// ── Empty state ──────────────────────────────────────────────

function emptyState(message = 'No records found') {
  return `<div class="empty-state">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
      <path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 01-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 011-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 011.52 0C14.51 3.81 17 5 19 5a1 1 0 011 1z"/>
    </svg>
    <p>${message}</p>
  </div>`;
}
