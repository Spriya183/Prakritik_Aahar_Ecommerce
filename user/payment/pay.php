<?php
/**
 * eSewa Payment Redirect Handler
 * 
 * Accepts order_id and amount
 * Generates signature and redirects to eSewa payment page
 */

session_start();
require_once '../../common/db.php';
require_once '../../common/helpers.php';
require_once 'config.php';

// Check authentication
if (!isset($_SESSION['user'])) {
    header('Location: ../views/login.php');
    exit;
}

// Get order_id and amount from request
$order_id = $_GET['order_id'] ?? $_POST['order_id'] ?? '';
$amount = $_GET['amount'] ?? $_POST['amount'] ?? '';

if (empty($order_id) || empty($amount)) {
    die('Error: Order ID and amount are required.');
}

// Validate order_id format (alphanumeric + hyphen)
if (!preg_match('/^[a-zA-Z0-9\-]+$/', $order_id)) {
    die('Error: Invalid order ID format.');
}

// Fetch order from database to verify
$stmt = $pdo->prepare('SELECT * FROM orders WHERE order_id = ? AND user_id = ?');
$stmt->execute([$order_id, $_SESSION['user']['id']]);
$order = $stmt->fetch();

if (!$order) {
    die('Error: Order not found or access denied.');
}

// Validate amount matches order
$order_amount = (float)$order['total_amount'];
$requested_amount = (float)$amount;

if (abs($order_amount - $requested_amount) > 0.01) {
    die('Error: Amount mismatch. Order amount: रु ' . number_format($order_amount, 2));
}

// Check if payment already completed
if ($order['payment_status'] === 'Paid') {
    die('Error: This order has already been paid.');
}

// Calculate payment breakdown
$total_amount = $order_amount;
$tax_amount = 0; // No tax for now
$service_charge = 0; // No service charge
$delivery_charge = 0; // No delivery charge

// Ensure total matches
$calculated_total = $total_amount + $tax_amount + $service_charge + $delivery_charge;

// Prepare payment data
$paymentData = [
    'amount' => number_format($total_amount, 2, '.', ''),
    'tax_amount' => number_format($tax_amount, 2, '.', ''),
    'product_service_charge' => number_format($service_charge, 2, '.', ''),
    'product_delivery_charge' => number_format($delivery_charge, 2, '.', ''),
    'total_amount' => number_format($calculated_total, 2, '.', ''),
    'transaction_uuid' => $order_id,
    'product_code' => ESEWA_MERCHANT_CODE,
    'success_url' => ESEWA_SUCCESS_URL,
    'failure_url' => ESEWA_FAILURE_URL,
    'signed_field_names' => 'total_amount,transaction_uuid,product_code'
];

// Generate signature
$signatureData = [
    'total_amount' => $paymentData['total_amount'],
    'transaction_uuid' => $paymentData['transaction_uuid'],
    'product_code' => $paymentData['product_code']
];

$paymentData['signature'] = generateSignature($signatureData, ESEWA_SECRET_KEY);

// Update order payment method
$updateStmt = $pdo->prepare("UPDATE orders SET payment_method = 'eSewa', payment_status = 'Pending' WHERE order_id = ?");
$updateStmt->execute([$order_id]);

// Create/update payment record
$paymentExists = $pdo->prepare("SELECT id FROM payment WHERE order_id = ?");
$paymentExists->execute([$order_id]);
if ($paymentExists->fetch()) {
    $pdo->prepare("UPDATE payment SET method = 'eSewa', status = 'Pending' WHERE order_id = ?")
        ->execute([$order_id]);
} else {
    $pdo->prepare("INSERT INTO payment (order_id, user_id, method, status) VALUES (?, ?, 'eSewa', 'Pending')")
        ->execute([$order_id, $_SESSION['user']['id']]);
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Redirecting to eSewa...</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            background: #f5f5f5;
        }
        .redirect-box {
            text-align: center;
            background: white;
            padding: 2rem;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .spinner {
            border: 4px solid #f3f3f3;
            border-top: 4px solid #4CAF50;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
            margin: 0 auto 1rem;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div class="redirect-box">
        <div class="spinner"></div>
        <p>Redirecting to eSewa payment gateway...</p>
        <p style="color: #666; font-size: 0.9rem;">Please wait...</p>
    </div>
    
    <form id="esewaForm" method="POST" action="<?= ESEWA_PAYMENT_URL ?>">
        <?php foreach ($paymentData as $key => $value): ?>
            <input type="hidden" name="<?= htmlspecialchars($key) ?>" value="<?= htmlspecialchars($value) ?>">
        <?php endforeach; ?>
    </form>
    
    <script>
        // Auto-submit form
        document.getElementById('esewaForm').submit();
    </script>
</body>
</html>

