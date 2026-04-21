<?php
/**
 * Verify Razorpay Payment
 * 
 * This file verifies the payment signature from Razorpay
 * and saves the payment details to the database
 * 
 * Security: Server-side verification is critical!
 * Never trust payment status from frontend alone
 */

// Set error reporting to avoid exposing errors in JSON
error_reporting(0);
ini_set('display_errors', 0);

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include required files - with error handling
$required_files = [
    'config/database.php',
    'config/razorpay.php',
    'includes/functions.php',
    'includes/cart-functions.php'
];

foreach ($required_files as $file) {
    if (!file_exists($file)) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'Configuration error: ' . $file . ' not found'
        ]);
        exit;
    }
    include $file;
}

// Include Razorpay SDK
if (!file_exists('vendor/autoload.php')) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => 'Payment SDK not found'
    ]);
    exit;
}
require_once 'vendor/autoload.php';

// Set response type to JSON
header('Content-Type: application/json');
header('Cache-Control: no-cache, no-store, must-revalidate');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Please login to continue'
    ]);
    exit;
}

$user_id = $_SESSION['user_id'];

// Check if request is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method'
    ]);
    exit;
}

// Get payment data from frontend
$razorpay_payment_id = $_POST['razorpay_payment_id'] ?? '';
$razorpay_order_id = $_POST['razorpay_order_id'] ?? '';
$razorpay_signature = $_POST['razorpay_signature'] ?? '';
$order_id = (int)($_POST['order_id'] ?? 0);

// Validate required fields
if (empty($razorpay_payment_id)) {
    echo json_encode([
        'success' => false,
        'message' => 'Payment ID is required'
    ]);
    exit;
}

if (empty($razorpay_order_id)) {
    echo json_encode([
        'success' => false,
        'message' => 'Order ID is required'
    ]);
    exit;
}

if (empty($razorpay_signature)) {
    echo json_encode([
        'success' => false,
        'message' => 'Signature is required'
    ]);
    exit;
}

// =====================================================
// STEP 1: Verify Signature using Razorpay SDK
// =====================================================

try {
    $key_secret = get_razorpay_key_secret();
    
    // Create API instance
    $api = new \Razorpay\Api\Api(get_razorpay_key_id(), $key_secret);
    
    // Verify the signature
    $attributes = [
        'razorpay_order_id' => $razorpay_order_id,
        'razorpay_payment_id' => $razorpay_payment_id,
        'razorpay_signature' => $razorpay_signature
    ];
    
    $api->utility->verifyPaymentSignature($attributes);
    
} catch (\Razorpay\Api\Errors\SignatureVerificationError $e) {
    // Signature verification failed
    echo json_encode([
        'success' => false,
        'message' => 'Payment verification failed - Invalid signature: ' . $e->getMessage()
    ]);
    exit;
} catch (Throwable $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Payment verification error'
    ]);
    exit;
}

// =====================================================
// STEP 2: Get Order Details from Database
// =====================================================

// Get order details
$sql = "SELECT * FROM orders WHERE id = ? AND user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Order not found'
    ]);
    exit;
}

$order = $result->fetch_assoc();

// Check if order is already paid
// payment_details will be 'pending' for razorpay orders before payment
// If it contains JSON with razorpay_payment_id, then it's already paid
if ($order['payment_method'] === 'razorpay' && !empty($order['payment_details']) && $order['payment_details'] !== 'pending' && $order['payment_details'] !== 'Cash on Delivery') {
    echo json_encode([
        'success' => false,
        'message' => 'Order is already paid'
    ]);
    exit;
}

// =====================================================
// STEP 3: Save Payment to Database
// =====================================================

// Insert payment record
$sql = "INSERT INTO payments (order_id, user_id, razorpay_payment_id, razorpay_order_id, razorpay_signature, amount, status) 
        VALUES (?, ?, ?, ?, ?, ?, 'success')";

$stmt = $conn->prepare($sql);
$stmt->bind_param("iisssd", $order_id, $user_id, $razorpay_payment_id, $razorpay_order_id, $razorpay_signature, $order['total']);

if (!$stmt->execute()) {
    echo json_encode([
        'success' => false,
        'message' => 'Failed to save payment details'
    ]);
    exit;
}

$payment_id = $conn->insert_id;

// =====================================================
// STEP 4: Update Order Status
// =====================================================

// Update order with payment details
$payment_details = json_encode([
    'razorpay_payment_id' => $razorpay_payment_id,
    'razorpay_order_id' => $razorpay_order_id,
    'payment_id' => $payment_id
]);

$sql = "UPDATE orders SET payment_method = 'razorpay', payment_details = ?, status = 'confirmed' WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("si", $payment_details, $order_id);

if (!$stmt->execute()) {
    echo json_encode([
        'success' => false,
        'message' => 'Failed to update order status'
    ]);
    exit;
}

// =====================================================
// STEP 5: Clear Cart After Successful Payment
// =====================================================

$sql = "DELETE FROM cart WHERE user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();

// =====================================================
// STEP 6: Return Success
// =====================================================

echo json_encode([
    'success' => true,
    'message' => 'Payment successful!',
    'payment_id' => $payment_id,
    'order_id' => $order_id,
    'order_number' => $order['order_number'],
    'redirect_url' => 'order-success.php?order_id=' . $order_id . '&payment=success'
]);

// Optional: You can also send confirmation email here
?>
