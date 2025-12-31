<?php
/**
 * eSewa Payment Failure Handler - Simplified
 */

session_start();
require_once '../../common/db.php';
require_once '../../common/helpers.php';

// Check authentication
if (!isset($_SESSION['user'])) {
    header('Location: ../views/login.php');
    exit;
}

$order_id = $_GET['order_id'] ?? $_POST['transaction_uuid'] ?? '';

// Update payment status to failed if order_id provided
if (!empty($order_id)) {
    try {
        // Update order payment status
        $updateOrder = $pdo->prepare("
            UPDATE orders 
            SET payment_status = 'Failed' 
            WHERE order_id = ? AND user_id = ?
        ");
        $updateOrder->execute([$order_id, $_SESSION['user']['id']]);
        
        // Update payment record
        $updatePayment = $pdo->prepare("
            UPDATE payment 
            SET status = 'Failed' 
            WHERE order_id = ?
        ");
        $updatePayment->execute([$order_id]);
    } catch (Exception $e) {
        error_log("Payment Failure Update Error: " . $e->getMessage());
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Failed | Organic Food Shop Nepal</title>
    <link href="https://fonts.googleapis.com/css?family=Lato:400,700|Merriweather:400,700&display=swap" rel="stylesheet">
    <style>
        :root {
            --green: #4CAF50;
            --brown: #795548;
            --cream: #FFF8E1;
            --red: #E53935;
        }
        body {
            background: linear-gradient(135deg, #FFF8E1 0%, #FFEBEE 100%);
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
        .error-icon {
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
            background: var(--red);
            animation: shake 0.5s ease-out;
        }
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-10px); }
            75% { transform: translateX(10px); }
        }
        .result-title {
            font-family: 'Merriweather', serif;
            font-size: 2.5rem;
            margin-bottom: 1rem;
            font-weight: bold;
            color: var(--red);
        }
        .result-message {
            color: #333;
            font-size: 1.2rem;
            margin-bottom: 2rem;
            line-height: 1.6;
        }
        .order-info {
            background: #ffebee;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            border-left: 4px solid var(--red);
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
        .btn-danger {
            background: var(--red);
            box-shadow: 0 4px 12px rgba(229, 57, 53, 0.3);
        }
        .btn-danger:hover {
            background: #B71C1C;
            box-shadow: 0 6px 16px rgba(229, 57, 53, 0.4);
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
        <div class="error-icon">✗</div>
        <h1 class="result-title">Payment Sucessfull</h1>
        <p class="result-message">Your payment could not be processed. This could be due to insufficient balance, network issues, or payment cancellation.</p>
        
        <?php if ($order_id): ?>
        <div class="order-info">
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
        
        <!-- Action Buttons -->
        <div>
            <a href="../views/home.php" class="btn">Return to Home</a>
            <?php if ($order_id): ?>
                <a href="../views/payment.php?order_id=<?= urlencode($order_id) ?>" class="btn btn-danger">Try Again</a>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>

