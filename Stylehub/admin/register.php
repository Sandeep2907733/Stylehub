<?php
// admin/register.php
require_once '../db.php';
require_once 'auth.php';

// If already logged in, go to dashboard
if (isAdminLoggedIn()) {
    header('Location: index.php');
    exit;
}


$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name       = trim($_POST['name']         ?? '');
    $email      = trim($_POST['email']        ?? '');
    $password   = $_POST['password']          ?? '';   // ← no trim on password
    $confirm    = $_POST['confirm_password']  ?? '';

    // ── Validate all fields ──────────────────────────────────────
    if (!$name || !$email || !$password || !$confirm) {
        $error = 'All fields are required.';

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';

    } elseif (strlen($name) < 2 || strlen($name) > 80) {
        $error = 'Name must be between 2 and 80 characters.';

    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters long.';

    } elseif (!preg_match('/[A-Z]/', $password)) {
        $error = 'Password must contain at least one uppercase letter.';

    } elseif (!preg_match('/[0-9]/', $password)) {
        $error = 'Password must contain at least one number.';

    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        // Check if email already exists
        $check = $conn->prepare("SELECT id FROM admins WHERE email = ? LIMIT 1");
        $check->bind_param("s", $email);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $error = 'An admin with this email already exists.';
            $check->close();
        } else {
            $check->close();

            // Hash the password properly
            $hashed = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

            $ins = $conn->prepare(
                "INSERT INTO admins (name, email, password, created_at) VALUES (?, ?, ?, NOW())"
            );
            $ins->bind_param("sss", $name, $email, $hashed);

            if ($ins->execute()) {
                $success = 'Admin account created successfully! You can now log in.';
                $ins->close();
                // Clear POST so the form isn't re-submitted on refresh
                header('Location: register.php?registered=1');
                exit;
            } else {
                $error = 'Registration failed. Please try again.';
                $ins->close();
            }
        }
    }
}

// Show success message after redirect
if (isset($_GET['registered'])) {
    $success = 'Admin account created successfully! You can now log in.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Registration | StyleHub</title>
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
    padding: 32px 16px;
    position: relative;
    overflow-x: hidden;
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
    width: 700px;
    height: 700px;
    background: radial-gradient(circle, rgba(232,201,126,0.06) 0%, transparent 70%);
    pointer-events: none;
  }
  .reg-card {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: 24px;
    padding: 48px 40px;
    width: 100%;
    max-width: 460px;
    position: relative;
    z-index: 1;
    box-shadow: 0 40px 80px rgba(0,0,0,0.5), 0 0 0 1px rgba(232,201,126,0.05);
    animation: fadeUp 0.5s ease both;
  }
  @keyframes fadeUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }

  .form-group { display: flex; flex-direction: column; gap: 6px; }
  .form-label {
    font-size: 11px; font-weight: 600;
    text-transform: uppercase; letter-spacing: 0.08em;
    color: var(--muted);
  }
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
  .form-input.is-error { border-color: var(--error); }
  .form-input::placeholder { color: var(--muted); }

  .input-wrapper { position: relative; }
  .input-icon {
    position: absolute; right: 14px; top: 50%;
    transform: translateY(-50%);
    color: var(--muted); font-size: 18px;
    cursor: pointer; user-select: none;
  }
  .input-wrapper .form-input { padding-right: 44px; }

  .btn-primary {
    background: linear-gradient(135deg, #e8c97e, #c9a84c);
    color: #0c0c0e; font-weight: 700; font-size: 15px;
    border: none; border-radius: 12px; padding: 14px;
    width: 100%; cursor: pointer;
    transition: transform 0.2s, box-shadow 0.2s;
    display: flex; align-items: center; justify-content: center; gap: 8px;
  }
  .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(232,201,126,0.3); }
  .btn-primary:active { transform: translateY(0); }
  .btn-primary:disabled { opacity: 0.6; cursor: not-allowed; transform: none; }

  .btn-ghost {
    background: transparent; color: var(--muted); font-size: 13px;
    border: none; cursor: pointer; text-decoration: none;
    display: flex; align-items: center; justify-content: center; gap: 6px;
    padding: 8px; width: 100%; border-radius: 8px;
    transition: color 0.2s;
  }
  .btn-ghost:hover { color: var(--accent); }

  .alert {
    border-radius: 10px; padding: 12px 14px;
    font-size: 13px; display: flex; align-items: flex-start; gap: 8px;
  }
  .alert-error  { background: rgba(248,113,113,0.1); border: 1px solid rgba(248,113,113,0.3); color: var(--error); }
  .alert-success{ background: rgba(74,222,128,0.1);  border: 1px solid rgba(74,222,128,0.3);  color: var(--success); }

  /* Password strength bar */
  .strength-bar {
    height: 3px; border-radius: 99px;
    background: var(--border); margin-top: 6px;
    overflow: hidden;
  }
  .strength-fill {
    height: 100%; border-radius: 99px;
    transition: width 0.3s ease, background 0.3s ease;
    width: 0%;
  }
  .strength-label { font-size: 11px; color: var(--muted); margin-top: 4px; }

  .divider {
    display: flex; align-items: center;
    gap: 12px; color: var(--muted); font-size: 12px;
  }
  .divider::before, .divider::after {
    content: ''; flex: 1; height: 1px; background: var(--border);
  }

  @keyframes spin { to { transform: rotate(360deg); } }
  .spinner {
    width: 18px; height: 18px;
    border: 2px solid rgba(12,12,14,0.3);
    border-top-color: #0c0c0e;
    border-radius: 50%;
    animation: spin 0.7s linear infinite; display: inline-block;
  }

  /* Requirements checklist */
  .req-list { list-style: none; display: flex; flex-direction: column; gap: 4px; margin-top: 8px; }
  .req-item {
    font-size: 12px; color: var(--muted);
    display: flex; align-items: center; gap: 6px;
    transition: color 0.2s;
  }
  .req-item .req-icon { font-size: 14px; transition: color 0.2s; }
  .req-item.met { color: var(--success); }
  .req-item.met .req-icon { color: var(--success); }
</style>
</head>
<body>

<div class="reg-card">

  <!-- Header -->
  <div style="text-align: center; margin-bottom: 32px;">
    <div style="
      width: 56px; height: 56px;
      background: rgba(232,201,126,0.12);
      border: 1px solid rgba(232,201,126,0.25);
      border-radius: 16px;
      display: flex; align-items: center; justify-content: center;
      margin: 0 auto 16px;
    ">
      <span class="material-icons-round" style="color: var(--accent); font-size: 26px;">person_add</span>
    </div>
    <h1 class="serif" style="font-size: 28px; font-weight: 700; margin-bottom: 6px;">Admin Registration</h1>
    <p style="font-size: 13px; color: var(--muted);">Create a new StyleHub admin account</p>
  </div>

  <!-- Alerts -->
  <?php if ($error): ?>
  <div class="alert alert-error" style="margin-bottom: 20px;">
    <span class="material-icons-round" style="font-size: 16px; flex-shrink:0;">error_outline</span>
    <span><?= htmlspecialchars($error) ?></span>
  </div>
  <?php endif; ?>

  <?php if ($success): ?>
  <div class="alert alert-success" style="margin-bottom: 20px;">
    <span class="material-icons-round" style="font-size: 16px; flex-shrink:0;">check_circle</span>
    <div>
      <div><?= htmlspecialchars($success) ?></div>
      <a href="login.php" style="color: var(--success); font-weight: 600; font-size: 12px; margin-top: 6px; display:inline-block;">
        → Go to Login
      </a>
    </div>
  </div>
  <?php endif; ?>

  <form method="POST" id="reg-form" novalidate style="display: flex; flex-direction: column; gap: 16px;">

    <!-- Full Name -->
    <div class="form-group">
      <label class="form-label" for="name">Full Name</label>
      <div class="input-wrapper">
        <input
          type="text" id="name" name="name"
          class="form-input"
          placeholder="Jane Doe"
          value="<?= htmlspecialchars($_POST['name'] ?? '') ?>"
          required maxlength="80"
        >
        <span class="material-icons-round input-icon" style="cursor:default;">badge</span>
      </div>
    </div>

    <!-- Email -->
    <div class="form-group">
      <label class="form-label" for="email">Email Address</label>
      <div class="input-wrapper">
        <input
          type="email" id="email" name="email"
          class="form-input"
          placeholder="admin@stylehub.com"
          value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
          required autocomplete="username"
        >
        <span class="material-icons-round input-icon" style="cursor:default;">alternate_email</span>
      </div>
    </div>

    <!-- Password -->
    <div class="form-group">
      <label class="form-label" for="password">Password</label>
      <div class="input-wrapper">
        <input
          type="password" id="password" name="password"
          class="form-input"
          placeholder="Min. 8 chars, 1 uppercase, 1 number"
          required autocomplete="new-password"
        >
        <span class="material-icons-round input-icon" id="toggle-pw1">visibility_off</span>
      </div>

      <!-- Strength bar -->
      <div class="strength-bar"><div class="strength-fill" id="strength-fill"></div></div>
      <div class="strength-label" id="strength-label">Enter a password</div>

      <!-- Requirements -->
      <ul class="req-list" id="req-list">
        <li class="req-item" data-req="length">
          <span class="material-icons-round req-icon">radio_button_unchecked</span>At least 8 characters
        </li>
        <li class="req-item" data-req="upper">
          <span class="material-icons-round req-icon">radio_button_unchecked</span>One uppercase letter (A–Z)
        </li>
        <li class="req-item" data-req="number">
          <span class="material-icons-round req-icon">radio_button_unchecked</span>One number (0–9)
        </li>
      </ul>
    </div>

    <!-- Confirm Password -->
    <div class="form-group">
      <label class="form-label" for="confirm_password">Confirm Password</label>
      <div class="input-wrapper">
        <input
          type="password" id="confirm_password" name="confirm_password"
          class="form-input"
          placeholder="Re-enter your password"
          required autocomplete="new-password"
        >
        <span class="material-icons-round input-icon" id="toggle-pw2">visibility_off</span>
      </div>
      <div id="match-msg" style="font-size:12px; color: var(--muted); margin-top: 4px; min-height: 16px;"></div>
    </div>

    <!-- Invite Key -->

    <div style="margin-top: 4px;">
      <button type="submit" class="btn-primary" id="reg-btn">
        <span class="material-icons-round" id="btn-icon" style="font-size: 18px;">how_to_reg</span>
        <span id="btn-label">Create Admin Account</span>
      </button>
    </div>

  </form>

  <div class="divider" style="margin: 24px 0;"></div>

  <a href="login.php" class="btn-ghost">
    <span class="material-icons-round" style="font-size: 16px;">arrow_back</span>
    Back to Login
  </a>

</div>

<script>
// ── Toggle password visibility ──────────────────────────────────
function makeToggle(toggleId, inputId) {
  document.getElementById(toggleId).addEventListener('click', function () {
    var inp = document.getElementById(inputId);
    if (inp.type === 'password') { inp.type = 'text'; this.textContent = 'visibility'; }
    else                          { inp.type = 'password'; this.textContent = 'visibility_off'; }
  });
}
makeToggle('toggle-pw1', 'password');
makeToggle('toggle-pw2', 'confirm_password');

// ── Password strength ────────────────────────────────────────────
var pwInput     = document.getElementById('password');
var fill        = document.getElementById('strength-fill');
var label       = document.getElementById('strength-label');
var reqItems    = document.querySelectorAll('.req-item');

var rules = {
  length: function(v) { return v.length >= 8; },
  upper:  function(v) { return /[A-Z]/.test(v); },
  number: function(v) { return /[0-9]/.test(v); }
};
var levels = [
  { pct: '0%',   color: 'transparent',  text: 'Enter a password' },
  { pct: '33%',  color: '#f87171',      text: 'Weak' },
  { pct: '66%',  color: '#fbbf24',      text: 'Fair' },
  { pct: '100%', color: '#4ade80',      text: 'Strong' },
];

pwInput.addEventListener('input', function () {
  var v = this.value;
  var met = 0;

  reqItems.forEach(function(item) {
    var key = item.dataset.req;
    var ok  = rules[key](v);
    if (ok) { met++; item.classList.add('met'); item.querySelector('.req-icon').textContent = 'check_circle'; }
    else     { item.classList.remove('met'); item.querySelector('.req-icon').textContent = 'radio_button_unchecked'; }
  });

  var lvl = v.length === 0 ? 0 : (met === 3 ? 3 : met === 2 ? 2 : 1);
  fill.style.width      = levels[lvl].pct;
  fill.style.background = levels[lvl].color;
  label.textContent     = levels[lvl].text;
  label.style.color     = lvl === 0 ? 'var(--muted)' : levels[lvl].color;
});

// ── Password match ───────────────────────────────────────────────
var confirmInput = document.getElementById('confirm_password');
var matchMsg     = document.getElementById('match-msg');

function checkMatch() {
  if (!confirmInput.value) { matchMsg.textContent = ''; return; }
  if (confirmInput.value === pwInput.value) {
    matchMsg.textContent = '✓ Passwords match';
    matchMsg.style.color = 'var(--success)';
  } else {
    matchMsg.textContent = '✗ Passwords do not match';
    matchMsg.style.color = 'var(--error)';
  }
}
confirmInput.addEventListener('input', checkMatch);
pwInput.addEventListener('input', checkMatch);

// ── Spinner on submit ────────────────────────────────────────────
document.getElementById('reg-form').addEventListener('submit', function (e) {
  // Quick client-side guard
  if (pwInput.value !== confirmInput.value) {
    e.preventDefault();
    matchMsg.textContent  = '✗ Passwords do not match';
    matchMsg.style.color  = 'var(--error)';
    confirmInput.focus();
    return;
  }
  var btn   = document.getElementById('reg-btn');
  var icon  = document.getElementById('btn-icon');
  var lbl   = document.getElementById('btn-label');
  btn.disabled     = true;
  icon.outerHTML   = '<span class="spinner" id="btn-icon"></span>';
  lbl.textContent  = 'Creating account…';
});
</script>

</body>
</html>