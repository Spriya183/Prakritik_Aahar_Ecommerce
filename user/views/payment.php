<?php
require_once '../../common/db.php';
session_start();
if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}
$order_id = $_GET['order_id'] ?? '';
if (!$order_id) {
    echo '<div style="color:red;text-align:center;margin-top:2em;">Invalid order.</div>';
    exit;
}
$stmt = $pdo->prepare('SELECT o.*, a.country, a.district, a.city, a.zip, a.address_line FROM orders o LEFT JOIN address a ON o.address_id = a.id WHERE o.order_id=? AND o.user_id=?');
$stmt->execute([$order_id, $_SESSION['user']['id']]);
$order = $stmt->fetch();
if (!$order) {
    echo '<div style="color:red;text-align:center;margin-top:2em;">Order not found.</div>';
    exit;
}

// Ensure payment table exists
$pdo->exec("CREATE TABLE IF NOT EXISTS payment (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id VARCHAR(32) NOT NULL,
    user_id INT NOT NULL,
    method ENUM('COD','eSewa') NOT NULL,
    status ENUM('Pending','Paid','Failed') NOT NULL DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_order (order_id),
    FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;");

// Handle payment form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['payment_method'])) {
    $method = $_POST['payment_method'];
    if ($method === 'COD') {
        // Check if payment already exists for this order
        $exists = $pdo->prepare("SELECT id FROM payment WHERE order_id=?");
        $exists->execute([$order_id]);
        if (!$exists->fetch()) {
            // Insert payment record
            $pdo->prepare("INSERT INTO payment (order_id, user_id, method, status) VALUES (?, ?, ?, 'Pending')")
                ->execute([$order_id, $_SESSION['user']['id'], 'COD']);
        }
        // Set status to 'Processing' (valid value), payment_status to 'Pending', payment_method to 'COD'
        $update = $pdo->prepare("UPDATE orders SET payment_method='COD', payment_status='Pending', status='Processing' WHERE order_id=? AND user_id=?");
        $update->execute([$order_id, $_SESSION['user']['id']]);
        echo '<div style="color:green;text-align:center;margin-top:2em;">Order placed with Cash on Delivery. Please wait for confirmation.</div>';
        exit;
    } elseif ($method === 'eSewa') {
        // Redirect to eSewa payment
        header('Location: ../payment/pay.php?order_id=' . urlencode($order_id) . '&amount=' . urlencode($order['total_amount']));
        exit;
    }
}
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment | Organic Food Shop Nepal</title>
    <link href="https://fonts.googleapis.com/css?family=Lato:400,700|Merriweather:400,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/style.css">
    <style>
        body { background: #FFF8E1; margin: 0; font-family: 'Lato', 'Merriweather', Arial, sans-serif; color: #333; }
        .payment-container { max-width: 500px; margin: 3rem auto; background: #fff; border-radius: 14px; box-shadow: 0 4px 24px #0002; padding: 2.5rem 2rem; }
        .payment-title { color: #4CAF50; font-family: 'Merriweather', serif; font-size: 2rem; margin-bottom: 1.5rem; text-align:center; }
        .order-summary { margin-bottom: 2rem; }
        .order-summary div { margin-bottom: 0.7em; }
        .address-block { background:#f9fbe7; border-radius:8px; padding:1em; margin-bottom:1.2em; color:#388E3C; }
        .payment-methods { display:flex; flex-direction:column; gap:1.2em; margin-bottom:2em; }
        .pay-btn { background: #4CAF50; color: #FFF8E1; border: none; border-radius: 6px; padding: 0.7rem 2rem; font-size: 1.1rem; font-weight: bold; cursor: pointer; transition: background 0.2s; }
        .pay-btn:hover { background: #388E3C; }
        .method-card { display:flex; align-items:center; gap:1em; background:#f1f8e9; border-radius:8px; padding:1em; border:2px solid #c5e1a5; cursor:pointer; transition:border 0.2s; }
        .method-card.selected { border:2px solid #4CAF50; background:#e8f5e9; }
        .method-card input[type=radio] { accent-color:#4CAF50; }
    </style>
</head>
<body>
<?php include __DIR__ . '/partials/navbar.php'; ?>
<div class="payment-container">
    <div class="payment-title">Payment</div>
    <div class="order-summary">
        <div><b>Order ID:</b> <?= htmlspecialchars($order['order_id']) ?></div>
        <div><b>Total Amount:</b> रु <?= number_format($order['total_amount'],2) ?></div>
        <div class="address-block">
            <b>Delivery Address:</b><br>
            <?= htmlspecialchars($order['country'] . ', ' . $order['district'] . ', ' . $order['city'] . ', ' . $order['address_line'] . ' ' . $order['zip']) ?>
        </div>
    </div>
    <form method="post" action="">
        <div class="payment-methods">
            <label class="method-card">
                <input type="radio" name="payment_method" value="COD" required> Cash on Delivery (COD)
            </label>
            <label class="method-card">
                <input type="radio" name="payment_method" value="eSewa" required> Pay with eSewa
            </label>
        </div>
        <button type="submit" class="pay-btn">Pay Now</button>
    </form>
</div>
</body>
</html> 