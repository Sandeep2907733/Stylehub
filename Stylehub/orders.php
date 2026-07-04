<?php
require_once 'db.php';

// Redirect if not logged in
if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$uid = $_SESSION['user_id'] ?? 0;

// Pagination
$perPage = 8;
$page    = max(1, (int)($_GET['page'] ?? 1));
$offset  = ($page - 1) * $perPage;

// Status filter
$filterStatus = $_GET['status'] ?? '';
$allowedStatuses = ['processing', 'shipped', 'delivered', 'cancelled'];

$statusWhere = '';
$bindTypes   = 'i';
$bindVals    = [$uid];

if ($filterStatus && in_array($filterStatus, $allowedStatuses)) {
    $statusWhere = "AND o.status = ?";
    $bindTypes  .= 's';
    $bindVals[]  = $filterStatus;
}

// Count
$countStmt = $conn->prepare("
    SELECT COUNT(*)
    FROM orders o
    WHERE o.user_id = ? $statusWhere
");

$countStmt->bind_param($bindTypes, ...$bindVals);
$countStmt->execute();

$totalOrders = $countStmt->get_result()->fetch_row()[0];
$totalPages  = ceil($totalOrders / $perPage);

// Orders
$bindTypes .= 'ii';
$bindVals[] = $perPage;
$bindVals[] = $offset;

$oStmt = $conn->prepare("
    SELECT 
        o.id,
        o.name,
        o.email,
        o.phone,
        o.address,
        o.total,
        o.status,
        o.created_at,
        COUNT(oi.id) AS item_count
    FROM orders o
    LEFT JOIN order_items oi ON oi.order_id = o.id
    WHERE o.user_id = ? $statusWhere
    GROUP BY o.id
    ORDER BY o.created_at DESC
    LIMIT ? OFFSET ?
");

$oStmt->bind_param($bindTypes, ...$bindVals);
$oStmt->execute();

$orders = $oStmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Product details
$orderProducts = [];

foreach ($orders as $ord) {

    $pStmt = $conn->prepare("
        SELECT 
            p.image,
            p.name,
            oi.quantity,
            oi.price
        FROM order_items oi
        JOIN products p ON p.id = oi.product_id
        WHERE oi.order_id = ?
    ");

    $pStmt->bind_param('i', $ord['id']);
    $pStmt->execute();

    $orderProducts[$ord['id']] =
        $pStmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Status styles
$statusMeta = [
    'delivered' => [
        'cls'   => 'status-delivered',
        'label' => 'Delivered'
    ],

    'shipped' => [
        'cls'   => 'status-shipped',
        'label' => 'Shipped'
    ],

    'processing' => [
        'cls'   => 'status-processing',
        'label' => 'Processing'
    ],

    'cancelled' => [
        'cls'   => 'status-cancelled',
        'label' => 'Cancelled'
    ],
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>My Orders</title>

<script src="https://cdn.tailwindcss.com"></script>

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;700&display=swap" rel="stylesheet">

<style>

*{
    font-family:'DM Sans',sans-serif;
}

:root{
    --bg:#0c0c0e;
    --surface:#141417;
    --card:#1a1a1e;
    --border:#2a2a30;
    --accent:#e8c97e;
    --text:#f0ede8;
    --muted:#7a7880;
}

body{
    background:var(--bg);
    color:var(--text);
}

.order-card{
    background:var(--card);
    border:1px solid var(--border);
    border-radius:24px;
    transition:0.3s;
}

.order-card:hover{
    border-color:var(--accent);
    transform:translateY(-3px);
}

.status-pill{
    padding:4px 12px;
    border-radius:999px;
    font-size:11px;
    font-weight:700;
    text-transform:uppercase;
}

.status-delivered{
    background:rgba(52,211,153,0.15);
    color:#34d399;
}

.status-shipped{
    background:rgba(96,165,250,0.15);
    color:#60a5fa;
}

.status-processing{
    background:rgba(232,201,126,0.15);
    color:#e8c97e;
}

.status-cancelled{
    background:rgba(248,113,113,0.15);
    color:#f87171;
}

.product-box{
    background:var(--surface);
    border:1px solid var(--border);
}

</style>
</head>

<body>

<div class="max-w-6xl mx-auto px-4 py-10">

    <h1 class="text-4xl font-bold mb-10">
        My Orders
    </h1>

    <?php if(empty($orders)): ?>

        <div class="text-center py-20 border rounded-3xl"
             style="border-color: var(--border)">

            <h2 class="text-2xl font-bold mb-3">
                No Orders Found
            </h2>

            <a href="products.php"
               class="inline-block mt-4 px-6 py-3 rounded-full font-semibold"
               style="background: var(--accent); color:#000">

               Shop Now

            </a>

        </div>

    <?php else: ?>

        <div class="space-y-6">

        <?php foreach($orders as $order):

            $raw  = strtolower($order['status']);
            $meta = $statusMeta[$raw] ?? $statusMeta['processing'];

        ?>

        <div class="order-card p-6">

            <!-- TOP -->
            <div class="flex flex-col lg:flex-row lg:items-start gap-6">

                <!-- LEFT -->
                <div class="flex-1">

                    <div class="flex flex-wrap items-center gap-3 mb-3">

                        <h2 class="text-xl font-bold">
                            Order #<?= str_pad($order['id'],5,'0',STR_PAD_LEFT) ?>
                        </h2>

                        <span class="status-pill <?= $meta['cls'] ?>">
                            <?= $meta['label'] ?>
                        </span>

                    </div>

                    <div class="grid md:grid-cols-2 gap-6 mt-6">

                        <!-- Customer -->
                        <div>

                            <h3 class="text-sm uppercase tracking-wider mb-3"
                                style="color: var(--muted)">

                                Customer Details

                            </h3>

                            <div class="space-y-2 text-sm">

                                <p>
                                    <span style="color: var(--muted)">Name:</span>
                                    <?= sanitize($order['name']) ?>
                                </p>

                                <p>
                                    <span style="color: var(--muted)">Email:</span>
                                    <?= sanitize($order['email']) ?>
                                </p>

                                <p>
                                    <span style="color: var(--muted)">Phone:</span>
                                    <?= sanitize($order['phone']) ?>
                                </p>

                            </div>

                        </div>

                        <!-- Shipping -->
                        <div>

                            <h3 class="text-sm uppercase tracking-wider mb-3"
                                style="color: var(--muted)">

                                Shipping & Payment

                            </h3>

                            <div class="space-y-2 text-sm">

                                <p>
                                    <span style="color: var(--muted)">Address:</span>
                                    <?= sanitize($order['address']) ?>
                                </p>

                            </div>

                        </div>

                    </div>

                </div>

                <!-- RIGHT -->
                <div class="lg:text-right">

                    <p class="text-3xl font-bold"
                       style="color: var(--accent)">

                       <?= formatPrice($order['total']) ?>

                    </p>

                    <p class="text-sm mt-2"
                       style="color: var(--muted)">

                       <?= $order['item_count'] ?> item(s)

                    </p>

                    <p class="text-sm mt-1"
                       style="color: var(--muted)">

                       <?= date('d M Y', strtotime($order['created_at'])) ?>

                    </p>

                </div>

            </div>

            <!-- PRODUCTS -->
            <div class="mt-8">

                <h3 class="text-sm uppercase tracking-wider mb-4"
                    style="color: var(--muted)">

                    Ordered Products

                </h3>

                <div class="space-y-4">

                <?php foreach($orderProducts[$order['id']] as $prod): ?>

                    <div class="product-box rounded-2xl p-4 flex gap-4 items-center">

                        <img
                            src="<?= sanitize($prod['image']) ?>"
                            alt="<?= sanitize($prod['name']) ?>"
                            class="w-20 h-20 object-cover rounded-xl"
                        >

                        <div class="flex-1 min-w-0">

                            <h4 class="font-semibold text-lg">
                                <?= sanitize($prod['name']) ?>
                            </h4>

                            <p class="text-sm mt-1"
                               style="color: var(--muted)">

                               Quantity:
                               <?= $prod['quantity'] ?>

                            </p>

                        </div>

                        <div class="text-right">

                            <p class="font-bold text-lg"
                               style="color: var(--accent)">

                               <?= formatPrice($prod['price']) ?>

                            </p>

                        </div>

                    </div>

                <?php endforeach; ?>

                </div>

            </div>

        </div>

        <?php endforeach; ?>

        </div>

    <?php endif; ?>

</div>

</body>
</html>