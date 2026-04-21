<?php
/**
 * API: Apply Coupon
 * Validates and applies a coupon code to the current cart/order
 */

error_reporting(0);
ini_set('display_errors', 0);

// Set response type to JSON
header('Content-Type: application/json');
header('Cache-Control: no-cache, no-store, must-revalidate');

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include required files
if (!file_exists('../config/database.php')) {
    echo json_encode(['success' => false, 'message' => 'Configuration error']);
    exit;
}
include '../config/database.php';
include '../includes/coupon_functions.php';
include '../includes/cart-functions.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login to apply coupon']);
    exit;
}

$user_id = $_SESSION['user_id'];

// Check request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

// Get coupon code from POST
$coupon_code = isset($_POST['coupon_code']) ? trim($_POST['coupon_code']) : '';

// Get order amount from POST (cart total)
$order_amount = isset($_POST['order_amount']) ? floatval($_POST['order_amount']) : 0;

if (empty($coupon_code)) {
    echo json_encode(['success' => false, 'message' => 'Please enter a coupon code']);
    exit;
}

if ($order_amount <= 0) {
    // Try to get cart total if not provided
    $order_amount = get_cart_total($conn, $user_id);
    
    if ($order_amount <= 0) {
        echo json_encode(['success' => false, 'message' => 'Your cart is empty']);
        exit;
    }
}

// Validate the coupon
$validation = validate_coupon($conn, $coupon_code, $order_amount, $user_id);

if (!$validation['success']) {
    echo json_encode([
        'success' => false,
        'message' => $validation['message']
    ]);
    exit;
}

// Coupon is valid - calculate discount
$coupon = $validation['coupon'];
$discount_amount = calculate_discount($coupon, $order_amount);

// Calculate final amount
$final_amount = $order_amount - $discount_amount;

// Store coupon in session for checkout processing
$_SESSION['applied_coupon'] = [
    'coupon_id' => $coupon['id'],
    'coupon_code' => $coupon['coupon_code'],
    'discount_type' => $coupon['discount_type'],
    'discount_value' => $coupon['discount_value'],
    'discount_amount' => $discount_amount
];

echo json_encode([
    'success' => true,
    'message' => 'Coupon Applied Successfully! 🎉',
    'coupon' => [
        'code' => $coupon['coupon_code'],
        'type' => $coupon['discount_type'],
        'value' => $coupon['discount_value'],
        'display' => format_discount_value($coupon)
    ],
    'discount_amount' => $discount_amount,
    'order_amount' => $order_amount,
    'final_amount' => $final_amount
]);
