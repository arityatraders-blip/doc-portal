<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>DocPortal — Dashboard</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">
  <link rel="stylesheet" href="assets/css/main.css">
</head>
<body>

<button class="hamburger" onclick="toggleSidebar()">☰</button>

<!-- ── Sidebar ─────────────────────────────────────────────── -->
<div class="app-shell">
<aside class="sidebar" id="sidebar">
  <div class="sidebar-logo">
    DocPortal
    <span>Document Service Portal</span>
  </div>

  <div class="wallet-box">
    <div class="wallet-label">💰 Wallet Balance</div>
    <div class="wallet-amount" id="sidebarBalance">₹0.00</div>
    <button class="btn-add-money" onclick="openWalletModal()">
      <span>+</span> Add Money
    </button>
  </div>

  <div class="nav-section">Navigation</div>
  <button class="nav-link active" onclick="showSection('services')" id="nav-services">
    <span class="icon">📄</span> Services
  </button>
  <button class="nav-link" onclick="showSection('transactions')" id="nav-transactions">
    <span class="icon">📊</span> Transactions
  </button>

  <div class="sidebar-footer">
    <div class="user-info">
      <div class="user-avatar" id="userAvatar">U</div>
      <div>
        <div style="font-size:.88rem;font-weight:600" id="userName">Loading…</div>
        <div class="user-email" id="userEmail"></div>
      </div>
    </div>
    <button class="btn-logout" onclick="doLogout()">🚪 Logout</button>
  </div>
</aside>

<!-- ── Main ──────────────────────────────────────────────────── -->
<main class="main-content">

  <!-- Services Section -->
  <div class="section active" id="section-services">
    <div class="page-header">
      <h1>Services</h1>
      <p>Select a service to generate your document instantly</p>
    </div>

    <div class="low-balance-banner" id="lowBalanceBanner">
      <span class="icon">⚠️</span>
      Low wallet balance. Please add money to use services.
      <button onclick="openWalletModal()" style="margin-left:auto;background:rgba(245,158,11,.2);border:1px solid rgba(245,158,11,.4);color:var(--warning);border-radius:6px;padding:.25rem .7rem;font-size:.82rem;font-weight:700;cursor:pointer;">Add Money</button>
    </div>

    <div class="stats-row">
      <div class="stat-card">
        <div class="stat-label">Wallet Balance</div>
        <div class="stat-value purple" id="statsBalance">₹0</div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Total Spent</div>
        <div class="stat-value amber" id="statsSpent">₹0</div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Documents Generated</div>
        <div class="stat-value green" id="statsCount">0</div>
      </div>
    </div>

    <div class="services-grid" id="servicesGrid">
      <div style="color:var(--text-muted);padding:2rem">Loading services…</div>
    </div>
  </div>

  <!-- Transactions Section -->
  <div class="section" id="section-transactions">
    <div class="page-header">
      <h1>Transaction History</h1>
      <p>All your wallet credits and debits</p>
    </div>
    <div class="card">
      <div class="card-header">
        <span>Transactions</span>
        <span id="txTotal" style="font-size:.85rem;color:var(--text-muted)"></span>
      </div>
      <div style="overflow-x:auto">
        <table>
          <thead>
            <tr>
              <th>#</th><th>Type</th><th>Amount</th><th>Balance After</th><th>Description</th><th>Date</th>
            </tr>
          </thead>
          <tbody id="txBody">
            <tr><td colspan="6"><div class="empty-state"><span class="icon">📭</span>No transactions yet</div></td></tr>
          </tbody>
        </table>
      </div>
      <div class="pagination" id="txPagination"></div>
    </div>
  </div>

</main>
</div><!-- /.app-shell -->

<!-- ══ Add Money Modal ══════════════════════════════════════════ -->
<div class="modal-overlay" id="walletModal">
  <div class="modal">
    <h2>💳 Add Money to Wallet</h2>
    <div class="amount-grid">
      <button class="amount-btn" onclick="selectAmount(100)">₹100</button>
      <button class="amount-btn" onclick="selectAmount(200)">₹200</button>
      <button class="amount-btn" onclick="selectAmount(500)">₹500</button>
      <button class="amount-btn" onclick="selectAmount(1000)">₹1000</button>
      <button class="amount-btn" onclick="selectAmount(2000)">₹2000</button>
      <button class="amount-btn" onclick="selectAmount(5000)">₹5000</button>
    </div>
    <div class="form-group">
      <label>Or enter custom amount (min ₹100)</label>
      <input type="number" id="walletAmount" placeholder="Enter amount" min="100" oninput="clearAmountBtns()">
    </div>
    <div class="modal-actions">
      <button class="btn-secondary" onclick="closeWalletModal()">Cancel</button>
      <button class="btn-primary-sm" onclick="initiatePayment()" id="payBtn">Proceed to Pay</button>
    </div>
  </div>
</div>

<!-- ══ Loader ════════════════════════════════════════════════════ -->
<div class="loader-overlay" id="loader">
  <div class="spinner"></div>
  <div class="loader-text" id="loaderText">Please wait…</div>
</div>

<div id="toast-container"></div>

<!-- Firebase -->
<script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-app-compat.js"></script>
<script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-auth-compat.js"></script>
<script src="assets/js/firebase-config.js"></script>
<!-- Razorpay -->
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>

<script>
/* ══════════════════════════════════════════════════════════════
   DocPortal Dashboard — Main JS
══════════════════════════════════════════════════════════════ */

let currentUser  = null;
let walletBal    = 0;
let txPage       = 1;
let statsSpent   = 0;
let statsCount   = 0;

// ── Auth guard ───────────────────────────────────────────────
auth.onAuthStateChanged(async user => {
  if (!user) { window.location.href = 'index.php'; return; }
  currentUser = user;
  initUI(user);
  await loadUserData();
  loadServices();
});

function initUI(user) {
  const name = user.displayName || user.email.split('@')[0];
  document.getElementById('userName').textContent    = name;
  document.getElementById('userEmail').textContent   = user.email;
  document.getElementById('userAvatar').textContent  = name[0].toUpperCase();
}

// ── Load user data (balance + stats) ─────────────────────────
async function loadUserData() {
  try {
    const [balRes, txRes] = await Promise.all([
      authFetch('api/wallet/balance.php'),
      authFetch('api/transactions/list.php?page=1')
    ]);
    const balData = await balRes.json();
    const txData  = await txRes.json();

    if (balData.success) updateBalance(balData.balance);

    if (txData.success) {
      statsCount = txData.total;
      // Sum debits for "spent"
      const allTx = txData.transactions || [];
      statsSpent  = allTx.filter(t=>t.type==='debit').reduce((s,t)=>s+parseFloat(t.amount),0);
      document.getElementById('statsSpent').textContent = '₹' + statsSpent.toFixed(0);
      document.getElementById('statsCount').textContent = txData.total;
    }
  } catch(e) { console.error(e); }
}

function updateBalance(bal) {
  walletBal = parseFloat(bal) || 0;
  const fmt = '₹' + walletBal.toFixed(2);
  document.getElementById('sidebarBalance').textContent = fmt;
  document.getElementById('statsBalance').textContent   = '₹' + walletBal.toFixed(0);

  const banner = document.getElementById('lowBalanceBanner');
  banner.classList.toggle('show', walletBal < 50);
}

// ── Services ─────────────────────────────────────────────────
async function loadServices() {
  try {
    const res  = await authFetch('api/services/list.php');
    const data = await res.json();
    if (!data.success) return;
    renderServices(data.services);
  } catch(e) { console.error(e); }
}

const SERVICE_ICONS = { pan:'🪪', aadhaar:'🔒', dl:'🚗', voter:'🗳️' };

function renderServices(services) {
  const grid = document.getElementById('servicesGrid');
  if (!services.length) {
    grid.innerHTML = '<div class="empty-state"><span class="icon">📭</span>No services available</div>';
    return;
  }
  grid.innerHTML = services.map(s => `
    <div class="service-card ${s.is_active=='1'?'':'disabled'}"
         onclick="${s.is_active=='1' ? `openService('${s.slug}','${s.name}',${s.price})` : 'void(0)'}">
      ${s.is_active=='1'
        ? '<span class="service-badge active">Active</span>'
        : '<span class="service-badge soon">Coming Soon</span>'}
      <div class="service-icon">${SERVICE_ICONS[s.slug]||'📄'}</div>
      <div class="service-name">${s.name}</div>
      <div class="service-desc">${s.description||''}</div>
      <div class="service-price">₹${parseFloat(s.price).toFixed(0)}</div>
    </div>
  `).join('');
}

function openService(slug, name, price) {
  if (walletBal < price) {
    showToast(`Insufficient balance. Need ₹${price} — current: ₹${walletBal.toFixed(2)}`, 'error');
    openWalletModal();
    return;
  }
  // Navigate to service page
  window.location.href = `services/${slug}/index.php`;
}

// ── Transactions ─────────────────────────────────────────────
async function loadTransactions(page=1) {
  txPage = page;
  try {
    const res  = await authFetch(`api/transactions/list.php?page=${page}`);
    const data = await res.json();
    if (!data.success) return;

    const tbody = document.getElementById('txBody');
    document.getElementById('txTotal').textContent = `${data.total} records`;

    if (!data.transactions.length) {
      tbody.innerHTML = '<tr><td colspan="6"><div class="empty-state"><span class="icon">📭</span>No transactions yet</div></td></tr>';
      return;
    }

    tbody.innerHTML = data.transactions.map(t => `
      <tr>
        <td>${t.id}</td>
        <td><span class="badge ${t.type}">${t.type}</span></td>
        <td style="font-weight:700;color:${t.type==='credit'?'var(--success)':'var(--danger)'}">
          ${t.type==='credit'?'+':'-'}₹${parseFloat(t.amount).toFixed(2)}
        </td>
        <td>₹${parseFloat(t.balance_after).toFixed(2)}</td>
        <td style="color:var(--text-muted);font-size:.85rem">${escHtml(t.description||'—')}</td>
        <td style="color:var(--text-muted);font-size:.82rem">${fmtDate(t.created_at)}</td>
      </tr>
    `).join('');

    renderPagination('txPagination', data.page, data.pages, loadTransactions);
  } catch(e) { console.error(e); }
}

// ── Navigation ────────────────────────────────────────────────
function showSection(name) {
  document.querySelectorAll('.section').forEach(s => s.classList.remove('active'));
  document.querySelectorAll('.nav-link').forEach(l => l.classList.remove('active'));
  document.getElementById('section-' + name).classList.add('active');
  document.getElementById('nav-' + name).classList.add('active');
  if (name === 'transactions') loadTransactions(1);
  closeSidebar();
}

// ── Wallet Modal ──────────────────────────────────────────────
function openWalletModal()  { document.getElementById('walletModal').classList.add('open'); }
function closeWalletModal() { document.getElementById('walletModal').classList.remove('open'); }

function selectAmount(amt) {
  document.getElementById('walletAmount').value = amt;
  document.querySelectorAll('.amount-btn').forEach(b => b.classList.remove('selected'));
  event.target.classList.add('selected');
}
function clearAmountBtns() {
  document.querySelectorAll('.amount-btn').forEach(b => b.classList.remove('selected'));
}

async function initiatePayment() {
  const amount = parseInt(document.getElementById('walletAmount').value);
  if (!amount || amount < 100) { showToast('Minimum amount is ₹100', 'error'); return; }

  const btn = document.getElementById('payBtn');
  btn.disabled = true; btn.textContent = 'Creating order…';

  try {
    const res  = await authFetch('api/wallet/create-order.php', {
      method: 'POST',
      body: JSON.stringify({ amount })
    });
    const data = await res.json();
    if (!data.success) { showToast(data.message, 'error'); return; }

    closeWalletModal();

    const options = {
      key:    data.key_id,
      amount: data.amount,
      currency: 'INR',
      name: 'DocPortal',
      description: 'Wallet Recharge',
      order_id: data.order_id,
      prefill: { name: data.name, email: data.email },
      theme: { color: '#6c63ff' },
      handler: async function(response) {
        showLoader('Verifying payment…');
        try {
          const vRes  = await authFetch('api/wallet/verify-payment.php', {
            method: 'POST',
            body: JSON.stringify(response)
          });
          const vData = await vRes.json();
          hideLoader();
          showToast(vData.success ? '✅ Payment received! Wallet updating…' : vData.message,
                    vData.success ? 'success' : 'error');
          // Poll balance for 10s to catch webhook
          pollBalance(10);
        } catch(e) { hideLoader(); showToast('Verification error', 'error'); }
      },
      modal: { ondismiss: () => { btn.disabled=false; btn.textContent='Proceed to Pay'; } }
    };

    const rzp = new Razorpay(options);
    rzp.open();

  } catch(e) {
    showToast('Server error', 'error');
  } finally {
    btn.disabled = false; btn.textContent = 'Proceed to Pay';
  }
}

// Poll balance after payment (webhook may take a few seconds)
function pollBalance(times, interval=2000) {
  let count = 0;
  const id = setInterval(async () => {
    count++;
    try {
      const res  = await authFetch('api/wallet/balance.php');
      const data = await res.json();
      if (data.success) updateBalance(data.balance);
    } catch(e) {}
    if (count >= times) clearInterval(id);
  }, interval);
}

// ── Helpers ───────────────────────────────────────────────────
function doLogout() {
  auth.signOut().then(() => window.location.href = 'index.php');
}

function showLoader(text='Please wait…') {
  document.getElementById('loaderText').textContent = text;
  document.getElementById('loader').classList.add('show');
}
function hideLoader() {
  document.getElementById('loader').classList.remove('show');
}

function showToast(msg, type='info', duration=4000) {
  const c = document.getElementById('toast-container');
  const t = document.createElement('div');
  t.className = `toast ${type}`;
  t.textContent = msg;
  c.appendChild(t);
  setTimeout(() => { t.remove(); }, duration);
}

function renderPagination(containerId, current, total, onPage) {
  const c = document.getElementById(containerId);
  if (total <= 1) { c.innerHTML=''; return; }
  let html = '';
  const add = (label, page, disabled=false, active=false) =>
    `<button class="pg-btn${active?' active':''}" ${disabled?'disabled':''} onclick="${onPage.name}(${page})">${label}</button>`;
  html += add('‹', current-1, current===1);
  for (let i=Math.max(1,current-2); i<=Math.min(total,current+2); i++)
    html += add(i, i, false, i===current);
  html += add('›', current+1, current===total);
  c.innerHTML = html;
}

function escHtml(str) {
  return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
}

function fmtDate(str) {
  try { return new Date(str).toLocaleString('en-IN', {dateStyle:'medium',timeStyle:'short'}); }
  catch(e) { return str; }
}

function toggleSidebar()  { document.getElementById('sidebar').classList.toggle('open'); }
function closeSidebar()   { document.getElementById('sidebar').classList.remove('open'); }

// Close modal on backdrop click
document.getElementById('walletModal').addEventListener('click', e => {
  if (e.target === e.currentTarget) closeWalletModal();
});
</script>
</body>
</html>
