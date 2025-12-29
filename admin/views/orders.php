<?php
require_once '../../common/session.php';
require_once '../../common/db.php';
require_once '../../common/helpers.php';
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: ../../user/views/login.php');
    exit;
}

$msg = '';

// Handle order status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'], $_POST['order_id'])) {
    $order_id = sanitize($_POST['order_id']);
    $new_status = sanitize($_POST['status'] ?? '');
    $valid_statuses = ['Pending', 'Placed', 'Processing', 'Shipped', 'Delivered'];
    
    if (in_array($new_status, $valid_statuses)) {
        $stmt = $pdo->prepare('UPDATE orders SET status = ? WHERE order_id = ?');
        if ($stmt->execute([$new_status, $order_id])) {
            $msg = '<div class="msg-success">Order status updated successfully!</div>';
        } else {
            $msg = '<div class="msg-error">Failed to update order status.</div>';
        }
    } else {
        $msg = '<div class="msg-error">Invalid status selected.</div>';
    }
}

// Handle payment status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_payment_status'], $_POST['order_id'])) {
    $order_id = sanitize($_POST['order_id']);
    $new_payment_status = sanitize($_POST['payment_status'] ?? '');
    $valid_payment_statuses = ['Pending', 'Paid', 'Failed'];
    
    if (in_array($new_payment_status, $valid_payment_statuses)) {
        $stmt = $pdo->prepare('UPDATE orders SET payment_status = ? WHERE order_id = ?');
        if ($stmt->execute([$new_payment_status, $order_id])) {
            $msg = '<div class="msg-success">Payment status updated successfully!</div>';
        } else {
            $msg = '<div class="msg-error">Failed to update payment status.</div>';
        }
    } else {
        $msg = '<div class="msg-error">Invalid payment status selected.</div>';
    }
}

// Fetch all orders with user and address information
$orders = $pdo->query("
    SELECT o.*, 
           u.name as user_name, 
           u.email as user_email,
           a.country, a.district, a.city, a.address_line, a.zip
    FROM orders o
    LEFT JOIN users u ON o.user_id = u.id
    LEFT JOIN address a ON o.address_id = a.id
    ORDER BY o.created_at DESC
")->fetchAll();

// Pre-fetch order items for all orders
$order_uuids = array_column($orders, 'order_id');
$order_items = [];
if ($order_uuids) {
    $in = implode(',', array_fill(0, count($order_uuids), '?'));
    $stmt = $pdo->prepare("
        SELECT ol.*, p.name as product_name, p.image as product_image
        FROM order_list ol
        LEFT JOIN products p ON ol.product_id = p.id
        WHERE ol.order_id IN ($in)
    ");
    $stmt->execute($order_uuids);
    foreach ($stmt->fetchAll() as $item) {
        $order_items[$item['order_id']][] = $item;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orders | Admin | Organic Food Shop Nepal</title>
    <link href="https://fonts.googleapis.com/css?family=Lato:400,700|Merriweather:400,700&display=swap" rel="stylesheet">
    <style>
        :root { --green: #4CAF50; --brown: #795548; --cream: #FFF8E1; }
        body { margin: 0; font-family: 'Lato', 'Merriweather', Arial, sans-serif; background: var(--cream); color: #333; }
        .admin-layout { display: flex; min-height: 100vh; }
        .sidebar { width: 230px; background: var(--green); color: var(--cream); display: flex; flex-direction: column; padding: 2rem 1rem 1rem 1rem; min-height: 100vh; }
        .sidebar h2 { font-family: 'Merriweather', serif; font-size: 1.5rem; margin: 0 0 2rem 0; color: #FFF8E1; text-align: center; }
        .sidebar a { color: var(--cream); text-decoration: none; font-size: 1.08rem; margin: 0.7rem 0; padding: 0.6rem 1rem; border-radius: 6px; display: block; transition: background 0.2s; }
        .sidebar a:hover, .sidebar a.active { background: #388E3C; }
        .main-content { flex: 1; padding: 2.5rem 2rem; }
        .section-title { color: var(--green); font-family: 'Merriweather', serif; font-size: 2rem; margin-bottom: 1.5rem; }
        .msg-success { background: #e8f5e9; color: #388E3C; border: 1px solid #4CAF50; padding: 0.7rem 1rem; border-radius: 6px; margin-bottom: 1rem; text-align: center; }
        .msg-error { background: #ffebee; color: #E53935; border: 1px solid #E53935; padding: 0.7rem 1rem; border-radius: 6px; margin-bottom: 1rem; text-align: center; }
        .orders-table { width: 100%; border-collapse: collapse; margin-top: 2rem; background: #fff; border-radius: 10px; overflow: hidden; box-shadow: 0 2px 8px #0001; }
        .orders-table th, .orders-table td { padding: 0.8rem; text-align: left; border-bottom: 1px solid #e0e0e0; }
        .orders-table th { background: var(--green); color: var(--cream); font-weight: bold; }
        .orders-table tr:nth-child(even) { background: #FFF8E1; }
        .orders-table tr:hover { background: #f1f8e9; }
        .status-badge { display: inline-block; padding: 0.3em 0.9em; border-radius: 12px; font-size: 0.9em; font-weight: 600; }
        .status-pending { background: #fffde7; color: #bfa600; border: 1px solid #ffe082; }
        .status-placed { background: #e8f5e9; color: #2E7D32; border: 1px solid #66BB6A; }
        .status-processing { background: #e3f2fd; color: #1976d2; border: 1px solid #90caf9; }
        .status-shipped { background: #f3e5f5; color: #6a1b9a; border: 1px solid #ce93d8; }
        .status-delivered { background: #e8f5e9; color: #388E3C; border: 1px solid #4CAF50; }
        .payment-pending { background: #fffde7; color: #bfa600; border: 1px solid #ffe082; }
        .payment-paid { background: #e8f5e9; color: #388E3C; border: 1px solid #4CAF50; }
        .payment-failed { background: #ffebee; color: #E53935; border: 1px solid #E53935; }
        .view-btn, .update-btn { background: #4CAF50; color: #fff; border: none; padding: 0.3rem 0.7rem; border-radius: 4px; cursor: pointer; margin-right: 3px; font-size: 0.9rem; }
        .view-btn:hover, .update-btn:hover { background: #388E3C; }
        .modal-bg { display: none; position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background: #0008; z-index: 1000; align-items: center; justify-content: center; padding: 1rem; overflow-y: auto; }
        .modal-bg.active { display: flex; }
        .modal { background: #fff; border-radius: 12px; box-shadow: 0 2px 16px #0003; padding: 2rem 2.5rem; min-width: 320px; max-width: 95vw; max-height: 90vh; overflow-y: auto; }
        .modal h3 { color: var(--green); font-family: 'Merriweather', serif; margin-top: 0; }
        .modal label { color: #795548; font-weight: 500; display: block; margin-bottom: 0.5rem; }
        .modal select, .modal input { padding: 0.6rem; border-radius: 6px; border: 1px solid #ccc; font-size: 1rem; margin-bottom: 1rem; width: 100%; box-sizing: border-box; }
        .modal .modal-actions { display: flex; gap: 1rem; justify-content: flex-end; margin-top: 1.5rem; }
        .modal .modal-btn { background: var(--green); color: var(--cream); border: none; padding: 0.6rem 1.5rem; border-radius: 6px; font-size: 1rem; font-weight: bold; cursor: pointer; }
        .modal .modal-btn.cancel { background: #E53935; }
        .modal .modal-btn:hover { opacity: 0.9; }
        .order-details { margin: 1rem 0; }
        .order-details p { margin: 0.5rem 0; }
        .order-items { margin-top: 1rem; }
        .order-items table { width: 100%; border-collapse: collapse; margin-top: 0.5rem; }
        .order-items th, .order-items td { padding: 0.5rem; text-align: left; border-bottom: 1px solid #e0e0e0; }
        .order-items th { background: #f5f5f5; }
        .order-items img { width: 40px; height: 30px; object-fit: cover; border-radius: 4px; }
        .table-wrapper { overflow-x: auto; margin-top: 2rem; }
        .empty-orders { text-align: center; color: #795548; font-size: 1.2rem; padding: 2rem; background: #fff; border-radius: 12px; box-shadow: 0 2px 12px #0001; }
        @media (max-width: 900px) { 
            .admin-layout { flex-direction: column; } 
            .sidebar { width: 100%; min-height: unset; flex-direction: row; overflow-x: auto; padding: 1rem 0.2rem; } 
            .sidebar h2 { display: none; } 
            .sidebar a { margin: 0 0.5rem; font-size: 1rem; padding: 0.6rem 0.7rem; } 
            .main-content { padding: 1rem; }
            .orders-table { font-size: 0.85rem; }
            .orders-table th, .orders-table td { padding: 0.5rem 0.3rem; }
            .view-btn, .update-btn { padding: 0.25rem 0.5rem; font-size: 0.8rem; margin: 2px; display: inline-block; }
            .modal { padding: 1.5rem 1rem; }
            .table-wrapper { overflow-x: auto; -webkit-overflow-scrolling: touch; }
        }
    </style>
</head>
<body>
<div class="admin-layout">
    <nav class="sidebar">
        <h2>Admin Panel</h2>
        <a href="dashboard.php">Dashboard</a>
        <a href="manage_products.php">Manage Products</a>
        <a href="orders.php" class="active">Orders</a>
        <a href="payments.php">Payments</a>
        <a href="users.php">Users</a>
        <a href="categories.php">Categories</a>
        <a href="places.php">Places</a>
        <a href="../../user/views/logout.php">Logout</a>
    </nav>
    <main class="main-content">
        <div class="section-title">Orders</div>
        <?= $msg ?>
        <?php if (count($orders) > 0): ?>
        <div class="table-wrapper">
            <table class="orders-table">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Customer</th>
                        <th>Total Amount</th>
                        <th>Status</th>
                        <th>Payment Status</th>
                        <th>Payment Method</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                    <tr>
                        <td><?= htmlspecialchars($order['order_id']) ?></td>
                        <td>
                            <?= htmlspecialchars($order['user_name'] ?? 'Guest') ?><br>
                            <small style="color:#795548;"><?= htmlspecialchars($order['user_email'] ?? '') ?></small>
                        </td>
                        <td>रु <?= number_format($order['total_amount'], 2) ?></td>
                        <td>
                            <span class="status-badge status-<?= strtolower($order['status']) ?>">
                                <?= htmlspecialchars($order['status']) ?>
                            </span>
                        </td>
                        <td>
                            <span class="status-badge payment-<?= strtolower($order['payment_status']) ?>">
                                <?= htmlspecialchars($order['payment_status']) ?>
                            </span>
                        </td>
                        <td><?= htmlspecialchars($order['payment_method'] ?? 'N/A') ?></td>
                        <td><?= date('Y-m-d H:i', strtotime($order['created_at'])) ?></td>
                        <td>
                            <button class="view-btn" onclick="showOrderDetails(<?= htmlspecialchars(json_encode($order), ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars(json_encode($order_items[$order['order_id']] ?? []), ENT_QUOTES, 'UTF-8') ?>)">View</button>
                            <button class="update-btn" onclick="showStatusModal('<?= htmlspecialchars($order['order_id']) ?>', '<?= htmlspecialchars($order['status']) ?>')" style="background:#FFA726;">Status</button>
                            <button class="update-btn" onclick="showPaymentModal('<?= htmlspecialchars($order['order_id']) ?>', '<?= htmlspecialchars($order['payment_status']) ?>')" style="background:#9C27B0;">Payment</button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="empty-orders">No orders found.</div>
        <?php endif; ?>
    </main>
</div>

<!-- Order Details Modal -->
<div class="modal-bg" id="order-details-modal">
    <div class="modal" style="max-width:600px;">
        <h3>Order Details</h3>
        <div class="order-details" id="order-details-content"></div>
        <div class="modal-actions">
            <button class="modal-btn cancel" onclick="document.getElementById('order-details-modal').classList.remove('active')">Close</button>
        </div>
    </div>
</div>

<!-- Update Order Status Modal -->
<div class="modal-bg" id="update-status-modal">
    <div class="modal" style="max-width:400px;">
        <h3>Update Order Status</h3>
        <form method="post" action="orders.php">
            <input type="hidden" name="order_id" id="update-order-id">
            <label>Order Status</label>
            <select name="status" id="update-status" required>
                <option value="Pending">Pending</option>
                <option value="Placed">Placed</option>
                <option value="Processing">Processing</option>
                <option value="Shipped">Shipped</option>
                <option value="Delivered">Delivered</option>
            </select>
            <div class="modal-actions">
                <button type="button" class="modal-btn cancel" onclick="document.getElementById('update-status-modal').classList.remove('active')">Cancel</button>
                <button type="submit" name="update_status" class="modal-btn">Update Status</button>
            </div>
        </form>
    </div>
</div>

<!-- Update Payment Status Modal -->
<div class="modal-bg" id="update-payment-modal">
    <div class="modal" style="max-width:400px;">
        <h3>Update Payment Status</h3>
        <form method="post" action="orders.php">
            <input type="hidden" name="order_id" id="update-payment-order-id">
            <label>Payment Status</label>
            <select name="payment_status" id="update-payment-status" required>
                <option value="Pending">Pending</option>
                <option value="Paid">Paid</option>
                <option value="Failed">Failed</option>
            </select>
            <div class="modal-actions">
                <button type="button" class="modal-btn cancel" onclick="document.getElementById('update-payment-modal').classList.remove('active')">Cancel</button>
                <button type="submit" name="update_payment_status" class="modal-btn">Update Payment Status</button>
            </div>
        </form>
    </div>
</div>

<script>
function showOrderDetails(order, items) {
    const modal = document.getElementById('order-details-modal');
    const content = document.getElementById('order-details-content');
    
    let address = 'N/A';
    if (order.country) {
        address = order.country + ', ' + order.district + ', ' + order.city + ', ' + order.address_line + ' ' + (order.zip || '');
    }
    
    let itemsHtml = '<div class="order-items"><h4>Order Items:</h4><table><tr><th>Product</th><th>Quantity</th><th>Price</th><th>Subtotal</th></tr>';
    let total = 0;
    if (items && items.length > 0) {
        items.forEach(item => {
            const subtotal = parseFloat(item.quantity) * parseFloat(item.price);
            total += subtotal;
            itemsHtml += `<tr>
                <td>${item.product_name || 'N/A'}</td>
                <td>${item.quantity}</td>
                <td>रु ${parseFloat(item.price).toFixed(2)}</td>
                <td>रु ${subtotal.toFixed(2)}</td>
            </tr>`;
        });
    }
    itemsHtml += `<tr><td colspan="3" style="text-align:right;font-weight:bold;">Total:</td><td style="font-weight:bold;">रु ${total.toFixed(2)}</td></tr></table></div>`;
    
    content.innerHTML = `
        <p><strong>Order ID:</strong> ${order.order_id}</p>
        <p><strong>Customer:</strong> ${order.user_name || 'Guest'} (${order.user_email || 'N/A'})</p>
        <p><strong>Delivery Address:</strong> ${address}</p>
        <p><strong>Total Amount:</strong> रु ${parseFloat(order.total_amount).toFixed(2)}</p>
        <p><strong>Status:</strong> <span class="status-badge status-${order.status.toLowerCase()}">${order.status}</span></p>
        <p><strong>Payment Status:</strong> <span class="status-badge payment-${order.payment_status.toLowerCase()}">${order.payment_status}</span></p>
        <p><strong>Payment Method:</strong> ${order.payment_method || 'N/A'}</p>
        <p><strong>Order Date:</strong> ${new Date(order.created_at).toLocaleString()}</p>
        ${itemsHtml}
    `;
    
    modal.classList.add('active');
}

function showStatusModal(orderId, currentStatus) {
    document.getElementById('update-order-id').value = orderId;
    document.getElementById('update-status').value = currentStatus;
    document.getElementById('update-status-modal').classList.add('active');
}

function showPaymentModal(orderId, currentPaymentStatus) {
    document.getElementById('update-payment-order-id').value = orderId;
    document.getElementById('update-payment-status').value = currentPaymentStatus;
    document.getElementById('update-payment-modal').classList.add('active');
}

// Close modals on background click
document.querySelectorAll('.modal-bg').forEach(modal => {
    modal.addEventListener('click', function(e) {
        if (e.target === this) {
            this.classList.remove('active');
        }
    });
});
</script>
</body>
</html> 