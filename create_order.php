<?php
/**
 * Create Razorpay Order - AJAX Endpoint
 * 
 * This file creates a Razorpay order when user clicks checkout
 * It returns the order ID needed to open Razorpay checkout popup
 * 
 * Security: Only logged-in users can access this file
 */

// Set error reporting to avoid exposing errors in JSON
error_reporting(0);
ini_set('display_errors', 0);

// Start session
session_start();

// Include required files
include 'config/database.php';
include 'config/razorpay.php';
include 'includes/functions.php';
include 'includes/cart-functions.php';

// Set response type to JSON
header('Content-Type: application/json');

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

// Get cart contents
$cart_items = get_cart_contents($conn, $user_id);
$cart_total = get_cart_total($conn, $user_id);

// Check if cart is empty
if (empty($cart_items)) {
    echo json_encode([
        'success' => false,
        'message' => 'Your cart is empty'
    ]);
    exit;
}

// Calculate total amount (in paise - Razorpay uses smallest currency unit)
// Add shipping cost
$shipping = 50.00;
$total_amount = $cart_total + $shipping;
$amount_in_paise = (int)($total_amount * 100); // Convert to paise

// Get user details for the order
$sql = "SELECT name, email, phone FROM users WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

// Validate user has required fields
if (empty($user['name']) || empty($user['email']) || empty($user['phone'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Please complete your profile before making payment'
    ]);
    exit;
}

// Generate unique receipt ID for this order
$receipt_id = 'FM-' . time() . '-' . $user_id;

// Prepare Razorpay API request
$key_secret = get_razorpay_key_secret();
$api_url = get_razorpay_api_url() . 'orders';

// Create order data
$order_data = [
    'amount' => $amount_in_paise,  // Amount in paise
    'currency' => 'INR',
    'receipt' => $receipt_id,
    'payment_capture' => 1,  // Auto-capture payment
    'notes' => [
        'user_id' => $user_id,
        'user_name' => $user['name'],
        'user_email' => $user['email'],
        'website' => 'Farmers Market'
    ]
];

// Convert to JSON
$json_order_data = json_encode($order_data);

// Initialize cURL for Razorpay API
$ch = curl_init($api_url);

// Set cURL options
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $json_order_data);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Authorization: Basic ' . base64_encode($key_secret . ':')
]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);

// Execute request
$response = curl_exec($ch);

// Check for cURL errors
if (curl_errno($ch)) {
    echo json_encode([
        'success' => false,
        'message' => 'Payment service error: ' . curl_error($ch)
    ]);
    curl_close($ch);
    exit;
}

curl_close($ch);

// Parse response
$response_data = json_decode($response, true);

// Check if order was created successfully
if (isset($response_data['id']) && !empty($response_data['id'])) {
    // Order created successfully
    echo json_encode([
        'success' => true,
        'razorpay_order_id' => $response_data['id'],
        'amount' => $total_amount,
        'amount_in_paise' => $amount_in_paise,
        'currency' => 'INR',
        'user_name' => $user['name'],
        'user_email' => $user['email'],
        'user_phone' => $user['phone']
    ]);
} else {
    // Failed to create order
    $error_message = 'Failed to create payment order';
    if (isset($response_data['error']['description'])) {
        $error_message = $response_data['error']['description'];
    }
    
    echo json_encode([
        'success' => false,
        'message' => $error_message,
        'debug' => $response_data
    ]);
}
?>
