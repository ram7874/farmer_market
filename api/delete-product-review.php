<?php
/**
 * API Endpoint: Delete Product Review
 * Admin can delete inappropriate reviews
 */

header('Content-Type: application/json');
session_start();

include '../config/database.php';
include '../includes/functions.php';
include '../includes/review_functions.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id']) || !isset($_SESSION['is_admin'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized access'
    ]);
    exit();
}

// Check if request is POST
if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method'
    ]);
    exit();
}

// Get input data
$review_id = isset($_POST['review_id']) ? intval($_POST['review_id']) : 0;

if ($review_id <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid review ID'
    ]);
    exit();
}

// Delete review
if (delete_product_review($conn, $review_id)) {
    echo json_encode([
        'success' => true,
        'message' => 'Review deleted successfully'
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Failed to delete review'
    ]);
}

$conn->close();
