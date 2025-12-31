<?php
/**
 * eSewa Payment Success Handler - Complete Fix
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

// Initialize variables
$payment_success = false;
$order_id = '';
$transaction_code = '';
$error_message = 'No payment data received.';

// Log all incoming data for debugging
$log_data = "eSewa Success Response - " . date('Y-m-d H:i:s') . "\n";
$log_data .= "GET: " . print_r($_GET, true) . "\n";
$log_data .= "POST: " . print_r($_POST, true) . "\n";
file_put_contents('../../esewa_log.txt', $log_data, FILE_APPEND);

// eSewa can send response in multiple formats:
// Format 1: Encoded data parameter
// Format 2: Direct query parameters (refId, oid, amt)
// Format 3: Full response parameters (transaction_code, status, transaction_uuid)

$response_data = $_GET['data'] ?? $_POST['data'] ?? '';

// Check for eSewa v2 direct parameters (most common in test environment)
if (!empty($_GET['refId']) || !empty($_GET['oid'])) {
    // eSewa sends: refId (transaction reference), oid (order id), amt (amount)
    $refId = $_GET['refId'] ?? '';
    $order_id = $_GET['oid'] ?? '';
    $amount = $_GET['amt'] ?? '';
    
    if (!empty($refId) && !empty($order_id)) {
        // Payment successful - eSewa only redirects to success URL if payment succeeded
        $transaction_code = $refId;
        
        try {
            $pdo->beginTransaction();

            // Update order status
            $updateOrder = $pdo->prepare("
                UPDATE orders 
                SET payment_status = 'Paid', 
                    status = 'Confirmed',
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

            // Create payment transaction table if not exists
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

            // Insert transaction record
            $insertTransaction = $pdo->prepare("
                INSERT INTO payment_transactions 
                (order_id, transaction_code, status, total_amount, response_data) 
                VALUES (?, ?, 'COMPLETE', ?, ?)
            ");
            $insertTransaction->execute([
                $order_id,
                $transaction_code,
                $amount,
                json_encode($_GET)
            ]);

            $pdo->commit();
            $payment_success = true;
            $error_message = '';

        } catch (Exception $e) {
            $pdo->rollBack();
            $payment_success = false;
            $error_message = 'Payment was successful but failed to update records. Contact support.';
            error_log("Success.php - Database error: " . $e->getMessage());
        }
    }
}
// Check for full response parameters (transaction_code, status, transaction_uuid)
elseif (!empty($_GET['transaction_code']) || !empty($_GET['status'])) {
    $response = $_GET;
    $transaction_code = $response['transaction_code'] ?? '';
    $status = $response['status'] ?? '';
    $total_amount = $response['total_amount'] ?? '';
    $order_id = $response['transaction_uuid'] ?? '';
    
    if (!empty($status) && !empty($order_id)) {
        // Verify signature if present
        $signature_valid = true;
        if (isset($response['signature']) && isset($response['signed_field_names'])) {
            $signature_valid = verifySignature($response, ESEWA_SECRET_KEY);
        }
        
        if ($signature_valid && $status === 'COMPLETE') {
            try {
                $pdo->beginTransaction();

                // Update order status
                $updateOrder = $pdo->prepare("
                    UPDATE orders 
                    SET payment_status = 'Paid', 
                        status = 'Confirmed',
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

                // Create payment transaction table if not exists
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

                // Insert transaction record
                $insertTransaction = $pdo->prepare("
                    INSERT INTO payment_transactions 
                    (order_id, transaction_code, status, total_amount, response_data) 
                    VALUES (?, ?, ?, ?, ?)
                ");
                $insertTransaction->execute([
                    $order_id,
                    $transaction_code,
                    $status,
                    $total_amount,
                    json_encode($response)
                ]);

                $pdo->commit();
                $payment_success = true;
                $error_message = '';

            } catch (Exception $e) {
                $pdo->rollBack();
                $payment_success = false;
                $error_message = 'Payment was successful but failed to update records. Contact support.';
                error_log("Success.php - Database error: " . $e->getMessage());
            }
        } else {
            $payment_success = false;
            $error_message = !$signature_valid ? 'Payment verification failed. Invalid signature.' : 'Payment not completed. Status: ' . htmlspecialchars($status);
        }
    }
}
// Check for Base64 encoded JSON response
elseif (!empty($response_data)) {
    try {
        $decoded_data = base64_decode($response_data, true);
        if ($decoded_data === false) {
            throw new Exception('Failed to decode payment response.');
        }

        $response = json_decode($decoded_data, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception('Invalid payment response format.');
        }

        // Extract fields
        $transaction_code = $response['transaction_code'] ?? '';
        $status = $response['status'] ?? '';
        $total_amount = $response['total_amount'] ?? '';
        $order_id = $response['transaction_uuid'] ?? '';

        // Verify signature
        if (!verifySignature($response, ESEWA_SECRET_KEY)) {
            throw new Exception('Payment verification failed. Invalid signature.');
        }

        if ($status === 'COMPLETE') {
            try {
                $pdo->beginTransaction();

                // Update order status
                $updateOrder = $pdo->prepare("
                    UPDATE orders 
                    SET payment_status = 'Paid', 
                        status = 'Confirmed',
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

                // Create payment transaction table if not exists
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

                // Insert transaction record
                $insertTransaction = $pdo->prepare("
                    INSERT INTO payment_transactions 
                    (order_id, transaction_code, status, total_amount, response_data) 
                    VALUES (?, ?, ?, ?, ?)
                ");
                $insertTransaction->execute([
                    $order_id,
                    $transaction_code,
                    $status,
                    $total_amount,
                    json_encode($response)
                ]);

                $pdo->commit();
                $payment_success = true;
                $error_message = '';

            } catch (Exception $e) {
                $pdo->rollBack();
                $payment_success = false;
                $error_message = 'Payment was successful but failed to update records. Contact support.';
            }
        } else {
            $payment_success = false;
            $error_message = 'Payment not completed. Status: ' . htmlspecialchars($status);
        }

    } catch (Exception $e) {
        $payment_success = false;
        $error_message = $e->getMessage();
        error_log("Success.php - Exception: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Payment Result | Organic Food Shop Nepal</title>
<link href="https://fonts.googleapis.com/css?family=Lato:400,700|Merriweather:400,700&display=swap" rel="stylesheet">
<style>
    :root {
        --green: #4CAF50;
        --brown: #795548;
        --cream: #FFF8E1;
        --red: #E53935;
    }
    body {
        background: linear-gradient(135deg, #FFF8E1 0%, #E8F5E9 100%);
        margin: 0;
        font-family: 'Lato', 'Merriweather', Arial, sans-serif;
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 2rem 1rem;
    }
    .result-container {
        max-width: 500px;
        background: #fff;
        border-radius: 20px;
        box-shadow: 0 8px 32px rgba(0,0,0,0.1);
        padding: 3rem 2rem;
        text-align: center;
    }
    .success-icon, .error-icon {
        width: 100px;
        height: 100px;
        margin: 0 auto 2rem;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 3rem;
        color: white;
        font-weight: bold;
    }
    .success-icon { background: var(--green); animation: scaleIn 0.5s ease-out; }
    .error-icon { background: var(--red); }
    @keyframes scaleIn {
        0% { transform: scale(0); }
        50% { transform: scale(1.2); }
        100% { transform: scale(1); }
    }
    .result-title { font-family: 'Merriweather', serif; font-size: 2.5rem; margin-bottom: 1rem; font-weight: bold; }
    .success-title { color: var(--green); }
    .error-title { color: var(--red); }
    .result-message { color: #333; font-size: 1.2rem; margin-bottom: 2rem; line-height: 1.6; }
    .order-info { background: #f9fbe7; border-radius: 12px; padding: 1.5rem; margin-bottom: 2rem; border-left: 4px solid var(--green); }
    .error-info { background: #ffebee; border-left-color: var(--red); }
    .info-row { display: flex; justify-content: space-between; padding: 0.5rem 0; border-bottom: 1px solid rgba(0,0,0,0.05); }
    .info-row:last-child { border-bottom: none; }
    .info-label { color: var(--brown); font-weight: 600; }
    .info-value { color: #333; font-weight: bold; }
    .btn {
        background: var(--green);
        color: var(--cream);
        border: none;
        padding: 1rem 2.5rem;
        border-radius: 8px;
        font-size: 1.1rem;
        font-weight: bold;
        cursor: pointer;
        text-decoration: none;
        display: inline-block;
        transition: all 0.3s;
        box-shadow: 0 4px 12px rgba(76, 175, 80, 0.3);
        margin: 0.5rem;
    }
    .btn:hover { background: #388E3C; transform: translateY(-2px); box-shadow: 0 6px 16px rgba(76, 175, 80, 0.4); }
    .btn-secondary { background: var(--brown); box-shadow: 0 4px 12px rgba(121, 85, 72, 0.3); }
    .btn-secondary:hover { background: #5D4037; box-shadow: 0 6px 16px rgba(121, 85, 72, 0.4); }
    @media (max-width: 600px) {
        .result-container { padding: 2rem 1.5rem; }
        .result-title { font-size: 2rem; }
        .btn { width: 100%; margin: 0.5rem 0; }
        .info-row { flex-direction: column; gap: 0.3rem; }
    }
</style>
</head>
<body>
<div class="result-container">
    <?php if ($payment_success): ?>
        <div class="success-icon">✓</div>
        <h1 class="result-title success-title">Payment Successful!</h1>
        <p class="result-message">Your payment has been processed successfully. Your order has been confirmed.</p>
        
        <?php if ($order_id): ?>
        <div class="order-info">
            <div class="info-row">
                <span class="info-label">Order ID:</span>
                <span class="info-value">#<?= htmlspecialchars($order_id) ?></span>
            </div>
            <?php if ($transaction_code): ?>
            <div class="info-row">
                <span class="info-label">Transaction Code:</span>
                <span class="info-value"><?= htmlspecialchars($transaction_code) ?></span>
            </div>
            <?php endif; ?>
            <div class="info-row">
                <span class="info-label">Payment Method:</span>
                <span class="info-value">eSewa</span>
            </div>
            <div class="info-row">
                <span class="info-label">Status:</span>
                <span class="info-value" style="color: var(--green);">Confirmed ✓</span>
            </div>
        </div>
        <?php endif; ?>

    <?php else: ?>
        <div class="error-icon">✗</div>
        <h1 class="result-title error-title">Payment Failed</h1>
        <p class="result-message"><?= htmlspecialchars($error_message ?: 'Payment could not be processed. Please try again.') ?></p>
        
        <?php if ($order_id): ?>
        <div class="order-info error-info">
            <div class="info-row">
                <span class="info-label">Order ID:</span>
                <span class="info-value">#<?= htmlspecialchars($order_id) ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">Status:</span>
                <span class="info-value" style="color: var(--red);">Payment Failed</span>
            </div>
        </div>
        <?php endif; ?>
    <?php endif; ?>

    <!-- Action Buttons -->
    <div>
        <a href="../views/home.php" class="btn">Return to Home</a>
        <?php if (!$payment_success && $order_id): ?>
            <a href="../views/payment.php?order_id=<?= urlencode($order_id) ?>" class="btn btn-secondary">Try Again</a>
        <?php else: ?>
            <a href="../views/orders.php" class="btn btn-secondary">View Orders</a>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
