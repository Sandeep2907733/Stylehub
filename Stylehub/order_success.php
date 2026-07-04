<?php
require_once 'db.php';

// ── Guard: must arrive with a valid order_id in session ──────────────────────
if (!isLoggedIn()) {
    redirect('login.php');
}

$orderData = $_SESSION['order_success'] ?? null;
if (!$orderData) {
    // Fallback: allow ?order_id=XX for direct link (after login check)
    $oid = intval($_GET['order_id'] ?? 0);
    if ($oid) {
        $stmt = $conn->prepare(
            "SELECT o.*, GROUP_CONCAT(oi.product_id,'|',oi.size,'|',oi.quantity,'|',oi.price SEPARATOR ';;') AS items_raw
             FROM orders o
             LEFT JOIN order_items oi ON oi.order_id = o.id
             WHERE o.id = ? AND o.user_id = ?
             GROUP BY o.id"
        );
        $stmt->bind_param("ii", $oid, $_SESSION['user_id']);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        if (!$row) { redirect('index.php'); }

        $items = [];
        foreach (explode(';;', $row['items_raw'] ?? '') as $raw) {
            [$pid, $size, $qty, $price] = explode('|', $raw);
            $pr = $conn->query("SELECT name, image FROM products WHERE id=" . intval($pid))->fetch_assoc();
            $items[] = [
                'name'  => $pr['name']  ?? 'Product',
                'image' => $pr['image'] ?? '',
                'size'  => $size,
                'qty'   => intval($qty),
                'price' => floatval($price),
            ];
        }

        $orderData = [
            'id'             => $row['id'],
            'name'           => $row['name'],
            'email'          => $row['email'],
            'phone'          => $row['phone'],
            'address'        => $row['address'],
            'total'          => $row['total'],
            'payment_method' => $row['payment_method'] ?? 'online',
            'items'          => $items,
            'created_at'     => $row['created_at'] ?? date('Y-m-d H:i:s'),
        ];
    } else {
        redirect('index.php');
    }
}

// Clear the success session after reading
unset($_SESSION['order_success']);

$isCod   = ($orderData['payment_method'] ?? '') === 'cod';
$total   = floatval($orderData['total']);
$items   = $orderData['items'] ?? [];
$address = $orderData['address'] ?? '';

// Derive subtotal/shipping (shipping = 99 if total - 99 < 999, else 0)
// Stored total already includes shipping — estimate back
$shipping = ($total >= 999 + 99 || ($total - 99) >= 999) ? 0 : 99;
if ($shipping === 0 && $total < 999) $shipping = 0;
$subtotal = $total - $shipping;

// Delivery window
$minDate = (new DateTime('+4 days'))->format('D, d M');
$maxDate = (new DateTime('+7 days'))->format('D, d M Y');
$shipDate = (new DateTime('+2 days'))->format('D, d M');
$outDate  = $minDate;
$today    = date('d M Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Order Confirmed · #<?= intval($orderData['id']) ?> | StyleHub</title>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,600;0,700;1,400;1,600&family=Outfit:wght@300;400;500;600&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/icon?family=Material+Icons+Round" rel="stylesheet">
<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
:root {
  --bg:        #080809;
  --surface:   #111114;
  --card:      #17171b;
  --card2:     #1d1d22;
  --border:    #26262e;
  --border2:   #32323c;
  --accent:    #e8c97e;
  --accent2:   #c9a84c;
  --text:      #f0ede8;
  --muted:     #68666f;
  --muted2:    #9a97a4;
  --green:     #5de8a0;
  --green-dim: rgba(93,232,160,0.12);
  --green-bdr: rgba(93,232,160,0.28);
  --gold-dim:  rgba(232,201,126,0.1);
  --gold-bdr:  rgba(232,201,126,0.25);
}

html { scroll-behavior: smooth; }
body {
  font-family: 'Outfit', sans-serif;
  background: var(--bg);
  color: var(--text);
  min-height: 100vh;
  overflow-x: hidden;
}
.serif { font-family: 'Cormorant Garamond', serif; }

/* ── Background radial glow ── */
body::before {
  content: '';
  position: fixed; inset: 0; z-index: 0; pointer-events: none;
  background:
    radial-gradient(ellipse 800px 500px at 15% -10%,  rgba(232,201,126,0.06) 0%, transparent 60%),
    radial-gradient(ellipse 600px 400px at 85%  90%,  rgba(93,232,160,0.04)  0%, transparent 55%);
}

/* ── Navbar ── */
.navbar {
  position: fixed; top: 0; left: 0; right: 0; z-index: 100;
  height: 64px;
  background: rgba(8,8,9,0.9);
  backdrop-filter: blur(24px);
  border-bottom: 1px solid var(--border);
  display: flex; align-items: center;
}
.navbar-inner {
  max-width: 1200px; margin: 0 auto; padding: 0 24px;
  width: 100%;
  display: flex; align-items: center; justify-content: space-between;
}
.logo { font-family:'Cormorant Garamond',serif; font-size:1.6rem; font-weight:700; color:var(--accent); text-decoration:none; letter-spacing:0.02em; }
.nav-link { font-size:0.8rem; color:var(--muted2); text-decoration:none; transition:color 0.2s; }
.nav-link:hover { color: var(--text); }

/* ── Page wrapper ── */
.page { position:relative; z-index:1; padding: 96px 24px 80px; }
.container { max-width:820px; margin:0 auto; }

/* ── Animations ── */
@keyframes fadeUp   { from { opacity:0; transform:translateY(32px); } to { opacity:1; transform:none; } }
@keyframes scaleIn  { from { opacity:0; transform:scale(0.55); } to { opacity:1; transform:scale(1); } }
@keyframes checkDraw{ from { stroke-dashoffset:80; } to { stroke-dashoffset:0; } }
@keyframes ringPulse{ 0%,100%{opacity:0.4;transform:scale(1);} 50%{opacity:0.15;transform:scale(1.18);} }
@keyframes shimmer  { from{background-position:-200% center;} to{background-position:200% center;} }

.a-scale { animation: scaleIn  0.5s  cubic-bezier(0.34,1.56,0.64,1)    both; }
.a-up    { animation: fadeUp   0.55s cubic-bezier(0.22,1,0.36,1)       both; }
.d1{animation-delay:0.08s;} .d2{animation-delay:0.18s;} .d3{animation-delay:0.28s;}
.d4{animation-delay:0.38s;} .d5{animation-delay:0.48s;} .d6{animation-delay:0.58s;}

/* ── Hero check ── */
.check-wrap {
  display:flex; justify-content:center; margin-bottom:28px;
}
.check-svg circle.ring-pulse {
  animation: ringPulse 2.8s ease-in-out 0.9s infinite;
  transform-origin: 50% 50%;
}
.check-path {
  stroke-dasharray: 80; stroke-dashoffset: 80;
  animation: checkDraw 0.6s 0.45s cubic-bezier(0.65,0,0.35,1) forwards;
}

/* ── Hero text ── */
.hero-eyebrow {
  font-size:0.7rem; letter-spacing:0.2em; text-transform:uppercase;
  color: var(--accent); text-align:center; margin-bottom:10px;
}
.hero-title {
  font-family:'Cormorant Garamond',serif;
  font-size:clamp(2.4rem,6vw,3.8rem);
  font-weight:700; line-height:1.05;
  text-align:center; margin-bottom:12px;
  background: linear-gradient(135deg, #f0ede8 30%, var(--accent));
  -webkit-background-clip:text; -webkit-text-fill-color:transparent; background-clip:text;
}
.hero-sub {
  text-align:center; font-size:0.9rem; color:var(--muted2); margin-bottom:8px;
}
.payment-pill {
  display:inline-flex; align-items:center; gap:6px;
  font-size:0.72rem; font-weight:600; padding:5px 14px; border-radius:99px;
  margin: 0 auto 40px; display:flex; width:fit-content; justify-content:center;
}
.pill-cod    { background:var(--green-dim); border:1px solid var(--green-bdr); color:var(--green); }
.pill-online { background:var(--gold-dim);  border:1px solid var(--gold-bdr);  color:var(--accent); }

/* ── Cards ── */
.card {
  background: var(--card);
  border: 1px solid var(--border);
  border-radius: 20px;
  padding: 24px;
  margin-bottom: 16px;
  position: relative;
  overflow: hidden;
}
.card::before {
  content:''; position:absolute; inset:-1px; border-radius:inherit;
  background: linear-gradient(135deg, rgba(255,255,255,0.03) 0%, transparent 50%);
  pointer-events:none;
}
.card-title {
  font-size:0.68rem; font-weight:600; letter-spacing:0.18em; text-transform:uppercase;
  color:var(--accent); margin-bottom:18px;
  display:flex; align-items:center; gap:8px;
}
.card-title span { font-size:0.9rem; }

/* ── Grid ── */
.grid2 { display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-bottom:16px; }
@media(max-width:580px){ .grid2{grid-template-columns:1fr;} }

/* ── Delivery + address ── */
.info-row { display:flex; align-items:flex-start; gap:12px; margin-bottom:16px; }
.info-icon { font-size:1rem; color:var(--muted); flex-shrink:0; margin-top:2px; }
.info-label { font-size:0.7rem; color:var(--muted); margin-bottom:2px; }
.info-value { font-size:0.9rem; line-height:1.5; }

/* ── Delivery window highlight ── */
.delivery-window {
  background: linear-gradient(135deg, rgba(232,201,126,0.08), rgba(232,201,126,0.03));
  border: 1px solid var(--gold-bdr);
  border-radius:14px; padding:14px 16px;
  display:flex; align-items:center; gap:12px; margin-top:8px;
}
.delivery-window .dw-label { font-size:0.7rem; color:var(--muted2); }
.delivery-window .dw-date  { font-size:1rem; font-weight:600; color:var(--accent); font-family:'Cormorant Garamond',serif; letter-spacing:0.01em; }

.cod-note {
  background: var(--green-dim); border:1px solid var(--green-bdr);
  border-radius:12px; padding:12px 16px; margin-top:12px;
  font-size:0.82rem; color:var(--green);
  display:flex; align-items:center; gap:8px;
}

/* ── Order summary numbers ── */
.summary-row { display:flex; justify-content:space-between; align-items:center; font-size:0.88rem; padding:7px 0; }
.summary-row + .summary-row { border-top:1px solid var(--border); }
.summary-total { font-size:1.05rem; font-weight:600; padding-top:12px; margin-top:4px; border-top:1px solid var(--border2) !important; }
.summary-total .val { color:var(--accent); }

.order-id-badge {
  display:inline-flex; align-items:center; gap:6px;
  background:rgba(255,255,255,0.04); border:1px solid var(--border2);
  border-radius:8px; padding:6px 12px; font-size:0.8rem; margin-bottom:16px;
  font-family:'Cormorant Garamond',serif; letter-spacing:0.04em;
}
.order-id-badge strong { color:var(--text); font-weight:700; }

/* ── Items list ── */
.item-row {
  display:flex; align-items:center; gap:14px;
  padding:13px 0;
  border-bottom:1px solid var(--border);
}
.item-row:last-child { border-bottom:none; }
.item-img {
  width:56px; height:64px; border-radius:12px; object-fit:cover; flex-shrink:0;
  background:var(--card2);
}
.item-name { font-size:0.9rem; font-weight:500; margin-bottom:3px; line-height:1.3; }
.item-meta { font-size:0.74rem; color:var(--muted2); }
.item-price { margin-left:auto; font-weight:600; font-size:0.9rem; color:var(--accent); white-space:nowrap; }

/* ── Timeline ── */
.timeline { position:relative; padding-left:32px; }
.tl-track {
  position:absolute; left:9px; top:10px; bottom:10px; width:2px;
  background: linear-gradient(to bottom, var(--accent) 0%, var(--border) 45%, transparent 100%);
  border-radius:2px;
}
.tl-step { position:relative; padding-bottom:24px; }
.tl-step:last-child { padding-bottom:0; }
.tl-dot {
  position:absolute; left:-27px; top:4px;
  width:16px; height:16px; border-radius:50%; flex-shrink:0;
  border:2px solid var(--border2);
  background: var(--card2);
  transition:all 0.3s;
}
.tl-dot.done   { background:var(--accent); border-color:var(--accent); box-shadow:0 0 12px rgba(232,201,126,0.45); }
.tl-dot.active { background:var(--card2);  border-color:var(--accent); box-shadow:0 0 8px rgba(232,201,126,0.25); }
.tl-label { font-size:0.9rem; font-weight:500; margin-bottom:2px; }
.tl-sub   { font-size:0.75rem; color:var(--muted2); }

/* ── CTA ── */
.cta-row { display:flex; gap:12px; flex-wrap:wrap; justify-content:center; margin-top:36px; }
.btn-primary {
  display:inline-flex; align-items:center; gap:8px;
  background: linear-gradient(135deg, var(--accent), var(--accent2));
  color:#080809; font-weight:600; font-size:0.9rem;
  padding:14px 32px; border-radius:99px; text-decoration:none;
  transition:all 0.3s; border:none; cursor:pointer;
}
.btn-primary:hover { transform:translateY(-3px); box-shadow:0 10px 30px rgba(232,201,126,0.3); }
.btn-secondary {
  display:inline-flex; align-items:center; gap:8px;
  background:transparent; color:var(--muted2); font-size:0.9rem;
  padding:14px 28px; border-radius:99px; text-decoration:none;
  border:1px solid var(--border2); transition:all 0.3s; cursor:pointer;
}
.btn-secondary:hover { border-color:var(--border2); color:var(--text); background:rgba(255,255,255,0.04); }

/* ── Shimmer divider ── */
.shimmer-line {
  height:1px; border-radius:1px; margin:28px 0;
  background: linear-gradient(90deg, transparent, var(--accent), transparent);
  background-size:200% 100%;
  animation: shimmer 3s ease-in-out infinite;
}

/* ── Footer ── */
footer {
  border-top:1px solid var(--border); background:var(--surface);
  padding:24px; text-align:center; font-size:0.75rem; color:var(--muted);
  position:relative; z-index:1;
}
footer a { color:var(--accent); text-decoration:none; font-family:'Cormorant Garamond',serif; font-size:1.1rem; font-weight:700; display:block; margin-bottom:6px; }

/* ── Confetti ── */
#confetti-canvas { position:fixed; top:0;left:0;width:100%;height:100%;pointer-events:none;z-index:200; }
</style>
</head>
<body>

<canvas id="confetti-canvas"></canvas>

<!-- Navbar -->
<nav class="navbar">
  <div class="navbar-inner">
    <a href="index.php" class="logo">StyleHub</a>
    <div style="display:flex;align-items:center;gap:20px;">
      <a href="products.php" class="nav-link">Shop</a>
      <?php if (isLoggedIn()): ?>
        <a href="logout.php" class="nav-link">Logout</a>
      <?php endif; ?>
    </div>
  </div>
</nav>

<div class="page">
<div class="container">

  <!-- ── Hero ── -->
  <div class="check-wrap a-scale">
    <svg width="108" height="108" viewBox="0 0 108 108" fill="none" xmlns="http://www.w3.org/2000/svg">
      <circle class="ring-pulse" cx="54" cy="54" r="52" fill="rgba(232,201,126,0.06)" stroke="rgba(232,201,126,0.15)" stroke-width="1"/>
      <circle cx="54" cy="54" r="44" fill="rgba(232,201,126,0.08)" stroke="rgba(232,201,126,0.22)" stroke-width="1.5"/>
      <polyline class="check-path"
        points="32,56 47,72 76,36"
        stroke="<?= $isCod ? '#5de8a0' : '#e8c97e' ?>"
        stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round" fill="none"/>
    </svg>
  </div>

  <p class="hero-eyebrow a-up d1">Order #<?= intval($orderData['id']) ?></p>
  <h1 class="hero-title a-up d2">Thank you,<br><?= htmlspecialchars(explode(' ', $orderData['name'])[0]) ?>!</h1>
  <p class="hero-sub a-up d3">Your order is confirmed and we're getting it ready.</p>

  <div class="a-up d3">
    <?php if ($isCod): ?>
      <div class="payment-pill pill-cod">
        <span class="material-icons-round" style="font-size:0.9rem">payments</span>
        Cash on Delivery
      </div>
    <?php else: ?>
      <div class="payment-pill pill-online">
        <span class="material-icons-round" style="font-size:0.9rem">verified</span>
        Paid Online · Razorpay
      </div>
    <?php endif; ?>
  </div>

  <!-- ── Delivery + Summary grid ── -->
  <div class="grid2">

    <!-- Delivery Card -->
    <div class="card a-up d3">
      <div class="card-title">
        <span class="material-icons-round">local_shipping</span>
        Delivery Info
      </div>

      <div class="info-row">
        <span class="material-icons-round info-icon">location_on</span>
        <div>
          <div class="info-label">Ship to</div>
          <div class="info-value"><?= nl2br(htmlspecialchars($address)) ?></div>
        </div>
      </div>

      <div class="delivery-window">
        <span class="material-icons-round" style="color:var(--accent);font-size:1.2rem">calendar_today</span>
        <div>
          <div class="dw-label">Estimated Arrival</div>
          <div class="dw-date"><?= $minDate ?> – <?= $maxDate ?></div>
        </div>
      </div>

      <?php if ($isCod): ?>
      <div class="cod-note">
        <span class="material-icons-round" style="font-size:1rem">currency_rupee</span>
        Keep ₹<?= number_format($total, 0) ?> ready at delivery
      </div>
      <?php endif; ?>
    </div>

    <!-- Summary Card -->
    <div class="card a-up d4">
      <div class="card-title">
        <span class="material-icons-round">receipt_long</span>
        Order Summary
      </div>

      <div class="order-id-badge">
        <span class="material-icons-round" style="font-size:0.85rem;color:var(--muted)">tag</span>
        Order <strong>#<?= intval($orderData['id']) ?></strong>
      </div>

      <div class="summary-row">
        <span style="color:var(--muted2)">Subtotal</span>
        <span>₹<?= number_format($subtotal, 0) ?></span>
      </div>
      <div class="summary-row">
        <span style="color:var(--muted2)">Shipping</span>
        <span><?= $shipping == 0 ? '<span style="color:#5de8a0">FREE</span>' : '₹'.$shipping ?></span>
      </div>
      <div class="summary-row summary-total">
        <span>Total</span>
        <span class="val">₹<?= number_format($total, 0) ?></span>
      </div>
    </div>

  </div>

  <!-- ── Items Ordered ── -->
  <div class="card a-up d4">
    <div class="card-title">
      <span class="material-icons-round">inventory_2</span>
      Items Ordered
    </div>

    <?php foreach ($items as $item): ?>
    <div class="item-row">
      <img src="<?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['name']) ?>" class="item-img">
      <div style="flex:1;min-width:0;">
        <div class="item-name"><?= htmlspecialchars($item['name']) ?></div>
        <div class="item-meta">Size: <?= htmlspecialchars($item['size']) ?> &nbsp;·&nbsp; Qty: <?= intval($item['qty']) ?></div>
      </div>
      <div class="item-price">₹<?= number_format($item['price'] * $item['qty'], 0) ?></div>
    </div>
    <?php endforeach; ?>
  </div>

  <div class="shimmer-line a-up d5"></div>

  <!-- ── Shipment Timeline ── -->
  <div class="card a-up d5">
    <div class="card-title">
      <span class="material-icons-round">route</span>
      Shipment Timeline
    </div>

    <div class="timeline">
      <div class="tl-track"></div>

      <div class="tl-step">
        <div class="tl-dot done"></div>
        <div class="tl-label">Order Placed</div>
        <div class="tl-sub">Today · <?= $today ?></div>
      </div>

      <div class="tl-step">
        <div class="tl-dot active"></div>
        <div class="tl-label">Processing &amp; Packing</div>
        <div class="tl-sub">Within 24 hours</div>
      </div>

      <div class="tl-step">
        <div class="tl-dot"></div>
        <div class="tl-label">Shipped</div>
        <div class="tl-sub"><?= $shipDate ?></div>
      </div>

      <div class="tl-step">
        <div class="tl-dot"></div>
        <div class="tl-label">Out for Delivery</div>
        <div class="tl-sub"><?= $outDate ?></div>
      </div>

      <div class="tl-step">
        <div class="tl-dot"></div>
        <div class="tl-label">Delivered</div>
        <div class="tl-sub"><?= $minDate ?> – <?= $maxDate ?></div>
      </div>
    </div>
  </div>

  <!-- ── CTA ── -->
  <div class="cta-row a-up d6">
    <a href="products.php" class="btn-primary">
      <span class="material-icons-round" style="font-size:1rem">storefront</span>
      Continue Shopping
    </a>
    <a href="orders.php" class="btn-secondary">
      <span class="material-icons-round" style="font-size:1rem">list_alt</span>
      View All Orders
    </a>
  </div>

</div>
</div>

<footer>
  <a href="index.php">StyleHub</a>
  © <?= date('Y') ?> StyleHub. All rights reserved. &nbsp;·&nbsp;
  <a href="products.php" style="font-family:'Outfit',sans-serif;font-size:0.75rem;color:var(--muted2);display:inline;">Free returns within 30 days</a>
</footer>

<!-- ── Confetti Script ── -->
<script>
(function(){
  var canvas = document.getElementById('confetti-canvas');
  var ctx    = canvas.getContext('2d');
  var W, H, pieces = [];
  var COLORS = ['#e8c97e','#c9a84c','#f0ede8','<?= $isCod ? "#5de8a0" : "#e8c97e" ?>','#ffffff'];
  var TOTAL  = 110;

  function resize(){ W = canvas.width = window.innerWidth; H = canvas.height = window.innerHeight; }
  resize(); window.addEventListener('resize', resize);

  function rand(a,b){ return a + Math.random()*(b-a); }

  for(var i=0; i<TOTAL; i++){
    pieces.push({
      x:  rand(0, 1) * window.innerWidth,
      y:  rand(-300, -10),
      r:  rand(4,9),
      d:  rand(2,5),
      color: COLORS[Math.floor(Math.random()*COLORS.length)],
      tilt: rand(-10,10),
      tiltSpeed: rand(0.05,0.15),
      shape: Math.random() > 0.5 ? 'rect' : 'circle',
      w: rand(7,14), h: rand(4,8),
      spin: rand(0, Math.PI*2),
      spinSpeed: rand(0.03,0.1),
      opacity: rand(0.7, 1),
    });
  }

  var start = null, DURATION = 3800;
  function draw(ts){
    if(!start) start = ts;
    var elapsed = ts - start;
    ctx.clearRect(0,0,W,H);

    var progress = Math.min(elapsed/DURATION, 1);
    var fade = progress > 0.7 ? 1 - (progress-0.7)/0.3 : 1;
    if(fade <= 0){ canvas.style.display='none'; return; }

    for(var i=0;i<pieces.length;i++){
      var p = pieces[i];
      p.y       += p.d * (1 + Math.sin(elapsed*0.001)*0.3);
      p.tilt    += p.tiltSpeed;
      p.spin    += p.spinSpeed;
      p.x       += Math.sin(p.tilt) * 1.2;

      ctx.save();
      ctx.globalAlpha = p.opacity * fade;
      ctx.translate(p.x, p.y);
      ctx.rotate(p.spin);
      ctx.fillStyle = p.color;

      if(p.shape === 'circle'){
        ctx.beginPath(); ctx.arc(0,0,p.r,0,Math.PI*2); ctx.fill();
      } else {
        ctx.fillRect(-p.w/2, -p.h/2, p.w, p.h);
      }
      ctx.restore();

      if(p.y > H + 20){ p.y = rand(-30,-5); p.x = rand(0,W); }
    }
    requestAnimationFrame(draw);
  }
  requestAnimationFrame(draw);
})();
</script>

</body>
</html>