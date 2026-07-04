<?php
require_once '../db.php';

// Update order status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $oid    = intval($_POST['order_id']);
    $status = $_POST['status'];
    $allowed = ['pending','confirmed','shipped','delivered','cancelled'];
    if (in_array($status, $allowed)) {
        $us = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
        $us->bind_param("si", $status, $oid);
        $us->execute();
    }
    redirect('orders.php' . (isset($_GET['status']) ? '?status=' . urlencode($_GET['status']) : ''));
}

$statusFilter = $_GET['status'] ?? '';
$where = $statusFilter ? "WHERE status = '$statusFilter'" : '';
$orders = $conn->query("SELECT * FROM orders $where ORDER BY created_at DESC")->fetch_all(MYSQLI_ASSOC);

// View single order items
$viewOrder = null;
$orderItems = [];
if (isset($_GET['view'])) {
    $vid = intval($_GET['view']);
    $vs = $conn->prepare("SELECT * FROM orders WHERE id = ?");
    $vs->bind_param("i", $vid);
    $vs->execute();
    $viewOrder = $vs->get_result()->fetch_assoc();
    if ($viewOrder) {
        $vis = $conn->query("SELECT oi.*, p.name, p.image FROM order_items oi LEFT JOIN products p ON oi.product_id = p.id WHERE oi.order_id = $vid");
        $orderItems = $vis->fetch_all(MYSQLI_ASSOC);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Orders | StyleHub Admin</title>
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
  .table-row:hover { background: rgba(255,255,255,0.02); }
  .badge { font-size: 11px; font-weight: 600; padding: 3px 10px; border-radius: 20px; }
  .badge-pending   { background: rgba(251,191,36,0.15); color: #fbbf24; }
  .badge-confirmed { background: rgba(59,130,246,0.15);  color: #60a5fa; }
  .badge-shipped   { background: rgba(139,92,246,0.15);  color: #a78bfa; }
  .badge-delivered { background: rgba(34,197,94,0.15);   color: #4ade80; }
  .badge-cancelled { background: rgba(239,68,68,0.15);   color: #f87171; }
  .filter-btn { padding: 6px 16px; border-radius: 20px; font-size: 12px; font-weight: 600; border: 1px solid var(--border); color: var(--muted); transition: all 0.2s; }
  .filter-btn:hover, .filter-btn.active { border-color: var(--accent); color: var(--accent); background: rgba(232,201,126,0.08); }
  select { background: var(--surface); border: 1px solid var(--border); color: var(--text); border-radius: 8px; padding: 4px 8px; font-size: 12px; outline: none; cursor: pointer; }
  .modal { display: none; position: fixed; inset: 0; z-index: 100; background: rgba(0,0,0,0.7); backdrop-filter: blur(4px); align-items: center; justify-content: center; }
  .modal.show { display: flex; }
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
    <?php $navItems = [['index.php','dashboard','Dashboard'],['products.php','inventory_2','Products'],['add_product.php','add_circle','Add Product'],['orders.php','receipt_long','Orders']];
    $current = basename($_SERVER['PHP_SELF']);
    foreach ($navItems as [$href, $icon, $label]): ?>
    <a href="<?= $href ?>" class="nav-link flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-medium <?= $current === $href ? 'active' : '' ?>">
      <span class="material-icons-round text-xl"><?= $icon ?></span> <?= $label ?>
    </a>
    <?php endforeach; ?>
  </nav>
  <div class="p-4 border-t" style="border-color: var(--border)">
    <a href="../logout.php" class="nav-link flex items-center gap-3 px-4 py-3 rounded-xl text-sm"><span class="material-icons-round">logout</span> Logout</a>
    <a href="../index.php" class="nav-link flex items-center gap-3 px-4 py-3 rounded-xl text-sm"><span class="material-icons-round">storefront</span> View Store</a>
  </div>
</aside>

<main class="ml-64 flex-1 p-8">
  <div class="mb-8">
    <h1 class="serif text-3xl font-bold">Orders</h1>
    <p class="text-sm mt-1" style="color: var(--muted)"><?= count($orders) ?> orders</p>
  </div>

  <!-- Status Filter -->
  <div class="flex flex-wrap gap-2 mb-6">
    <a href="orders.php" class="filter-btn <?= !$statusFilter ? 'active' : '' ?>">All</a>
    <?php foreach (['pending','confirmed','shipped','delivered','cancelled'] as $s): ?>
      <a href="orders.php?status=<?= $s ?>" class="filter-btn <?= $statusFilter === $s ? 'active' : '' ?>"><?= ucfirst($s) ?></a>
    <?php endforeach; ?>
  </div>

  <!-- Table -->
  <div class="rounded-2xl overflow-hidden" style="background: var(--card); border: 1px solid var(--border)">
    <div class="overflow-x-auto">
      <table class="w-full text-sm">
        <thead>
          <tr style="background: var(--surface)">
            <?php foreach (['Order ID','Customer','Phone','Amount','Status','Date','Actions'] as $h): ?>
              <th class="text-left px-5 py-3 text-xs font-semibold uppercase tracking-wider" style="color: var(--muted)"><?= $h ?></th>
            <?php endforeach; ?>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($orders as $order): ?>
          <tr class="table-row border-t" style="border-color: var(--border)">
            <td class="px-5 py-3 font-mono font-semibold" style="color: var(--accent)">#<?= $order['id'] ?></td>
            <td class="px-5 py-3">
              <p class="font-medium"><?= sanitize($order['name']) ?></p>
              <p class="text-xs" style="color: var(--muted)"><?= sanitize($order['email']) ?></p>
            </td>
            <td class="px-5 py-3 text-xs" style="color: var(--muted)"><?= sanitize($order['phone'] ?: '—') ?></td>
            <td class="px-5 py-3 font-semibold" style="color: var(--accent)"><?= formatPrice($order['total']) ?></td>
            <td class="px-5 py-3"><span class="badge badge-<?= $order['status'] ?>"><?= ucfirst($order['status']) ?></span></td>
            <td class="px-5 py-3 text-xs" style="color: var(--muted)"><?= date('d M Y, h:i A', strtotime($order['created_at'])) ?></td>
            <td class="px-5 py-3">
              <div class="flex items-center gap-2">
                <button onclick="viewOrder(<?= $order['id'] ?>)" class="p-1.5 rounded-lg hover:bg-white/5 transition-colors" style="color: var(--accent)" title="View Items">
                  <span class="material-icons-round text-sm">visibility</span>
                </button>
                <form method="POST" class="flex items-center gap-1">
                  <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                  <select name="status">
                    <?php foreach (['pending','confirmed','shipped','delivered','cancelled'] as $s): ?>
                      <option value="<?= $s ?>" <?= $order['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <button type="submit" name="update_status" class="text-xs px-2 py-1.5 rounded-lg font-semibold" style="background: var(--accent); color: #0c0c0e">✓</button>
                </form>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if (empty($orders)): ?>
            <tr><td colspan="7" class="px-5 py-10 text-center" style="color: var(--muted)">No orders found.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</main>

<!-- Order Items Modal -->
<div id="orderModal" class="modal" onclick="if(event.target===this)closeModal()">
  <div class="rounded-3xl p-6 w-full max-w-lg mx-4 max-h-[80vh] overflow-y-auto" style="background: var(--card); border: 1px solid var(--border)">
    <div class="flex justify-between items-center mb-5">
      <h2 class="serif text-xl font-bold">Order <span id="modalOrderId"></span></h2>
      <button onclick="closeModal()" style="color: var(--muted)"><span class="material-icons-round">close</span></button>
    </div>
    <div id="modalContent" class="space-y-3"></div>
    <div id="modalAddress" class="mt-5 pt-5 border-t" style="border-color: var(--border)"></div>
  </div>
</div>

<?php
// Build order data for JS
$allOrders = $conn->query("SELECT o.*, GROUP_CONCAT(CONCAT(oi.quantity,'x ', COALESCE(p.name,'Deleted'), ' (', oi.size, ') @₹', oi.price) SEPARATOR '||') as items_str, o.address FROM orders o LEFT JOIN order_items oi ON oi.order_id = o.id LEFT JOIN products p ON oi.product_id = p.id GROUP BY o.id")->fetch_all(MYSQLI_ASSOC);
$ordersJson = json_encode(array_column($allOrders, null, 'id'));
?>

<script>
const ordersData = <?= $ordersJson ?>;

function viewOrder(id) {
  const order = ordersData[id];
  if (!order) return;
  document.getElementById('modalOrderId').textContent = '#' + id;
  const items = order.items_str ? order.items_str.split('||') : [];
  let html = items.map(i => `<div class="flex justify-between text-sm p-3 rounded-xl" style="background: var(--surface)">${i}</div>`).join('');
  if (!html) html = '<p style="color: var(--muted)">No items found.</p>';
  document.getElementById('modalContent').innerHTML = html;
  document.getElementById('modalAddress').innerHTML = `<p class="text-xs font-semibold uppercase tracking-wider mb-2" style="color: var(--muted)">Delivery Address</p><p class="text-sm">${order.address || '—'}</p><p class="text-xs mt-2" style="color: var(--muted)">${order.phone || ''}</p>`;
  document.getElementById('orderModal').classList.add('show');
}
function closeModal() {
  document.getElementById('orderModal').classList.remove('show');
}
</script>
</body>
</html>