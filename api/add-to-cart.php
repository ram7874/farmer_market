<?php
session_start();
include '../config/database.php';
include '../includes/functions.php';
include '../includes/cart-functions.php';

// Set headers for JSON response
header('Content-Type: application/json');

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Get input data
$product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
$quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 1;

// Validate input
if ($product_id <= 0 || $quantity <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid product or quantity']);
    exit;
}

// Check if user is logged in
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;

// Check user type
$user_type = isset($_SESSION['user_type']) ? $_SESSION['user_type'] : null;
if ($user_type === 'farmer') {
    echo json_encode(['success' => false, 'message' => 'Farmers cannot add items to cart']);
    exit;
}

// Add to cart
$result = add_to_cart($conn, $product_id, $quantity, $user_id);

// Return response
echo json_encode($result);
?>
