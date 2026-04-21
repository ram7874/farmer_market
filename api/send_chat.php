<?php
/**
 * Handle Chatbot Requests
 */

// Disable error reporting for production to prevent JSON errors
error_reporting(0);
ini_set('display_errors', 0);

header('Content-Type: application/json');

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

// Get message
$message = isset($_POST['message']) ? trim($_POST['message']) : '';

if (empty($message)) {
    echo json_encode(['success' => false, 'message' => 'Please type a message']);
    exit;
}

// Process message and generate response
$response = get_bot_response($message);

echo json_encode([
    'success' => true,
    'response' => $response
]);

/**
 * Simple keyword-based response logic
 */
function get_bot_response($msg) {
    $msg = strtolower($msg);
    
    // Greetings
    if (strpos($msg, 'hello') !== false || strpos($msg, 'hi') !== false || strpos($msg, 'hey') !== false) {
        return "Hello! Welcome to Farmers Market. How can I help you today?";
    }
    
    // Order related
    if (strpos($msg, 'order') !== false || strpos($msg, 'buy') !== false) {
        return "To place an order, please browse our Products page, add items to your cart, and proceed to checkout.";
    }
    
    // Product related
    if (strpos($msg, 'product') !== false || strpos($msg, 'item') !== false || strpos($msg, 'vegetable') !== false || strpos($msg, 'fruit') !== false) {
        return "We offer fresh vegetables, fruits, grains, and dairy products directly from farmers. Check our Products page for the latest stock.";
    }
    
    // Delivery
    if (strpos($msg, 'deliver') !== false || strpos($msg, 'shipping') !== false) {
        return "We deliver within 24-48 hours. Shipping is free for orders above ₹500.";
    }
    
    // Payment
    if (strpos($msg, 'pay') !== false || strpos($msg, 'cod') !== false) {
        return "We accept Online Payments (UPI, Credit/Debit Cards) and Cash on Delivery (COD).";
    }
    
    // Register/Login
    if (strpos($msg, 'register') !== false || strpos($msg, 'signup') !== false || strpos($msg, 'login') !== false) {
        return "You can register as a Customer, Farmer, or Vendor. Click on the 'Register' or 'Login' link in the navigation menu.";
    }
    
    // Contact
    if (strpos($msg, 'contact') !== false || strpos($msg, 'support') !== false || strpos($msg, 'help') !== false) {
        return "You can reach our support team at info@farmersmarket.com or call us at +91 9876543210.";
    }
    
    // Default response
    return "I'm sorry, I didn't quite understand that. You can ask me about orders, products, delivery, or payments.";
}
?>