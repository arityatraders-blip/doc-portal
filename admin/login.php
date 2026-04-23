<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Login — DocPortal</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap">
  <link rel="stylesheet" href="../assets/css/main.css">
  <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
<div class="auth-page">
  <div class="auth-card">
    <div class="logo">⚙️ Admin</div>
    <p class="tagline">DocPortal Control Panel</p>

    <div class="auth-form" style="margin-top:1rem">
      <label>Admin Email</label>
      <input type="email" id="adminEmail" placeholder="admin@example.com" autocomplete="email">
      <label>Password</label>
      <input type="password" id="adminPass" placeholder="••••••••">
      <button class="btn-primary" onclick="adminLogin()" id="loginBtn">Sign In as Admin</button>
    </div>
    <div id="adminMsg" class="auth-msg"></div>
  </div>
</div>

<script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-app-compat.js"></script>
<script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-auth-compat.js"></script>
<script src="../assets/js/firebase-config.js"></script>
<script>
  // If already admin-authed, redirect
  auth.onAuthStateChanged(u => { if (u) checkAdminStatus(u); });

  async function checkAdminStatus(user) {
    // Will redirect if valid session exists server-side
    const res = await fetch('../api/admin/users.php', {
      headers: { 'Authorization': 'Bearer ' + await user.getIdToken() }
    });
    if (res.ok) window.location.href = 'dashboard.php';
  }

  function setMsg(msg, type) {
    const el = document.getElementById('adminMsg');
    el.textContent = msg; el.className = 'auth-msg ' + type;
  }

  async function adminLogin() {
    const email = document.getElementById('adminEmail').value.trim();
    const pass  = document.getElementById('adminPass').value;
    const btn   = document.getElementById('loginBtn');
    if (!email || !pass) { setMsg('Please fill all fields', 'error'); return; }

    btn.disabled = true; btn.textContent = 'Signing in…';
    try {
      const cred  = await auth.signInWithEmailAndPassword(email, pass);
      const token = await cred.user.getIdToken();

      const res  = await fetch('../api/admin/login.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ email, id_token: token })
      });
      const data = await res.json();

      if (data.success) {
        window.location.href = 'dashboard.php';
      } else {
        setMsg(data.message || 'Not authorized as admin', 'error');
        await auth.signOut();
        btn.disabled = false; btn.textContent = 'Sign In as Admin';
      }
    } catch(e) {
      setMsg(e.message, 'error');
      btn.disabled = false; btn.textContent = 'Sign In as Admin';
    }
  }
</script>
</body>
</html>
