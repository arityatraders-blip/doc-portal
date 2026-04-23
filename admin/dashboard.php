<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Panel — DocPortal</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">
  <link rel="stylesheet" href="../assets/css/main.css">
  <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>

<button class="hamburger" onclick="toggleSidebar()">☰</button>

<div class="app-shell">
<!-- ── Admin Sidebar ──────────────────────────────────────── -->
<aside class="sidebar" id="sidebar">
  <div class="sidebar-logo">
    DocPortal
    <span>Admin Panel <span class="admin-badge">Admin</span></span>
  </div>

  <div style="padding:.5rem 1rem 0">
    <div class="nav-section">Management</div>
    <button class="nav-link active" onclick="showTab('users')"        id="nav-users">        <span class="icon">👥</span> Users </button>
    <button class="nav-link"        onclick="showTab('transactions')" id="nav-transactions"> <span class="icon">📊</span> Transactions </button>
    <button class="nav-link"        onclick="showTab('services')"     id="nav-services">     <span class="icon">⚙️</span> Services </button>
  </div>

  <div class="sidebar-footer">
    <div class="user-info">
      <div class="user-avatar">A</div>
      <div>
        <div style="font-size:.88rem;font-weight:600">Admin</div>
        <div class="user-email">Control Panel</div>
      </div>
    </div>
    <button class="btn-logout" onclick="doLogout()">🚪 Logout</button>
  </div>
</aside>

<!-- ── Main ──────────────────────────────────────────────── -->
<main class="main-content">

  <!-- ── Users Tab ────────────────────────────────────────── -->
  <div class="section active" id="tab-users">
    <div class="page-header">
      <h1>Users</h1>
      <p>Manage user accounts and wallets</p>
    </div>

    <div class="admin-stats" id="userStats"></div>

    <div class="card">
      <div class="card-header">
        <span>All Users</span>
        <span id="userTotal" style="font-size:.85rem;color:var(--text-muted)"></span>
      </div>
      <div class="search-bar" style="padding:1rem 1.2rem 0">
        <input type="text" id="userSearch" placeholder="Search by email or name…" onkeydown="if(event.key==='Enter')searchUsers()">
        <button onclick="searchUsers()">Search</button>
        <button onclick="loadUsers(1)" style="background:var(--surface-2);border:1px solid var(--border);color:var(--text)">Reset</button>
      </div>
      <div style="overflow-x:auto">
        <table>
          <thead>
            <tr><th>ID</th><th>Email</th><th>Name</th><th>Wallet</th><th>Status</th><th>Joined</th><th>Actions</th></tr>
          </thead>
          <tbody id="usersBody">
            <tr><td colspan="7"><div class="empty-state"><span class="icon">⏳</span>Loading…</div></td></tr>
          </tbody>
        </table>
      </div>
      <div class="pagination" id="usersPag"></div>
    </div>
  </div>

  <!-- ── Transactions Tab ─────────────────────────────────── -->
  <div class="section" id="tab-transactions">
    <div class="page-header">
      <h1>Transactions</h1>
      <p>All wallet credits and debits</p>
    </div>

    <div class="admin-stats" id="txStats"></div>

    <div class="card">
      <div class="card-header">
        <span>All Transactions</span>
        <div style="display:flex;gap:.5rem;align-items:center">
          <select id="txTypeFilter" onchange="loadTx(1)" style="padding:.35rem .6rem;background:var(--surface-2);border:1px solid var(--border);border-radius:6px;color:var(--text);font-size:.85rem">
            <option value="">All Types</option>
            <option value="credit">Credit</option>
            <option value="debit">Debit</option>
          </select>
        </div>
      </div>
      <div style="overflow-x:auto">
        <table>
          <thead>
            <tr><th>ID</th><th>User</th><th>Type</th><th>Amount</th><th>Balance After</th><th>Description</th><th>Date</th></tr>
          </thead>
          <tbody id="txBody">
            <tr><td colspan="7"><div class="empty-state"><span class="icon">⏳</span>Loading…</div></td></tr>
          </tbody>
        </table>
      </div>
      <div class="pagination" id="txPag"></div>
    </div>
  </div>

  <!-- ── Services Tab ─────────────────────────────────────── -->
  <div class="section" id="tab-services">
    <div class="page-header">
      <h1>Services</h1>
      <p>Control service availability and pricing</p>
    </div>
    <div class="card">
      <div class="card-header"><span>Service Settings</span></div>
      <div style="overflow-x:auto">
        <table>
          <thead>
            <tr><th>Service</th><th>Slug</th><th>Price (₹)</th><th>Status</th><th>Save</th></tr>
          </thead>
          <tbody id="servicesBody">
            <tr><td colspan="5"><div class="empty-state"><span class="icon">⏳</span>Loading…</div></td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>

</main>
</div>

<!-- ── Edit Wallet Modal ─────────────────────────────────── -->
<div class="modal-overlay" id="walletEditModal">
  <div class="modal">
    <h2>✏️ Edit Wallet</h2>
    <p id="walletEditUser" style="color:var(--text-muted);font-size:.88rem;margin-bottom:1rem"></p>
    <div class="form-group">
      <label>Action</label>
      <select id="walletAction">
        <option value="add">Add Amount</option>
        <option value="subtract">Subtract Amount</option>
        <option value="set">Set Balance</option>
      </select>
    </div>
    <div class="form-group">
      <label>Amount (₹)</label>
      <input type="number" id="walletEditAmount" placeholder="Enter amount" min="0">
    </div>
    <div class="form-group">
      <label>Note</label>
      <input type="text" id="walletNote" placeholder="Reason for adjustment">
    </div>
    <div class="modal-actions">
      <button class="btn-secondary" onclick="closeWalletEdit()">Cancel</button>
      <button class="btn-primary-sm" onclick="saveWalletEdit()" id="walletSaveBtn">Save Changes</button>
    </div>
  </div>
</div>

<div class="loader-overlay" id="loader"><div class="spinner"></div></div>
<div id="toast-container"></div>

<!-- Firebase -->
<script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-app-compat.js"></script>
<script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-auth-compat.js"></script>
<script src="../assets/js/firebase-config.js"></script>

<script>
/* ═══════════════════════════════════════════════════════════
   Admin Panel Script
═══════════════════════════════════════════════════════════ */

let editUserId = null;

// ── Auth: check admin session ─────────────────────────────
auth.onAuthStateChanged(async user => {
  if (!user) { window.location.href = 'login.php'; return; }

  // Verify admin session exists on server
  const res = await fetch('../api/admin/users.php', {
    headers: { 'Authorization': 'Bearer ' + await user.getIdToken() }
  });
  if (!res.ok) { window.location.href = 'login.php'; return; }

  loadUsers(1);
});

async function adminFetch(url, opts={}) {
  const token = await auth.currentUser.getIdToken();
  return fetch(url, {
    ...opts,
    headers: {
      'Content-Type': 'application/json',
      'Authorization': 'Bearer ' + token,
      ...(opts.headers||{})
    }
  });
}

// ── Tab navigation ────────────────────────────────────────
function showTab(name) {
  document.querySelectorAll('.section').forEach(s => s.classList.remove('active'));
  document.querySelectorAll('.nav-link').forEach(l => l.classList.remove('active'));
  document.getElementById('tab-' + name).classList.add('active');
  document.getElementById('nav-' + name).classList.add('active');
  if (name === 'users')        loadUsers(1);
  if (name === 'transactions') loadTx(1);
  if (name === 'services')     loadServices();
  closeSidebar();
}

// ── USERS ─────────────────────────────────────────────────
let usersPage = 1;

async function loadUsers(page=1, search='') {
  usersPage = page;
  const q    = search ? `&search=${encodeURIComponent(search)}` : '';
  const res  = await adminFetch(`../api/admin/users.php?page=${page}${q}`);
  const data = await res.json();
  if (!data.success) return;

  document.getElementById('userTotal').textContent = `${data.total} users`;

  const tbody = document.getElementById('usersBody');
  if (!data.users.length) {
    tbody.innerHTML = '<tr><td colspan="7"><div class="empty-state"><span class="icon">📭</span>No users found</div></td></tr>';
    return;
  }

  tbody.innerHTML = data.users.map(u => `
    <tr>
      <td>${u.id}</td>
      <td style="font-size:.85rem">${escHtml(u.email)}</td>
      <td>${escHtml(u.name||'—')}</td>
      <td style="font-weight:700;color:var(--success)">₹${parseFloat(u.wallet).toFixed(2)}</td>
      <td>
        <span class="badge ${u.status==='active'?'credit':'debit'}">
          ${u.status}
        </span>
      </td>
      <td style="font-size:.82rem;color:var(--text-muted)">${fmtDate(u.created_at)}</td>
      <td>
        <div style="display:flex;gap:.4rem;flex-wrap:wrap">
          <button class="action-btn edit"   onclick="openWalletEdit(${u.id},'${escHtml(u.email)}',${u.wallet})">💰 Wallet</button>
          ${u.status==='active'
            ? `<button class="action-btn block"   onclick="setUserStatus(${u.id},'blocked')">🚫 Block</button>`
            : `<button class="action-btn unblock" onclick="setUserStatus(${u.id},'active')">✅ Unblock</button>`}
        </div>
      </td>
    </tr>
  `).join('');

  renderPagination('usersPag', page, Math.ceil(data.total/25), loadUsers);
}

function searchUsers() {
  loadUsers(1, document.getElementById('userSearch').value.trim());
}

async function setUserStatus(userId, status) {
  if (!confirm(`${status==='blocked'?'Block':'Unblock'} this user?`)) return;
  const res  = await adminFetch('../api/admin/user-status.php', {
    method: 'POST',
    body: JSON.stringify({ user_id: userId, status })
  });
  const data = await res.json();
  if (data.success) { showToast(data.message, 'success'); loadUsers(usersPage); }
  else showToast(data.message, 'error');
}

// ── Wallet Edit ───────────────────────────────────────────
function openWalletEdit(id, email, currentBal) {
  editUserId = id;
  document.getElementById('walletEditUser').textContent = `User: ${email} — Current: ₹${parseFloat(currentBal).toFixed(2)}`;
  document.getElementById('walletEditAmount').value = '';
  document.getElementById('walletNote').value = '';
  document.getElementById('walletEditModal').classList.add('open');
}
function closeWalletEdit() { document.getElementById('walletEditModal').classList.remove('open'); }

async function saveWalletEdit() {
  const action = document.getElementById('walletAction').value;
  const amount = parseFloat(document.getElementById('walletEditAmount').value);
  const note   = document.getElementById('walletNote').value.trim() || 'Admin adjustment';
  const btn    = document.getElementById('walletSaveBtn');

  if (!amount && amount !== 0) { showToast('Enter a valid amount', 'error'); return; }
  btn.disabled = true; btn.textContent = 'Saving…';

  try {
    const res  = await adminFetch('../api/admin/wallet-edit.php', {
      method: 'POST',
      body: JSON.stringify({ user_id: editUserId, action, amount, note })
    });
    const data = await res.json();
    if (data.success) {
      showToast(`Wallet updated. New balance: ₹${parseFloat(data.new_balance).toFixed(2)}`, 'success');
      closeWalletEdit();
      loadUsers(usersPage);
    } else {
      showToast(data.message, 'error');
    }
  } finally {
    btn.disabled = false; btn.textContent = 'Save Changes';
  }
}

// ── TRANSACTIONS ──────────────────────────────────────────
async function loadTx(page=1) {
  const type = document.getElementById('txTypeFilter').value;
  const q    = type ? `&type=${type}` : '';
  const res  = await adminFetch(`../api/admin/transactions.php?page=${page}${q}`);
  const data = await res.json();
  if (!data.success) return;

  // Stats
  if (data.stats) {
    document.getElementById('txStats').innerHTML = `
      <div class="stat-card">
        <div class="stat-label">Total Credits</div>
        <div class="stat-value green">₹${parseFloat(data.stats.total_credits||0).toFixed(0)}</div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Total Debits</div>
        <div class="stat-value amber">₹${parseFloat(data.stats.total_debits||0).toFixed(0)}</div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Total Records</div>
        <div class="stat-value purple">${data.stats.total_count||0}</div>
      </div>
    `;
  }

  const tbody = document.getElementById('txBody');
  if (!data.transactions.length) {
    tbody.innerHTML = '<tr><td colspan="7"><div class="empty-state"><span class="icon">📭</span>No transactions</div></td></tr>';
    return;
  }

  tbody.innerHTML = data.transactions.map(t => `
    <tr>
      <td>${t.id}</td>
      <td style="font-size:.82rem">${escHtml(t.email||'—')}</td>
      <td><span class="badge ${t.type}">${t.type}</span></td>
      <td style="font-weight:700;color:${t.type==='credit'?'var(--success)':'var(--danger)'}">
        ${t.type==='credit'?'+':'-'}₹${parseFloat(t.amount).toFixed(2)}
      </td>
      <td>₹${parseFloat(t.balance_after).toFixed(2)}</td>
      <td style="font-size:.82rem;color:var(--text-muted)">${escHtml(t.description||'—')}</td>
      <td style="font-size:.8rem;color:var(--text-muted)">${fmtDate(t.created_at)}</td>
    </tr>
  `).join('');

  renderPagination('txPag', data.page, data.pages, loadTx);
}

// ── SERVICES ──────────────────────────────────────────────
async function loadServices() {
  const res  = await adminFetch('../api/admin/services.php');
  const data = await res.json();
  if (!data.success) return;

  document.getElementById('servicesBody').innerHTML = data.services.map(s => `
    <tr>
      <td><strong>${escHtml(s.name)}</strong></td>
      <td style="color:var(--text-muted);font-size:.85rem">${s.slug}</td>
      <td>
        <div class="inline-edit">
          <input type="number" id="price_${s.id}" value="${parseFloat(s.price).toFixed(0)}" min="0" step="1">
        </div>
      </td>
      <td>
        <label class="toggle-pill">
          <input type="checkbox" id="active_${s.id}" ${s.is_active=='1'?'checked':''} onchange="toggleService(${s.id})">
          <div class="toggle-track"></div>
          <span style="font-size:.85rem;color:var(--text-muted)">${s.is_active=='1'?'Active':'Disabled'}</span>
        </label>
      </td>
      <td>
        <button class="action-btn edit" onclick="saveService(${s.id})">💾 Save</button>
      </td>
    </tr>
  `).join('');
}

async function saveService(id) {
  const price    = parseFloat(document.getElementById(`price_${id}`).value);
  const isActive = document.getElementById(`active_${id}`).checked ? 1 : 0;

  const res  = await adminFetch('../api/admin/services.php', {
    method: 'POST',
    body: JSON.stringify({ id, price, is_active: isActive })
  });
  const data = await res.json();
  if (data.success) { showToast('Service updated', 'success'); loadServices(); }
  else showToast(data.message, 'error');
}

function toggleService(id) { /* handled by saveService click */ }

// ── Helpers ───────────────────────────────────────────────
function doLogout() {
  auth.signOut().then(() => window.location.href = 'login.php');
}

function toggleSidebar() { document.getElementById('sidebar').classList.toggle('open'); }
function closeSidebar()  { document.getElementById('sidebar').classList.remove('open'); }

function showToast(msg, type='info', ms=4000) {
  const c = document.getElementById('toast-container');
  const t = document.createElement('div');
  t.className = `toast ${type}`; t.textContent = msg;
  c.appendChild(t);
  setTimeout(() => t.remove(), ms);
}

function renderPagination(containerId, current, total, fn) {
  const c = document.getElementById(containerId);
  if (total <= 1) { c.innerHTML=''; return; }
  let html = '';
  const btn = (lbl, page, dis=false, act=false) =>
    `<button class="pg-btn${act?' active':''}" ${dis?'disabled':''} onclick="(${fn.toString()})(${page})">${lbl}</button>`;
  html += btn('‹', current-1, current===1);
  for (let i=Math.max(1,current-2); i<=Math.min(total,current+2); i++)
    html += btn(i, i, false, i===current);
  html += btn('›', current+1, current===total);
  c.innerHTML = html;
}

function escHtml(s) {
  return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
}
function fmtDate(s) {
  try { return new Date(s).toLocaleString('en-IN',{dateStyle:'medium',timeStyle:'short'}); }
  catch(e) { return s; }
}

document.getElementById('walletEditModal').addEventListener('click', e => {
  if (e.target === e.currentTarget) closeWalletEdit();
});
</script>
</body>
</html>
