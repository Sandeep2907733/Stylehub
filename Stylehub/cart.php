<?php
// ── IMPORTANT: session_start() must be the very first thing, before any output ──
if (session_status() === PHP_SESSION_NONE) {
}

require_once 'db.php';

define('RZP_KEY_ID',     'rzp_test_SsmI4QFt1VJxUX');
define('RZP_KEY_SECRET', 'K6nq00sdLGtw0D3KHbmAz9Nm');

if (!isLoggedIn()) {
    $_SESSION['redirect_after_login'] = 'cart.php';
    redirect('login.php');
}

// Remove item
if (isset($_GET['remove'])) {
    unset($_SESSION['cart'][$_GET['remove']]);
    redirect('cart.php');
}

// Update qty
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_cart'])) {
    foreach ($_POST['qty'] as $key => $qty) {
        $qty = max(1, intval($qty));
        if (isset($_SESSION['cart'][$key])) $_SESSION['cart'][$key]['qty'] = $qty;
    }
    redirect('cart.php');
}

// ── Razorpay helpers ──────────────────────────────────────────────────────────
function createRazorpayOrder(float $amount, string $receipt): array {
    $payload = json_encode([
        'amount'          => (int) round($amount * 100),
        'currency'        => 'INR',
        'receipt'         => $receipt,
        'payment_capture' => 1,
    ]);

    $ch = curl_init('https://api.razorpay.com/v1/orders');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_USERPWD        => RZP_KEY_ID . ':' . RZP_KEY_SECRET,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ]);

    $resp = curl_exec($ch);
    $err  = curl_error($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($err) {
        error_log('[Razorpay] cURL error: ' . $err);
        return ['error' => $err];
    }

    $data = json_decode($resp, true);
    if (!$data) {
        error_log('[Razorpay] Empty/invalid JSON, HTTP ' . $code . ', body: ' . $resp);
        return ['error' => 'Invalid response from Razorpay (HTTP ' . $code . ')'];
    }

    // Razorpay returns error objects with an "error" key
    if (isset($data['error'])) {
        error_log('[Razorpay] API error: ' . json_encode($data['error']));
        return ['error' => $data['error']['description'] ?? 'Razorpay API error'];
    }

    return $data;
}

function verifyRazorpaySignature(string $oid, string $pid, string $sig): bool {
    $expected = hash_hmac('sha256', $oid . '|' . $pid, RZP_KEY_SECRET);
    return hash_equals($expected, $sig);
}

// ── Build items snapshot ──────────────────────────────────────────────────────
function buildItemsSnapshot(array $cart): array {
    $out = [];
    foreach ($cart as $item) {
        $out[] = [
            'name'  => $item['name'],
            'image' => $item['image'],
            'size'  => $item['size'],
            'qty'   => $item['qty'],
            'price' => $item['price'],
        ];
    }
    return $out;
}

// ── AJAX: Initiate Razorpay ───────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_initiate'])) {
    header('Content-Type: application/json');

    $name    = sanitize($_POST['name']    ?? '');
    $email   = sanitize($_POST['email']   ?? '');
    $phone   = sanitize($_POST['phone']   ?? '');
    $address = sanitize($_POST['address'] ?? '');
    $cart    = getCart();

    if (!$cart) {
        echo json_encode(['success' => false, 'message' => 'Your cart is empty.']);
        exit;
    }
    if (!$name || !$email || !$phone || !$address) {
        echo json_encode(['success' => false, 'message' => 'Please fill all required fields.']);
        exit;
    }
    if (!preg_match('/^[6-9][0-9]{9}$/', $phone)) {
        echo json_encode(['success' => false, 'message' => 'Enter a valid 10-digit Indian mobile number.']);
        exit;
    }

    $sub  = array_sum(array_map(fn($i) => $i['price'] * $i['qty'], $cart));
    $ship = $sub >= 999 ? 0 : 99;
    $tot  = $sub + $ship;

    $receipt = 'rcpt_' . time() . '_' . ($_SESSION['user_id'] ?? 0);
    $rzp     = createRazorpayOrder($tot, $receipt);

    // Check for error key (string or nested array)
    if (!isset($rzp['id'])) {
        $errMsg = is_string($rzp['error'] ?? null)
            ? $rzp['error']
            : ($rzp['error']['description'] ?? 'Payment gateway error. Please try again.');
        echo json_encode(['success' => false, 'message' => $errMsg]);
        exit;
    }

    // Store pending order in session for callback verification
    $_SESSION['pending_order'] = [
        'name'         => $name,
        'email'        => $email,
        'phone'        => $phone,
        'address'      => $address,
        'rzp_order_id' => $rzp['id'],
    ];

    echo json_encode([
        'success'  => true,
        'order_id' => $rzp['id'],
        'amount'   => (int) round($tot * 100),
        'prefill'  => ['name' => $name, 'email' => $email, 'contact' => $phone],
    ]);
    exit;
}

// ── AJAX: Cash on Delivery ────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_cod'])) {
    header('Content-Type: application/json');

    $name    = sanitize($_POST['name']    ?? '');
    $email   = sanitize($_POST['email']   ?? '');
    $phone   = sanitize($_POST['phone']   ?? '');
    $address = sanitize($_POST['address'] ?? '');
    $cart    = getCart();

    if (!$cart) {
        echo json_encode(['success' => false, 'message' => 'Your cart is empty.']);
        exit;
    }
    if (!$name || !$email || !$phone || !$address) {
        echo json_encode(['success' => false, 'message' => 'Please fill all required fields.']);
        exit;
    }
    if (!preg_match('/^[6-9][0-9]{9}$/', $phone)) {
        echo json_encode(['success' => false, 'message' => 'Enter a valid 10-digit Indian mobile number.']);
        exit;
    }

    $sub  = array_sum(array_map(fn($i) => $i['price'] * $i['qty'], $cart));
    $ship = ($sub >= 999) ? 0 : 99;
    $tot  = $sub + $ship;
    $uid  = $_SESSION['user_id'] ?? 0;

    $sql = "INSERT INTO orders
            (user_id, name, email, phone, address, total, payment_method, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

    $os = $conn->prepare($sql);
    if (!$os) {
        echo json_encode(['success' => false, 'message' => 'Order creation failed. Please try again.']);
        error_log('[COD] Prepare failed: ' . $conn->error);
        exit;
    }

    $payment_method = 'cod';
    $status         = 'pending';
    $os->bind_param('issssdss', $uid, $name, $email, $phone, $address, $tot, $payment_method, $status);

    if (!$os->execute()) {
        echo json_encode(['success' => false, 'message' => 'Could not place order. Please try again.']);
        error_log('[COD] Execute failed: ' . $os->error);
        exit;
    }

    $orderId = $conn->insert_id;

    foreach ($cart as $item) {
        $oi = $conn->prepare("INSERT INTO order_items (order_id, product_id, size, quantity, price) VALUES (?, ?, ?, ?, ?)");
        if (!$oi) { error_log('[COD] Item prepare failed: ' . $conn->error); continue; }

        $oi->bind_param('iisid', $orderId, $item['product_id'], $item['size'], $item['qty'], $item['price']);
        $oi->execute();

        $pid = intval($item['product_id']);
        $qty = intval($item['qty']);
        $conn->query("UPDATE products SET stock = stock - $qty WHERE id = $pid AND stock >= $qty");
    }

    // Store success data for order_success.php
    $_SESSION['order_success'] = [
        'id'             => $orderId,
        'name'           => $name,
        'email'          => $email,
        'phone'          => $phone,
        'address'        => $address,
        'total'          => $tot,
        'payment_method' => 'cod',
        'items'          => buildItemsSnapshot($cart),
    ];

    $_SESSION['cart'] = [];

    echo json_encode(['success' => true, 'redirect' => 'order_success.php']);
    exit;
}

// ── POST: Razorpay callback verification ─────────────────────────────────────
$paymentError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['razorpay_payment_id'])) {
    $rzpPid = trim($_POST['razorpay_payment_id'] ?? '');
    $rzpOid = trim($_POST['razorpay_order_id']   ?? '');
    $rzpSig = trim($_POST['razorpay_signature']  ?? '');
    $pend   = $_SESSION['pending_order']         ?? [];

    if (!$rzpPid || !$rzpOid || !$rzpSig) {
        $paymentError = 'Incomplete payment data received. Please contact support.';
    } elseif (empty($pend)) {
        $paymentError = 'Session expired. Please try again.';
    } elseif (!verifyRazorpaySignature($rzpOid, $rzpPid, $rzpSig)) {
        error_log('[Razorpay] Signature mismatch. pid=' . $rzpPid . ' oid=' . $rzpOid);
        $paymentError = 'Payment verification failed. Contact support with payment ID: ' . htmlspecialchars($rzpPid);
    } else {
        $cart = getCart();
        if (empty($cart)) {
            $paymentError = 'Cart is empty after payment. Contact support with payment ID: ' . htmlspecialchars($rzpPid);
        } else {
            $sub  = array_sum(array_map(fn($i) => $i['price'] * $i['qty'], $cart));
            $ship = $sub >= 999 ? 0 : 99;
            $tot  = $sub + $ship;
            $uid  = $_SESSION['user_id'] ?? 0;

            $sql = "INSERT INTO orders
                    (user_id, name, email, phone, address, total,
                     razorpay_payment_id, razorpay_order_id, payment_method, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $os = $conn->prepare($sql);
            if (!$os) {
                error_log('[Razorpay CB] Prepare failed: ' . $conn->error);
                $paymentError = 'Order creation failed. Contact support with payment ID: ' . htmlspecialchars($rzpPid);
            } else {
                $payment_method = 'online';
                $status         = 'confirmed';

                $os->bind_param(
                    'issssdssss',
                    $uid,
                    $pend['name'],
                    $pend['email'],
                    $pend['phone'],
                    $pend['address'],
                    $tot,
                    $rzpPid,
                    $rzpOid,
                    $payment_method,
                    $status
                );

                if (!$os->execute()) {
                    error_log('[Razorpay CB] Execute failed: ' . $os->error);
                    $paymentError = 'Order save failed. Contact support with payment ID: ' . htmlspecialchars($rzpPid);
                } else {
                    $orderId = $conn->insert_id;

                    foreach ($cart as $item) {
                        $oi = $conn->prepare("INSERT INTO order_items (order_id, product_id, size, quantity, price) VALUES (?, ?, ?, ?, ?)");
                        if (!$oi) { error_log('[Razorpay CB] Item prepare failed: ' . $conn->error); continue; }
                        $oi->bind_param('iisid', $orderId, $item['product_id'], $item['size'], $item['qty'], $item['price']);
                        $oi->execute();

                        $pid = intval($item['product_id']);
                        $qty = intval($item['qty']);
                        $conn->query("UPDATE products SET stock = stock - $qty WHERE id = $pid AND stock >= $qty");
                    }

                    $_SESSION['order_success'] = [
                        'id'             => $orderId,
                        'name'           => $pend['name'],
                        'email'          => $pend['email'],
                        'phone'          => $pend['phone'],
                        'address'        => $pend['address'],
                        'total'          => $tot,
                        'payment_method' => 'online',
                        'items'          => buildItemsSnapshot($cart),
                    ];

                    $_SESSION['cart']          = [];
                    $_SESSION['pending_order'] = [];
                    redirect('order_success.php');
                }
            }
        }
    }
}

// ── Cart totals ───────────────────────────────────────────────────────────────
$cart     = getCart();
$subtotal = array_sum(array_map(fn($i) => $i['price'] * $i['qty'], $cart));
$shipping = $subtotal >= 999 ? 0 : 99;
$total    = $subtotal + $shipping;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Cart & Checkout | StyleHub</title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/icon?family=Material+Icons+Round" rel="stylesheet">
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<style>
  * { font-family: 'DM Sans', sans-serif; }
  .serif { font-family: 'Playfair Display', serif; }
  :root {
    --bg: #0c0c0e; --surface: #141417; --card: #1a1a1e;
    --border: #2a2a30; --accent: #e8c97e; --text: #f0ede8; --muted: #7a7880;
    --cod: #4ade80; --cod-bg: rgba(74,222,128,0.08); --cod-border: rgba(74,222,128,0.25);
  }
  body { background: var(--bg); color: var(--text); }
  .navbar { background: rgba(12,12,14,0.95); backdrop-filter: blur(20px); border-bottom: 1px solid var(--border); }
  .btn-gold { background: linear-gradient(135deg, #e8c97e, #c9a84c); color: #0c0c0e; font-weight: 600; transition: all 0.3s; }
  .btn-gold:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(232,201,126,0.3); }
  .btn-gold:disabled { opacity: 0.65; cursor: not-allowed; transform: none !important; box-shadow: none !important; }
  .btn-cod { background: transparent; border: 1.5px solid var(--cod-border); color: var(--cod); font-weight: 600; transition: all 0.3s; }
  .btn-cod:hover { background: var(--cod-bg); transform: translateY(-2px); box-shadow: 0 8px 25px rgba(74,222,128,0.15); }
  .btn-cod:disabled { opacity: 0.65; cursor: not-allowed; transform: none !important; box-shadow: none !important; }
  .pay-tab { cursor:pointer; border:1.5px solid var(--border); border-radius:14px; padding:14px 16px; transition:all 0.25s; user-select:none; }
  .pay-tab:hover { border-color:#4a5568; }
  .pay-tab.active-online { border-color:var(--accent); background:rgba(232,201,126,0.07); }
  .pay-tab.active-cod    { border-color:var(--cod); background:var(--cod-bg); }
  .pay-tab .tab-radio { width:16px; height:16px; border-radius:50%; border:2px solid var(--border); flex-shrink:0; transition:all 0.2s; }
  .pay-tab.active-online .tab-radio { border-color:var(--accent); background:var(--accent); }
  .pay-tab.active-cod    .tab-radio { border-color:var(--cod); background:var(--cod); }
  .form-input { background:var(--card); border:1px solid var(--border); color:var(--text); transition:all 0.2s; }
  .form-input:focus { border-color:var(--accent); outline:none; }
  .form-input::placeholder { color:var(--muted); }
  .alert-error { background:rgba(239,68,68,0.12); border:1px solid rgba(239,68,68,0.35); color:#fca5a5; }
  @keyframes spin { to { transform: rotate(360deg); } }
  .spinner { width:18px; height:18px; border:2px solid rgba(12,12,14,0.35); border-top-color:#0c0c0e; border-radius:50%; animation:spin 0.7s linear infinite; display:inline-block; vertical-align:middle; }
  .spinner-green { border-color:rgba(74,222,128,0.25); border-top-color:#4ade80; }
  .payment-badges { display:flex; align-items:center; gap:6px; flex-wrap:wrap; }
  ::-webkit-scrollbar { width:6px; } ::-webkit-scrollbar-track { background:var(--bg); } ::-webkit-scrollbar-thumb { background:var(--border); border-radius:3px; }
</style>
</head>
<body>

<nav class="navbar fixed top-0 left-0 right-0 z-50">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="flex items-center justify-between h-16">
      <a href="index.php" class="serif text-2xl font-bold" style="color:var(--accent)">StyleHub</a>
      <div class="flex items-center gap-3">
        <?php if (!isLoggedIn()): ?>
          <a href="login.php" class="text-sm" style="color:var(--muted)">Login</a>
        <?php else: ?>
          <a href="logout.php" class="text-sm" style="color:var(--muted)">Logout</a>
        <?php endif; ?>
        <a href="cart.php" class="relative p-2">
          <span class="material-icons-round" style="color:var(--accent);font-size:22px">shopping_bag</span>
          <?php if (cartCount() > 0): ?>
            <span class="absolute -top-1 -right-1 w-5 h-5 rounded-full text-xs flex items-center justify-center font-bold"
                  style="background:var(--accent);color:#0c0c0e"><?= cartCount() ?></span>
          <?php endif; ?>
        </a>
      </div>
    </div>
  </div>
</nav>

<main class="pt-24 pb-20 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

<?php if ($paymentError): ?>
  <div class="max-w-lg mx-auto text-center py-24">
    <div class="w-20 h-20 rounded-full flex items-center justify-center mx-auto mb-6" style="background:rgba(239,68,68,0.12)">
      <span class="material-icons-round text-4xl text-red-400">error</span>
    </div>
    <h1 class="serif text-4xl font-bold mb-4">Payment Failed</h1>
    <p class="mb-8 text-sm alert-error px-4 py-3 rounded-xl"><?= htmlspecialchars($paymentError) ?></p>
    <a href="cart.php" class="btn-gold px-8 py-4 rounded-full inline-flex items-center gap-2">
      Back to Cart <span class="material-icons-round">arrow_back</span>
    </a>
  </div>

<?php elseif (empty($cart)): ?>
  <div class="text-center py-24">
    <span class="material-icons-round text-6xl mb-4 block" style="color:var(--muted)">shopping_bag</span>
    <h2 class="serif text-3xl mb-3">Your Cart is Empty</h2>
    <p class="mb-8 text-sm" style="color:var(--muted)">Looks like you haven't added anything yet.</p>
    <a href="products.php" class="btn-gold px-8 py-4 rounded-full inline-flex items-center gap-2">
      Start Shopping <span class="material-icons-round">arrow_forward</span>
    </a>
  </div>

<?php else: ?>

  <div class="mb-8">
    <p class="text-xs tracking-widest uppercase mb-1" style="color:var(--accent)">StyleHub</p>
    <h1 class="serif text-4xl font-bold">Your Cart</h1>
  </div>

  <div id="form-error-banner" class="alert-error px-4 py-3 rounded-xl text-sm mb-6 items-center gap-2 hidden">
    <span class="material-icons-round text-sm">error_outline</span>
    <span id="form-error-text"></span>
  </div>

  <div class="grid lg:grid-cols-3 gap-10">

    <!-- Cart Items -->
    <div class="lg:col-span-2 space-y-4">
      <form method="POST">
        <?php foreach ($cart as $key => $item): ?>
        <div class="flex gap-4 p-4 rounded-2xl" style="background:var(--card);border:1px solid var(--border)">
          <a href="product.php?id=<?= $item['product_id'] ?>" class="w-24 h-28 rounded-xl overflow-hidden flex-shrink-0">
            <img src="<?= sanitize($item['image']) ?>" alt="<?= sanitize($item['name']) ?>" class="w-full h-full object-cover">
          </a>
          <div class="flex-1 min-w-0">
            <h3 class="font-semibold line-clamp-1 mb-1"><?= sanitize($item['name']) ?></h3>
            <p class="text-xs mb-3" style="color:var(--muted)">Size: <span class="text-white font-medium"><?= sanitize($item['size']) ?></span></p>
            <div class="flex items-center justify-between">
              <div class="flex items-center gap-2">
                <span class="text-xs" style="color:var(--muted)">Qty:</span>
                <input type="number" name="qty[<?= htmlspecialchars($key) ?>]" value="<?= $item['qty'] ?>" min="1" max="50"
                       class="w-16 text-center rounded-lg py-1 text-sm"
                       style="background:var(--surface);border:1px solid var(--border);color:var(--text)">
              </div>
              <div class="flex items-center gap-4">
                <span class="font-bold" style="color:var(--accent)"><?= formatPrice($item['price'] * $item['qty']) ?></span>
                <a href="cart.php?remove=<?= urlencode($key) ?>" class="hover:text-red-400 transition-colors" style="color:var(--muted)">
                  <span class="material-icons-round text-sm">delete</span>
                </a>
              </div>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
        <button type="submit" name="update_cart"
                class="text-sm px-4 py-2 rounded-xl border hover:border-[#e8c97e] hover:text-[#e8c97e] transition-all"
                style="border-color:var(--border);color:var(--muted)">
          <span class="material-icons-round text-sm align-middle">refresh</span> Update Cart
        </button>
      </form>
    </div>

    <!-- Right Panel -->
    <div>
      <!-- Order Summary -->
      <div class="rounded-2xl p-6 mb-6" style="background:var(--card);border:1px solid var(--border)">
        <h2 class="serif text-xl font-bold mb-5">Order Summary</h2>
        <div class="space-y-3 text-sm">
          <div class="flex justify-between">
            <span style="color:var(--muted)">Subtotal</span>
            <span><?= formatPrice($subtotal) ?></span>
          </div>
          <div class="flex justify-between">
            <span style="color:var(--muted)">Shipping</span>
            <span class="<?= $shipping === 0 ? 'text-green-400' : '' ?>"><?= $shipping === 0 ? 'FREE' : formatPrice($shipping) ?></span>
          </div>
          <?php if ($shipping > 0): ?>
            <p class="text-xs" style="color:var(--muted)">Add <?= formatPrice(999 - $subtotal) ?> more for free shipping</p>
          <?php endif; ?>
          <div class="border-t pt-3 flex justify-between font-bold text-base" style="border-color:var(--border)">
            <span>Total</span>
            <span style="color:var(--accent)"><?= formatPrice($total) ?></span>
          </div>
        </div>
      </div>

      <!-- Checkout Form -->
      <div class="rounded-2xl p-6" style="background:var(--card);border:1px solid var(--border)">
        <h2 class="serif text-xl font-bold mb-5">Delivery Details</h2>

        <div class="space-y-4" id="delivery-form">
          <div>
            <label class="text-xs font-semibold block mb-1.5" style="color:var(--muted)">Full Name *</label>
            <input type="text" id="f-name" required placeholder="Your full name"
              value="<?= htmlspecialchars($_SESSION['user_name'] ?? '') ?>"
              class="form-input w-full rounded-xl px-4 py-3 text-sm">
          </div>
          <div>
            <label class="text-xs font-semibold block mb-1.5" style="color:var(--muted)">Email *</label>
            <input type="email" id="f-email" required placeholder="your@email.com"
              value="<?= htmlspecialchars($_SESSION['user_email'] ?? '') ?>"
              class="form-input w-full rounded-xl px-4 py-3 text-sm">
          </div>
          <div>
            <label class="text-xs font-semibold block mb-1.5" style="color:var(--muted)">Phone *</label>
            <input type="tel" id="f-phone" required placeholder="10-digit mobile number"
              class="form-input w-full rounded-xl px-4 py-3 text-sm">
          </div>
          <div>
            <label class="text-xs font-semibold block mb-1.5" style="color:var(--muted)">Delivery Address *</label>
            <textarea id="f-address" required rows="3" placeholder="House no., Street, City, State, PIN"
              class="form-input w-full rounded-xl px-4 py-3 text-sm resize-none"></textarea>
          </div>

          <!-- Payment Method -->
          <div class="pt-1">
            <p class="text-xs font-semibold mb-3" style="color:var(--muted)">Payment Method</p>
            <div class="space-y-3">
              <div class="pay-tab active-online" id="tab-online" onclick="selectMethod('online')">
                <div class="flex items-center gap-3">
                  <div class="tab-radio" id="radio-online"></div>
                  <div class="flex-1">
                    <p class="text-sm font-semibold">Pay Online</p>
                    <div class="payment-badges mt-1.5">
                      <?php foreach (['UPI', 'Cards', 'Net Banking', 'Wallets'] as $b): ?>
                        <span class="text-xs px-2 py-0.5 rounded" style="background:var(--surface);color:var(--muted);border:1px solid var(--border)"><?= $b ?></span>
                      <?php endforeach; ?>
                    </div>
                  </div>
                  <span class="material-icons-round text-sm" style="color:var(--accent)">credit_card</span>
                </div>
              </div>

              <div class="pay-tab" id="tab-cod" onclick="selectMethod('cod')">
                <div class="flex items-center gap-3">
                  <div class="tab-radio" id="radio-cod"></div>
                  <div class="flex-1">
                    <p class="text-sm font-semibold">Cash on Delivery</p>
                    <p class="text-xs mt-0.5" style="color:var(--muted)">Pay when your order arrives · ₹0 extra charge</p>
                  </div>
                  <span class="material-icons-round text-sm" style="color:var(--cod)">payments</span>
                </div>
              </div>
            </div>
          </div>

          <!-- Online button -->
          <div id="btn-online" class="mt-2">
            <button type="button" id="pay-btn"
                    class="btn-gold w-full py-4 rounded-xl text-base flex items-center justify-center gap-2">
              <span class="material-icons-round" id="pay-icon">lock</span>
              <span id="pay-label">Proceed to Pay <?= formatPrice($total) ?></span>
            </button>
          </div>

          <!-- COD button -->
          <div id="btn-cod" class="mt-2 hidden">
            <button type="button" id="cod-btn"
                    class="btn-cod w-full py-4 rounded-xl text-base flex items-center justify-center gap-2">
              <span class="material-icons-round" id="cod-icon">local_shipping</span>
              <span id="cod-label">Place Order · Pay on Delivery</span>
            </button>
            <p class="text-xs text-center mt-2" style="color:var(--muted)">
              Keep <strong style="color:var(--text)"><?= formatPrice($total) ?></strong> ready at delivery.
            </p>
          </div>

          <p class="text-xs text-center" style="color:var(--muted)">
            Secured by <strong>Razorpay</strong> · Free returns within 30 days.
          </p>
        </div>
      </div>
    </div>
  </div>

  <!-- Hidden Razorpay callback form -->
  <form method="POST" id="rzp-callback-form" style="display:none">
    <input type="hidden" name="razorpay_payment_id" id="rzp_payment_id">
    <input type="hidden" name="razorpay_order_id"   id="rzp_order_id">
    <input type="hidden" name="razorpay_signature"  id="rzp_signature">
  </form>

  <script>
  (function () {
    'use strict';

    var RZP_KEY   = '<?= RZP_KEY_ID ?>';
    var TOTAL_AMT = <?= (int) round($total * 100) ?>; // paise — safe integer, no encoding issue
    var TOTAL_FMT = '<?= addslashes(formatPrice($total)) ?>'; // escaped for JS string

    var method    = 'online';

    var payBtn    = document.getElementById('pay-btn');
    var payIcon   = document.getElementById('pay-icon');
    var payLabel  = document.getElementById('pay-label');
    var codBtn    = document.getElementById('cod-btn');
    var codIcon   = document.getElementById('cod-icon');
    var codLabel  = document.getElementById('cod-label');
    var errBanner = document.getElementById('form-error-banner');
    var errText   = document.getElementById('form-error-text');

    // ── Method toggle ──
    window.selectMethod = function (m) {
      method = m;
      document.getElementById('tab-online').className = 'pay-tab' + (m === 'online' ? ' active-online' : '');
      document.getElementById('tab-cod').className    = 'pay-tab' + (m === 'cod'    ? ' active-cod'    : '');
      document.getElementById('btn-online').classList.toggle('hidden', m !== 'online');
      document.getElementById('btn-cod').classList.toggle('hidden',    m !== 'cod');
    };

    // ── Error banner ──
    function showError(msg) {
      errText.textContent = msg;
      errBanner.classList.remove('hidden');
      errBanner.classList.add('flex');
      errBanner.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
    function hideError() {
      errBanner.classList.add('hidden');
      errBanner.classList.remove('flex');
    }

    // ── Field helpers ──
    function getFields() {
      return {
        name:    document.getElementById('f-name').value.trim(),
        email:   document.getElementById('f-email').value.trim(),
        phone:   document.getElementById('f-phone').value.trim(),
        address: document.getElementById('f-address').value.trim(),
      };
    }

    function validate(f) {
      if (!f.name)    { showError('Please enter your full name.');          return false; }
      if (!f.email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(f.email)) {
                        showError('Please enter a valid email address.');   return false; }
      if (!/^[6-9][0-9]{9}$/.test(f.phone)) {
                        showError('Enter a valid 10-digit mobile number.'); return false; }
      if (!f.address) { showError('Please enter your delivery address.');   return false; }
      return true;
    }

    // ── Build FormData manually (avoids URLSearchParams spread issues) ──
    function buildFormData(extraKey, fields) {
      var fd = new FormData();
      fd.append(extraKey, '1');
      fd.append('name',    fields.name);
      fd.append('email',   fields.email);
      fd.append('phone',   fields.phone);
      fd.append('address', fields.address);
      return fd;
    }

    // ── Online Pay button ──
    function resetPayBtn() {
      payBtn.disabled        = false;
      payIcon.textContent    = 'lock';
      payLabel.textContent   = 'Proceed to Pay ' + TOTAL_FMT;
    }

    function setPayLoading() {
      payBtn.disabled      = true;
      payIcon.textContent  = '';   // clear icon text
      payLabel.textContent = 'Opening Payment…';
      // Insert spinner as sibling to icon, not inside it
      var spinner = document.createElement('span');
      spinner.className = 'spinner';
      spinner.id        = 'pay-spinner';
      payIcon.parentNode.insertBefore(spinner, payIcon);
      payIcon.style.display = 'none';
    }

    function clearPaySpinner() {
      var s = document.getElementById('pay-spinner');
      if (s) s.parentNode.removeChild(s);
      payIcon.style.display = '';
    }

    payBtn.addEventListener('click', function () {
      hideError();
      var f = getFields();
      if (!validate(f)) return;

      setPayLoading();

      fetch('cart.php', {
        method: 'POST',
        body:   buildFormData('ajax_initiate', f),
      })
      .then(function (r) {
        if (!r.ok) throw new Error('HTTP ' + r.status);
        return r.json();
      })
      .then(function (d) {
        if (!d.success) {
          clearPaySpinner();
          resetPayBtn();
          showError(d.message || 'Something went wrong. Please try again.');
          return;
        }

        var rzp = new Razorpay({
          key:         RZP_KEY,
          amount:      d.amount,
          currency:    'INR',
          name:        'StyleHub',
          description: 'Fashion Order',
          order_id:    d.order_id,
          prefill:     d.prefill,
          theme:       { color: '#e8c97e' },
          modal: {
            ondismiss: function () {
              clearPaySpinner();
              resetPayBtn();
            },
          },
          handler: function (resp) {
            // Razorpay payment successful — submit hidden form for server-side verification
            document.getElementById('rzp_payment_id').value = resp.razorpay_payment_id;
            document.getElementById('rzp_order_id').value   = resp.razorpay_order_id;
            document.getElementById('rzp_signature').value  = resp.razorpay_signature;
            document.getElementById('rzp-callback-form').submit();
          },
        });

        rzp.on('payment.failed', function (r) {
          clearPaySpinner();
          resetPayBtn();
          showError('Payment failed: ' + (r.error.description || 'Please try again.'));
        });

        rzp.open();
      })
      .catch(function (err) {
        clearPaySpinner();
        resetPayBtn();
        showError('Could not reach payment gateway. Please check your connection.');
        console.error('[Razorpay initiate]', err);
      });
    });

    // ── COD button ──
    function resetCodBtn() {
      codBtn.disabled      = false;
      codIcon.textContent  = 'local_shipping';
      codLabel.textContent = 'Place Order · Pay on Delivery';
    }

    function setCodLoading() {
      codBtn.disabled      = true;
      codIcon.textContent  = '';
      codLabel.textContent = 'Placing Order…';
      var spinner = document.createElement('span');
      spinner.className = 'spinner spinner-green';
      spinner.id        = 'cod-spinner';
      codIcon.parentNode.insertBefore(spinner, codIcon);
      codIcon.style.display = 'none';
    }

    function clearCodSpinner() {
      var s = document.getElementById('cod-spinner');
      if (s) s.parentNode.removeChild(s);
      codIcon.style.display = '';
    }

    codBtn.addEventListener('click', function () {
      hideError();
      var f = getFields();
      if (!validate(f)) return;

      setCodLoading();

      fetch('cart.php', {
        method: 'POST',
        body:   buildFormData('ajax_cod', f),
      })
      .then(function (r) {
        if (!r.ok) throw new Error('HTTP ' + r.status);
        return r.json();
      })
      .then(function (d) {
        if (!d.success) {
          clearCodSpinner();
          resetCodBtn();
          showError(d.message || 'Something went wrong. Please try again.');
          return;
        }
        window.location.href = d.redirect || 'order_success.php';
      })
      .catch(function (err) {
        clearCodSpinner();
        resetCodBtn();
        showError('Could not place order. Please try again.');
        console.error('[COD]', err);
      });
    });

  })();
  </script>

<?php endif; ?>
</main>

<footer class="border-t py-8 text-center text-xs" style="border-color:var(--border);background:var(--surface);color:var(--muted)">
  <a href="index.php" class="serif text-lg font-bold block mb-2" style="color:var(--accent)">StyleHub</a>
  © <?= date('Y') ?> StyleHub. All rights reserved.
</footer>
</body>
</html>