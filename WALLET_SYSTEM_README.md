# Wallet and Withdrawal System - Farmers Market

This document describes the Wallet and Withdrawal System implementation for the Farmers Market project with Razorpay Integration.

## Features

### 1. Wallet System
- Every farmer has a wallet with balance tracking
- When an order is completed, earnings are automatically added to the farmer's wallet
- 90% of order value goes to farmer, 10% is platform commission

### 2. Wallet Page (`wallet.php`)
- Shows current wallet balance
- Shows total earnings and total withdrawn
- Displays transaction history (credit/debit)
- Quick access to withdrawal request

### 3. Withdrawal Request (`withdrawal-request.php`)
- Form with withdrawal amount, bank account/UPI details
- Validates minimum withdrawal amount (₹100)
- Validates sufficient balance before submission
- Auto-debits wallet on submission (holds the amount)
- Shows withdrawal history

### 4. Admin Panel (`admin-withdrawals.php`)
- View all withdrawal requests
- Approve/reject withdrawals
- Process Razorpay payouts on approval
- Refunds to wallet on rejection

### 5. Razorpay Integration
- Uses Razorpay Payout API in Test Mode
- Creates Contact → Fund Account → Payout flow
- Stores payout ID and response in database
- Works with Bank Transfer and UPI

## Database Tables

### `wallets`
- `id` - Primary key
- `user_id` - Foreign key to users
- `balance` - Current available balance
- `total_earnings` - Cumulative earnings
- `total_withdrawn` - Cumulative withdrawals
- `created_at`, `updated_at` - Timestamps

### `wallet_transactions`
- `id` - Primary key
- `user_id` - Foreign key to users
- `amount` - Transaction amount
- `type` - 'credit' or 'debit'
- `description` - Transaction description
- `reference_id` - Related entity ID
- `reference_type` - Type of reference (order, withdrawal)
- `created_at` - Timestamp

### `withdrawals` (updated)
- Added columns:
  - `razorpay_contact_id` - Razorpay contact ID
  - `razorpay_fund_account_id` - Razorpay fund account ID
  - `razorpay_payout_id` - Razorpay payout ID
  - `razorpay_response` - JSON response from Razorpay
  - `payout_status` - Status of payout
  - `processed_at` - Processing timestamp
  - `admin_note` - Admin comments

## Files Created/Modified

### New Files
1. `wallet_system_schema.sql` - Database schema
2. `includes/wallet_functions.php` - Wallet utility functions
3. `wallet.php` - Farmer wallet page
4. `withdrawal-request.php` - Withdrawal request form
5. `admin-withdrawals.php` - Admin withdrawal management
6. `api/add-order-earnings.php` - API to add earnings to wallet

### Modified Files
1. `dashboard.php` - Added wallet link
2. `config/razorpay.php` - Already existed (test mode keys)

## How to Use

### 1. Run the Database Schema
Execute `wallet_system_schema.sql` in phpMyAdmin or via command line:
```
sql
source wallet_system_schema.sql
```

### 2. Access Wallet
- Login as a farmer
- Go to Dashboard
- Click "My Wallet" button

### 3. Request Withdrawal
- From wallet page, click "Withdraw"
- Enter amount (minimum ₹100)
- Select payment method (UPI or Bank Transfer)
- Fill in details
- Submit request

### 4. Admin Approval
- Login as admin
- Go to "Withdrawals" in sidebar
- View pending requests
- Click "Approve" to process Razorpay payout
- Click "Reject" to refund to wallet

## API Endpoints

### `api/add-order-earnings.php`
Adds order earnings to farmer's wallet when order is completed.

**Parameters:**
- `order_id` - Order ID

**Response:**
```
json
{
  "success": true,
  "message": "Earnings processed successfully",
  "order_id": 123,
  "farmers_credited": [...]
}
```

## Security Features
- Session-based authentication
- Input validation and sanitization
- SQL injection prevention (prepared statements)
- Balance check before withdrawal
- Minimum withdrawal amount validation

## Razorpay Test Mode
The system uses Razorpay Test Mode with the following test credentials:
- Key ID: `rzp_test_SKMIWeFOWO2pxU`
- Key Secret: `Yhye0p4yf05rDuyrub6gbaei`

Note: Replace these with your own test keys in `config/razorpay.php` for production use.

## Flow Diagram

```
Order Completed
      ↓
Farmer Wallet Credited (90% of order value)
      ↓
Farmer Requests Withdrawal
      ↓
Wallet Debited (amount held)
      ↓
Admin Reviews Request
      ↓
Approve → Razorpay Payout → Status Updated
OR
Reject → Amount Refunded to Wallet
```

## Notes
- The system automatically credits earnings when orders are completed
- Farmers can track all transactions in their wallet
- Admin can process multiple withdrawals at once
- All transactions are logged for audit purposes
