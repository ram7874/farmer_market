<?php
/**
 * Wallet Functions for Farmers Market
 * Handles wallet operations including balance updates and transactions
 */

// Initialize wallet for a user if not exists
function initialize_wallet($conn, $user_id) {
    $stmt = $conn->prepare("INSERT IGNORE INTO wallets (user_id, balance, total_earnings, total_withdrawn) VALUES (?, 0, 0, 0)");
    $stmt->bind_param("i", $user_id);
    $result = $stmt->execute();
    $stmt->close();
    return $result;
}

// Get wallet by user ID
function get_wallet($conn, $user_id) {
    // First ensure wallet exists
    initialize_wallet($conn, $user_id);
    
    $stmt = $conn->prepare("SELECT * FROM wallets WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $wallet = $result->fetch_assoc();
    $stmt->close();
    
    return $wallet;
}

// Get wallet balance
function get_wallet_balance($conn, $user_id) {
    $wallet = get_wallet($conn, $user_id);
    return $wallet ? $wallet['balance'] : 0;
}

// Add money to wallet (credit)
function credit_wallet($conn, $user_id, $amount, $description, $reference_id = null, $reference_type = null) {
    // Ensure wallet exists
    initialize_wallet($conn, $user_id);
    
    $conn->begin_transaction();
    
    try {
        // Update wallet balance
        $stmt = $conn->prepare("UPDATE wallets SET balance = balance + ?, total_earnings = total_earnings + ? WHERE user_id = ?");
        $stmt->bind_param("ddi", $amount, $amount, $user_id);
        $stmt->execute();
        $stmt->close();
        
        // Add transaction record
        $stmt = $conn->prepare("INSERT INTO wallet_transactions (user_id, amount, type, description, reference_id, reference_type) VALUES (?, ?, 'credit', ?, ?, ?)");
        $stmt->bind_param("ddsss", $user_id, $amount, $description, $reference_id, $reference_type);
        $stmt->execute();
        $stmt->close();
        
        $conn->commit();
        return ['success' => true, 'message' => 'Wallet credited successfully'];
    } catch (Exception $e) {
        $conn->rollback();
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

// Deduct money from wallet (debit)
function debit_wallet($conn, $user_id, $amount, $description, $reference_id = null, $reference_type = null) {
    // Ensure wallet exists
    initialize_wallet($conn, $user_id);
    
    // Check balance
    $balance = get_wallet_balance($conn, $user_id);
    if ($balance < $amount) {
        return ['success' => false, 'message' => 'Insufficient wallet balance'];
    }
    
    $conn->begin_transaction();
    
    try {
        // Update wallet balance
        $stmt = $conn->prepare("UPDATE wallets SET balance = balance - ?, total_withdrawn = total_withdrawn + ? WHERE user_id = ?");
        $stmt->bind_param("ddi", $amount, $amount, $user_id);
        $stmt->execute();
        $stmt->close();
        
        // Add transaction record
        $stmt = $conn->prepare("INSERT INTO wallet_transactions (user_id, amount, type, description, reference_id, reference_type) VALUES (?, ?, 'debit', ?, ?, ?)");
        $stmt->bind_param("ddsss", $user_id, $amount, $description, $reference_id, $reference_type);
        $stmt->execute();
        $stmt->close();
        
        $conn->commit();
        return ['success' => true, 'message' => 'Wallet debited successfully'];
    } catch (Exception $e) {
        $conn->rollback();
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

// Get wallet transaction history
function get_wallet_transactions($conn, $user_id, $limit = 50) {
    $stmt = $conn->prepare("SELECT * FROM wallet_transactions WHERE user_id = ? ORDER BY created_at DESC LIMIT ?");
    $stmt->bind_param("ii", $user_id, $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    $transactions = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    
    return $transactions;
}

// Calculate total earnings from completed orders
function calculate_total_earnings($conn, $user_id) {
    $sql = "SELECT SUM(oi.subtotal) as total_sales
            FROM order_items oi
            JOIN orders o ON oi.order_id = o.id
            JOIN products p ON oi.product_id = p.id
            WHERE p.user_id = $user_id AND o.status = 'completed'";
    
    $result = $conn->query($sql);
    if ($row = $result->fetch_assoc()) {
        $total_sales = floatval($row['total_sales'] ?: 0);
        $commission = $total_sales * 0.10; // 10% commission
        return $total_sales - $commission;
    }
    return 0;
}

// Calculate available balance for withdrawal
function calculate_available_balance($conn, $user_id) {
    $wallet = get_wallet($conn, $user_id);
    $balance = floatval($wallet['balance']);
    
    // Also consider pending withdrawal requests
    $sql = "SELECT SUM(amount) as pending_withdrawals FROM withdrawals WHERE user_id = $user_id AND status = 'pending'";
    $result = $conn->query($sql);
    if ($row = $result->fetch_assoc()) {
        $pending = floatval($row['pending_withdrawals'] ?: 0);
        return $balance - $pending;
    }
    
    return $balance;
}

// Add order earnings to farmer's wallet
function add_order_earnings_to_wallet($conn, $order_id) {
    // Get order details
    $sql = "SELECT o.*, p.user_id as farmer_id
            FROM orders o
            JOIN order_items oi ON o.id = oi.order_id
            JOIN products p ON oi.product_id = p.id
            WHERE o.id = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $total_earnings = 0;
    $farmers = [];
    
    while ($row = $result->fetch_assoc()) {
        if (!isset($farmers[$row['farmer_id']])) {
            $farmers[$row['farmer_id']] = 0;
        }
        // Calculate earnings (90% to farmer, 10% commission)
        $earnings = floatval($row['subtotal']) * 0.90;
        $farmers[$row['farmer_id']] += $earnings;
    }
    $stmt->close();
    
    // Credit each farmer's wallet
    foreach ($farmers as $farmer_id => $amount) {
        credit_wallet($conn, $farmer_id, $amount, "Order #$order_id earnings", $order_id, 'order');
    }
    
    return ['success' => true];
}

?>
