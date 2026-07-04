<?php
// admin/login.php
require_once '../db.php';
require_once 'auth.php';

// Already logged in? Go straight to dashboard
if (isAdminLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // FIX: Do NOT trim() the password — trimming can corrupt hashes for passwords
    // that have intentional whitespace, and more importantly, trim() is applied
    // BEFORE verify, not before hashing, causing a mismatch if the original
    // password was stored without trimming.
    $email    = trim($_POST['email']    ?? '');
    $password = $_POST['password']      ?? ''; // ← no trim() on password

    if (!$email || !$password) {
        $error = 'Please enter both email and password.';
    } else {
        // Fetch admin by email
        $stmt = $conn->prepare("SELECT id, name, email, password FROM admins WHERE email = ? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $admin  = $result->fetch_assoc();
        $stmt->close();

        if ($admin && password_verify($password, $admin['password'])) {
            // ✅ Credentials valid — start admin session
            session_regenerate_id(true); // prevent session fixation

            $_SESSION['admin_id']    = $admin['id'];
            $_SESSION['admin_name']  = $admin['name'];
            $_SESSION['admin_email'] = $admin['email'];

            // FIX: Removed the broken/duplicate UPDATE — now only one clean query
            $upd = $conn->prepare("UPDATE admins SET last_login = NOW() WHERE id = ?");
            $upd->bind_param("i", $admin['id']);
            $upd->execute();
            $upd->close();

            // Redirect to originally requested page (or dashboard)
            $redirect = $_SESSION['admin_redirect'] ?? 'index.php';
            unset($_SESSION['admin_redirect']);

            // FIX: Validate redirect to prevent open-redirect attacks
            if (!preg_match('/^[a-zA-Z0-9_\-\.\/]+\.php$/', $redirect)) {
                $redirect = 'index.php';
            }

            header('Location: ' . $redirect);
            exit;
        } else {
            $error = 'Invalid email or password.';
            sleep(1); // blunt brute-force
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login | StyleHub</title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/icon?family=Material+Icons+Round" rel="stylesheet">
<style>
  * { font-family: 'DM Sans', sans-serif; box-sizing: border-box; margin: 0; padding: 0; }
  .serif { font-family: 'Playfair Display', serif; }
  :root {
    --bg:      #0c0c0e;
    --surface: #141417;
    --card:    #1a1a1e;
    --border:  #2a2a30;
    --accent:  #e8c97e;
    --text:    #f0ede8;
    --muted:   #7a7880;
    --error:   #f87171;
    --success: #4ade80;
  }
  body {
    background: var(--bg);
    color: var(--text);
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    overflow: hidden;
  }
  body::before {
    content: '';
    position: fixed;
    inset: 0;
    background-image:
      linear-gradient(rgba(232,201,126,0.03) 1px, transparent 1px),
      linear-gradient(90deg, rgba(232,201,126,0.03) 1px, transparent 1px);
    background-size: 48px 48px;
    pointer-events: none;
  }
  body::after {
    content: '';
    position: fixed;
    top: -200px;
    left: 50%;
    transform: translateX(-50%);
    width: 600px;
    height: 600px;
    background: radial-gradient(circle, rgba(232,201,126,0.08) 0%, transparent 70%);
    pointer-events: none;
  }
  .login-card {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: 24px;
    padding: 48px 40px;
    width: 100%;
    max-width: 420px;
    position: relative;
    z-index: 1;
    box-shadow: 0 40px 80px rgba(0,0,0,0.5), 0 0 0 1px rgba(232,201,126,0.05);
  }
  .form-group { display: flex; flex-direction: column; gap: 6px; }
  .form-label { font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.08em; color: var(--muted); }
  .form-input {
    background: var(--surface);
    border: 1px solid var(--border);
    color: var(--text);
    border-radius: 12px;
    padding: 12px 16px;
    font-size: 14px;
    width: 100%;
    transition: border-color 0.2s, box-shadow 0.2s;
  }
  .form-input:focus {
    outline: none;
    border-color: var(--accent);
    box-shadow: 0 0 0 3px rgba(232,201,126,0.1);
  }
  .form-input::placeholder { color: var(--muted); }
  .input-wrapper { position: relative; }
  .input-icon {
    position: absolute;
    right: 14px;
    top: 50%;
    transform: translateY(-50%);
    color: var(--muted);
    font-size: 18px;
    cursor: pointer;
    user-select: none;
  }
  .input-wrapper .form-input { padding-right: 44px; }
  .btn-primary {
    background: linear-gradient(135deg, #e8c97e, #c9a84c);
    color: #0c0c0e;
    font-weight: 700;
    font-size: 15px;
    border: none;
    border-radius: 12px;
    padding: 14px;
    width: 100%;
    cursor: pointer;
    transition: transform 0.2s, box-shadow 0.2s;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    text-decoration: none;
  }
  .btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(232,201,126,0.3);
  }
  .btn-primary:active { transform: translateY(0); }
  .btn-primary:disabled { opacity: 0.6; cursor: not-allowed; transform: none; }
  .btn-secondary {
    background: transparent;
    color: var(--accent);
    font-weight: 600;
    font-size: 14px;
    border: 1px solid rgba(232,201,126,0.3);
    border-radius: 12px;
    padding: 12px;
    width: 100%;
    cursor: pointer;
    transition: all 0.2s;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    text-decoration: none;
  }
  .btn-secondary:hover {
    background: rgba(232,201,126,0.08);
    border-color: var(--accent);
    transform: translateY(-1px);
  }
  .alert-error {
    background: rgba(248,113,113,0.1);
    border: 1px solid rgba(248,113,113,0.3);
    color: var(--error);
    border-radius: 10px;
    padding: 12px 14px;
    font-size: 13px;
    display: flex;
    align-items: center;
    gap: 8px;
  }
  .divider {
    display: flex;
    align-items: center;
    gap: 12px;
    color: var(--muted);
    font-size: 12px;
  }
  .divider::before, .divider::after {
    content: '';
    flex: 1;
    height: 1px;
    background: var(--border);
  }
  @keyframes spin { to { transform: rotate(360deg); } }
  .spinner {
    width: 18px; height: 18px;
    border: 2px solid rgba(12,12,14,0.3);
    border-top-color: #0c0c0e;
    border-radius: 50%;
    animation: spin 0.7s linear infinite;
    display: inline-block;
  }
  @keyframes fadeUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
  .login-card { animation: fadeUp 0.5s ease both; }
</style>
</head>
<body>

<div class="login-card">
  <div style="text-align: center; margin-bottom: 32px;">
    <div style="
      width: 56px; height: 56px;
      background: rgba(232,201,126,0.12);
      border: 1px solid rgba(232,201,126,0.25);
      border-radius: 16px;
      display: flex; align-items: center; justify-content: center;
      margin: 0 auto 16px;
    ">
      <span class="material-icons-round" style="color: var(--accent); font-size: 26px;">admin_panel_settings</span>
    </div>
    <h1 class="serif" style="font-size: 28px; font-weight: 700; margin-bottom: 6px;">Admin Login</h1>
    <p style="font-size: 13px; color: var(--muted);">StyleHub Control Panel</p>
  </div>

  <?php if ($error): ?>
  <div class="alert-error" style="margin-bottom: 20px;">
    <span class="material-icons-round" style="font-size: 16px;">error_outline</span>
    <?= htmlspecialchars($error) ?>
  </div>
  <?php endif; ?>

  <form method="POST" id="login-form" style="display: flex; flex-direction: column; gap: 18px;">

    <div class="form-group">
      <label class="form-label" for="email">Email Address</label>
      <div class="input-wrapper">
        <input
          type="email"
          id="email"
          name="email"
          class="form-input"
          placeholder="admin@stylehub.com"
          value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
          required
          autocomplete="username"
        >
        <span class="material-icons-round input-icon" style="cursor: default;">alternate_email</span>
      </div>
    </div>

    <div class="form-group">
      <label class="form-label" for="password">Password</label>
      <div class="input-wrapper">
        <input
          type="password"
          id="password"
          name="password"
          class="form-input"
          placeholder="••••••••"
          required
          autocomplete="current-password"
        >
        <span class="material-icons-round input-icon" id="toggle-pw" title="Show/hide password">visibility_off</span>
      </div>
    </div>

    <button type="submit" class="btn-primary" id="login-btn">
      <span class="material-icons-round" id="btn-icon" style="font-size: 18px;">lock_open</span>
      <span id="btn-label">Sign In</span>
    </button>

  </form>

  <div class="divider" style="margin: 24px 0;">or</div>

  <!-- Register button -->
  <a href="register.php" class="btn-secondary">
    <span class="material-icons-round" style="font-size: 18px;">person_add</span>
    Register New Admin
  </a>

  <div class="divider" style="margin-top: 28px;">Secured admin area</div>

  <p style="text-align: center; margin-top: 20px; font-size: 12px; color: var(--muted);">
    <a href="../index.php" style="color: var(--accent); text-decoration: none;">← Back to StyleHub store</a>
  </p>
</div>

<script>
document.getElementById('toggle-pw').addEventListener('click', function () {
  var pw = document.getElementById('password');
  if (pw.type === 'password') {
    pw.type = 'text';
    this.textContent = 'visibility';
  } else {
    pw.type = 'password';
    this.textContent = 'visibility_off';
  }
});

document.getElementById('login-form').addEventListener('submit', function () {
  var btn   = document.getElementById('login-btn');
  var icon  = document.getElementById('btn-icon');
  var label = document.getElementById('btn-label');
  btn.disabled      = true;
  icon.outerHTML    = '<span class="spinner" id="btn-icon"></span>';
  label.textContent = 'Signing in…';
});
</script>

</body>
</html>