<?php
/**
 * SIMPLE & CLEAN Delivery Functions
 */

// ✅ Update Order Status
function updateOrderStatus($conn, $order_id, $status) {
    $stmt = $conn->prepare("UPDATE orders SET status=? WHERE id=?");
    $stmt->bind_param("si", $status, $order_id);
    return $stmt->execute();
}

// ✅ Assign Delivery (with third-party partner)
function assignDelivery($conn, $order_id, $partner, $name, $contact) {

    // Ensure partner_name column exists to prevent query failure
    $check_partner = $conn->query("SHOW COLUMNS FROM deliveries LIKE 'partner_name'");
    if ($check_partner && $check_partner->num_rows == 0) {
        $conn->query("ALTER TABLE deliveries ADD COLUMN partner_name VARCHAR(100) NULL AFTER order_id");
    }

    // Check order accepted
    $stmt = $conn->prepare("SELECT status FROM orders WHERE id=?");
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();

    if (!$result || ($result['status'] != 'Accepted' && $result['status'] != 'Out for Delivery')) return false;

    // Check if delivery already exists
    $check = $conn->query("SELECT id FROM deliveries WHERE order_id=$order_id");
    if ($check->num_rows > 0) {
        $stmt = $conn->prepare("UPDATE deliveries SET partner_name=?, delivery_boy_name=?, contact=? WHERE order_id=?");
        $stmt->bind_param("sssi", $partner, $name, $contact, $order_id);
    } else {
        // Insert delivery with partner
        $stmt = $conn->prepare("
            INSERT INTO deliveries (order_id, partner_name, delivery_boy_name, contact, status) 
            VALUES (?, ?, ?, ?, 'assigned')
        ");
        $stmt->bind_param("isss", $order_id, $partner, $name, $contact);
    }

    if ($stmt->execute()) {
        // Update order status
        updateOrderStatus($conn, $order_id, 'Out for Delivery');
        return true;
    }

    return false;
}

// ✅ Get Delivery Info
function getDeliveryInfo($conn, $order_id) {
    $stmt = $conn->prepare("SELECT * FROM deliveries WHERE order_id=?");
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

// ✅ Update Delivery Status
function updateDeliveryStatus($conn, $order_id, $status) {
    $stmt = $conn->prepare("UPDATE deliveries SET status=? WHERE order_id=?");
    $stmt->bind_param("si", $status, $order_id);
    return $stmt->execute();
}

// ✅ User Orders
function getUserOrders($conn, $user_id) {
    $stmt = $conn->prepare("
        SELECT o.*, d.partner_name, d.delivery_boy_name, d.contact, d.status as delivery_status
        FROM orders o
        LEFT JOIN deliveries d ON o.id = d.order_id
        WHERE o.user_id=?
        ORDER BY o.created_at DESC
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    return $stmt->get_result();
}

// ✅ Farmer Orders
function getFarmerOrders($conn, $farmer_id) {
    $stmt = $conn->prepare("
        SELECT o.*, u.name as buyer_name
        FROM orders o
        JOIN users u ON o.user_id = u.id
        WHERE o.farmer_id=?
        ORDER BY o.created_at DESC
    ");
    $stmt->bind_param("i", $farmer_id);
    $stmt->execute();
    return $stmt->get_result();
}

// ✅ Admin Orders (Accepted only)
function getAdminOrders($conn) {
    return $conn->query("SELECT * FROM orders WHERE status='Accepted'");
}

?>
