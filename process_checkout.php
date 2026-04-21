<?php
/**
 * Process Checkout - Create Order in Database
 * 
 * This file creates the order in the database before Razorpay payment
 * It validates the checkout form and creates a pending order
 * 
 * Security: Only logged-in users can access this file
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
    'includes/cart-functions.php',
'includes/coupon_functions.php',
        'includes/email_functions.php'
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
$user_type = $_SESSION['user_type'] ?? '';

// Check if request is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method'
    ]);
    exit;
}

// Prevent double-click / multiple submissions (Rate limiting to 5 seconds)
if (isset($_SESSION['last_checkout_time']) && (time() - $_SESSION['last_checkout_time']) < 5) {
    echo json_encode([
        'success' => false,
        'message' => 'Processing your previous request. Please wait a moment.'
    ]);
    exit;
}
$_SESSION['last_checkout_time'] = time();

// Check if user is blocked
$stmt_blocked = $conn->prepare("SELECT is_blocked FROM users WHERE id = ?");
$stmt_blocked->bind_param("i", $user_id);
$stmt_blocked->execute();
$user_blocked = $stmt_blocked->get_result()->fetch_assoc()['is_blocked'] ?? 0;
// Get cart contents
$cart_items = get_cart_contents($conn, $user_id);
$cart_total = get_cart_total($conn, $user_id);

// Check if cart is empty
if (empty($cart_items)) {
    unset($_SESSION['last_checkout_time']);
    echo json_encode([
        'success' => false,
        'message' => 'Your cart is empty'
    ]);
    exit;
}

try {
    // Check if user is blocked
    $stmt = $conn->prepare("SELECT is_blocked FROM users WHERE id = ?");
    $blocked = 0;
    if ($stmt) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result && $result->num_rows > 0) {
            $blocked = $result->fetch_assoc()['is_blocked'] ?? 0;
        }
    }
    
    if($blocked == 1) {
        echo json_encode([
            'success' => false,
            'message' => 'Your account is blocked. Contact admin.'
        ]);
        exit;
    }

    // Farmers cannot checkout
    if ($user_type === 'farmer') {
        echo json_encode([
            'success' => false,
            'message' => 'Farmers cannot checkout'
        ]);
        exit;
    }

    // Get form data
    $name = sanitize_input($_POST['name'] ?? '');
    $email = sanitize_input($_POST['email'] ?? '');
    $phone = sanitize_input($_POST['phone'] ?? '');
    $address = sanitize_input($_POST['address'] ?? '');
    $city = sanitize_input($_POST['city'] ?? '');
    $state = sanitize_input($_POST['state'] ?? '');
    $zip = sanitize_input($_POST['zip'] ?? '');
    $payment_method = sanitize_input($_POST['payment_method'] ?? '');

    // Validation
    $errors = [];

    if (empty($name)) {
        $errors[] = "Name is required";
    }
    if (empty($email) || !validate_email($email)) {
        $errors[] = "Valid email is required";
    }
    if (empty($phone) || !validate_phone($phone)) {
        $errors[] = "Valid 10-digit phone number is required";
    }
    if (empty($address)) {
        $errors[] = "Address is required";
    }
    if (empty($city)) {
        $errors[] = "City is required";
    }
    if (empty($state)) {
        $errors[] = "State is required";
    }
    if (empty($zip)) {
        $errors[] = "ZIP code is required";
    }
    if (empty($payment_method)) {
        $errors[] = "Payment method is required";
    }

    if (!empty($errors)) {
        unset($_SESSION['last_checkout_time']);
        echo json_encode([
            'success' => false,
            'message' => implode(', ', $errors)
        ]);
        exit;
    }

    // Check stock availability
    $stock_check = check_stock_availability($conn, $cart_items);
    if (!$stock_check['success']) {
        unset($_SESSION['last_checkout_time']);
        echo json_encode([
            'success' => false,
            'message' => $stock_check['message']
        ]);
        exit;
    }

    // Include delivery functions
    if (file_exists('includes/delivery_functions.php')) {
        include_once 'includes/delivery_functions.php';
    }

    // Derive farmer_id from first cart item safely (assume single farmer for simplicity)
    $farmer_id = null;
    if (!empty($cart_items)) {
        $first_product_id = (int)$cart_items[0]['product_id'];
        $farmer_res = $conn->query("SELECT user_id FROM products WHERE id = $first_product_id");
        if ($farmer_res && $farmer_res->num_rows > 0) {
            $farmer_id = $farmer_res->fetch_assoc()['user_id'];
        }
    }

    // Start transaction
    $conn->begin_transaction();

    // Generate order number
    $order_number = 'ORD-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));

// Calculate totals
    $subtotal = $cart_total;
    $shipping = 50.00;
    
    // Apply coupon discount if available
    $discount_amount = 0;
    $applied_coupon = isset($_SESSION['applied_coupon']) ? $_SESSION['applied_coupon'] : null;
    
    if ($applied_coupon) {
        $discount_amount = $applied_coupon['discount_amount'];
    }
    
    $total = $subtotal + $shipping - $discount_amount;
    if ($total < 0) $total = 0;
    
    $status = 'pending';

    // Set payment details based on payment method
    if ($payment_method === 'razorpay') {
        $payment_details = 'pending';
    } else {
        $payment_details = 'Cash on Delivery';
    }

    // Create order in database
    // Create order with delivery fields (status now 'Pending')
    $status = 'Pending';
    $sql = "INSERT INTO orders (order_number, user_id, farmer_id, status, name, email, phone, address, city, state, zip, payment_method, payment_details, subtotal, shipping, total)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception("Failed to prepare order statement: " . $conn->error);
    }
    
    $stmt->bind_param("siisssssssssdddd", $order_number, $user_id, $farmer_id, $status, $name, $email, $phone, $address, $city, $state, $zip, $payment_method, $payment_details, $subtotal, $shipping, $total);

    if (!$stmt->execute()) {
        throw new Exception("Failed to create order");
    }

    $order_id = $conn->insert_id;

    // Add order items
    foreach ($cart_items as $item) {
        $sql = "INSERT INTO order_items (order_id, product_id, quantity, price, subtotal)
                VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            throw new Exception("Failed to prepare order items statement: " . $conn->error);
        }
        $subtotal_item = $item['price'] * $item['quantity'];
        $stmt->bind_param("iiidd", $order_id, $item['product_id'], $item['quantity'], $item['price'], $subtotal_item);
        
        if (!$stmt->execute()) {
            throw new Exception("Failed to add order items");
        }
    }

    // Commit transaction
    $conn->commit();

    // Send email notification to farmer (non-blocking)
    if (function_exists('sendOrderNotificationToFarmer')) {
        sendOrderNotificationToFarmer($conn, $order_id);
    }

    // If Razorpay payment, create Razorpay order using SDK
    if ($payment_method === 'razorpay') {
        // Initialize Razorpay API with SDK
        $key_id = get_razorpay_key_id();
        $key_secret = get_razorpay_key_secret();
        
        $api = new \Razorpay\Api\Api($key_id, $key_secret);
        
        // Calculate amount in paise (Razorpay uses smallest currency unit)
        $amount_in_paise = (int)($total * 100);
        
        // Create Razorpay order
        $razorpay_order = $api->order->create([
            'amount' => $amount_in_paise,
            'currency' => 'INR',
            'receipt' => 'FM-' . time() . '-' . $user_id,
            'payment_capture' => 1,
            'notes' => [
                'order_id' => $order_id,
                'order_number' => $order_number,
                'user_id' => $user_id,
                'user_name' => $name,
                'user_email' => $email
            ]
        ]);
        
        // Get Razorpay order ID
        $razorpay_order_id = $razorpay_order->id;
        
        // Order created successfully
        echo json_encode([
            'success' => true,
            'order_id' => $order_id,
            'order_number' => $order_number,
            'razorpay_order_id' => $razorpay_order_id,
            'amount' => $total,
            'amount_in_paise' => $amount_in_paise,
            'currency' => 'INR',
            'user_name' => $name,
            'user_email' => $email,
            'user_phone' => $phone,
            'payment_method' => 'razorpay'
        ]);
    } else {
        // COD payment - order is already created
        // Clear cart
        $sql = "DELETE FROM cart WHERE user_id = ?";
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
        }

        echo json_encode([
            'success' => true,
            'order_id' => $order_id,
            'order_number' => $order_number,
            'payment_method' => 'cod',
            'redirect_url' => 'order-success.php?order_id=' . $order_id
        ]);
    }

} catch (Exception $e) {
    // Rollback transaction
    try {
        $conn->rollback();
    } catch (Exception $rollback_e) {
        // Connection may have been lost
    }
    unset($_SESSION['last_checkout_time']);
    
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
} catch (Throwable $e) {
    unset($_SESSION['last_checkout_time']);
    // Catch any unexpected errors and return JSON
    header('Content-Type: application/json');
    // Log the actual error for debugging
    $errorMsg = $e->getMessage();
    error_log("Checkout Error: " . $errorMsg);
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $errorMsg
    ]);
}
?>
