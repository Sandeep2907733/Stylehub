<?php
require_once 'db.php';
$search = trim($_GET['q'] ?? '');
$catSlug = trim($_GET['cat'] ?? '');
$sort = $_GET['sort'] ?? 'newest';

// Get category id
$catId = null;
$catName = 'All Products';
if ($catSlug) {
    $cs = $conn->prepare("SELECT id, name FROM categories WHERE slug = ?");
    $cs->bind_param("s", $catSlug);
    $cs->execute();
    $catRow = $cs->get_result()->fetch_assoc();
    if ($catRow) { $catId = $catRow['id']; $catName = $catRow['name']; }
}

// Build query
$where = "1=1";
$params = []; $types = '';
if ($catId) { $where .= " AND p.category_id = ?"; $params[] = $catId; $types .= 'i'; }
if ($search) { $where .= " AND (p.name LIKE ? OR p.description LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; $types .= 'ss'; }

$orderBy = match($sort) {
    'price_low' => 'p.price ASC',
    'price_high' => 'p.price DESC',
    'name' => 'p.name ASC',
    default => 'p.created_at DESC'
};

$sql = "SELECT p.*, c.name as cat_name, c.slug as cat_slug FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE $where ORDER BY $orderBy";
$stmt = $conn->prepare($sql);
if ($params) { $stmt->bind_param($types, ...$params); }
$stmt->execute();
$products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$totalCount = count($products);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= sanitize($catName) ?><?= $search ? " — \"$search\"" : '' ?> | StyleHub</title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/icon?family=Material+Icons+Round" rel="stylesheet">
<style>
  * { font-family: 'DM Sans', sans-serif; }
  .serif { font-family: 'Playfair Display', serif; }
  :root { --bg: #0c0c0e; --surface: #141417; --card: #1a1a1e; --border: #2a2a30; --accent: #e8c97e; --text: #f0ede8; --muted: #7a7880; }
  body { background: var(--bg); color: var(--text); }
  .navbar { background: rgba(12,12,14,0.95); backdrop-filter: blur(20px); border-bottom: 1px solid var(--border); }
  .product-card { background: var(--card); border: 1px solid var(--border); transition: all 0.4s ease; overflow: hidden; }
  .product-card:hover { border-color: var(--accent); transform: translateY(-6px); box-shadow: 0 20px 40px rgba(0,0,0,0.4); }
  .product-card:hover .product-img { transform: scale(1.06); }
  .product-img { transition: transform 0.5s ease; }
  .search-input { background: var(--surface); border: 1px solid var(--border); color: var(--text); }
  .search-input:focus { border-color: var(--accent); outline: none; }
  .search-input::placeholder { color: var(--muted); }
  .filter-btn { background: var(--card); border: 1px solid var(--border); color: var(--muted); transition: all 0.2s; }
  .filter-btn:hover, .filter-btn.active { border-color: var(--accent); color: var(--accent); background: rgba(232,201,126,0.08); }
  .select-sort { background: var(--card); border: 1px solid var(--border); color: var(--text); }
  .badge-sale { background: linear-gradient(135deg, #e8c97e, #c9a84c); color: #0c0c0e; }
  ::-webkit-scrollbar { width: 6px; }
  ::-webkit-scrollbar-track { background: var(--bg); }
  ::-webkit-scrollbar-thumb { background: var(--border); border-radius: 3px; }
</style>
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar fixed top-0 left-0 right-0 z-50">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="flex items-center justify-between h-16">
      <a href="index.php" class="serif text-2xl font-bold" style="color: var(--accent)">StyleHub</a>
      <div class="hidden md:flex items-center gap-6">
        <?php foreach (['men','women','kids'] as $c): ?>
          <a href="products.php?cat=<?= $c ?>" class="text-sm font-medium transition-colors <?= $catSlug === $c ? 'text-[#e8c97e]' : '' ?>" style="<?= $catSlug === $c ? '' : 'color: var(--muted)' ?>"><?= ucfirst($c) ?></a>
        <?php endforeach; ?>
        <a href="products.php" class="text-sm font-medium transition-colors <?= !$catSlug && !$search ? 'text-[#e8c97e]' : '' ?>" style="<?= !$catSlug && !$search ? '' : 'color: var(--muted)' ?>">All</a>
      </div>
      <div class="flex items-center gap-3">
        <?php if (isLoggedIn() && isAdmin()): ?>
          <a href="admin/index.php" class="text-xs font-semibold px-3 py-1.5 rounded-full border border-[#e8c97e] text-[#e8c97e] hover:bg-[#e8c97e] hover:text-black transition-all">Admin</a>
        <?php elseif (!isLoggedIn()): ?>
          <a href="login.php" class="text-sm" style="color: var(--muted)">Login</a>
        <?php else: ?>
          <a href="logout.php" class="text-sm" style="color: var(--muted)">Logout</a>
        <?php endif; ?>
        <a href="cart.php" class="relative p-2">
          <span class="material-icons-round" style="color: var(--accent); font-size: 22px;">shopping_bag</span>
          <?php if (cartCount() > 0): ?>
            <span class="absolute -top-1 -right-1 w-5 h-5 rounded-full text-xs flex items-center justify-center font-bold" style="background: var(--accent); color: #0c0c0e;"><?= cartCount() ?></span>
          <?php endif; ?>
        </a>
      </div>
    </div>
  </div>
</nav>

<main class="pt-24 pb-20 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

  <!-- Page Header -->
  <div class="mb-8">
    <p class="text-xs tracking-widest uppercase mb-1" style="color: var(--accent)">StyleHub</p>
    <h1 class="serif text-4xl md:text-5xl font-bold">
      <?= $search ? "Search: \"" . sanitize($search) . "\"" : sanitize($catName) ?>
    </h1>
    <p class="mt-2 text-sm" style="color: var(--muted)"><?= $totalCount ?> products found</p>
  </div>

  <!-- Filters Row -->
  <div class="flex flex-col sm:flex-row gap-4 mb-10">
    <!-- Search -->
    <form action="products.php" method="GET" class="flex gap-2 flex-1">
      <?php if ($catSlug): ?><input type="hidden" name="cat" value="<?= sanitize($catSlug) ?>"><?php endif; ?>
      <div class="relative flex-1">
        <input type="text" name="q" value="<?= sanitize($search) ?>" placeholder="Search products..." class="search-input rounded-xl px-4 py-2.5 pl-10 text-sm w-full">
        <span class="material-icons-round absolute left-3 top-1/2 -translate-y-1/2" style="color: var(--muted); font-size: 18px;">search</span>
      </div>
      <button type="submit" class="px-5 py-2.5 rounded-xl text-sm font-semibold" style="background: var(--accent); color: #0c0c0e;">Search</button>
    </form>

    <!-- Category Filters -->
    <div class="flex gap-2 flex-wrap">
      <a href="products.php<?= $search ? '?q=' . urlencode($search) : '' ?>" class="filter-btn px-4 py-2.5 rounded-xl text-sm font-medium <?= !$catSlug ? 'active' : '' ?>">All</a>
      <?php foreach (['men','women','kids'] as $c): ?>
        <a href="products.php?cat=<?= $c ?><?= $search ? '&q=' . urlencode($search) : '' ?>" class="filter-btn px-4 py-2.5 rounded-xl text-sm font-medium <?= $catSlug === $c ? 'active' : '' ?>"><?= ucfirst($c) ?></a>
      <?php endforeach; ?>
    </div>

    <!-- Sort -->
    <form method="GET">
      <?php if ($catSlug): ?><input type="hidden" name="cat" value="<?= sanitize($catSlug) ?>"><?php endif; ?>
      <?php if ($search): ?><input type="hidden" name="q" value="<?= sanitize($search) ?>"><?php endif; ?>
      <select name="sort" onchange="this.form.submit()" class="select-sort rounded-xl px-4 py-2.5 text-sm outline-none cursor-pointer">
        <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest</option>
        <option value="price_low" <?= $sort === 'price_low' ? 'selected' : '' ?>>Price: Low to High</option>
        <option value="price_high" <?= $sort === 'price_high' ? 'selected' : '' ?>>Price: High to Low</option>
        <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Name A-Z</option>
      </select>
    </form>
  </div>

  <!-- Products Grid -->
  <?php if (empty($products)): ?>
    <div class="text-center py-24">
      <span class="material-icons-round text-6xl mb-4 block" style="color: var(--muted)">search_off</span>
      <h2 class="serif text-2xl mb-2">No Products Found</h2>
      <p class="text-sm mb-6" style="color: var(--muted)">Try a different search or browse our collections.</p>
      <a href="products.php" class="inline-flex items-center gap-2 px-6 py-3 rounded-full text-sm font-semibold" style="background: var(--accent); color: #0c0c0e">Browse All</a>
    </div>
  <?php else: ?>
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-5">
      <?php foreach ($products as $p): ?>
      <a href="product.php?id=<?= $p['id'] ?>" class="product-card rounded-2xl group block">
        <div class="relative overflow-hidden" style="height: 280px;">
          <img src="<?= sanitize($p['image']) ?>" alt="<?= sanitize($p['name']) ?>" class="product-img w-full h-full object-cover">
          <?php if ($p['original_price'] && $p['original_price'] > $p['price']): ?>
            <span class="badge-sale absolute top-3 left-3 text-xs font-bold px-2 py-1 rounded-full">
              <?= round((1 - $p['price']/$p['original_price'])*100) ?>% OFF
            </span>
          <?php endif; ?>
          <span class="absolute top-3 right-3 text-xs font-medium px-2 py-1 rounded-full capitalize" style="background: rgba(0,0,0,0.6); color: var(--muted)"><?= sanitize($p['cat_name']) ?></span>
        </div>
        <div class="p-4">
          <h3 class="font-medium text-sm mb-2 line-clamp-1" style="color: var(--text)"><?= sanitize($p['name']) ?></h3>
          <div class="flex items-center gap-2">
            <span class="font-bold" style="color: var(--accent)"><?= formatPrice($p['price']) ?></span>
            <?php if ($p['original_price'] && $p['original_price'] > $p['price']): ?>
              <span class="text-xs line-through" style="color: var(--muted)"><?= formatPrice($p['original_price']) ?></span>
            <?php endif; ?>
          </div>
          <p class="text-xs mt-1 <?= $p['stock'] > 0 ? 'text-green-500' : 'text-red-500' ?>"><?= $p['stock'] > 0 ? 'In Stock' : 'Out of Stock' ?></p>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</main>

<!-- Footer -->
<footer class="border-t py-8 text-center text-xs" style="border-color: var(--border); background: var(--surface); color: var(--muted)">
  <a href="index.php" class="serif text-lg font-bold block mb-2" style="color: var(--accent)">StyleHub</a>
  © <?= date('Y') ?> StyleHub. All rights reserved.
</footer>

</body>
</html>