<?php
/**
 * Get Razorpay Key ID - API Endpoint
 * 
 * This endpoint returns the Razorpay Key ID to the frontend
 * The secret key is never exposed
 */

// Set error reporting to avoid exposing errors in JSON
error_reporting(0);
ini_set('display_errors', 0);

// Start session if not started (needed for user authentication check)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');
header('Cache-Control: no-cache, no-store, must-revalidate');

try {
    // Include Razorpay config - correct path from api/ folder
    $config_path = dirname(__FILE__) . '/../config/razorpay.php';
    
    if (!file_exists($config_path)) {
        echo json_encode([
            'success' => false,
            'message' => 'Configuration file not found'
        ]);
        exit;
    }
    
    include $config_path;
    
    // Check if function exists
    if (!function_exists('get_razorpay_key_id')) {
        echo json_encode([
            'success' => false,
            'message' => 'Razorpay key function not found'
        ]);
        exit;
    }
    
    // Return the key ID (this is safe to expose publicly)
    echo json_encode([
        'success' => true,
        'key_id' => get_razorpay_key_id()
    ]);
} catch (Throwable $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error loading Razorpay key'
    ]);
}
?>
