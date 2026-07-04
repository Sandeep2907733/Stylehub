<?php
// admin/index.php
require_once '../db.php';
require_once 'auth.php';

// ── ADMIN GUARD ───────────────────────────────────────────────────────────────
requireAdmin();
// ─────────────────────────────────────────────────────────────────────────────

// Stats
$stats = [];
$stats['products']  = $conn->query("SELECT COUNT(*) FROM products")->fetch_row()[0];
$stats['orders']    = $conn->query("SELECT COUNT(*) FROM orders")->fetch_row()[0];
$stats['customers'] = $conn->query("SELECT COUNT(*) FROM users WHERE role='customer'")->fetch_row()[0];
$stats['revenue']   = $conn->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE status != 'cancelled'")->fetch_row()[0];

// Recent orders
$recentOrders = $conn->query("SELECT * FROM orders ORDER BY created_at DESC LIMIT 8")->fetch_all(MYSQLI_ASSOC);

// Update order status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $oid    = intval($_POST['order_id']);
    $status = $_POST['status'] ?? '';
    $allowed = ['pending', 'confirmed', 'shipped', 'delivered', 'cancelled'];
    if (in_array($status, $allowed)) {
        $us = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
        $us->bind_param("si", $status, $oid);
        $us->execute();
    }
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard | StyleHub</title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/icon?family=Material+Icons+Round" rel="stylesheet">
<style>
  * { font-family: 'DM Sans', sans-serif; }
  .serif { font-family: 'Playfair Display', serif; }
  :root { --bg: #0c0c0e; --surface: #141417; --card: #1a1a1e; --border: #2a2a30; --accent: #e8c97e; --text: #f0ede8; --muted: #7a7880; }
  body { background: var(--bg); color: var(--text); }
  .sidebar { background: var(--surface); border-right: 1px solid var(--border); }
  .nav-link { transition: all 0.2s; color: var(--muted); }
  .nav-link:hover, .nav-link.active { color: var(--accent); background: rgba(232,201,126,0.08); }
  .stat-card { background: var(--card); border: 1px solid var(--border); }
  .table-row:hover { background: rgba(255,255,255,0.02); }
  .badge { font-size: 11px; font-weight: 600; padding: 2px 10px; border-radius: 20px; }
  .badge-pending   { background: rgba(251,191,36,0.15); color: #fbbf24; }
  .badge-confirmed { background: rgba(59,130,246,0.15); color: #60a5fa; }
  .badge-shipped   { background: rgba(139,92,246,0.15); color: #a78bfa; }
  .badge-delivered { background: rgba(34,197,94,0.15);  color: #4ade80; }
  .badge-cancelled { background: rgba(239,68,68,0.15);  color: #f87171; }
  select { background: var(--surface); border: 1px solid var(--border); color: var(--text); border-radius: 8px; padding: 4px 8px; font-size: 12px; outline: none; cursor: pointer; }
  ::-webkit-scrollbar { width: 6px; } ::-webkit-scrollbar-track { background: var(--bg); } ::-webkit-scrollbar-thumb { background: var(--border); border-radius: 3px; }
</style>
</head>
<body class="flex min-h-screen">

<!-- SIDEBAR -->
<aside class="sidebar w-64 fixed top-0 left-0 h-full z-40 flex flex-col">
  <div class="p-6 border-b" style="border-color: var(--border)">
    <a href="../index.php" class="serif text-xl font-bold" style="color: var(--accent)">StyleHub</a>
    <p class="text-xs mt-1" style="color: var(--muted)">Admin Panel</p>
  </div>

  <nav class="flex-1 p-4 space-y-1">
    <?php
    $navItems = [
      ['index.php',       'dashboard',    'Dashboard'],
      ['products.php',    'inventory_2',  'Products'],
      ['add_product.php', 'add_circle',   'Add Product'],
      ['orders.php',      'receipt_long', 'Orders'],
    ];
    $current = basename($_SERVER['PHP_SELF']);
    foreach ($navItems as [$href, $icon, $label]):
    ?>
    <a href="<?= $href ?>" class="nav-link flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-medium <?= $current === $href ? 'active' : '' ?>">
      <span class="material-icons-round text-xl"><?= $icon ?></span> <?= $label ?>
    </a>
    <?php endforeach; ?>
  </nav>

  <div class="p-4 border-t space-y-1" style="border-color: var(--border)">
    <!-- Logged-in admin info -->

    <a href="logout.php" class="nav-link flex items-center gap-3 px-4 py-3 rounded-xl text-sm">
      <span class="material-icons-round">logout</span> Logout
    </a>
    <a href="../index.php" class="nav-link flex items-center gap-3 px-4 py-3 rounded-xl text-sm">
      <span class="material-icons-round">storefront</span> View Store
    </a>
  </div>
</aside>

<!-- MAIN -->
<main class="ml-64 flex-1 p-8">
  <div class="mb-8">
    <h1 class="serif text-3xl font-bold">Dashboard</h1>
    <p class="text-sm mt-1" style="color: var(--muted)">
      Welcome back, <strong style="color: var(--text)"><?= htmlspecialchars($_SESSION['admin_name'] ?? 'Admin') ?></strong>!
    </p>
  </div>

  <!-- Stats -->
  <div class="grid grid-cols-2 lg:grid-cols-4 gap-5 mb-10">
    <?php
    $statCards = [
      ['Total Products', $stats['products'],                                    'inventory_2',  '#e8c97e'],
      ['Total Orders',   $stats['orders'],                                      'receipt_long', '#60a5fa'],
      ['Customers',      $stats['customers'],                                   'group',        '#4ade80'],
      ['Revenue',        '₹' . number_format($stats['revenue'], 0, '.', ','), 'payments',     '#a78bfa'],
    ];
    foreach ($statCards as [$label, $value, $icon, $color]):
    ?>
    <div class="stat-card rounded-2xl p-5">
      <div class="flex items-center justify-between mb-4">
        <span class="text-xs font-semibold uppercase tracking-widest" style="color: var(--muted)"><?= $label ?></span>
        <div class="w-10 h-10 rounded-xl flex items-center justify-center" style="background: <?= $color ?>20">
          <span class="material-icons-round" style="color: <?= $color ?>; font-size: 20px;"><?= $icon ?></span>
        </div>
      </div>
      <p class="text-3xl font-bold"><?= $value ?></p>
    </div>
    <?php endforeach; ?>
  </div>

  <!-- Recent Orders -->
  <div class="rounded-2xl overflow-hidden" style="background: var(--card); border: 1px solid var(--border)">
    <div class="flex items-center justify-between p-6 border-b" style="border-color: var(--border)">
      <h2 class="font-bold text-lg">Recent Orders</h2>
      <a href="orders.php" class="text-xs font-semibold" style="color: var(--accent)">View All</a>
    </div>
    <div class="overflow-x-auto">
      <table class="w-full text-sm">
        <thead>
          <tr style="background: var(--surface)">
            <?php foreach (['Order ID', 'Customer', 'Amount', 'Status', 'Date', 'Action'] as $h): ?>
              <th class="text-left px-6 py-3 text-xs font-semibold uppercase tracking-wider" style="color: var(--muted)"><?= $h ?></th>
            <?php endforeach; ?>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($recentOrders as $order): ?>
          <tr class="table-row border-t" style="border-color: var(--border)">
            <td class="px-6 py-4 font-mono font-semibold" style="color: var(--accent)">#<?= $order['id'] ?></td>
            <td class="px-6 py-4">
              <p class="font-medium"><?= sanitize($order['name']) ?></p>
              <p class="text-xs" style="color: var(--muted)"><?= sanitize($order['email']) ?></p>
            </td>
            <td class="px-6 py-4 font-semibold"><?= formatPrice($order['total']) ?></td>
            <td class="px-6 py-4">
              <span class="badge badge-<?= htmlspecialchars($order['status']) ?>">
                <?= ucfirst($order['status']) ?>
              </span>
            </td>
            <td class="px-6 py-4 text-xs" style="color: var(--muted)"><?= date('d M Y', strtotime($order['created_at'])) ?></td>
            <td class="px-6 py-4">
              <form method="POST" class="flex items-center gap-2">
                <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                <select name="status">
                  <?php foreach (['pending', 'confirmed', 'shipped', 'delivered', 'cancelled'] as $s): ?>
                    <option value="<?= $s ?>" <?= $order['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                  <?php endforeach; ?>
                </select>
                <button type="submit" name="update_status"
                        class="text-xs px-3 py-1.5 rounded-lg font-semibold"
                        style="background: var(--accent); color: #0c0c0e">
                  Update
                </button>
              </form>
            </td>
          </tr>
          <?php endforeach; ?>

          <?php if (empty($recentOrders)): ?>
          <tr>
            <td colspan="6" class="px-6 py-12 text-center text-sm" style="color: var(--muted)">
              No orders yet.
            </td>
          </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</main>

</body>
</html>