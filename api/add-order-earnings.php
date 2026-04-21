<?php
/**
 * API to add order earnings to farmer's wallet
 * Called when an order is completed
 */

session_start();
header('Content-Type: application/json');

include '../config/database.php';
include '../includes/wallet_functions.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

// Get order ID from request
$order_id = isset($_POST['order_id']) ? intval($_POST['order_id']) : 0;

if ($order_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid order ID']);
    exit();
}

// Get order details
$stmt = $conn->prepare("SELECT * FROM orders WHERE id = ?");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    echo json_encode(['success' => false, 'message' => 'Order not found']);
    exit();
}

$order = $result->fetch_assoc();
$stmt->close();

// Check if order is already completed
if ($order['status'] != 'completed') {
    echo json_encode(['success' => false, 'message' => 'Order is not completed yet']);
    exit();
}

// Get order items to calculate earnings for each farmer
$items_stmt = $conn->prepare("
    SELECT oi.*, p.user_id as farmer_id, p.name as product_name
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    WHERE oi.order_id = ?
");
$items_stmt->bind_param("i", $order_id);
$items_stmt->execute();
$items_result = $items_stmt->get_result();

$farmers_earnings = [];

while ($item = $items_result->fetch_assoc()) {
    $farmer_id = $item['farmer_id'];
    // Calculate earnings (90% to farmer, 10% commission)
    $earnings = floatval($item['subtotal']) * 0.90;
    
    if (!isset($farmers_earnings[$farmer_id])) {
        $farmers_earnings[$farmer_id] = 0;
    }
    $farmers_earnings[$farmer_id] += $earnings;
}
$items_stmt->close();

// Credit each farmer's wallet
$results = [];
foreach ($farmers_earnings as $farmer_id => $amount) {
    // Check if earnings already added for this order
    $check_stmt = $conn->prepare("SELECT id FROM wallet_transactions WHERE reference_id = ? AND reference_type = 'order' AND user_id = ?");
    $check_stmt->bind_param("ii", $order_id, $farmer_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows > 0) {
        $check_stmt->close();
        $results[] = ['farmer_id' => $farmer_id, 'status' => 'already_added', 'amount' => $amount];
        continue;
    }
    $check_stmt->close();
    
    // Get farmer name for description
    $farmer_stmt = $conn->prepare("SELECT name FROM users WHERE id = ?");
    $farmer_stmt->bind_param("i", $farmer_id);
    $farmer_stmt->execute();
    $farmer_result = $farmer_stmt->get_result();
    $farmer = $farmer_result->fetch_assoc();
    $farmer_stmt->close();
    
    // Credit wallet
    $description = "Order #$order_id - Product sales earnings";
    $result = credit_wallet($conn, $farmer_id, $amount, $description, $order_id, 'order');
    
    $results[] = [
        'farmer_id' => $farmer_id,
        'farmer_name' => $farmer['name'],
        'status' => $result['success'] ? 'credited' : 'failed',
        'amount' => $amount,
        'message' => $result['message']
    ];
}

echo json_encode([
    'success' => true,
    'message' => 'Earnings processed successfully',
    'order_id' => $order_id,
    'farmers_credited' => $results
]);

$conn->close();
?>
