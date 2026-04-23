<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>DocPortal — PAN Card Generator</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">
  <link rel="stylesheet" href="../../assets/css/main.css">
  <link rel="stylesheet" href="pan.css">
</head>
<body>

<!-- ── Loader ──────────────────────────────────────────────── -->
<div class="loader-overlay" id="loader">
  <div class="spinner"></div>
  <div class="loader-text" id="loaderText">Please wait…</div>
</div>
<div id="toast-container"></div>

<!-- ── Service Shell ────────────────────────────────────────── -->
<div class="service-shell">

  <!-- Top bar -->
  <div class="service-topbar">
    <a href="../../dashboard.php" class="back-btn">← Back to Dashboard</a>
    <div class="service-title">🪪 PAN Card Generator</div>
    <div class="wallet-chip" id="topWallet">₹0.00</div>
  </div>

  <!-- Step: Form ──────────────────────────────────────────── -->
  <div id="stepForm" class="step-page">
    <div class="pan-form-card">
      <h2>Fill PAN Details</h2>
      <p class="sub">Enter the details exactly as they should appear on the card</p>

      <div class="form-row">
        <div class="form-group">
          <label>Full Name *</label>
          <input id="panName" type="text" placeholder="RAHUL KUMAR SHARMA" autocomplete="off">
        </div>
        <div class="form-group">
          <label>Father's Name *</label>
          <input id="panFather" type="text" placeholder="SURESH KUMAR SHARMA" autocomplete="off">
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label>Date of Birth *</label>
          <input id="panDob" type="text" placeholder="DD/MM/YYYY" maxlength="10">
        </div>
        <div class="form-group">
          <label>Gender *</label>
          <select id="panGender">
            <option value="">Select Gender</option>
            <option value="MALE">Male</option>
            <option value="FEMALE">Female</option>
            <option value="OTHER">Other</option>
          </select>
        </div>
      </div>

      <div class="form-group full">
        <label>PAN Number *</label>
        <input id="panNumber" type="text" placeholder="ABCDE1234F" maxlength="10">
      </div>

      <div class="form-row">
        <div class="form-group">
          <label>Photo (JPG/PNG) *</label>
          <input type="file" id="panPhoto" accept="image/*">
          <div class="file-preview-box">
            <img id="photoThumb" src="" alt="" style="display:none">
            <span id="photoPlaceholder">No file chosen</span>
          </div>
        </div>
        <div class="form-group">
          <label>Signature (JPG/PNG) *</label>
          <input type="file" id="panSign" accept="image/*">
          <div class="file-preview-box">
            <img id="signThumb" src="" alt="" style="display:none">
            <span id="signPlaceholder">No file chosen</span>
          </div>
        </div>
      </div>

      <div class="cost-info">
        <span>💰 Service Cost</span>
        <strong id="serviceCost">₹50</strong>
        <span style="color:var(--text-muted)">• Wallet: <span id="formWallet">₹0</span></span>
      </div>

      <button class="btn-primary" id="generateBtn" onclick="handleGenerate()">
        ✨ Generate PAN Card
      </button>
    </div>
  </div>

  <!-- Step: Preview ──────────────────────────────────────── -->
  <div id="stepPreview" class="step-page" style="display:none">
    <div class="preview-topbar">
      <button class="btn-secondary" onclick="goBack()" style="max-width:120px;padding:.55rem">← Edit</button>
      <h2>Preview & Download</h2>
      <button class="btn-primary-sm" onclick="downloadPDF()" id="downloadBtn" style="max-width:160px;padding:.6rem">
        ⬇ Download PDF
      </button>
    </div>

    <!-- The PAN card — exact positions from your original code -->
    <div class="card-wrapper">
      <div id="panCard" class="pan-card">
        <img src="format.png" class="pan-bg" id="panBg" crossorigin="anonymous">

        <div id="panNumText"    class="po pan-num"></div>
        <div id="panNameText"   class="po pan-name"></div>
        <div id="panFatherText" class="po pan-father"></div>
        <div id="panDobText"    class="po pan-dob"></div>
        <div id="panGenderText" class="po pan-gender"></div>

        <img id="panPhotoMain" class="po pan-photo-main" src="" alt="">
        <img id="panSignMain"  class="po pan-sign-main"  src="" alt="">

        <!-- Mini strip (back side visible on template) -->
        <div id="miniName"   class="po pan-mini-name"></div>
        <div id="miniFather" class="po pan-mini-father"></div>
        <div id="miniDob"    class="po pan-mini-dob"></div>
        <div id="miniPan"    class="po pan-mini-pan"></div>
        <img id="miniPhoto"  class="po pan-mini-photo" src="" alt="">
        <img id="miniSign"   class="po pan-mini-sign"  src="" alt="">
      </div>
    </div>

    <p class="preview-note">💡 The PDF will be exported at 4× resolution for print quality</p>
  </div>

</div><!-- /.service-shell -->

<!-- Firebase + libs -->
<script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-app-compat.js"></script>
<script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-auth-compat.js"></script>
<script src="../../assets/js/firebase-config.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>

<script>
/* ═══════════════════════════════════════════════════════════
   PAN Service Script
═══════════════════════════════════════════════════════════ */

const SERVICE_SLUG = 'pan';
let walletBalance  = 0;
let servicePrice   = 50;
let idempotencyKey = null;   // generated once per "session"
let alreadyDeducted = false;
let photoDataURL   = null;
let signDataURL    = null;

// ── Auth guard ─────────────────────────────────────────────
auth.onAuthStateChanged(async user => {
  if (!user) { window.location.href = '../../index.php'; return; }
  await fetchWalletAndPrice();
});

async function fetchWalletAndPrice() {
  try {
    const [balRes, svcRes] = await Promise.all([
      authFetch('../../api/wallet/balance.php'),
      authFetch('../../api/services/list.php')
    ]);
    const balData = await balRes.json();
    const svcData = await svcRes.json();

    if (balData.success) {
      walletBalance = parseFloat(balData.balance);
      document.getElementById('topWallet').textContent   = '₹' + walletBalance.toFixed(2);
      document.getElementById('formWallet').textContent  = '₹' + walletBalance.toFixed(2);
    }

    if (svcData.success) {
      const pan = svcData.services.find(s => s.slug === 'pan');
      if (pan) {
        servicePrice = parseFloat(pan.price);
        document.getElementById('serviceCost').textContent = '₹' + servicePrice.toFixed(0);
      }
    }
  } catch(e) { console.error(e); }
}

// ── Auto CAPS on text inputs ───────────────────────────────
['panName','panFather','panNumber'].forEach(id => {
  document.getElementById(id).addEventListener('input', e => {
    const pos = e.target.selectionStart;
    e.target.value = e.target.value.toUpperCase();
    e.target.setSelectionRange(pos, pos);
  });
});

// ── DOB auto format ────────────────────────────────────────
document.getElementById('panDob').addEventListener('input', function(e) {
  let v = e.target.value.replace(/\D/g,'');
  if (v.length >= 3 && v.length <= 4) v = v.slice(0,2)+'/'+v.slice(2);
  else if (v.length >= 5) v = v.slice(0,2)+'/'+v.slice(2,4)+'/'+v.slice(4,8);
  e.target.value = v;
});

// ── File previews ──────────────────────────────────────────
document.getElementById('panPhoto').addEventListener('change', e => {
  const file = e.target.files[0];
  if (!file) return;
  const r = new FileReader();
  r.onload = ev => {
    photoDataURL = ev.target.result;
    const img = document.getElementById('photoThumb');
    img.src = photoDataURL; img.style.display = 'block';
    document.getElementById('photoPlaceholder').style.display = 'none';
  };
  r.readAsDataURL(file);
});

document.getElementById('panSign').addEventListener('change', e => {
  const file = e.target.files[0];
  if (!file) return;
  const r = new FileReader();
  r.onload = ev => {
    signDataURL = ev.target.result;
    const img = document.getElementById('signThumb');
    img.src = signDataURL; img.style.display = 'block';
    document.getElementById('signPlaceholder').style.display = 'none';
  };
  r.readAsDataURL(file);
});

// ── Validation ─────────────────────────────────────────────
function isValidPAN(p) { return /^[A-Z]{5}[0-9]{4}[A-Z]{1}$/.test(p); }
function isValidDOB(d) { return /^\d{2}\/\d{2}\/\d{4}$/.test(d); }

// ── Main: Generate ─────────────────────────────────────────
async function handleGenerate() {
  const name   = document.getElementById('panName').value.trim();
  const father = document.getElementById('panFather').value.trim();
  const dob    = document.getElementById('panDob').value.trim();
  const gender = document.getElementById('panGender').value;
  const pan    = document.getElementById('panNumber').value.trim();

  // Validation
  if (!name)   { showToast('Please enter full name', 'error'); return; }
  if (!father) { showToast('Please enter father name', 'error'); return; }
  if (!isValidDOB(dob))  { showToast('Invalid date of birth (DD/MM/YYYY)', 'error'); return; }
  if (!gender) { showToast('Please select gender', 'error'); return; }
  if (!isValidPAN(pan))  { showToast('Invalid PAN number format (e.g. ABCDE1234F)', 'error'); return; }
  if (!photoDataURL)     { showToast('Please upload photo', 'error'); return; }
  if (!signDataURL)      { showToast('Please upload signature', 'error'); return; }

  // Check wallet
  if (walletBalance < servicePrice) {
    showToast(`Insufficient balance. Need ₹${servicePrice}`, 'error');
    return;
  }

  if (alreadyDeducted) {
    // Already deducted this session — just render
    renderCard({ name, father, dob, gender, pan });
    return;
  }

  // ── Deduct wallet ─────────────────────────────────────────
  const btn = document.getElementById('generateBtn');
  btn.disabled = true; btn.textContent = '⏳ Processing…';
  showLoader('Deducting wallet & generating…');

  try {
    // Generate idempotency key once per form session
    if (!idempotencyKey) {
      idempotencyKey = crypto.randomUUID();
    }

    const res  = await authFetch('../../api/services/generate.php', {
      method: 'POST',
      body: JSON.stringify({
        service_slug:    SERVICE_SLUG,
        idempotency_key: idempotencyKey,
        input_data:      { name, father, dob, gender, pan }
      })
    });
    const data = await res.json();
    hideLoader();

    if (!data.success) {
      showToast(data.message || 'Server error', 'error');
      btn.disabled = false; btn.textContent = '✨ Generate PAN Card';
      return;
    }

    alreadyDeducted = true;
    walletBalance   = data.balance;
    document.getElementById('topWallet').textContent = '₹' + walletBalance.toFixed(2);
    showToast(`₹${servicePrice} deducted. Generating card…`, 'success');

    renderCard({ name, father, dob, gender, pan });

  } catch(e) {
    hideLoader();
    btn.disabled = false; btn.textContent = '✨ Generate PAN Card';
    showToast('Error: ' + e.message, 'error');
  }
}

// ── Render card ────────────────────────────────────────────
function renderCard({ name, father, dob, gender, pan }) {
  document.getElementById('panNumText').textContent    = pan;
  document.getElementById('panNameText').textContent   = name;
  document.getElementById('panFatherText').textContent = father;
  document.getElementById('panDobText').textContent    = dob;
  document.getElementById('panGenderText').textContent = gender;

  document.getElementById('miniName').textContent   = name;
  document.getElementById('miniFather').textContent = father;
  document.getElementById('miniDob').textContent    = dob;
  document.getElementById('miniPan').textContent    = pan;

  document.getElementById('panPhotoMain').src = photoDataURL;
  document.getElementById('panSignMain').src  = signDataURL;
  document.getElementById('miniPhoto').src    = photoDataURL;
  document.getElementById('miniSign').src     = signDataURL;

  document.getElementById('stepForm').style.display    = 'none';
  document.getElementById('stepPreview').style.display = 'block';

  window.scrollTo({ top: 0, behavior: 'smooth' });
}

function goBack() {
  document.getElementById('stepForm').style.display    = 'block';
  document.getElementById('stepPreview').style.display = 'none';
}

// ── PDF Download ────────────────────────────────────────────
async function downloadPDF() {
  const { jsPDF } = window.jspdf;
  const btn = document.getElementById('downloadBtn');
  btn.disabled = true; btn.textContent = '⏳ Generating PDF…';

  try {
    const card = document.getElementById('panCard');
    const canvas = await html2canvas(card, {
      scale: 4,
      useCORS: true,
      allowTaint: true,
      logging: false
    });

    const img = canvas.toDataURL('image/png');
    const pdf = new jsPDF({
      orientation: 'portrait',
      unit: 'px',
      format: [canvas.width / 4, canvas.height / 4]
    });
    pdf.addImage(img, 'PNG', 0, 0, canvas.width / 4, canvas.height / 4);
    pdf.save('PAN_CARD_DocPortal.pdf');
    showToast('✅ PDF downloaded!', 'success');
  } catch(e) {
    showToast('PDF error: ' + e.message, 'error');
  } finally {
    btn.disabled = false; btn.textContent = '⬇ Download PDF';
  }
}

// ── UI helpers ─────────────────────────────────────────────
function showLoader(t='Please wait…') {
  document.getElementById('loaderText').textContent = t;
  document.getElementById('loader').classList.add('show');
}
function hideLoader() { document.getElementById('loader').classList.remove('show'); }

function showToast(msg, type='info', ms=4000) {
  const c = document.getElementById('toast-container');
  const t = document.createElement('div');
  t.className = `toast ${type}`; t.textContent = msg;
  c.appendChild(t);
  setTimeout(() => t.remove(), ms);
}
</script>
</body>
</html>
