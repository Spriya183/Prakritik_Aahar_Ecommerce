<?php
/**
 * eSewa ePay v2 Configuration
 * 
 * TEST/RC Environment Configuration
 * Switch to production by updating URLs and credentials
 */

// Environment: 'test' or 'production'
define('ESEWA_ENV', 'test');

// Merchant Configuration
define('ESEWA_MERCHANT_CODE', 'EPAYTEST');
define('ESEWA_SECRET_KEY', '8gBm/:&EnhH.1/q');

// eSewa Endpoints
if (ESEWA_ENV === 'test') {
    // TEST/RC Environment
    define('ESEWA_PAYMENT_URL', 'https://rc-epay.esewa.com.np/api/epay/main/v2/form');
    define('ESEWA_STATUS_CHECK_URL', 'https://rc.esewa.com.np/api/epay/transaction/status/');
} else {
    // PRODUCTION Environment
    define('ESEWA_PAYMENT_URL', 'https://epay.esewa.com.np/api/epay/main/v2/form');
    define('ESEWA_STATUS_CHECK_URL', 'https://esewa.com.np/api/epay/transaction/status/');
}

// Application URLs - Simple and reliable configuration
define('ESEWA_SUCCESS_URL', 'http://localhost/spriya/E-commerce/user/payment/success.php');
define('ESEWA_FAILURE_URL', 'http://localhost/spriya/E-commerce/user/payment/failure.php');

/**
 * Generate HMAC SHA256 Signature
 * 
 * @param array $data Key-value pairs of signed fields
 * @param string $secret Secret key
 * @return string Base64 encoded signature
 */
function generateSignature($data, $secret) {
    // Build message string in order: total_amount,transaction_uuid,product_code
    $message = "total_amount={$data['total_amount']},transaction_uuid={$data['transaction_uuid']},product_code={$data['product_code']}";
    
    // Generate HMAC SHA256
    $signature = hash_hmac('sha256', $message, $secret, true);
    
    // Base64 encode
    return base64_encode($signature);
}

/**
 * Verify Response Signature
 * 
 * @param array $response Response data from eSewa
 * @param string $secret Secret key
 * @return bool True if signature is valid
 */
function verifySignature($response, $secret) {
    if (!isset($response['signature']) || !isset($response['signed_field_names'])) {
        return false;
    }
    
    // Extract signed fields (order matters!)
    $signedFields = explode(',', $response['signed_field_names']);
    
    // Build message string in the exact order specified by signed_field_names
    $messageParts = [];
    foreach ($signedFields as $field) {
        $field = trim($field);
        if (isset($response[$field])) {
            $messageParts[] = "{$field}={$response[$field]}";
        }
    }
    $message = implode(',', $messageParts);
    
    // Generate expected signature using HMAC SHA256
    $expectedSignature = hash_hmac('sha256', $message, $secret, true);
    $expectedSignatureBase64 = base64_encode($expectedSignature);
    
    // Compare signatures using hash_equals to prevent timing attacks
    return hash_equals($expectedSignatureBase64, $response['signature']);
}

