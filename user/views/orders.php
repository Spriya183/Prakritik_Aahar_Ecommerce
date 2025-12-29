<?php
require_once '../../common/db.php';
session_start();
$active_menu = 'orders';
if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}
$user_id = $_SESSION['user']['id'];
// Fetch all orders for this user, with address info
$stmt = $pdo->prepare('SELECT o.*, a.country, a.district, a.city, a.zip, a.address_line FROM orders o LEFT JOIN address a ON o.address_id = a.id WHERE o.user_id = ? ORDER BY o.created_at DESC');
$stmt->execute([$user_id]);
$orders = $stmt->fetchAll();
// Pre-fetch all order_list items for these orders (indexed by order_id UUID)
$order_uuids = array_column($orders, 'order_id');
$order_lists = [];
if ($order_uuids) {
    $in = implode(',', array_fill(0, count($order_uuids), '?'));
    $stmt2 = $pdo->prepare("SELECT ol.*, p.name, p.image FROM order_list ol LEFT JOIN products p ON ol.product_id = p.id WHERE ol.order_id IN ($in)");
    $stmt2->execute($order_uuids);
    foreach ($stmt2->fetchAll() as $row) {
        $order_lists[$row['order_id']][] = $row;
    }
}
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orders | Organic Food Shop Nepal</title>
    <link href="https://fonts.googleapis.com/css?family=Lato:400,700|Merriweather:400,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/style.css">
    <style>
        body { background: #FFF8E1; margin: 0; font-family: 'Lato', 'Merriweather', Arial, sans-serif; }
        .orders-container { max-width: 900px; margin: 2.5rem auto; background: #fff; border-radius: 10px; box-shadow: 0 2px 8px #0001; padding: 2rem; }
        h2 { color: #4CAF50; font-family: 'Merriweather', serif; }
        .order-card { background: #f9fbe7; border-radius: 10px; box-shadow: 0 2px 8px #0001; margin-bottom: 2rem; padding: 1.5rem 2rem; position: relative; }
        .order-header { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; margin-bottom: 1.2em; }
        .order-info { font-size: 1.08em; color: #333; }
        .order-label { color: #795548; font-weight: bold; margin-right: 0.5em; }
        .order-status { font-weight: bold; color: #388E3C; }
        .order-payment { font-weight: bold; color: #795548; }
        .order-address { background: #fff; border-radius: 8px; padding: 0.7em 1em; margin: 1em 0; color: #388E3C; font-size: 1em; }
        .view-btn { background:#4CAF50; color:#FFF8E1; border:none; border-radius:6px; padding:0.5em 1.5em; font-size:1em; font-weight:bold; cursor:pointer; transition:background 0.2s; margin-bottom: 0.7em; }
        .view-btn:hover { background:#388E3C; }
        .order-products { display:none; background:#fff; border-radius:8px; margin:0.5em 0 0 0; padding:1em 1.5em; box-shadow:0 2px 8px #0001; }
        .order-products.active { display:block; }
        .product-img { width:40px; height:30px; object-fit:cover; border-radius:4px; margin-right:0.7em; }
        .empty-orders { color: #795548; text-align: center; margin: 2rem 0; }
        @media (max-width: 700px) { .orders-container { padding: 0.5rem; } .order-card { padding: 1rem 0.5rem; } }
        .pay-btn {
            background: #E53935;
            color: #FFF8E1;
            border: none;
            border-radius: 6px;
            padding: 0.5em 1.5em;
            font-size: 1em;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            margin-bottom: 0.7em;
            transition: background 0.2s;
        }
        .pay-btn:hover {
            background: #B71C1C;
        }
    </style>
</head>
<body>
<?php include __DIR__ . '/partials/navbar.php'; ?>
<div class="orders-container">
    <h2>Your Orders</h2>
    <?php if ($orders): ?>
        <?php foreach ($orders as $order): ?>
        <section class="order-card">
            <div class="order-header">
                <div class="order-info">
                    <span class="order-label">Order #:</span> <?= htmlspecialchars($order['order_id']) ?><br>
                    <span class="order-label">Date:</span> <?= htmlspecialchars(date('Y-m-d H:i', strtotime($order['created_at']))) ?><br>
                    <span class="order-label">Status:</span> <span class="order-status"><?= htmlspecialchars($order['status']) ?></span><br>
                    <span class="order-label">Payment Status:</span> <span class="order-payment"><?= htmlspecialchars($order['payment_status']) ?></span><br>
                    <span class="order-label">Payment Method:</span> <?= htmlspecialchars($order['payment_method']) ?><br>
                    <span class="order-label">Total:</span> रु <?= number_format($order['total_amount'],2) ?>
                </div>
            </div>
            <div class="order-address">
                <span class="order-label">Delivery Address:</span><br>
                <?= htmlspecialchars($order['country'] . ', ' . $order['district'] . ', ' . $order['city'] . ', ' . $order['address_line'] . ' ' . $order['zip']) ?>
            </div>
            <?php if (strtolower($order['payment_status']) === 'pending' && strtolower($order['payment_method']) !== 'cod'): ?>
                <a href="payment.php?order_id=<?= urlencode($order['order_id']) ?>" class="pay-btn">Pay Now</a>
            <?php endif; ?>
            <button class="view-btn" onclick="toggleProducts('order-<?= $order['order_id'] ?>')">View Products</button>
            <div id="order-<?= $order['order_id'] ?>" class="order-products">
                <?php if (!empty($order_lists[$order['order_id']])): ?>
                <table style="width:100%;margin:0;">
                    <tr><th>Product</th><th>Name</th><th>Quantity</th><th>Price</th><th>Subtotal</th></tr>
                    <?php foreach ($order_lists[$order['order_id']] as $prod): ?>
                    <tr>
                        <td><img src="<?= $prod['image'] ? '../../uploads/' . htmlspecialchars($prod['image']) : '../../assets/images/placeholder.png' ?>" class="product-img"></td>
                        <td><?= htmlspecialchars($prod['name']) ?></td>
                        <td><?= $prod['quantity'] ?></td>
                        <td>रु <?= number_format($prod['price'],2) ?></td>
                        <td>रु <?= number_format($prod['price'] * $prod['quantity'],2) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </table>
                <?php else: ?>
                <div style="color:#795548;">No products found for this order.</div>
                <?php endif; ?>
            </div>
        </section>
        <?php endforeach; ?>
    <?php else: ?>
    <div class="empty-orders">You have no orders yet.</div>
    <?php endif; ?>
</div>
<script>
let lastOpen = null;
function toggleProducts(id) {
    if (lastOpen && lastOpen !== id) {
        var prev = document.getElementById(lastOpen);
        if (prev) prev.classList.remove('active');
    }
    var row = document.getElementById(id);
    if (row) {
        row.classList.toggle('active');
        if (row.classList.contains('active')) lastOpen = id;
        else lastOpen = null;
    }
}
</script>
</body>
</html> 