<?php
/**
 * Invoice Preview Page
 * Displays order invoice before PDF download
 * 
 * Features:
 * - Shows professional invoice layout
 * - Security: Only logged-in users can view their own orders
 * - Links to PDF download
 */

// Start session and include required files
session_start();
include 'config/database.php';
include 'includes/functions.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;

// Validate order ID
if ($order_id <= 0) {
    header('Location: my-orders.php');
    exit;
}

// SECURITY: Fetch order only if it belongs to logged-in user
// This prevents users from accessing other users' invoices
$sql = "SELECT o.*, u.name as customer_name, u.email as customer_email, u.phone as customer_phone
        FROM orders o 
        LEFT JOIN users u ON o.user_id = u.id
        WHERE o.id = ? AND o.user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

// If order not found or doesn't belong to user, redirect
if (!$order) {
    header('Location: my-orders.php');
    exit;
}

// Get order items with product details
$sql = "SELECT oi.*, p.name as product_name, p.image as product_image 
        FROM order_items oi 
        LEFT JOIN products p ON oi.product_id = p.id 
        WHERE oi.order_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $order_id);
$stmt->execute();
$order_items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Calculate totals for verification
$subtotal = 0;
foreach ($order_items as $item) {
    $subtotal += $item['subtotal'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice #<?php echo htmlspecialchars($order['order_number']); ?> - Farmers Market</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .invoice-container {
            max-width: 800px;
            margin: 0 auto;
            background: #fff;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            border-radius: 8px;
            overflow: hidden;
        }
        .invoice-header {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            padding: 30px;
        }
        .invoice-table th {
            background: #f8f9fa;
            font-weight: 600;
        }
        .invoice-table td {
            vertical-align: middle;
        }
        .total-row {
            background: #d4edda !important;
            font-weight: bold;
        }
        @media print {
            .no-print { display: none !important; }
            .invoice-container { box-shadow: none; }
        }
        .btn-download {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            border: none;
            padding: 12px 30px;
            font-size: 16px;
        }
        .btn-download:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(40, 167, 69, 0.3);
        }
    </style>
</head>
<body class="bg-light">
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-success no-print">
        <div class="container">
            <a class="navbar-brand" href="index.php">🌾 Farmers Market</a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="my-orders.php"><i class="fas fa-list me-1"></i> My Orders</a>
                <a class="nav-link" href="logout.php"><i class="fas fa-sign-out-alt me-1"></i> Logout</a>
            </div>
        </div>
    </nav>

    <!-- Invoice Preview -->
    <div class="container py-5">
        <div class="invoice-container">
            <!-- Invoice Header -->
            <div class="invoice-header">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h2 class="mb-0"><i class="fas fa-leaf me-2"></i>Kisan Bazaar</h2>
                        <p class="mb-0 opacity-75">Farmers Marketplace - Fresh Produce Direct from Farms</p>
                    </div>
                    <div class="col-md-4 text-end">
                        <h4 class="mb-0">INVOICE</h4>
                        <p class="mb-0 opacity-75">#<?php echo htmlspecialchars($order['order_number']); ?></p>
                    </div>
                </div>
            </div>

            <!-- Invoice Body -->
            <div class="p-4">
                <!-- Customer & Order Info -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <h6 class="text-success fw-bold text-uppercase mb-2">Bill To:</h6>
                        <p class="mb-1"><strong><?php echo htmlspecialchars($order['NAME']); ?></strong></p>
                        <p class="mb-1 text-muted"><?php echo htmlspecialchars($order['address']); ?></p>
                        <p class="mb-1 text-muted"><?php echo htmlspecialchars($order['CITY']); ?>, <?php echo htmlspecialchars($order['state']); ?> <?php echo htmlspecialchars($order['ZIP']); ?></p>
                        <p class="mb-1 text-muted"><i class="fas fa-phone me-1"></i> <?php echo htmlspecialchars($order['PHONE']); ?></p>
                        <p class="mb-0 text-muted"><i class="fas fa-envelope me-1"></i> <?php echo htmlspecialchars($order['EMAIL']); ?></p>
                    </div>
                    <div class="col-md-6 text-md-end mt-3 mt-md-0">
                        <h6 class="text-success fw-bold text-uppercase mb-2">Order Info:</h6>
                        <p class="mb-1"><strong>Order Date:</strong> <?php echo date('F j, Y', strtotime($order['created_at'])); ?></p>
                        <p class="mb-1"><strong>Payment Method:</strong> <?php echo strtoupper($order['payment_method']); ?></p>
                        <p class="mb-1"><strong>Payment Status:</strong> 
                            <?php if($order['status'] == 'completed'): ?>
                                <span class="badge bg-success">Paid</span>
                            <?php elseif($order['status'] == 'cancelled'): ?>
                                <span class="badge bg-danger">Cancelled</span>
                            <?php else: ?>
                                <span class="badge bg-warning">Pending</span>
                            <?php endif; ?>
                        </p>
                        <p class="mb-0"><strong>Order Status:</strong> 
                            <span class="badge bg-<?php echo $order['status'] == 'completed' ? 'success' : ($order['status'] == 'cancelled' ? 'danger' : 'warning'); ?>">
                                <?php echo ucfirst($order['status']); ?>
                            </span>
                        </p>
                    </div>
                </div>

                <!-- Order Items Table -->
                <div class="table-responsive">
                    <table class="table table-bordered invoice-table">
                        <thead>
                            <tr>
                                <th class="text-center" style="width: 50px;">#</th>
                                <th>Product</th>
                                <th class="text-center" style="width: 100px;">Qty</th>
                                <th class="text-end" style="width: 120px;">Price</th>
                                <th class="text-end" style="width: 120px;">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $serial = 1; foreach ($order_items as $item): ?>
                            <tr>
                                <td class="text-center"><?php echo $serial++; ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($item['product_name']); ?></strong>
                                </td>
                                <td class="text-center"><?php echo number_format($item['quantity'], 2); ?> kg</td>
                                <td class="text-end">Rs. <?php echo number_format($item['price'], 2); ?></td>
                                <td class="text-end">Rs. <?php echo number_format($item['subtotal'], 2); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Totals -->
                <div class="row justify-content-end">
                    <div class="col-md-5">
                        <table class="table table-borderless">
                            <tr>
                                <td class="text-end text-muted">Subtotal:</td>
                                <td class="text-end" style="width: 120px;">Rs. <?php echo number_format($order['SUBTOTAL'], 2); ?></td>
                            </tr>
                            <tr>
                                <td class="text-end text-muted">Shipping:</td>
                                <td class="text-end">Rs. <?php echo number_format($order['shipping'], 2); ?></td>
                            </tr>
                            <tr class="total-row">
                                <td class="text-end"><strong>Total Amount:</strong></td>
                                <td class="text-end"><strong>Rs. <?php echo number_format($order['total'], 2); ?></strong></td>
                            </tr>
                        </table>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="text-center mt-4 mb-3 no-print">
                    <a href="generate_invoice_pdf.php?order_id=<?php echo $order_id; ?>" class="btn btn-success btn-download btn-lg">
                        <i class="fas fa-download me-2"></i> Download PDF Invoice
                    </a>
                    <a href="my-orders.php" class="btn btn-outline-secondary btn-lg ms-2">
                        <i class="fas fa-arrow-left me-2"></i> Back to Orders
                    </a>
                </div>

                <!-- Footer Note -->
                <div class="text-center mt-4 pt-3 border-top">
                    <p class="mb-1 text-success fw-bold">Thank you for shopping with Kisan Bazaar!</p>
                    <p class="small text-muted mb-0">For any queries, contact us at info@farmersmarket.com | Phone: +91 9876543210</p>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
