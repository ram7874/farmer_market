<?php
session_start();
header('Content-Type: application/json');

include 'config/database.php';
include 'includes/delivery_functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false]);
    exit;
}

$action = $_POST['action'] ?? '';
$order_id = (int)($_POST['order_id'] ?? 0);

if (!$order_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid order']);
    exit;
}

$is_admin = isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true;
if (!isset($_SESSION['user_id']) && !$is_admin) {
    echo json_encode(['success' => false, 'message' => 'Login required']);
    exit;
}

$user_id = $_SESSION['user_id'] ?? null;
$user_type = $_SESSION['user_type'] ?? ($is_admin ? 'admin' : '');

switch ($action) {

    // ✅ FARMER ACCEPT
    case 'accept':

        if ($user_type !== 'farmer') exit(json_encode(['success'=>false]));

        // Check order belongs to farmer
        $stmt = $conn->prepare("SELECT status FROM orders WHERE id=? AND farmer_id=?");
        $stmt->bind_param("ii", $order_id, $user_id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();

        if (!$result || $result['status'] != 'Pending') {
            echo json_encode(['success'=>false, 'message'=>'Invalid action']);
            exit;
        }

        updateOrderStatus($conn, $order_id, 'Accepted');

        echo json_encode(['success'=>true]);
        break;


    // ❌ FARMER REJECT
    case 'reject':

        if ($user_type !== 'farmer') exit(json_encode(['success'=>false]));

        $stmt = $conn->prepare("SELECT status FROM orders WHERE id=? AND farmer_id=?");
        $stmt->bind_param("ii", $order_id, $user_id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();

        if (!$result || $result['status'] != 'Pending') {
            echo json_encode(['success'=>false]);
            exit;
        }

        updateOrderStatus($conn, $order_id, 'Rejected');

        echo json_encode(['success'=>true]);
        break;


    // 🚚 ADMIN ASSIGN DELIVERY
    case 'assign_delivery':

        if (!$is_admin && $user_type !== 'admin') {
            echo json_encode(['success'=>false, 'message'=>'Admin only']);
            exit;
        }

        $partner = $_POST['partner_name'] ?? '';
        $name = $_POST['delivery_boy_name'] ?? '';
        $contact = $_POST['contact'] ?? '';

        if (!$partner || !$name || !$contact) {
            echo json_encode(['success'=>false, 'message'=>'All fields required']);
            exit;
        }

        if (assignDelivery($conn, $order_id, $partner, $name, $contact)) {
            echo json_encode(['success'=>true, 'message'=>'Delivery assigned successfully']);
        } else {
            echo json_encode(['success'=>false, 'message'=>'Failed to assign delivery']);
        }
        break;


    // 📦 UPDATE DELIVERY STATUS
    case 'update_status':

        if (!$is_admin && $user_type !== 'admin') {
            echo json_encode(['success'=>false, 'message'=>'Admin only']);
            exit;
        }

        $status = $_POST['status'] ?? '';

        $allowed = ['Picked', 'Out for Delivery', 'Delivered'];

        if (!in_array($status, $allowed)) {
            echo json_encode(['success'=>false]);
            exit;
        }

        updateOrderStatus($conn, $order_id, $status);
        updateDeliveryStatus($conn, $order_id, $status);

        echo json_encode(['success'=>true]);
        break;


    default:
        echo json_encode(['success'=>false]);
}
?>