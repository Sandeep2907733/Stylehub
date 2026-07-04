<?php
require_once 'db.php';
if (isLoggedIn()) redirect('index.php');

$error = '';
$mode = $_GET['mode'] ?? 'login'; // login or register

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['login'])) {
        $email = trim($_POST['email'] ?? '');
        $pass  = $_POST['password'] ?? '';
        $stmt  = $conn->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        if ($user && password_verify($pass, $user['password'])) {
            $_SESSION['user_id']    = $user['id'];
            $_SESSION['user_name']  = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['role']       = $user['role'];
            redirect($user['role'] === 'admin' ? 'admin/index.php' : 'index.php');
        } else {
            $error = 'Invalid email or password.';
        }
    } elseif (isset($_POST['register'])) {
        $name  = sanitize($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $pass  = $_POST['password'] ?? '';
        if (strlen($pass) < 6) {
            $error = 'Password must be at least 6 characters.';
        } else {
            $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
            $check->bind_param("s", $email);
            $check->execute();
            if ($check->get_result()->num_rows > 0) {
                $error = 'An account with this email already exists.';
            } else {
                $hashed = password_hash($pass, PASSWORD_BCRYPT);
                $ins = $conn->prepare("INSERT INTO users (name, email, password) VALUES (?,?,?)");
                $ins->bind_param("sss", $name, $email, $hashed);
                $ins->execute();
                $uid = $conn->insert_id;
                $_SESSION['user_id']    = $uid;
                $_SESSION['user_name']  = $name;
                $_SESSION['user_email'] = $email;
                $_SESSION['role']       = 'customer';
                redirect('index.php');
            }
        }
        $mode = 'register';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $mode === 'login' ? 'Login' : 'Create Account' ?> | StyleHub</title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/icon?family=Material+Icons+Round" rel="stylesheet">
<style>
  * { font-family: 'DM Sans', sans-serif; }
  .serif { font-family: 'Playfair Display', serif; }
  :root { --bg: #0c0c0e; --surface: #141417; --card: #1a1a1e; --border: #2a2a30; --accent: #e8c97e; --text: #f0ede8; --muted: #7a7880; }
  body { background: var(--bg); color: var(--text); }
  .btn-gold { background: linear-gradient(135deg, #e8c97e, #c9a84c); color: #0c0c0e; font-weight: 700; transition: all 0.3s; }
  .btn-gold:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(232,201,126,0.3); }
  .form-input { background: var(--surface); border: 1px solid var(--border); color: var(--text); transition: all 0.2s; }
  .form-input:focus { border-color: var(--accent); outline: none; box-shadow: 0 0 0 3px rgba(232,201,126,0.1); }
  .form-input::placeholder { color: var(--muted); }
  .bg-hero { background: linear-gradient(135deg, #0c0c0e 0%, #1a1510 50%, #0c0c0e 100%); }
</style>
</head>
<body class="bg-hero min-h-screen flex items-center justify-center px-4 py-12">

<div class="w-full max-w-md">
  <!-- Logo -->
  <div class="text-center mb-10">
    <a href="index.php" class="serif text-4xl font-bold" style="color: var(--accent)">StyleHub</a>
    <p class="mt-2 text-sm" style="color: var(--muted)">Wear Your Story</p>
  </div>

  <!-- Card -->
  <div class="rounded-3xl p-8" style="background: var(--card); border: 1px solid var(--border)">
    <!-- Tabs -->
    <div class="flex rounded-xl overflow-hidden mb-8" style="background: var(--surface)">
      <a href="login.php?mode=login" class="flex-1 py-3 text-center text-sm font-semibold transition-all rounded-xl <?= $mode === 'login' ? 'text-[#0c0c0e]' : 'text-[var(--muted)]' ?>" style="<?= $mode === 'login' ? 'background: linear-gradient(135deg,#e8c97e,#c9a84c)' : '' ?>">Login</a>
      <a href="login.php?mode=register" class="flex-1 py-3 text-center text-sm font-semibold transition-all rounded-xl <?= $mode === 'register' ? 'text-[#0c0c0e]' : 'text-[var(--muted)]' ?>" style="<?= $mode === 'register' ? 'background: linear-gradient(135deg,#e8c97e,#c9a84c)' : '' ?>">Register</a>
    </div>

    <?php if ($error): ?>
      <div class="mb-5 p-3 rounded-xl text-sm flex items-center gap-2" style="background: rgba(239,68,68,0.1); border: 1px solid rgba(239,68,68,0.3); color: #f87171">
        <span class="material-icons-round text-sm">error</span> <?= sanitize($error) ?>
      </div>
    <?php endif; ?>

    <?php if ($mode === 'login'): ?>
    <form method="POST" class="space-y-5">
      <div>
        <label class="text-xs font-semibold block mb-2" style="color: var(--muted)">Email Address</label>
        <input type="email" name="email" required placeholder="your@email.com" class="form-input w-full rounded-xl px-4 py-3.5 text-sm">
      </div>
      <div>
        <label class="text-xs font-semibold block mb-2" style="color: var(--muted)">Password</label>
        <input type="password" name="password" required placeholder="••••••••" class="form-input w-full rounded-xl px-4 py-3.5 text-sm">
      </div>
      <button type="submit" name="login" class="btn-gold w-full py-4 rounded-xl text-base">Sign In</button>
      <p class="text-xs text-center" style="color: var(--muted)">
        Admin? Use <span class="text-white">admin@stylehub.com</span> / <span class="text-white">admin123</span>
      </p>
    </form>

    <?php else: ?>
    <form method="POST" class="space-y-5">
      <div>
        <label class="text-xs font-semibold block mb-2" style="color: var(--muted)">Full Name</label>
        <input type="text" name="name" required placeholder="Your full name" class="form-input w-full rounded-xl px-4 py-3.5 text-sm">
      </div>
      <div>
        <label class="text-xs font-semibold block mb-2" style="color: var(--muted)">Email Address</label>
        <input type="email" name="email" required placeholder="your@email.com" class="form-input w-full rounded-xl px-4 py-3.5 text-sm">
      </div>
      <div>
        <label class="text-xs font-semibold block mb-2" style="color: var(--muted)">Password</label>
        <input type="password" name="password" required placeholder="Min. 6 characters" class="form-input w-full rounded-xl px-4 py-3.5 text-sm">
      </div>
      <button type="submit" name="register" class="btn-gold w-full py-4 rounded-xl text-base">Create Account</button>
    </form>
    <?php endif; ?>
  </div>

  <p class="text-center mt-6 text-xs" style="color: var(--muted)">
    <a href="index.php" class="hover:text-[#e8c97e] transition-colors">← Back to StyleHub</a>
  </p>
</div>

</body>
</html>