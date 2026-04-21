<?php
/**
 * API: Remove Coupon
 * Removes the applied coupon from the session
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

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login']);
    exit;
}

// Check request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

// Remove coupon from session
if (isset($_SESSION['applied_coupon'])) {
    unset($_SESSION['applied_coupon']);
    echo json_encode([
        'success' => true,
        'message' => 'Coupon removed successfully'
    ]);
} else {
    echo json_encode([
        'success' => true,
        'message' => 'No coupon to remove'
    ]);
}
