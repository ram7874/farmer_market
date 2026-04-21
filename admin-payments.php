
<?php
session_start();
include 'config/database.php';

// Check if admin is logged in with restricted access
if (!isset($_SESSION['admin_id']) || !isset($_SESSION['is_admin'])) {
    header("Location: admin-login.php");
    exit();
}

// Verify admin email is in allowed list
$allowed_emails = [
    'ravi@gmail.com',
    'ram@gmail.com',
    'jay@gmail.com',
    'karan@gmail.com'
];

if (!in_array($_SESSION['admin_email'], $allowed_emails)) {
    session_destroy();
    header("Location: admin-login.php");
    exit();
}

// Handle status update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['withdrawal_id']) && isset($_POST['status'])) {
    $withdrawal_id = intval($_POST['withdrawal_id']);
    $new_status = $_POST['status'];
    if (in_array($new_status, ['pending', 'approved', 'rejected'])) {
        $stmt = $conn->prepare("UPDATE withdrawals SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $new_status, $withdrawal_id);
        $stmt->execute();
        $stmt->close();
    }
    header("Location: admin-payments.php");
    exit();
}

// Fetch all withdrawal requests
$withdrawals = $conn->query("
    SELECT w.*, u.name as farmer_name, u.email as farmer_email
    FROM withdrawals w
    JOIN users u ON w.user_id = u.id
    ORDER BY w.created_at DESC
");

// Get payment statistics
$payment_stats = [
    'total_earnings' => $conn->query("SELECT SUM(total) FROM orders WHERE status = 'completed'")->fetch_row()[0] ?? 0,
    'pending_withdrawals' => $conn->query("SELECT SUM(amount) FROM withdrawals WHERE status = 'pending'")->fetch_row()[0] ?? 0,
    'approved_withdrawals' => $conn->query("SELECT SUM(amount) FROM withdrawals WHERE status = 'approved'")->fetch_row()[0] ?? 0,
    'total_withdrawals' => $conn->query("SELECT COUNT(*) FROM withdrawals")->fetch_row()[0] ?? 0
];

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Admin Payments Management - Farmers Market</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="assets/css/style.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" />
    <style>
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .stat-icon {
            font-size: 2rem;
            margin-bottom: 10px;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
<?php $active_page = 'payments'; include 'config/admin_sidebar.php'; ?>

            <!-- Main Content -->

            <!-- Main Content -->
            <div class="col-md-9 col-lg-10">
                <div class="p-4">
                    <h1>Payments Management</h1>
                    <p class="text-muted">Manage farmer withdrawal requests</p>

                    <!-- Statistics Cards -->
                    <div class="row mb-4">
                        <div class="col-md-3 mb-3">
                            <div class="stat-card text-center">
                                <i class="fas fa-rupee-sign stat-icon text-success"></i>
                                <h3>₹<?php echo number_format($payment_stats['total_earnings'], 2); ?></h3>
                                <p class="text-muted">Total Earnings</p>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="stat-card text-center">
                                <i class="fas fa-clock stat-icon text-warning"></i>
                                <h3>₹<?php echo number_format($payment_stats['pending_withdrawals'], 2); ?></h3>
                                <p class="text-muted">Pending Withdrawals</p>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="stat-card text-center">
                                <i class="fas fa-check-circle stat-icon text-info"></i>
                                <h3>₹<?php echo number_format($payment_stats['approved_withdrawals'], 2); ?></h3>
                                <p class="text-muted">Approved Withdrawals</p>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="stat-card text-center">
                                <i class="fas fa-list stat-icon text-primary"></i>
                                <h3><?php echo $payment_stats['total_withdrawals']; ?></h3>
                                <p class="text-muted">Total Requests</p>
                            </div>
                        </div>
                    </div>

            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Farmer</th>
                            <th>Email</th>
                            <th>Amount (₹)</th>
                            <th>Method</th>
                            <th>Details</th>
                            <th>Status</th>
                            <th>Requested At</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($w = $withdrawals->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $w['id']; ?></td>
                            <td><?php echo htmlspecialchars($w['farmer_name']); ?></td>
                            <td><?php echo htmlspecialchars($w['farmer_email']); ?></td>
                            <td>₹<?php echo number_format($w['amount'], 2); ?></td>
                            <td><?php echo ucfirst(str_replace('_', ' ', $w['method'])); ?></td>
                            <td><?php echo nl2br(htmlspecialchars($w['details'])); ?></td>
                            <td>
                                <span class="badge bg-<?php echo $w['status'] == 'approved' ? 'success' : ($w['status'] == 'pending' ? 'warning' : 'danger'); ?>">
                                    <?php echo ucfirst($w['status']); ?>
                                </span>
                            </td>
                            <td><?php echo date('M j, Y H:i', strtotime($w['created_at'])); ?></td>
                            <td>
                                <?php if($w['status'] == 'pending'): ?>
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="withdrawal_id" value="<?php echo $w['id']; ?>" />
                                    <input type="hidden" name="status" value="approved" />
                                    <button type="submit" class="btn btn-success btn-sm" title="Approve">
                                        <i class="fas fa-check"></i>
                                    </button>
                                </form>
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="withdrawal_id" value="<?php echo $w['id']; ?>" />
                                    <input type="hidden" name="status" value="rejected" />
                                    <button type="submit" class="btn btn-danger btn-sm" title="Reject">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </form>
                                <?php else: ?>
                                    <em>No actions</em>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
