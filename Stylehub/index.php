<?php require_once 'db.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>StyleHub — Wear Your Story</title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/icon?family=Material+Icons+Round" rel="stylesheet">
<style>
  * { font-family: 'DM Sans', sans-serif; }
  .serif { font-family: 'Playfair Display', serif; }
  :root {
    --bg: #0c0c0e;
    --surface: #141417;
    --card: #1a1a1e;
    --border: #2a2a30;
    --accent: #e8c97e;
    --accent2: #c9a84c;
    --text: #f0ede8;
    --muted: #7a7880;
  }
  body { background: var(--bg); color: var(--text); }

  /* Hero */
  .hero-section {
    background: linear-gradient(135deg, #0c0c0e 0%, #1a1510 40%, #0c0c0e 100%);
    position: relative;
    overflow: hidden;
  }
  .hero-section::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -20%;
    width: 800px;
    height: 800px;
    background: radial-gradient(circle, rgba(232,201,126,0.08) 0%, transparent 60%);
    pointer-events: none;
  }
  .hero-section::after {
    content: 'STYLE';
    position: absolute;
    right: -20px;
    top: 50%;
    transform: translateY(-50%) rotate(90deg);
    font-family: 'Playfair Display', serif;
    font-size: 180px;
    font-weight: 700;
    color: rgba(232,201,126,0.04);
    letter-spacing: 20px;
    pointer-events: none;
    white-space: nowrap;
  }

  /* Navbar */
  .navbar { background: rgba(12,12,14,0.95); backdrop-filter: blur(20px); border-bottom: 1px solid var(--border); }

  /* Buttons */
  .btn-gold {
    background: linear-gradient(135deg, #e8c97e, #c9a84c);
    color: #0c0c0e;
    font-weight: 600;
    transition: all 0.3s ease;
  }
  .btn-gold:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(232,201,126,0.3); }

  /* Product Card */
  .product-card {
    background: var(--card);
    border: 1px solid var(--border);
    transition: all 0.4s ease;
    overflow: hidden;
  }
  .product-card:hover {
    border-color: var(--accent);
    transform: translateY(-6px);
    box-shadow: 0 20px 40px rgba(0,0,0,0.4);
  }
  .product-card:hover .card-overlay { opacity: 1; }
  .card-overlay {
    opacity: 0;
    transition: opacity 0.3s ease;
    background: linear-gradient(to top, rgba(12,12,14,0.95), transparent);
  }
  .product-img { transition: transform 0.5s ease; }
  .product-card:hover .product-img { transform: scale(1.06); }

  /* Category cards */
  .cat-card {
    position: relative;
    overflow: hidden;
    transition: all 0.3s ease;
  }
  .cat-card::after {
    content: '';
    position: absolute;
    inset: 0;
    background: linear-gradient(to top, rgba(0,0,0,0.7) 0%, rgba(0,0,0,0.1) 50%);
    transition: all 0.3s ease;
  }
  .cat-card:hover::after { background: linear-gradient(to top, rgba(0,0,0,0.85) 0%, rgba(0,0,0,0.2) 60%); }
  .cat-card:hover .cat-img { transform: scale(1.08); }
  .cat-img { transition: transform 0.5s ease; width: 100%; height: 100%; object-fit: cover; }
  .cat-text { position: relative; z-index: 10; }

  /* Search */
  .search-input {
    background: var(--surface);
    border: 1px solid var(--border);
    color: var(--text);
    transition: all 0.3s ease;
  }
  .search-input:focus { border-color: var(--accent); outline: none; box-shadow: 0 0 0 3px rgba(232,201,126,0.1); }
  .search-input::placeholder { color: var(--muted); }

  /* Badge */
  .badge-sale {
    background: linear-gradient(135deg, #e8c97e, #c9a84c);
    color: #0c0c0e;
  }

  /* Marquee */
  .marquee-track {
    display: flex;
    gap: 3rem;
    animation: marquee 20s linear infinite;
    width: max-content;
  }
  @keyframes marquee {
    0% { transform: translateX(0); }
    100% { transform: translateX(-50%); }
  }

  /* Fade in */
  @keyframes fadeUp {
    from { opacity: 0; transform: translateY(30px); }
    to { opacity: 1; transform: translateY(0); }
  }
  .fade-up { animation: fadeUp 0.8s ease forwards; }
  .delay-1 { animation-delay: 0.1s; }
  .delay-2 { animation-delay: 0.2s; }
  .delay-3 { animation-delay: 0.3s; }
  .delay-4 { animation-delay: 0.4s; }
  .delay-5 { animation-delay: 0.5s; }

  /* Scrollbar */
  ::-webkit-scrollbar { width: 6px; }
  ::-webkit-scrollbar-track { background: var(--bg); }
  ::-webkit-scrollbar-thumb { background: var(--border); border-radius: 3px; }

  /* ── My Orders ── */
  .order-row {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: 16px;
    transition: border-color 0.3s ease, box-shadow 0.3s ease;
  }
  .order-row:hover {
    border-color: var(--accent);
    box-shadow: 0 8px 28px rgba(0,0,0,0.35);
  }
  .status-pill {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    font-size: 0.7rem;
    font-weight: 700;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    padding: 4px 12px;
    border-radius: 999px;
  }
  .status-delivered  { background: rgba(52,211,153,0.12); color: #34d399; }
  .status-shipped    { background: rgba(96,165,250,0.12); color: #60a5fa; }
  .status-processing { background: rgba(232,201,126,0.14); color: #e8c97e; }
  .status-cancelled  { background: rgba(248,113,113,0.12); color: #f87171; }
  .status-dot {
    width: 6px; height: 6px; border-radius: 50%;
    background: currentColor;
    display: inline-block;
  }
  .order-thumb {
    width: 58px; height: 58px;
    object-fit: cover;
    border-radius: 10px;
    border: 1px solid var(--border);
    flex-shrink: 0;
  }
  .order-thumb-placeholder {
    width: 58px; height: 58px;
    border-radius: 10px;
    border: 1px solid var(--border);
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    background: var(--surface);
  }
  .track-btn {
    font-size: 0.75rem;
    font-weight: 600;
    color: var(--accent);
    border: 1px solid rgba(232,201,126,0.3);
    border-radius: 999px;
    padding: 5px 14px;
    transition: all 0.25s;
    text-decoration: none;
    white-space: nowrap;
  }
  .track-btn:hover {
    background: rgba(232,201,126,0.1);
    border-color: var(--accent);
  }
  .orders-empty {
    border: 1px dashed var(--border);
    border-radius: 20px;
    padding: 4rem 2rem;
    text-align: center;
  }
</style>
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar fixed top-0 left-0 right-0 z-50">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="flex items-center justify-between h-16">

      <!-- Logo -->
      <a href="index.php" class="flex items-center gap-2">
        <span class="serif text-2xl font-bold" style="color: var(--accent)">StyleHub</span>
      </a>

      <!-- Desktop Nav -->
      <div class="hidden md:flex items-center gap-6">
        <a href="products.php?cat=men" class="text-sm font-medium hover:text-[#e8c97e] transition-colors" style="color: var(--muted)">Men</a>
        <a href="products.php?cat=women" class="text-sm font-medium hover:text-[#e8c97e] transition-colors" style="color: var(--muted)">Women</a>
        <a href="products.php?cat=kids" class="text-sm font-medium hover:text-[#e8c97e] transition-colors" style="color: var(--muted)">Kids</a>
        <a href="products.php" class="text-sm font-medium hover:text-[#e8c97e] transition-colors" style="color: var(--muted)">All</a>
      </div>

      <!-- Search Bar -->
      <form action="products.php" method="GET" class="hidden md:flex items-center gap-2">
        <div class="relative">
          <input type="text" name="q" placeholder="Search clothes..." class="search-input rounded-full px-4 py-2 pl-10 text-sm w-56">
          <span class="material-icons-round absolute left-3 top-1/2 -translate-y-1/2 text-sm" style="color: var(--muted); font-size: 18px;">search</span>
        </div>
      </form>

      <!-- Right Actions -->
<div class="flex items-center gap-3">
  <?php if (isLoggedIn()): ?>
    <?php if (isAdmin()): ?>
      <a href="admin/index.php" class="text-xs font-semibold px-3 py-1.5 rounded-full border border-[#e8c97e] text-[#e8c97e] hover:bg-[#e8c97e] hover:text-black transition-all">Admin</a>
    <?php endif; ?>

    <!-- My Orders Icon -->
    <a href="orders.php" class="relative p-2 rounded-full hover:bg-white/5 transition-colors group" title="My Orders">
      <span class="material-icons-round" style="color: var(--accent); font-size: 22px;">receipt_long</span>
      <span class="absolute -bottom-6 left-1/2 -translate-x-1/2 text-xs font-medium whitespace-nowrap opacity-0 group-hover:opacity-100 transition-opacity pointer-events-none" style="color: var(--accent)">My Orders</span>
    </a>

    <a href="logout.php" class="text-sm" style="color: var(--muted)">Logout</a>
  <?php else: ?>
    <a href="login.php" class="text-sm font-medium hover:text-[#e8c97e] transition-colors" style="color: var(--muted)">Login</a>
  <?php endif; ?>

  <a href="cart.php" class="relative p-2 rounded-full hover:bg-white/5 transition-colors">
    <span class="material-icons-round" style="color: var(--accent); font-size: 22px;">shopping_bag</span>
    <?php if (cartCount() > 0): ?>
      <span class="absolute -top-1 -right-1 w-5 h-5 rounded-full text-xs flex items-center justify-center font-bold" style="background: var(--accent); color: #0c0c0e;"><?= cartCount() ?></span>
    <?php endif; ?>
  </a>

  <!-- Mobile Menu Button -->
  <button class="md:hidden p-2" onclick="document.getElementById('mobileMenu').classList.toggle('hidden')">
    <span class="material-icons-round" style="color: var(--accent)">menu</span>
  </button>
</div>
        <!-- Mobile Menu Button -->
        <button class="md:hidden p-2" onclick="document.getElementById('mobileMenu').classList.toggle('hidden')">
          <span class="material-icons-round" style="color: var(--accent)">menu</span>
        </button>
      </div>
    </div>

    <!-- Mobile Menu -->
    <div id="mobileMenu" class="hidden md:hidden pb-4 border-t border-[#2a2a30] mt-2 pt-4 space-y-2">
      <form action="products.php" method="GET" class="flex items-center gap-2 mb-3">
        <div class="relative flex-1">
          <input type="text" name="q" placeholder="Search..." class="search-input rounded-full px-4 py-2 pl-10 text-sm w-full">
          <span class="material-icons-round absolute left-3 top-1/2 -translate-y-1/2" style="color: var(--muted); font-size: 18px;">search</span>
        </div>
        <button type="submit" class="btn-gold px-4 py-2 rounded-full text-sm">Go</button>
      </form>
      <a href="products.php?cat=men" class="block py-2 text-sm" style="color: var(--muted)">Men</a>
      <a href="products.php?cat=women" class="block py-2 text-sm" style="color: var(--muted)">Women</a>
      <a href="products.php?cat=kids" class="block py-2 text-sm" style="color: var(--muted)">Kids</a>
      <a href="products.php" class="block py-2 text-sm" style="color: var(--muted)">All Products</a>
    </div>
  </div>
</nav>

<!-- HERO SECTION -->
<section class="hero-section min-h-screen flex items-center pt-16">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 w-full py-24">
    <div class="grid lg:grid-cols-2 gap-16 items-center">
      <div class="space-y-8">
        <div class="fade-up delay-1">
          <span class="text-xs font-semibold tracking-widest uppercase px-3 py-1.5 rounded-full border" style="border-color: var(--accent); color: var(--accent)">New Season 2025</span>
        </div>
        <h1 class="serif text-6xl md:text-7xl lg:text-8xl font-bold leading-tight fade-up delay-2">
          Wear<br>
          <span style="color: var(--accent)">Your</span><br>
          <em>Story</em>
        </h1>
        <p class="text-lg leading-relaxed max-w-md fade-up delay-3" style="color: var(--muted)">
          Premium clothing crafted for those who believe fashion is more than fabric — it's an identity.
        </p>
        <div class="flex flex-wrap gap-4 fade-up delay-4">
          <a href="products.php" class="btn-gold px-8 py-4 rounded-full text-base inline-flex items-center gap-2">
            Shop Now <span class="material-icons-round text-base">arrow_forward</span>
          </a>
          <a href="products.php?cat=men" class="px-8 py-4 rounded-full border text-base inline-flex items-center gap-2 hover:border-[#e8c97e] transition-all" style="border-color: var(--border); color: var(--text)">
            Men's Edit
          </a>
        </div>
        <div class="flex gap-10 fade-up delay-5">
          <div>
            <p class="text-3xl font-bold" style="color: var(--accent)">500+</p>
            <p class="text-xs" style="color: var(--muted)">Styles</p>
          </div>
          <div>
            <p class="text-3xl font-bold" style="color: var(--accent)">3</p>
            <p class="text-xs" style="color: var(--muted)">Collections</p>
          </div>
          <div>
            <p class="text-3xl font-bold" style="color: var(--accent)">10k+</p>
            <p class="text-xs" style="color: var(--muted)">Happy Customers</p>
          </div>
        </div>
      </div>

      <!-- Hero Image Grid -->
      <div class="hidden lg:grid grid-cols-2 gap-4 h-[600px] fade-up delay-3">
        <div class="space-y-4">
          <div class="h-72 rounded-2xl overflow-hidden cat-card">
            <img src="https://images.unsplash.com/photo-1483985988355-763728e1935b?w=400" alt="Fashion" class="cat-img">
          </div>
          <div class="h-44 rounded-2xl overflow-hidden cat-card">
            <img src="https://images.unsplash.com/photo-1515886657613-9f3515b0c78f?w=400" alt="Fashion" class="cat-img">
          </div>
        </div>
        <div class="space-y-4 mt-12">
          <div class="h-44 rounded-2xl overflow-hidden cat-card">
            <img src="https://images.unsplash.com/photo-1520975916090-3105956dac38?w=400" alt="Fashion" class="cat-img">
          </div>
          <div class="h-72 rounded-2xl overflow-hidden cat-card">
            <img src="https://images.unsplash.com/photo-1469334031218-e382a71b716b?w=400" alt="Fashion" class="cat-img">
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- MARQUEE STRIP -->
<div class="overflow-hidden py-4 border-y" style="border-color: var(--border); background: var(--surface)">
  <div class="marquee-track" style="color: var(--muted)">
    <?php $items = ['Premium Quality', '•', 'Free Shipping ₹999+', '•', 'Easy Returns', '•', 'New Arrivals Weekly', '•', 'Authentic Fabrics', '•', 'Premium Quality', '•', 'Free Shipping ₹999+', '•', 'Easy Returns', '•', 'New Arrivals Weekly', '•', 'Authentic Fabrics', '•']; foreach($items as $item): ?>
      <span class="text-sm font-medium tracking-widest uppercase whitespace-nowrap"
        <?= $item === '•' ? 'style="color: #e8c97e"' : '' ?>><?= $item ?></span>
    <?php endforeach; ?>
  </div>
</div>

<!-- CATEGORY SECTION -->
<section class="py-24 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
  <div class="text-center mb-14">
    <p class="text-xs tracking-widest uppercase mb-3" style="color: var(--accent)">Browse by</p>
    <h2 class="serif text-4xl md:text-5xl font-bold">Shop Collections</h2>
  </div>
  <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
    <?php
    $cats = [
      ['slug' => 'men',   'name' => 'Men',   'sub' => 'Shirts, Jackets, Pants & More',
        'img' => 'https://images.unsplash.com/photo-1490114538077-0a7f8cb49891?w=600'],
      ['slug' => 'women', 'name' => 'Women', 'sub' => 'Dresses, Blazers, Tops & More',
        'img' => 'https://images.unsplash.com/photo-1469334031218-e382a71b716b?w=600'],
      ['slug' => 'kids',  'name' => 'Kids',  'sub' => 'Hoodies, Frocks, Overalls & More',
        'img' => 'https://images.unsplash.com/photo-1519238263530-99bdd11df2ea?w=600'],
    ];
    foreach ($cats as $cat):
    ?>
    <a href="products.php?cat=<?= $cat['slug'] ?>" class="cat-card rounded-2xl overflow-hidden block" style="height: 420px;">
      <img src="<?= $cat['img'] ?>" alt="<?= $cat['name'] ?>" class="cat-img absolute inset-0">
      <div class="absolute inset-0" style="z-index:5; background: linear-gradient(to top, rgba(0,0,0,0.8) 0%, rgba(0,0,0,0.1) 60%);"></div>
      <div class="cat-text absolute bottom-0 left-0 right-0 p-8">
        <p class="text-xs font-semibold tracking-widest uppercase mb-1" style="color: var(--accent)"><?= $cat['sub'] ?></p>
        <h3 class="serif text-4xl font-bold text-white mb-3"><?= $cat['name'] ?></h3>
        <span class="inline-flex items-center gap-1 text-sm font-medium" style="color: var(--accent)">
          Shop Now <span class="material-icons-round text-base">arrow_forward</span>
        </span>
      </div>
    </a>
    <?php endforeach; ?>
  </div>
</section>

<!-- FEATURED PRODUCTS -->
<section class="py-24" style="background: var(--surface)">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="flex items-end justify-between mb-14">
      <div>
        <p class="text-xs tracking-widest uppercase mb-3" style="color: var(--accent)">Handpicked for you</p>
        <h2 class="serif text-4xl md:text-5xl font-bold">Featured Pieces</h2>
      </div>
      <a href="products.php" class="hidden md:inline-flex items-center gap-2 text-sm font-medium hover:text-[#e8c97e] transition-colors" style="color: var(--muted)">
        View All <span class="material-icons-round text-base">arrow_forward</span>
      </a>
    </div>

    <?php
    $stmt = $conn->prepare("SELECT p.*, c.name as cat_name, c.slug as cat_slug FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.is_featured = 1 LIMIT 8");
    $stmt->execute();
    $featured = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    ?>
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-5">
      <?php foreach ($featured as $p): ?>
      <a href="product.php?id=<?= $p['id'] ?>" class="product-card rounded-2xl group">
        <div class="relative overflow-hidden" style="height: 280px;">
          <img src="<?= sanitize($p['image']) ?>" alt="<?= sanitize($p['name']) ?>" class="product-img w-full h-full object-cover">
          <div class="card-overlay absolute inset-0 flex items-end p-4">
            <span class="text-xs font-semibold tracking-wider uppercase" style="color: var(--accent)"><?= sanitize($p['cat_name']) ?></span>
          </div>
          <?php if ($p['original_price'] && $p['original_price'] > $p['price']): ?>
            <span class="badge-sale absolute top-3 left-3 text-xs font-bold px-2 py-1 rounded-full">
              <?= round((1 - $p['price']/$p['original_price'])*100) ?>% OFF
            </span>
          <?php endif; ?>
        </div>
        <div class="p-4">
          <h3 class="font-medium text-sm mb-2 line-clamp-1" style="color: var(--text)"><?= sanitize($p['name']) ?></h3>
          <div class="flex items-center gap-2">
            <span class="font-bold" style="color: var(--accent)"><?= formatPrice($p['price']) ?></span>
            <?php if ($p['original_price'] && $p['original_price'] > $p['price']): ?>
              <span class="text-xs line-through" style="color: var(--muted)"><?= formatPrice($p['original_price']) ?></span>
            <?php endif; ?>
          </div>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- BANNER STRIP -->
<section class="py-24 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
  <div class="grid md:grid-cols-3 gap-6">
    <?php
    $perks = [
      ['icon' => 'local_shipping', 'title' => 'Free Shipping', 'desc' => 'On orders above ₹999'],
      ['icon' => 'autorenew', 'title' => 'Easy Returns', 'desc' => '30-day hassle-free returns'],
      ['icon' => 'verified', 'title' => 'Authentic Quality', 'desc' => '100% genuine products'],
    ];
    foreach ($perks as $p):
    ?>
    <div class="flex items-center gap-5 p-6 rounded-2xl" style="background: var(--card); border: 1px solid var(--border)">
      <div class="w-12 h-12 rounded-xl flex items-center justify-center flex-shrink-0" style="background: rgba(232,201,126,0.12)">
        <span class="material-icons-round" style="color: var(--accent); font-size: 24px;"><?= $p['icon'] ?></span>
      </div>
      <div>
        <h4 class="font-semibold text-sm"><?= $p['title'] ?></h4>
        <p class="text-xs mt-0.5" style="color: var(--muted)"><?= $p['desc'] ?></p>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- FOOTER -->
<footer class="border-t py-12" style="border-color: var(--border); background: var(--surface)">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="grid md:grid-cols-4 gap-8 mb-12">
      <div>
        <span class="serif text-2xl font-bold" style="color: var(--accent)">StyleHub</span>
        <p class="text-sm mt-3 leading-relaxed" style="color: var(--muted)">Premium fashion for every story. Wear what you feel.</p>
      </div>
      <div>
        <h4 class="font-semibold text-sm mb-4">Collections</h4>
        <ul class="space-y-2">
          <?php foreach (['men','women','kids'] as $c): ?>
            <li><a href="products.php?cat=<?= $c ?>" class="text-sm capitalize hover:text-[#e8c97e] transition-colors" style="color: var(--muted)"><?= ucfirst($c) ?></a></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <div>
        <h4 class="font-semibold text-sm mb-4">Support</h4>
        <ul class="space-y-2">
          <?php foreach (['FAQ','Shipping Policy','Returns','Contact Us'] as $l): ?>
            <li><a href="#" class="text-sm hover:text-[#e8c97e] transition-colors" style="color: var(--muted)"><?= $l ?></a></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <div>
        <h4 class="font-semibold text-sm mb-4">Account</h4>
        <ul class="space-y-2">
          <li><a href="login.php" class="text-sm hover:text-[#e8c97e] transition-colors" style="color: var(--muted)">Login / Register</a></li>
          <li><a href="cart.php" class="text-sm hover:text-[#e8c97e] transition-colors" style="color: var(--muted)">My Cart</a></li>
          <?php if (isAdmin()): ?>
            <li><a href="admin/index.php" class="text-sm hover:text-[#e8c97e] transition-colors" style="color: var(--muted)">Admin Panel</a></li>
          <?php endif; ?>
        </ul>
      </div>
    </div>
    <div class="pt-8 border-t flex flex-col md:flex-row justify-between items-center gap-4" style="border-color: var(--border)">
      <p class="text-xs" style="color: var(--muted)">© <?= date('Y') ?> StyleHub. All rights reserved.</p>
      <p class="text-xs" style="color: var(--muted)">Crafted with ♥ for fashion lovers</p>
    </div>
  </div>
</footer>

</body>
</html>