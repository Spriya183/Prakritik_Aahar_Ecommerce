<?php
/**
 * eSewa Status Check API (Fallback)
 * 
 * Used when payment response is not received or timeout
 * Verifies payment status directly from eSewa API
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

$order_id = $_GET['order_id'] ?? '';

if (empty($order_id)) {
    die('Error: Order ID is required.');
}

// Fetch order to get amount
$stmt = $pdo->prepare('SELECT * FROM orders WHERE order_id = ? AND user_id = ?');
$stmt->execute([$order_id, $_SESSION['user']['id']]);
$order = $stmt->fetch();

if (!$order) {
    die('Error: Order not found or access denied.');
}

$total_amount = number_format($order['total_amount'], 2, '.', '');

// Build status check URL
$statusCheckUrl = ESEWA_STATUS_CHECK_URL . '?' . http_build_query([
    'product_code' => ESEWA_MERCHANT_CODE,
    'total_amount' => $total_amount,
    'transaction_uuid' => $order_id
]);

// Initialize cURL
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $statusCheckUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Accept: application/json'
]);

// Execute request
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

$msg = '';
$payment_status = 'Pending';

if ($curlError) {
    $msg = 'Error connecting to eSewa: ' . $curlError;
    $payment_status = 'Pending';
} elseif ($httpCode !== 200) {
    $msg = 'Error: eSewa API returned HTTP ' . $httpCode;
    $payment_status = 'Pending';
} else {
    try {
        // Parse JSON response
        $statusData = json_decode($response, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception('Invalid JSON response: ' . json_last_error_msg());
        }
        
        // Extract status
        $status = $statusData['status'] ?? 'UNKNOWN';
        $transaction_code = $statusData['transaction_code'] ?? '';
        
        // Handle different status types
        switch (strtoupper($status)) {
            case 'COMPLETE':
            case 'SUCCESS':
                // Payment successful
                $payment_status = 'Paid';
                $msg = 'Payment verified successfully! Your order has been confirmed.';
                
                // Update order and payment records
                try {
                    $pdo->beginTransaction();
                    
                    // Update order - Set status to 'Placed' (confirmed/placed)
                    $updateOrder = $pdo->prepare("
                        UPDATE orders 
                        SET payment_status = 'Paid', 
                            status = 'Placed',
                            payment_method = 'eSewa'
                        WHERE order_id = ? AND user_id = ?
                    ");
                    $updateOrder->execute([$order_id, $_SESSION['user']['id']]);
                    
                    // Update payment record
                    $updatePayment = $pdo->prepare("
                        UPDATE payment 
                        SET status = 'Paid' 
                        WHERE order_id = ?
                    ");
                    $updatePayment->execute([$order_id]);
                    
                    // Insert payment transaction record
                    $pdo->exec("
                        CREATE TABLE IF NOT EXISTS payment_transactions (
                            id INT AUTO_INCREMENT PRIMARY KEY,
                            order_id VARCHAR(32) NOT NULL,
                            transaction_code VARCHAR(100),
                            status VARCHAR(50),
                            total_amount DECIMAL(10,2),
                            response_data TEXT,
                            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                            INDEX idx_order_id (order_id)
                        ) ENGINE=InnoDB
                    ");
                    
                    $insertTransaction = $pdo->prepare("
                        INSERT INTO payment_transactions 
                        (order_id, transaction_code, status, total_amount, response_data) 
                        VALUES (?, ?, ?, ?, ?)
                        ON DUPLICATE KEY UPDATE
                        transaction_code = VALUES(transaction_code),
                        status = VALUES(status),
                        response_data = VALUES(response_data)
                    ");
                    $insertTransaction->execute([
                        $order_id,
                        $transaction_code,
                        $status,
                        $total_amount,
                        json_encode($statusData)
                    ]);
                    
                    $pdo->commit();
                } catch (Exception $e) {
                    $pdo->rollBack();
                    error_log("Status Check Update Error: " . $e->getMessage());
                    $msg = 'Payment verified but failed to update records. Please contact support.';
                }
                break;
                
            case 'PENDING':
                $payment_status = 'Pending';
                $msg = 'Payment is still pending. Please wait or try again later.';
                break;
                
            case 'FULL_REFUND':
            case 'PARTIAL_REFUND':
                $payment_status = 'Failed';
                $msg = 'Payment has been refunded. Status: ' . $status;
                break;
                
            case 'CANCELED':
                $payment_status = 'Failed';
                $msg = 'Payment was cancelled.';
                
                // Update records
                $pdo->prepare("UPDATE orders SET payment_status = 'Failed' WHERE order_id = ?")->execute([$order_id]);
                $pdo->prepare("UPDATE payment SET status = 'Failed' WHERE order_id = ?")->execute([$order_id]);
                break;
                
            case 'NOT_FOUND':
                $payment_status = 'Pending';
                $msg = 'Payment transaction not found. Please try making the payment again.';
                break;
                
            case 'AMBIGUOUS':
                $payment_status = 'Pending';
                $msg = 'Payment status is ambiguous. Please contact support for verification.';
                break;
                
            default:
                $payment_status = 'Pending';
                $msg = 'Unknown payment status: ' . $status;
        }
        
    } catch (Exception $e) {
        $msg = 'Error processing status check: ' . $e->getMessage();
        $payment_status = 'Pending';
        error_log("Status Check Error: " . $e->getMessage());
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Status Check | Organic Food Shop Nepal</title>
    <link href="https://fonts.googleapis.com/css?family=Lato:400,700|Merriweather:400,700&display=swap" rel="stylesheet">
    <style>
        body {
            background: #FFF8E1;
            margin: 0;
            font-family: 'Lato', 'Merriweather', Arial, sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 1rem;
        }
        .result-container {
            max-width: 500px;
            background: #fff;
            border-radius: 14px;
            box-shadow: 0 4px 24px #0002;
            padding: 2.5rem 2rem;
            text-align: center;
        }
        .status-icon {
            width: 80px;
            height: 80px;
            margin: 0 auto 1.5rem;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2.5rem;
        }
        .status-icon.success {
            background: #4CAF50;
        }
        .status-icon.pending {
            background: #FFA726;
        }
        .status-icon.error {
            background: #E53935;
        }
        .result-title {
            font-family: 'Merriweather', serif;
            font-size: 2rem;
            margin-bottom: 1rem;
        }
        .result-title.success {
            color: #4CAF50;
        }
        .result-title.pending {
            color: #FFA726;
        }
        .result-title.error {
            color: #E53935;
        }
        .result-message {
            color: #333;
            font-size: 1.1rem;
            margin-bottom: 2rem;
            line-height: 1.6;
        }
        .btn {
            background: #4CAF50;
            color: #FFF8E1;
            border: none;
            padding: 0.8rem 2rem;
            border-radius: 6px;
            font-size: 1.1rem;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: background 0.2s;
            margin: 0.5rem;
        }
        .btn:hover {
            background: #388E3C;
        }
        .btn-secondary {
            background: #795548;
        }
        .btn-secondary:hover {
            background: #5D4037;
        }
    </style>
</head>
<body>
    <div class="result-container">
        <?php
        $iconClass = 'pending';
        $titleClass = 'pending';
        if ($payment_status === 'Sucess') {
            $iconClass = 'success';
            $titleClass = 'success';
            $icon = '✓';
        } elseif ($payment_status === 'Failed') {
            $iconClass = 'error';
            $titleClass = 'error';
            $icon = '✗';
        } else {
            $icon = '⏳';
        }
        ?>
        <div class="status-icon <?= $iconClass ?>"><?= $icon ?></div>
        <h1 class="result-title <?= $titleClass ?>">Payment <?= $payment_status ?></h1>
        <p class="result-message"><?= htmlspecialchars($msg) ?></p>
        <div>
            <?php if ($payment_status === 'Pending'): ?>
                <a href="pay.php?order_id=<?= urlencode($order_id) ?>&amount=<?= urlencode($order['total_amount']) ?>" class="btn">Retry Payment</a>
            <?php endif; ?>
            <a href="../views/orders.php" class="btn btn-secondary">View Orders</a>
        </div>
    </div>
</body>
</html>

