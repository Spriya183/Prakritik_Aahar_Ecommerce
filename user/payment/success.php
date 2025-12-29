<?php
/**
 * eSewa Payment Success Handler - Clean Version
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

$payment_success = false;
$order_id = '';
$transaction_code = '';
$error_message = '';

// Get response data from eSewa
$response_data = $_GET['data'] ?? $_POST['data'] ?? '';

if (!empty($response_data)) {
    try {
        // Decode Base64 response
        $decoded_data = base64_decode($response_data, true);
        
        if ($decoded_data !== false) {
            // Parse JSON
            $response = json_decode($decoded_data, true);
            
            if (json_last_error() === JSON_ERROR_NONE) {
                // Extract required fields
                $transaction_code = $response['transaction_code'] ?? '';
                $status = $response['status'] ?? '';
                $total_amount = $response['total_amount'] ?? '';
                $order_id = $response['transaction_uuid'] ?? '';
                
                // Verify signature
                $isValidSignature = verifySignature($response, ESEWA_SECRET_KEY);
                
                if ($isValidSignature && $status === 'COMPLETE') {
                    // Payment successful - Update database
                    try {
                        $pdo->beginTransaction();
                        
                        // Update order status to 'Confirmed' and payment status to 'Paid'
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
                        
                        // Create payment transaction record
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
                            json_encode($response)
                        ]);
                        
                        $pdo->commit();
                        $payment_success = true;
                        
                    } catch (Exception $e) {
                        $pdo->rollBack();
                        $error_message = 'Payment successful but failed to update records. Please contact support.';
                    }
                } else {
                    $error_message = 'Payment verification failed. Please contact support.';
                }
            } else {
                $error_message = 'Invalid payment response format.';
            }
        } else {
            $error_message = 'Failed to decode payment response.';
        }
    } catch (Exception $e) {
        $error_message = 'Error processing payment: ' . $e->getMessage();
    }
} else {
    $error_message = 'No payment data received.';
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
        .success-icon {
            background: var(--green);
            animation: scaleIn 0.5s ease-out;
        }
        .error-icon {
            background: var(--red);
        }
        @keyframes scaleIn {
            0% { transform: scale(0); }
            50% { transform: scale(1.2); }
            100% { transform: scale(1); }
        }
        .result-title {
            font-family: 'Merriweather', serif;
            font-size: 2.5rem;
            margin-bottom: 1rem;
            font-weight: bold;
        }
        .success-title {
            color: var(--green);
        }
        .error-title {
            color: var(--red);
        }
        .result-message {
            color: #333;
            font-size: 1.2rem;
            margin-bottom: 2rem;
            line-height: 1.6;
        }
        .order-info {
            background: #f9fbe7;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            border-left: 4px solid var(--green);
        }
        .error-info {
            background: #ffebee;
            border-left-color: var(--red);
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 0.5rem 0;
            border-bottom: 1px solid rgba(0,0,0,0.05);
        }
        .info-row:last-child {
            border-bottom: none;
        }
        .info-label {
            color: var(--brown);
            font-weight: 600;
        }
        .info-value {
            color: #333;
            font-weight: bold;
        }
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
        .btn:hover {
            background: #388E3C;
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(76, 175, 80, 0.4);
        }
        .btn-secondary {
            background: var(--brown);
            box-shadow: 0 4px 12px rgba(121, 85, 72, 0.3);
        }
        .btn-secondary:hover {
            background: #5D4037;
            box-shadow: 0 6px 16px rgba(121, 85, 72, 0.4);
        }
        @media (max-width: 600px) {
            .result-container {
                padding: 2rem 1.5rem;
            }
            .result-title {
                font-size: 2rem;
            }
            .btn {
                width: 100%;
                margin: 0.5rem 0;
            }
            .info-row {
                flex-direction: column;
                gap: 0.3rem;
            }
        }
    </style>
</head>
<body>
    <div class="result-container">
        <?php if ($payment_success): ?>
            <!-- Success -->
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
            <!-- Error -->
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