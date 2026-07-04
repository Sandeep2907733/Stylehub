<?php
require_once 'db.php';
$id = intval($_GET['id'] ?? 0);
if (!$id) redirect('products.php');

$stmt = $conn->prepare("SELECT p.*, c.name as cat_name, c.slug as cat_slug FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();
if (!$product) redirect('products.php');

// Handle add to cart
$cartMsg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    $size = $_POST['size'] ?? 'M';
    $qty  = max(1, intval($_POST['qty'] ?? 1));
    $key  = $id . '_' . $size;
    if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
    if (isset($_SESSION['cart'][$key])) {
        $_SESSION['cart'][$key]['qty'] += $qty;
    } else {
        $_SESSION['cart'][$key] = ['product_id' => $id, 'name' => $product['name'], 'price' => $product['price'], 'image' => $product['image'], 'size' => $size, 'qty' => $qty];
    }
    $cartMsg = 'Added to cart!';
}

$sizes = explode(',', $product['sizes'] ?: 'XS,S,M,L,XL,XXL');

// Related products
$rel = $conn->prepare("SELECT * FROM products WHERE category_id = ? AND id != ? LIMIT 4");
$rel->bind_param("ii", $product['category_id'], $id);
$rel->execute();
$related = $rel->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= sanitize($product['name']) ?> | StyleHub</title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/icon?family=Material+Icons+Round" rel="stylesheet">
<style>
  * { font-family: 'DM Sans', sans-serif; }
  .serif { font-family: 'Playfair Display', serif; }
  :root { --bg: #0c0c0e; --surface: #141417; --card: #1a1a1e; --border: #2a2a30; --accent: #e8c97e; --text: #f0ede8; --muted: #7a7880; }
  body { background: var(--bg); color: var(--text); }
  .navbar { background: rgba(12,12,14,0.95); backdrop-filter: blur(20px); border-bottom: 1px solid var(--border); }
  .btn-gold { background: linear-gradient(135deg, #e8c97e, #c9a84c); color: #0c0c0e; font-weight: 600; transition: all 0.3s; }
  .btn-gold:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(232,201,126,0.3); }
  .size-btn { background: var(--card); border: 1px solid var(--border); color: var(--muted); transition: all 0.2s; cursor: pointer; }
  .size-btn:hover { border-color: var(--accent); color: var(--accent); }
  .size-btn.selected { border-color: var(--accent); background: rgba(232,201,126,0.1); color: var(--accent); font-weight: 600; }
  .product-card { background: var(--card); border: 1px solid var(--border); transition: all 0.3s; }
  .product-card:hover { border-color: var(--accent); transform: translateY(-4px); }
  .product-card:hover .product-img { transform: scale(1.05); }
  .product-img { transition: transform 0.4s; }
  .badge-sale { background: linear-gradient(135deg, #e8c97e, #c9a84c); color: #0c0c0e; }
  .toast { animation: slideIn 0.3s ease; }
  @keyframes slideIn { from { transform: translateY(20px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
  ::-webkit-scrollbar { width: 6px; } ::-webkit-scrollbar-track { background: var(--bg); } ::-webkit-scrollbar-thumb { background: var(--border); border-radius: 3px; }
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
          <a href="products.php?cat=<?= $c ?>" class="text-sm font-medium" style="color: var(--muted)"><?= ucfirst($c) ?></a>
        <?php endforeach; ?>
      </div>
      <div class="flex items-center gap-3">
        <?php if (!isLoggedIn()): ?><a href="login.php" class="text-sm" style="color: var(--muted)">Login</a><?php else: ?><a href="logout.php" class="text-sm" style="color: var(--muted)">Logout</a><?php endif; ?>
        <a href="cart.php" class="relative p-2">
          <span class="material-icons-round" style="color: var(--accent); font-size: 22px;">shopping_bag</span>
          <?php if (cartCount() > 0): ?><span class="absolute -top-1 -right-1 w-5 h-5 rounded-full text-xs flex items-center justify-center font-bold" style="background: var(--accent); color: #0c0c0e;"><?= cartCount() ?></span><?php endif; ?>
        </a>
      </div>
    </div>
  </div>
</nav>

<?php if ($cartMsg): ?>
<div class="toast fixed bottom-6 right-6 z-50 flex items-center gap-3 px-5 py-4 rounded-2xl shadow-2xl" style="background: var(--card); border: 1px solid var(--accent)">
  <span class="material-icons-round" style="color: var(--accent)">check_circle</span>
  <span class="text-sm font-medium"><?= sanitize($cartMsg) ?></span>
  <a href="cart.php" class="text-xs font-semibold ml-2 underline" style="color: var(--accent)">View Cart</a>
</div>
<?php endif; ?>

<main class="pt-24 pb-20">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

    <!-- Breadcrumb -->
    <nav class="flex items-center gap-2 text-xs mb-8" style="color: var(--muted)">
      <a href="index.php" class="hover:text-[#e8c97e] transition-colors">Home</a>
      <span class="material-icons-round text-xs">chevron_right</span>
      <a href="products.php?cat=<?= $product['cat_slug'] ?>" class="hover:text-[#e8c97e] transition-colors capitalize"><?= sanitize($product['cat_name']) ?></a>
      <span class="material-icons-round text-xs">chevron_right</span>
      <span class="line-clamp-1"><?= sanitize($product['name']) ?></span>
    </nav>

    <!-- Product Detail -->
    <div class="grid md:grid-cols-2 gap-12 lg:gap-20 mb-24">

      <!-- Image -->
      <div class="relative">
        <div class="rounded-3xl overflow-hidden aspect-[4/5]">
          <img src="<?= sanitize($product['image']) ?>" alt="<?= sanitize($product['name']) ?>" class="w-full h-full object-cover">
        </div>
        <?php if ($product['original_price'] && $product['original_price'] > $product['price']): ?>
          <span class="badge-sale absolute top-5 left-5 text-sm font-bold px-3 py-1.5 rounded-full">
            <?= round((1 - $product['price']/$product['original_price'])*100) ?>% OFF
          </span>
        <?php endif; ?>
      </div>

      <!-- Details -->
      <div class="flex flex-col justify-center">
        <p class="text-xs font-semibold tracking-widest uppercase mb-3" style="color: var(--accent)"><?= sanitize($product['cat_name']) ?></p>
        <h1 class="serif text-3xl md:text-4xl font-bold mb-4"><?= sanitize($product['name']) ?></h1>

        <div class="flex items-center gap-4 mb-6">
          <span class="text-3xl font-bold" style="color: var(--accent)"><?= formatPrice($product['price']) ?></span>
          <?php if ($product['original_price'] && $product['original_price'] > $product['price']): ?>
            <span class="text-lg line-through" style="color: var(--muted)"><?= formatPrice($product['original_price']) ?></span>
          <?php endif; ?>
        </div>

        <p class="text-sm leading-relaxed mb-8" style="color: var(--muted)"><?= sanitize($product['description']) ?></p>

        <form method="POST" action="">
          <!-- Size Selector -->
          <div class="mb-6">
            <label class="block text-sm font-semibold mb-3">Select Size</label>
            <div class="flex flex-wrap gap-2">
              <?php foreach ($sizes as $s): $s = trim($s); ?>
              <input type="radio" name="size" id="size_<?= $s ?>" value="<?= $s ?>" class="hidden peer/<?= $s ?>" <?= $s === 'M' ? 'checked' : '' ?>>
              <label for="size_<?= $s ?>" class="size-btn px-4 py-2 rounded-xl text-sm font-medium cursor-pointer peer-checked/<?= $s ?>:!border-[#e8c97e] peer-checked/<?= $s ?>:!text-[#e8c97e] peer-checked/<?= $s ?>:bg-[rgba(232,201,126,0.1)]">
                <?= sanitize($s) ?>
              </label>
              <?php endforeach; ?>
            </div>
          </div>

          <!-- Quantity -->
          <div class="mb-8">
            <label class="block text-sm font-semibold mb-3">Quantity</label>
            <div class="flex items-center gap-3">
              <button type="button" onclick="changeQty(-1)" class="w-10 h-10 rounded-xl flex items-center justify-center font-bold" style="background: var(--card); border: 1px solid var(--border)">-</button>
              <input type="number" name="qty" id="qtyInput" value="1" min="1" max="<?= $product['stock'] ?>" class="w-16 text-center rounded-xl py-2 text-sm font-semibold" style="background: var(--card); border: 1px solid var(--border); color: var(--text)">
              <button type="button" onclick="changeQty(1)" class="w-10 h-10 rounded-xl flex items-center justify-center font-bold" style="background: var(--card); border: 1px solid var(--border)">+</button>
              <span class="text-xs ml-2" style="color: var(--muted)"><?= $product['stock'] ?> available</span>
            </div>
          </div>

          <!-- CTA Buttons -->
          <div class="flex flex-col sm:flex-row gap-3">
            <?php if ($product['stock'] > 0): ?>
              <button type="submit" name="add_to_cart" class="btn-gold flex-1 py-4 rounded-2xl text-base flex items-center justify-center gap-2">
                <span class="material-icons-round">shopping_bag</span> Add to Cart
              </button>
              <a href="cart.php" class="flex-1 py-4 rounded-2xl text-base border flex items-center justify-center gap-2 font-semibold hover:border-[#e8c97e] hover:text-[#e8c97e] transition-all" style="border-color: var(--border)">
                <span class="material-icons-round">bolt</span> Buy Now
              </a>
            <?php else: ?>
              <button disabled class="flex-1 py-4 rounded-2xl text-base font-semibold opacity-50 cursor-not-allowed" style="background: var(--card)">Out of Stock</button>
            <?php endif; ?>
          </div>
        </form>

        <!-- Features -->
        <div class="flex flex-wrap gap-4 mt-8 pt-8 border-t" style="border-color: var(--border)">
          <?php foreach ([['local_shipping','Free Delivery'],['autorenew','Easy Returns'],['verified','Authentic']] as [$icon, $label]): ?>
            <div class="flex items-center gap-2">
              <span class="material-icons-round text-sm" style="color: var(--accent)"><?= $icon ?></span>
              <span class="text-xs" style="color: var(--muted)"><?= $label ?></span>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <!-- Related Products -->
    <?php if ($related): ?>
    <div>
      <h2 class="serif text-3xl font-bold mb-8">You Might Also Like</h2>
      <div class="grid grid-cols-2 md:grid-cols-4 gap-5">
        <?php foreach ($related as $rp): ?>
        <a href="product.php?id=<?= $rp['id'] ?>" class="product-card rounded-2xl block group overflow-hidden">
          <div class="overflow-hidden" style="height: 220px;">
            <img src="<?= sanitize($rp['image']) ?>" alt="<?= sanitize($rp['name']) ?>" class="product-img w-full h-full object-cover">
          </div>
          <div class="p-4">
            <h3 class="text-sm font-medium line-clamp-1 mb-1"><?= sanitize($rp['name']) ?></h3>
            <span class="text-sm font-bold" style="color: var(--accent)"><?= formatPrice($rp['price']) ?></span>
          </div>
        </a>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>
  </div>
</main>

<!-- Footer -->
<footer class="border-t py-8 text-center text-xs" style="border-color: var(--border); background: var(--surface); color: var(--muted)">
  <a href="index.php" class="serif text-lg font-bold block mb-2" style="color: var(--accent)">StyleHub</a>
  © <?= date('Y') ?> StyleHub. All rights reserved.
</footer>

<script>
function changeQty(delta) {
  const input = document.getElementById('qtyInput');
  const max = parseInt(input.max) || 99;
  let val = parseInt(input.value) + delta;
  input.value = Math.max(1, Math.min(max, val));
}
// Auto hide toast
setTimeout(() => {
  const t = document.querySelector('.toast');
  if (t) t.style.opacity = '0';
}, 3000);
</script>
</body>
</html>