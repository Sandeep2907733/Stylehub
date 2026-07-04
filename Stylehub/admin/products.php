<?php
require_once '../db.php';

// Delete product
if (isset($_GET['delete'])) {
    $did = intval($_GET['delete']);
    $conn->prepare("DELETE FROM products WHERE id = ?")->execute() || 
    (($ds = $conn->prepare("DELETE FROM products WHERE id = ?")) && $ds->bind_param("i", $did) && $ds->execute());
    redirect('products.php');
}

// Toggle featured
if (isset($_GET['toggle_featured'])) {
    $fid = intval($_GET['toggle_featured']);
    $conn->query("UPDATE products SET is_featured = NOT is_featured WHERE id = $fid");
    redirect('products.php');
}

$search = trim($_GET['q'] ?? '');
$catFilter = trim($_GET['cat'] ?? '');

$where = "1=1";
$params = []; $types = '';
if ($search) { $where .= " AND p.name LIKE ?"; $params[] = "%$search%"; $types .= 's'; }
if ($catFilter) { $where .= " AND c.slug = ?"; $params[] = $catFilter; $types .= 's'; }

$sql = "SELECT p.*, c.name as cat_name, c.slug as cat_slug FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE $where ORDER BY p.created_at DESC";
$stmt = $conn->prepare($sql);
if ($params) { $stmt->bind_param($types, ...$params); }
$stmt->execute();
$products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Products | StyleHub Admin</title>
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
  .search-input { background: var(--card); border: 1px solid var(--border); color: var(--text); }
  .search-input:focus { border-color: var(--accent); outline: none; }
  .search-input::placeholder { color: var(--muted); }
  .table-row:hover { background: rgba(255,255,255,0.02); }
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
      ['index.php','dashboard','Dashboard'],
      ['products.php','inventory_2','Products'],
      ['add_product.php','add_circle','Add Product'],
      ['orders.php','receipt_long','Orders'],
    ];
    $current = basename($_SERVER['PHP_SELF']);
    foreach ($navItems as [$href, $icon, $label]):
    ?>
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
  <div class="flex items-center justify-between mb-8">
    <div>
      <h1 class="serif text-3xl font-bold">Products</h1>
      <p class="text-sm mt-1" style="color: var(--muted)"><?= count($products) ?> products total</p>
    </div>
    <a href="add_product.php" class="flex items-center gap-2 px-5 py-3 rounded-xl text-sm font-semibold" style="background: var(--accent); color: #0c0c0e">
      <span class="material-icons-round text-sm">add</span> Add Product
    </a>
  </div>

  <!-- Filters -->
  <div class="flex gap-4 mb-6">
    <form method="GET" class="flex gap-3 flex-1">
      <div class="relative flex-1 max-w-xs">
        <input type="text" name="q" value="<?= sanitize($search) ?>" placeholder="Search products..." class="search-input rounded-xl px-4 py-2.5 pl-10 text-sm w-full">
        <span class="material-icons-round absolute left-3 top-1/2 -translate-y-1/2 text-sm" style="color: var(--muted); font-size:18px">search</span>
      </div>
      <select name="cat" onchange="this.form.submit()" style="background: var(--card); border: 1px solid var(--border); color: var(--text); border-radius: 12px; padding: 0 16px; font-size: 14px; outline:none; cursor:pointer">
        <option value="">All Categories</option>
        <?php foreach (['men','women','kids'] as $c): ?>
          <option value="<?= $c ?>" <?= $catFilter === $c ? 'selected' : '' ?>><?= ucfirst($c) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="px-4 py-2.5 rounded-xl text-sm font-semibold" style="background: var(--accent); color: #0c0c0e">Filter</button>
    </form>
  </div>

  <!-- Table -->
  <div class="rounded-2xl overflow-hidden" style="background: var(--card); border: 1px solid var(--border)">
    <div class="overflow-x-auto">
      <table class="w-full text-sm">
        <thead>
          <tr style="background: var(--surface)">
            <?php foreach (['Product','Category','Price','Stock','Featured','Actions'] as $h): ?>
              <th class="text-left px-5 py-3 text-xs font-semibold uppercase tracking-wider" style="color: var(--muted)"><?= $h ?></th>
            <?php endforeach; ?>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($products as $p): ?>
          <tr class="table-row border-t" style="border-color: var(--border)">
            <td class="px-5 py-3">
              <div class="flex items-center gap-3">
                <img src="<?= sanitize($p['image']) ?>" alt="" class="w-12 h-12 rounded-xl object-cover flex-shrink-0">
                <div>
                  <p class="font-medium line-clamp-1"><?= sanitize($p['name']) ?></p>
                  <p class="text-xs" style="color: var(--muted)">ID #<?= $p['id'] ?></p>
                </div>
              </div>
            </td>
            <td class="px-5 py-3 capitalize text-sm" style="color: var(--muted)"><?= sanitize($p['cat_name'] ?? '—') ?></td>
            <td class="px-5 py-3">
              <p class="font-semibold" style="color: var(--accent)"><?= formatPrice($p['price']) ?></p>
              <?php if ($p['original_price'] && $p['original_price'] > $p['price']): ?>
                <p class="text-xs line-through" style="color: var(--muted)"><?= formatPrice($p['original_price']) ?></p>
              <?php endif; ?>
            </td>
            <td class="px-5 py-3">
              <span class="text-sm <?= $p['stock'] <= 5 ? 'text-red-400' : ($p['stock'] <= 20 ? 'text-yellow-400' : 'text-green-400') ?>">
                <?= $p['stock'] ?> units
              </span>
            </td>
            <td class="px-5 py-3">
              <a href="products.php?toggle_featured=<?= $p['id'] ?><?= $search ? '&q='.urlencode($search) : '' ?><?= $catFilter ? '&cat='.urlencode($catFilter) : '' ?>"
                class="inline-flex items-center gap-1 text-xs px-2 py-1 rounded-lg font-medium transition-all"
                style="<?= $p['is_featured'] ? 'background: rgba(232,201,126,0.15); color: #e8c97e;' : 'background: var(--surface); color: var(--muted);' ?>">
                <span class="material-icons-round text-xs"><?= $p['is_featured'] ? 'star' : 'star_border' ?></span>
                <?= $p['is_featured'] ? 'Featured' : 'Normal' ?>
              </a>
            </td>
            <td class="px-5 py-3">
              <div class="flex items-center gap-2">
                <a href="add_product.php?edit=<?= $p['id'] ?>" class="p-1.5 rounded-lg hover:bg-white/5 transition-colors" style="color: var(--muted)" title="Edit">
                  <span class="material-icons-round text-sm">edit</span>
                </a>
                <a href="../product.php?id=<?= $p['id'] ?>" target="_blank" class="p-1.5 rounded-lg hover:bg-white/5 transition-colors" style="color: var(--muted)" title="View">
                  <span class="material-icons-round text-sm">open_in_new</span>
                </a>
                <a href="products.php?delete=<?= $p['id'] ?>" onclick="return confirm('Delete this product?')" class="p-1.5 rounded-lg hover:bg-red-500/10 transition-colors text-red-500" title="Delete">
                  <span class="material-icons-round text-sm">delete</span>
                </a>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if (empty($products)): ?>
            <tr><td colspan="6" class="px-5 py-10 text-center" style="color: var(--muted)">No products found.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</main>
</body>
</html>