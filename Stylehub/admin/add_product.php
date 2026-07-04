<?php
require_once '../db.php';

$editId = intval($_GET['edit'] ?? 0);
$product = null;
if ($editId) {
    $es = $conn->prepare("SELECT * FROM products WHERE id = ?");
    $es->bind_param("i", $editId);
    $es->execute();
    $product = $es->get_result()->fetch_assoc();
}

$error = ''; $success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name       = sanitize($_POST['name'] ?? '');
    $desc       = sanitize($_POST['description'] ?? '');
    $price      = floatval($_POST['price'] ?? 0);
    $origPrice  = floatval($_POST['original_price'] ?? 0);
    $catId      = intval($_POST['category_id'] ?? 0);
    $image      = sanitize($_POST['image'] ?? '');
    $stock      = intval($_POST['stock'] ?? 0);
    $sizes      = sanitize($_POST['sizes'] ?? 'XS,S,M,L,XL,XXL');
    $featured   = isset($_POST['is_featured']) ? 1 : 0;

    if (!$name || !$price) {
        $error = 'Name and Price are required.';
    } else {
        if ($editId) {
            $us = $conn->prepare("UPDATE products SET name=?, description=?, price=?, original_price=?, category_id=?, image=?, stock=?, sizes=?, is_featured=? WHERE id=?");
            $us->bind_param("ssddisissii", $name, $desc, $price, $origPrice, $catId, $image, $stock, $sizes, $featured, $editId);
            $us->execute();
            $success = 'Product updated successfully!';
            // Refresh
            $es = $conn->prepare("SELECT * FROM products WHERE id = ?"); $es->bind_param("i", $editId); $es->execute();
            $product = $es->get_result()->fetch_assoc();
        } else {
            $is = $conn->prepare("INSERT INTO products (name, description, price, original_price, category_id, image, stock, sizes, is_featured) VALUES (?,?,?,?,?,?,?,?,?)");
            $is->bind_param("ssddiissi", $name, $desc, $price, $origPrice, $catId, $image, $stock, $sizes, $featured);
            $is->execute();
            $success = 'Product added! <a href="products.php" style="text-decoration:underline">View all products</a>';
        }
    }
}

$categories = $conn->query("SELECT * FROM categories")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $editId ? 'Edit' : 'Add' ?> Product | StyleHub Admin</title>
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
  .form-input { background: var(--surface); border: 1px solid var(--border); color: var(--text); transition: all 0.2s; width: 100%; border-radius: 12px; padding: 12px 16px; font-size: 14px; }
  .form-input:focus { border-color: var(--accent); outline: none; }
  .form-input::placeholder { color: var(--muted); }
  label { font-size: 12px; font-weight: 600; color: var(--muted); display: block; margin-bottom: 6px; text-transform: uppercase; letter-spacing: 0.05em; }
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
  <div class="max-w-3xl">
    <div class="flex items-center gap-4 mb-8">
      <a href="products.php" class="p-2 rounded-xl hover:bg-white/5 transition-colors" style="color: var(--muted)">
        <span class="material-icons-round">arrow_back</span>
      </a>
      <div>
        <h1 class="serif text-3xl font-bold"><?= $editId ? 'Edit Product' : 'Add New Product' ?></h1>
        <p class="text-sm mt-1" style="color: var(--muted)"><?= $editId ? 'Update product details' : 'Fill in the details below' ?></p>
      </div>
    </div>

    <?php if ($error): ?>
      <div class="mb-6 p-4 rounded-xl flex items-center gap-2 text-sm" style="background: rgba(239,68,68,0.1); border: 1px solid rgba(239,68,68,0.3); color: #f87171">
        <span class="material-icons-round text-sm">error</span> <?= $error ?>
      </div>
    <?php endif; ?>
    <?php if ($success): ?>
      <div class="mb-6 p-4 rounded-xl flex items-center gap-2 text-sm" style="background: rgba(34,197,94,0.1); border: 1px solid rgba(34,197,94,0.3); color: #4ade80">
        <span class="material-icons-round text-sm">check_circle</span> <?= $success ?>
      </div>
    <?php endif; ?>

    <form method="POST" class="space-y-6">
      <!-- Grid: name + category -->
      <div class="grid md:grid-cols-2 gap-5">
        <div>
          <label>Product Name *</label>
          <input type="text" name="name" required placeholder="e.g. Premium Slim Fit Shirt" value="<?= sanitize($product['name'] ?? '') ?>" class="form-input">
        </div>
        <div>
          <label>Category</label>
          <select name="category_id" class="form-input" style="cursor:pointer">
            <option value="">Select Category</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= $cat['id'] ?>" <?= ($product['category_id'] ?? '') == $cat['id'] ? 'selected' : '' ?>><?= sanitize($cat['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <!-- Description -->
      <div>
        <label>Description</label>
        <textarea name="description" rows="3" placeholder="Brief product description..." class="form-input resize-none"><?= sanitize($product['description'] ?? '') ?></textarea>
      </div>

      <!-- Price row -->
      <div class="grid md:grid-cols-3 gap-5">
        <div>
          <label>Selling Price (₹) *</label>
          <input type="number" name="price" step="0.01" min="0" required placeholder="1299" value="<?= $product['price'] ?? '' ?>" class="form-input">
        </div>
        <div>
          <label>Original Price (₹)</label>
          <input type="number" name="original_price" step="0.01" min="0" placeholder="1999 (for strikethrough)" value="<?= $product['original_price'] ?? '' ?>" class="form-input">
        </div>
        <div>
          <label>Stock Quantity</label>
          <input type="number" name="stock" min="0" placeholder="50" value="<?= $product['stock'] ?? 0 ?>" class="form-input">
        </div>
      </div>

      <!-- Image -->
      <div>
        <label>Image URL</label>
        <input type="text" name="image" placeholder="https://images.unsplash.com/..." value="<?= sanitize($product['image'] ?? '') ?>" class="form-input" id="imageUrl" oninput="previewImg(this.value)">
        <div id="imgPreview" class="mt-3 <?= empty($product['image']) ? 'hidden' : '' ?>">
          <img id="previewEl" src="<?= sanitize($product['image'] ?? '') ?>" alt="Preview" class="w-32 h-32 object-cover rounded-xl border" style="border-color: var(--border)">
        </div>
      </div>

      <!-- Sizes -->
      <div>
        <label>Available Sizes (comma-separated)</label>
        <input type="text" name="sizes" placeholder="XS,S,M,L,XL,XXL" value="<?= sanitize($product['sizes'] ?? 'XS,S,M,L,XL,XXL') ?>" class="form-input">
      </div>

      <!-- Featured toggle -->
      <div class="flex items-center gap-3 p-4 rounded-xl" style="background: var(--surface); border: 1px solid var(--border)">
        <input type="checkbox" name="is_featured" id="featured" value="1" <?= ($product['is_featured'] ?? 0) ? 'checked' : '' ?> class="w-4 h-4 rounded" style="accent-color: var(--accent)">
        <div>
          <label for="featured" style="margin:0; cursor:pointer; font-size:14px; color: var(--text)">Mark as Featured</label>
          <p class="text-xs mt-0.5" style="color: var(--muted)">Featured products appear on the homepage</p>
        </div>
      </div>

      <!-- Submit -->
      <div class="flex gap-3">
        <button type="submit" class="px-8 py-4 rounded-xl text-base font-bold flex items-center gap-2" style="background: linear-gradient(135deg, #e8c97e, #c9a84c); color: #0c0c0e">
          <span class="material-icons-round"><?= $editId ? 'save' : 'add_circle' ?></span>
          <?= $editId ? 'Update Product' : 'Add Product' ?>
        </button>
        <a href="products.php" class="px-8 py-4 rounded-xl text-base font-medium border hover:border-[#e8c97e] hover:text-[#e8c97e] transition-all flex items-center" style="border-color: var(--border); color: var(--muted)">Cancel</a>
      </div>
    </form>
  </div>
</main>

<script>
function previewImg(url) {
  const preview = document.getElementById('imgPreview');
  const img = document.getElementById('previewEl');
  if (url) { img.src = url; preview.classList.remove('hidden'); }
  else { preview.classList.add('hidden'); }
}
</script>
</body>
</html>