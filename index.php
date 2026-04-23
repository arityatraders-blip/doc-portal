<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>DocPortal — Sign In</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">
  <link rel="stylesheet" href="assets/css/main.css">
  <style>
    /* Google icon SVG inline */
    .g-icon { width: 18px; height: 18px; }
  </style>
</head>
<body>

<div class="auth-page">
  <div class="auth-card">
    <div class="logo">DocPortal</div>
    <p class="tagline">PAN · Aadhaar · DL · Voter ID</p>

    <div class="auth-tabs">
      <button class="auth-tab active" onclick="switchTab('login')">Sign In</button>
      <button class="auth-tab"        onclick="switchTab('signup')">Sign Up</button>
    </div>

    <!-- Login Form -->
    <div id="loginForm">
      <div class="auth-form">
        <label>Email</label>
        <input type="email" id="loginEmail" placeholder="you@example.com" autocomplete="email">
        <label>Password</label>
        <input type="password" id="loginPassword" placeholder="••••••••" autocomplete="current-password">
        <button class="btn-primary" onclick="loginEmail()" id="loginBtn">Sign In</button>
      </div>
      <div class="divider">or</div>
      <button class="btn-google" onclick="loginGoogle()">
        <svg class="g-icon" viewBox="0 0 24 24"><path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/><path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/><path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l3.66-2.84z"/><path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/></svg>
        Continue with Google
      </button>
      <div id="loginMsg" class="auth-msg"></div>
    </div>

    <!-- Signup Form -->
    <div id="signupForm" style="display:none">
      <div class="auth-form">
        <label>Full Name</label>
        <input type="text" id="signupName" placeholder="Rahul Sharma">
        <label>Email</label>
        <input type="email" id="signupEmail" placeholder="you@example.com">
        <label>Password</label>
        <input type="password" id="signupPassword" placeholder="Min 8 characters">
        <button class="btn-primary" onclick="signupEmail()" id="signupBtn">Create Account</button>
      </div>
      <div class="divider">or</div>
      <button class="btn-google" onclick="loginGoogle()">
        <svg class="g-icon" viewBox="0 0 24 24"><path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/><path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/><path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l3.66-2.84z"/><path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/></svg>
        Continue with Google
      </button>
      <div id="signupMsg" class="auth-msg"></div>
    </div>
  </div>
</div>

<!-- Firebase SDKs -->
<script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-app-compat.js"></script>
<script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-auth-compat.js"></script>
<script src="assets/js/firebase-config.js"></script>
<script>
  // Redirect if already logged in
  auth.onAuthStateChanged(user => {
    if (user) window.location.href = 'dashboard.php';
  });

  function switchTab(tab) {
    document.querySelectorAll('.auth-tab').forEach((t,i) => t.classList.toggle('active', (i===0&&tab==='login')||(i===1&&tab==='signup')));
    document.getElementById('loginForm').style.display  = tab==='login'  ? '' : 'none';
    document.getElementById('signupForm').style.display = tab==='signup' ? '' : 'none';
  }

  function setMsg(id, msg, type) {
    const el = document.getElementById(id);
    el.textContent = msg;
    el.className = 'auth-msg ' + type;
  }

  async function loginEmail() {
    const email = document.getElementById('loginEmail').value.trim();
    const pass  = document.getElementById('loginPassword').value;
    const btn   = document.getElementById('loginBtn');
    if (!email || !pass) { setMsg('loginMsg','Please fill all fields','error'); return; }
    btn.disabled = true; btn.textContent = 'Signing in…';
    try {
      await auth.signInWithEmailAndPassword(email, pass);
      // onAuthStateChanged redirect fires
    } catch(e) {
      setMsg('loginMsg', e.message, 'error');
      btn.disabled = false; btn.textContent = 'Sign In';
    }
  }

  async function signupEmail() {
    const name  = document.getElementById('signupName').value.trim();
    const email = document.getElementById('signupEmail').value.trim();
    const pass  = document.getElementById('signupPassword').value;
    const btn   = document.getElementById('signupBtn');
    if (!name || !email || !pass) { setMsg('signupMsg','Please fill all fields','error'); return; }
    if (pass.length < 8) { setMsg('signupMsg','Password must be at least 8 characters','error'); return; }
    btn.disabled = true; btn.textContent = 'Creating account…';
    try {
      const cred = await auth.createUserWithEmailAndPassword(email, pass);
      await cred.user.updateProfile({ displayName: name });
      // onAuthStateChanged redirect fires
    } catch(e) {
      setMsg('signupMsg', e.message, 'error');
      btn.disabled = false; btn.textContent = 'Create Account';
    }
  }

  async function loginGoogle() {
    const provider = new firebase.auth.GoogleAuthProvider();
    try {
      await auth.signInWithPopup(provider);
    } catch(e) {
      setMsg('loginMsg', e.message, 'error');
    }
  }
</script>
</body>
</html>
