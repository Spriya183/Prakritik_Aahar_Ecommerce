# eSewa ePay v2 Payment Integration

## Overview
Complete eSewa ePay v2 payment integration using HMAC SHA256 signature validation and secure payment verification.

## Files Structure
```
user/payment/
├── config.php            # Configuration (keys, URLs, signature functions)
├── pay.php               # Payment redirect handler
├── success.php           # Success response handler
├── failure.php           # Failure handler
└── status_check.php      # Status check API fallback
```

## Configuration

### Environment
- **Current**: TEST/RC Environment
- **Merchant Code**: EPAYTEST
- **Secret Key**: 8gBm/:&EnhH.1/q

### Endpoints
- **Payment URL**: https://rc-epay.esewa.com.np/api/epay/main/v2/form
- **Status Check**: https://rc.esewa.com.np/api/epay/transaction/status/

### Switching to Production
Edit `config.php`:
1. Change `ESEWA_ENV` to `'production'`
2. Update merchant code and secret key
3. URLs will automatically switch to production endpoints

## Payment Flow

### 1. Initiate Payment
- User selects eSewa payment method
- Redirects to `pay.php?order_id=XXX&amount=YYY`
- System generates HMAC SHA256 signature
- Auto-submits form to eSewa

### 2. Success Response
- eSewa redirects to `success.php` with Base64 encoded JSON
- System decodes and verifies signature
- Updates order and payment status
- If verification fails, redirects to status check

### 3. Failure Response
- eSewa redirects to `failure.php`
- Updates payment status to Failed
- User can retry payment

### 4. Status Check (Fallback)
- Used when response not received or timeout
- Directly queries eSewa API
- Verifies payment status
- Updates records accordingly

## Security Features

✅ HMAC SHA256 signature generation
✅ Base64 encoded signatures
✅ Signature verification on response
✅ Transaction UUID validation
✅ Amount matching verification
✅ Duplicate payment prevention
✅ Secure secret key storage

## Database Tables

### payment
- Stores payment records
- Links to orders
- Tracks payment method and status

### payment_transactions
- Stores eSewa transaction details
- Records response data
- Used for audit and verification

## Usage

### From Payment Page
```php
// User selects eSewa and submits
// Automatically redirects to pay.php
```

### Direct Access
```php
// Redirect to payment
header('Location: payment/pay.php?order_id=ORDER-123&amount=1000.00');
```

## Testing

### Test Credentials
- Use eSewa test account
- Test with various amounts
- Verify signature generation
- Test failure scenarios

### Production Checklist
- [ ] Update config.php with production credentials
- [ ] Test with real eSewa account
- [ ] Verify SSL certificates
- [ ] Test all payment flows
- [ ] Monitor payment transactions

## Error Handling

- Invalid signatures are rejected
- Failed payments are logged
- Status check used as fallback
- User-friendly error messages

## Support

For issues or questions:
1. Check error logs
2. Verify configuration
3. Test with eSewa test environment
4. Contact eSewa support if needed

