<?php
session_start();
include '../config/database.php';
include '../includes/functions.php';
include '../includes/cart-functions.php';

// Set headers for JSON response
header('Content-Type: application/json');

// Check if user is logged in
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;

// Get cart count
$cart_count = get_cart_count($conn, $user_id);

// Return response
echo json_encode(['count' => $cart_count]);
?>
