<?php
/**
 * Admin Payments Management
 * 
 * View and manage all payment transactions
 */

require_once '../../common/session.php';
require_once '../../common/db.php';
require_once '../../common/helpers.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: ../../user/views/login.php');
    exit;
}

$msg = '';

// Handle payment status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_payment'], $_POST['order_id'])) {
    $order_id = sanitize($_POST['order_id']);
    $new_status = sanitize($_POST['status'] ?? '');
    $valid_statuses = ['Pending', 'Paid', 'Failed'];
    
    if (in_array($new_status, $valid_statuses)) {
        try {
            $pdo->beginTransaction();
            
            // Update payment table
            $stmt = $pdo->prepare('UPDATE payment SET status = ? WHERE order_id = ?');
            $stmt->execute([$new_status, $order_id]);
            
            // Update orders table payment_status
            $stmt2 = $pdo->prepare('UPDATE orders SET payment_status = ? WHERE order_id = ?');
            $stmt2->execute([$new_status, $order_id]);
            
            $pdo->commit();
            $msg = '<div class="msg-success">Payment status updated successfully!</div>';
        } catch (Exception $e) {
            $pdo->rollBack();
            $msg = '<div class="msg-error">Failed to update payment status: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
    } else {
        $msg = '<div class="msg-error">Invalid payment status selected.</div>';
    }
}

// Get filter parameters
$filter_method = $_GET['method'] ?? '';
$filter_status = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';

// Build query
$query = "
    SELECT p.*, 
           o.total_amount, 
           o.status as order_status,
           o.payment_status as order_payment_status,
           u.name as user_name, 
           u.email as user_email,
           pt.transaction_code,
           pt.status as transaction_status
    FROM payment p
    LEFT JOIN orders o ON p.order_id = o.order_id
    LEFT JOIN users u ON p.user_id = u.id
    LEFT JOIN payment_transactions pt ON p.order_id = pt.order_id
    WHERE 1=1
";

$params = [];

if ($filter_method) {
    $query .= " AND p.method = ?";
    $params[] = $filter_method;
}

if ($filter_status) {
    $query .= " AND p.status = ?";
    $params[] = $filter_status;
}

if ($search) {
    $query .= " AND (p.order_id LIKE ? OR u.name LIKE ? OR u.email LIKE ?)";
    $searchParam = "%{$search}%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
}

$query .= " ORDER BY p.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$payments = $stmt->fetchAll();

// Get statistics
$total_payments = $pdo->query("SELECT COUNT(*) FROM payment")->fetchColumn();
$paid_count = $pdo->query("SELECT COUNT(*) FROM payment WHERE status = 'Paid'")->fetchColumn();
$pending_count = $pdo->query("SELECT COUNT(*) FROM payment WHERE status = 'Pending'")->fetchColumn();
$failed_count = $pdo->query("SELECT COUNT(*) FROM payment WHERE status = 'Failed'")->fetchColumn();
$total_revenue = $pdo->query("SELECT SUM(o.total_amount) FROM payment p JOIN orders o ON p.order_id = o.order_id WHERE p.status = 'Paid'")->fetchColumn() ?? 0;

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payments | Admin | Organic Food Shop Nepal</title>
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
        
        /* Statistics Cards */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.5rem; margin-bottom: 2rem; }
        .stat-card { background: #fff; border-radius: 12px; padding: 1.5rem; box-shadow: 0 2px 8px #0001; border-left: 4px solid var(--green); }
        .stat-card h3 { margin: 0 0 0.5rem 0; color: var(--brown); font-size: 0.9rem; font-weight: 600; }
        .stat-card .stat-value { font-size: 2rem; font-weight: bold; color: var(--green); margin: 0; }
        .stat-card.revenue { border-left-color: #4CAF50; }
        .stat-card.paid { border-left-color: #4CAF50; }
        .stat-card.pending { border-left-color: #FFA726; }
        .stat-card.failed { border-left-color: #E53935; }
        
        /* Filters */
        .filters { background: #fff; border-radius: 12px; padding: 1.5rem; margin-bottom: 2rem; box-shadow: 0 2px 8px #0001; }
        .filters form { display: flex; gap: 1rem; flex-wrap: wrap; align-items: end; }
        .filter-group { flex: 1; min-width: 150px; }
        .filter-group label { display: block; color: var(--brown); font-weight: 500; margin-bottom: 0.5rem; font-size: 0.9rem; }
        .filter-group input, .filter-group select { width: 100%; padding: 0.6rem; border-radius: 6px; border: 1px solid #ccc; font-size: 1rem; box-sizing: border-box; }
        .filter-btn { background: var(--green); color: var(--cream); border: none; padding: 0.6rem 1.5rem; border-radius: 6px; font-weight: bold; cursor: pointer; }
        .filter-btn:hover { background: #388E3C; }
        
        /* Payments Table */
        .payments-table { width: 100%; border-collapse: collapse; margin-top: 2rem; background: #fff; border-radius: 10px; overflow: hidden; box-shadow: 0 2px 8px #0001; }
        .payments-table th, .payments-table td { padding: 0.8rem; text-align: left; border-bottom: 1px solid #e0e0e0; }
        .payments-table th { background: var(--green); color: var(--cream); font-weight: bold; }
        .payments-table tr:nth-child(even) { background: #FFF8E1; }
        .payments-table tr:hover { background: #f1f8e9; }
        
        .status-badge { display: inline-block; padding: 0.3em 0.9em; border-radius: 12px; font-size: 0.9em; font-weight: 600; }
        .status-pending { background: #fffde7; color: #bfa600; border: 1px solid #ffe082; }
        .status-paid { background: #e8f5e9; color: #388E3C; border: 1px solid #4CAF50; }
        .status-confirmed { background: #e8f5e9; color: #2e7d32; border: 1px solid #4CAF50; }
        .status-failed { background: #ffebee; color: #E53935; border: 1px solid #E53935; }
        
        .method-badge { display: inline-block; padding: 0.3em 0.9em; border-radius: 12px; font-size: 0.9em; font-weight: 600; background: #e3f2fd; color: #1976d2; border: 1px solid #90caf9; }
        
        .view-btn, .update-btn { background: #4CAF50; color: #fff; border: none; padding: 0.3rem 0.7rem; border-radius: 4px; cursor: pointer; margin-right: 3px; font-size: 0.9rem; }
        .view-btn:hover, .update-btn:hover { background: #388E3C; }
        
        /* Modal */
        .modal-bg { display: none; position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background: #0008; z-index: 1000; align-items: center; justify-content: center; padding: 1rem; overflow-y: auto; }
        .modal-bg.active { display: flex; }
        .modal { background: #fff; border-radius: 12px; box-shadow: 0 2px 16px #0003; padding: 2rem 2.5rem; min-width: 320px; max-width: 95vw; max-height: 90vh; overflow-y: auto; }
        .modal h3 { color: var(--green); font-family: 'Merriweather', serif; margin-top: 0; }
        .modal label { color: #795548; font-weight: 500; display: block; margin-bottom: 0.5rem; }
        .modal select { padding: 0.6rem; border-radius: 6px; border: 1px solid #ccc; font-size: 1rem; margin-bottom: 1rem; width: 100%; box-sizing: border-box; }
        .modal .modal-actions { display: flex; gap: 1rem; justify-content: flex-end; margin-top: 1.5rem; }
        .modal .modal-btn { background: var(--green); color: var(--cream); border: none; padding: 0.6rem 1.5rem; border-radius: 6px; font-size: 1rem; font-weight: bold; cursor: pointer; }
        .modal .modal-btn.cancel { background: #E53935; }
        .modal .modal-btn:hover { opacity: 0.9; }
        
        .table-wrapper { overflow-x: auto; margin-top: 2rem; }
        .empty-payments { text-align: center; color: #795548; font-size: 1.2rem; padding: 2rem; background: #fff; border-radius: 12px; box-shadow: 0 2px 12px #0001; }
        
        @media (max-width: 900px) { 
            .admin-layout { flex-direction: column; } 
            .sidebar { width: 100%; min-height: unset; flex-direction: row; overflow-x: auto; padding: 1rem 0.2rem; } 
            .sidebar h2 { display: none; } 
            .sidebar a { margin: 0 0.5rem; font-size: 1rem; padding: 0.6rem 0.7rem; } 
            .main-content { padding: 1rem; }
            .payments-table { font-size: 0.9rem; }
            .payments-table th, .payments-table td { padding: 0.5rem 0.3rem; }
            .stats-grid { grid-template-columns: 1fr; }
            .filters form { flex-direction: column; }
            .filter-group { width: 100%; }
        }
    </style>
</head>
<body>
<div class="admin-layout">
    <nav class="sidebar">
        <h2>Admin Panel</h2>
        <a href="dashboard.php">Dashboard</a>
        <a href="manage_products.php">Manage Products</a>
        <a href="orders.php">Orders</a>
        <a href="payments.php" class="active">Payments</a>
        <a href="users.php">Users</a>
        <a href="categories.php">Categories</a>
        <a href="places.php">Places</a>
        <a href="../../user/views/logout.php">Logout</a>
    </nav>
    <main class="main-content">
        <div class="section-title">Payment Management</div>
        <?= $msg ?>
        
        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card revenue">
                <h3>Total Revenue</h3>
                <p class="stat-value">रु <?= number_format($total_revenue, 2) ?></p>
            </div>
            <div class="stat-card paid">
                <h3>Paid Payments</h3>
                <p class="stat-value"><?= $paid_count ?></p>
            </div>
            <div class="stat-card pending">
                <h3>Pending Payments</h3>
                <p class="stat-value"><?= $pending_count ?></p>
            </div>
            <div class="stat-card failed">
                <h3>Failed Payments</h3>
                <p class="stat-value"><?= $failed_count ?></p>
            </div>
        </div>
        
        <!-- Filters -->
        <div class="filters">
            <form method="GET" action="payments.php">
                <div class="filter-group">
                    <label>Payment Method</label>
                    <select name="method">
                        <option value="">All Methods</option>
                        <option value="COD" <?= $filter_method === 'COD' ? 'selected' : '' ?>>COD</option>
                        <option value="eSewa" <?= $filter_method === 'eSewa' ? 'selected' : '' ?>>eSewa</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label>Payment Status</label>
                    <select name="status">
                        <option value="">All Status</option>
                        <option value="Pending" <?= $filter_status === 'Pending' ? 'selected' : '' ?>>Pending</option>
                        <option value="Paid" <?= $filter_status === 'Paid' ? 'selected' : '' ?>>Paid</option>
                        <option value="Failed" <?= $filter_status === 'Failed' ? 'selected' : '' ?>>Failed</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label>Search (Order ID, Name, Email)</label>
                    <input type="text" name="search" placeholder="Search..." value="<?= htmlspecialchars($search) ?>">
                </div>
                <div class="filter-group">
                    <button type="submit" class="filter-btn">Filter</button>
                    <a href="payments.php" style="display: inline-block; margin-left: 0.5rem; padding: 0.6rem 1rem; background: #795548; color: #fff; text-decoration: none; border-radius: 6px; font-size: 0.9rem;">Reset</a>
                </div>
            </form>
        </div>
        
        <!-- Payments Table -->
        <?php if (count($payments) > 0): ?>
        <div class="table-wrapper">
            <table class="payments-table">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Customer</th>
                        <th>Method</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Transaction Code</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($payments as $payment): ?>
                    <tr>
                        <td><?= htmlspecialchars($payment['order_id']) ?></td>
                        <td>
                            <?= htmlspecialchars($payment['user_name'] ?? 'N/A') ?><br>
                            <small style="color:#795548;"><?= htmlspecialchars($payment['user_email'] ?? '') ?></small>
                        </td>
                        <td><span class="method-badge"><?= htmlspecialchars($payment['method']) ?></span></td>
                        <td>रु <?= number_format($payment['total_amount'] ?? 0, 2) ?></td>
                        <td>
                            <span class="status-badge status-<?= strtolower($payment['status']) ?>">
                                <?= htmlspecialchars($payment['status']) ?>
                            </span>
                        </td>
                        <td><?= htmlspecialchars($payment['transaction_code'] ?? 'N/A') ?></td>
                        <td><?= date('Y-m-d H:i', strtotime($payment['created_at'])) ?></td>
                        <td>
                            <button class="view-btn" onclick="showPaymentDetails(<?= htmlspecialchars(json_encode($payment), ENT_QUOTES, 'UTF-8') ?>)">View</button>
                            <button class="update-btn" onclick="showUpdateModal('<?= htmlspecialchars($payment['order_id']) ?>', '<?= htmlspecialchars($payment['status']) ?>')">Update</button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="empty-payments">No payments found matching your criteria.</div>
        <?php endif; ?>
    </main>
</div>

<!-- Payment Details Modal -->
<div class="modal-bg" id="payment-details-modal">
    <div class="modal" style="max-width:600px;">
        <h3>Payment Details</h3>
        <div id="payment-details-content"></div>
        <div class="modal-actions">
            <button class="modal-btn cancel" onclick="document.getElementById('payment-details-modal').classList.remove('active')">Close</button>
        </div>
    </div>
</div>

<!-- Update Payment Status Modal -->
<div class="modal-bg" id="update-payment-modal">
    <div class="modal" style="max-width:400px;">
        <h3>Update Payment Status</h3>
        <form method="post" action="payments.php">
            <input type="hidden" name="order_id" id="update-payment-order-id">
            <label>Payment Status</label>
            <select name="status" id="update-payment-status" required>
                <option value="Pending">Pending</option>
                <option value="Paid">Paid</option>
                <option value="Failed">Failed</option>
            </select>
            <div class="modal-actions">
                <button type="button" class="modal-btn cancel" onclick="document.getElementById('update-payment-modal').classList.remove('active')">Cancel</button>
                <button type="submit" name="update_payment" class="modal-btn">Update Status</button>
            </div>
        </form>
    </div>
</div>

<script>
function showPaymentDetails(payment) {
    const modal = document.getElementById('payment-details-modal');
    const content = document.getElementById('payment-details-content');
    
    content.innerHTML = `
        <div style="margin: 1rem 0;">
            <p><strong>Order ID:</strong> ${payment.order_id}</p>
            <p><strong>Customer:</strong> ${payment.user_name || 'N/A'} (${payment.user_email || 'N/A'})</p>
            <p><strong>Payment Method:</strong> <span class="method-badge">${payment.method}</span></p>
            <p><strong>Amount:</strong> रु ${parseFloat(payment.total_amount || 0).toFixed(2)}</p>
            <p><strong>Payment Status:</strong> <span class="status-badge status-${payment.status.toLowerCase()}">${payment.status}</span></p>
            <p><strong>Order Status:</strong> ${payment.order_status || 'N/A'}</p>
            <p><strong>Transaction Code:</strong> ${payment.transaction_code || 'N/A'}</p>
            <p><strong>Transaction Status:</strong> ${payment.transaction_status || 'N/A'}</p>
            <p><strong>Created At:</strong> ${new Date(payment.created_at).toLocaleString()}</p>
        </div>
    `;
    
    modal.classList.add('active');
}

function showUpdateModal(orderId, currentStatus) {
    document.getElementById('update-payment-order-id').value = orderId;
    document.getElementById('update-payment-status').value = currentStatus;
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

