# Razorpay Payment Gateway Integration for Farmers Market

This document provides step-by-step instructions to integrate Razorpay payment gateway into your Farmers Market (Kisan Bazaar) project.

## Files Created

1. **config/razorpay.php** - Configuration file for Razorpay API keys
2. **create_payments_table.sql** - SQL to create payments table
3. **process_checkout.php** - Process checkout and create orders
4. **payment_verify.php** - Verify payment signature securely
5. **api/get-razorpay-key.php** - API to get Razorpay key securely
6. **checkout.php** - Updated checkout page with Razorpay integration

---

## Step-by-Step Setup Guide

### Step 1: Get Razorpay API Keys

1. Go to [Razorpay Dashboard](https://dashboard.razorpay.com/)
2. Sign up or Login to your account
3. Navigate to **Settings** → **API Keys**
4. Copy your:
   - **Key ID** (starts with `rzp_`)
   - **Key Secret** (starts with `rzp_`)

### Step 2: Update Configuration

Edit `config/razorpay.php` and replace the placeholder keys:

```
php
$razorpay_key_id = 'rzp_test_YOUR_KEY_ID_HERE';      // Replace with your actual Key ID
$razorpay_key_secret = 'YOUR_KEY_SECRET_HERE';         // Replace with your actual Key Secret
```

**Important:** 
- For Testing: Use test mode keys (starts with `rzp_test_`)
- For Production: Use live mode keys (starts with `rzp_live_`)

### Step 3: Create Payments Table

Run the SQL file in phpMyAdmin or MySQL:

1. Open phpMyAdmin
2. Select your `farmers_market` database
3. Go to **SQL** tab
4. Copy and paste the contents of `create_payments_table.sql`
5. Click **Go** to execute

Or run this SQL directly:

```
sql
CREATE TABLE IF NOT EXISTS `payments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `razorpay_payment_id` varchar(100) DEFAULT NULL,
  `razorpay_order_id` varchar(100) DEFAULT NULL,
  `razorpay_signature` varchar(255) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `currency` varchar(10) DEFAULT 'INR',
  `status` enum('pending','success','failed') DEFAULT 'pending',
  `payment_method` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_order_id` (`order_id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_razorpay_order_id` (`razorpay_order_id`),
  KEY `idx_razorpay_payment_id` (`razorpay_payment_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
```

### Step 4: Test the Integration

1. Add items to cart
2. Go to checkout page
3. Fill in shipping details
4. Select "Pay Online with Razorpay"
5. Click "Place Order"
6. Complete payment with test card

**Test Card Details:**
- Card Number: 5267 3181 8797 5449
- Expiry: Any future date (e.g., 12/28)
- CVV: Any 3 digits (e.g., 123)
- OTP: Any 6 digits (e.g., 123456)

### Step 5: Go Live

Once testing is complete:

1. Switch to live keys in `config/razorpay.php`:
```
php
$razorpay_test_mode = false;
```

2. Update the Razorpay key ID in checkout.php if needed

---

## Security Features

✅ **Server-side verification** - Payment signature verified on server
✅ **Secret key protected** - Never exposed to frontend
✅ **Secure API calls** - All Razorpay API calls from server
✅ **Input validation** - Form data validated before processing
✅ **Database transactions** - Order creation uses transactions

---

## How It Works

### Checkout Flow:

1. **User clicks "Place Order"**
   - Form data sent via AJAX to `process_checkout.php`
   - Order created in database with "pending" status
   - If Razorpay selected, Razorpay order created

2. **Razorpay Checkout Opens**
   - User sees Razorpay payment popup
   - User enters card details and completes payment

3. **Payment Verification**
   - Razorpay returns payment details
   - `payment_verify.php` verifies signature server-side
   - Payment saved to database
   - Order updated to "paid" status

4. **Success**
   - User redirected to order success page

---

## Troubleshooting

### Issue: "Payment service error"
- Check your Razorpay keys are correct in `config/razorpay.php`
- Verify your internet connection
- Check Razorpay dashboard for API errors

### Issue: "Payment verification failed"
- This usually means the signature didn't match
- Check that `payment_verify.php` is receiving all required parameters
- Ensure your key secret is correct

### Issue: Order not created
- Check database connection in `config/database.php`
- Verify cart is not empty
- Ensure user is logged in

---

## Support

- Razorpay Documentation: https://razorpay.com/docs/
- Razorpay Support: https://razorpay.com/support/
- Farmers Market Project: Kisan Bazaar

---

## License

This integration is provided as-is for the Farmers Market (Kisan Bazaar) project.
