<?php
session_start();
include 'config/database.php';
include 'includes/functions.php';
include 'includes/coupon_functions.php';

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

// Handle form submissions
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'create') {
            $data = [
                'coupon_code' => strtoupper($_POST['coupon_code'] ?? ''),
                'discount_type' => $_POST['discount_type'] ?? 'percentage',
                'discount_value' => $_POST['discount_value'] ?? 0,
                'min_order_amount' => $_POST['min_order_amount'] ?? 0,
                'expiry_date' => $_POST['expiry_date'] ?? '',
                'max_uses' => $_POST['max_uses'] ?? 0,
                'status' => $_POST['status'] ?? 'active'
            ];
            
            $result = create_coupon($conn, $data);
            $message = $result['message'];
            $message_type = $result['success'] ? 'success' : 'danger';
            
        } elseif ($_POST['action'] === 'update') {
            $coupon_id = $_POST['coupon_id'] ?? 0;
            $data = [
                'coupon_code' => strtoupper($_POST['coupon_code'] ?? ''),
                'discount_type' => $_POST['discount_type'] ?? 'percentage',
                'discount_value' => $_POST['discount_value'] ?? 0,
                'min_order_amount' => $_POST['min_order_amount'] ?? 0,
                'expiry_date' => $_POST['expiry_date'] ?? '',
                'max_uses' => $_POST['max_uses'] ?? 0,
                'status' => $_POST['status'] ?? 'active'
            ];
            
            $result = update_coupon($conn, $coupon_id, $data);
            $message = $result['message'];
            $message_type = $result['success'] ? 'success' : 'danger';
            
        } elseif ($_POST['action'] === 'delete') {
            $coupon_id = $_POST['coupon_id'] ?? 0;
            $result = delete_coupon($conn, $coupon_id);
            $message = $result['message'];
            $message_type = $result['success'] ? 'success' : 'danger';
            
        } elseif ($_POST['action'] === 'toggle_status') {
            $coupon_id = $_POST['coupon_id'] ?? 0;
            $result = toggle_coupon_status($conn, $coupon_id);
            $message = $result['message'];
            $message_type = $result['success'] ? 'success' : 'danger';
        }
    }
}

// Get all coupons
$coupons = get_all_coupons($conn);

// Get coupon for editing
$edit_coupon = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $edit_coupon = get_coupon_by_id($conn, $_GET['edit']);
}

// Get coupon usage history
$usage_history = [];
if (isset($_GET['usage']) && is_numeric($_GET['usage'])) {
    $usage_history = get_coupon_usage_history($conn, $_GET['usage']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Coupons - Farmers Market Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .sidebar {
            background: #2c3e50;
            color: white;
            min-height: 100vh;
            padding: 20px 0;
        }
        .sidebar .nav-link {
            color: #ecf0f1;
            padding: 15px 20px;
            border-radius: 5px;
            margin: 2px 10px;
        }
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            background: #34495e;
            color: white;
        }
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .coupon-card {
            border: 1px solid #e0e0e0;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
            background: #fff;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .coupon-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .coupon-code {
            font-family: monospace;
            font-size: 1.2em;
            font-weight: bold;
            color: #198754;
        }
        .discount-badge {
            font-size: 1.5em;
            font-weight: bold;
            color: #dc3545;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
<?php $active_page = 'coupons'; include 'config/admin_sidebar.php'; ?>

            <!-- Main Content -->

            <!-- Main Content -->
            <div class="col-md-9 col-lg-10">
                <div class="p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h1>Manage Coupons</h1>
                            <p class="text-muted">Create and manage discount coupons</p>
                        </div>

                        <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#couponModal">
                            <i class="fas fa-plus"></i> Create New Coupon
                        </button>
                        
                    </div>

                    <!-- Messages -->
                    <?php if ($message): ?>
                        <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
                            <?php echo $message; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <!-- Statistics -->
                    <div class="row mb-4">
                        <?php
                        $total_coupons = count($coupons);
                        $active_coupons = count(array_filter($coupons, function($c) { return $c['status'] === 'active'; }));
                        $expired_coupons = count(array_filter($coupons, function($c) { return $c['expiry_date'] < date('Y-m-d'); }));
                        $total_uses = array_sum(array_column($coupons, 'used_count'));
                        ?>
                        <div class="col-md-3 mb-3">
                            <div class="stat-card text-center">
                                <i class="fas fa-ticket-alt stat-icon text-primary"></i>
                                <h3><?php echo $total_coupons; ?></h3>
                                <p class="text-muted">Total Coupons</p>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="stat-card text-center">
                                <i class="fas fa-check-circle stat-icon text-success"></i>
                                <h3><?php echo $active_coupons; ?></h3>
                                <p class="text-muted">Active Coupons</p>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="stat-card text-center">
                                <i class="fas fa-clock stat-icon text-warning"></i>
                                <h3><?php echo $expired_coupons; ?></h3>
                                <p class="text-muted">Expired Coupons</p>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="stat-card text-center">
                                <i class="fas fa-users stat-icon text-info"></i>
                                <h3><?php echo $total_uses; ?></h3>
                                <p class="text-muted">Total Uses</p>
                            </div>
                        </div>
                    </div>

                    <!-- Coupons List -->
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">All Coupons</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Coupon Code</th>
                                            <th>Discount</th>
                                            <th>Min Order</th>
                                            <th>Expiry</th>
                                            <th>Uses</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($coupons)): ?>
                                            <tr>
                                                <td colspan="7" class="text-center text-muted">No coupons found. Create your first coupon!</td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($coupons as $coupon): ?>
                                                <tr>
                                                    <td><span class="coupon-code"><?php echo htmlspecialchars($coupon['coupon_code']); ?></span></td>
                                                    <td>
                                                        <span class="discount-badge">
                                                            <?php echo format_discount_value($coupon); ?>
                                                        </span>
                                                    </td>
                                                    <td>₹<?php echo number_format($coupon['min_order_amount'], 2); ?></td>
                                                    <td>
                                                        <?php 
                                                        $expiry = strtotime($coupon['expiry_date']);
                                                        $is_expired = $coupon['expiry_date'] < date('Y-m-d');
                                                        echo '<span class="' . ($is_expired ? 'text-danger' : '') . '">';
                                                        echo date('M j, Y', $expiry);
                                                        echo '</span>';
                                                        ?>
                                                    </td>
                                                    <td>
                                                        <?php echo $coupon['used_count']; ?>
                                                        <?php if ($coupon['max_uses'] > 0): ?>
                                                            / <?php echo $coupon['max_uses']; ?>
                                                        <?php else: ?>
                                                            / ∞
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <?php if ($coupon['status'] === 'active'): ?>
                                                            <span class="badge bg-success">Active</span>
                                                        <?php else: ?>
                                                            <span class="badge bg-secondary">Inactive</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <div class="btn-group">
                                                            <a href="?edit=<?php echo $coupon['id']; ?>" class="btn btn-sm btn-primary" title="Edit">
                                                                <i class="fas fa-edit"></i>
                                                            </a>
                                                            <a href="?usage=<?php echo $coupon['id']; ?>" class="btn btn-sm btn-info" title="View Usage">
                                                                <i class="fas fa-history"></i>
                                                            </a>
                                                            <form method="POST" style="display: inline;">
                                                                <input type="hidden" name="action" value="toggle_status">
                                                                <input type="hidden" name="coupon_id" value="<?php echo $coupon['id']; ?>">
                                                                <button type="submit" class="btn btn-sm btn-<?php echo $coupon['status'] === 'active' ? 'warning' : 'success'; ?>" 
                                                                        title="<?php echo $coupon['status'] === 'active' ? 'Deactivate' : 'Activate'; ?>">
                                                                    <i class="fas fa-<?php echo $coupon['status'] === 'active' ? 'ban' : 'check'; ?>"></i>
                                                                </button>
                                                            </form>
                                                            <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this coupon?');">
                                                                <input type="hidden" name="action" value="delete">
                                                                <input type="hidden" name="coupon_id" value="<?php echo $coupon['id']; ?>">
                                                                <button type="submit" class="btn btn-sm btn-danger" title="Delete">
                                                                    <i class="fas fa-trash"></i>
                                                                </button>
                                                            </form>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Usage History Modal -->
                    <?php if (!empty($usage_history)): ?>
                    <div class="modal fade" id="usageModal" tabindex="-1">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">Coupon Usage History</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="table-responsive">
                                        <table class="table table-sm">
                                            <thead>
                                                <tr>
                                                    <th>Order #</th>
                                                    <th>User</th>
                                                    <th>Email</th>
                                                    <th>Discount</th>
                                                    <th>Used On</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($usage_history as $usage): ?>
                                                    <tr>
                                                        <td><?php echo htmlspecialchars($usage['order_number']); ?></td>
                                                        <td><?php echo htmlspecialchars($usage['user_name']); ?></td>
                                                        <td><?php echo htmlspecialchars($usage['user_email']); ?></td>
                                                        <td>₹<?php echo number_format($usage['discount_amount'], 2); ?></td>
                                                        <td><?php echo date('M j, Y g:i A', strtotime($usage['used_at'])); ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Coupon Modal (Create/Edit) -->
    <div class="modal fade" id="couponModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><?php echo $edit_coupon ? 'Edit Coupon' : 'Create New Coupon'; ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="<?php echo $edit_coupon ? 'update' : 'create'; ?>">
                        <?php if ($edit_coupon): ?>
                            <input type="hidden" name="coupon_id" value="<?php echo $edit_coupon['id']; ?>">
                        <?php endif; ?>
                        
                        <div class="mb-3">
                            <label for="coupon_code" class="form-label">Coupon Code</label>
                            <input type="text" class="form-control" id="coupon_code" name="coupon_code" 
                                   value="<?php echo $edit_coupon ? htmlspecialchars($edit_coupon['coupon_code']) : ''; ?>" 
                                   required pattern="[A-Za-z0-9]{3,20}" placeholder="e.g., SAVE20">
                            <small class="text-muted">3-20 characters, letters and numbers only</small>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="discount_type" class="form-label">Discount Type</label>
                                <select class="form-select" id="discount_type" name="discount_type" required>
                                    <option value="percentage" <?php echo ($edit_coupon && $edit_coupon['discount_type'] === 'percentage') ? 'selected' : ''; ?>>
                                        Percentage (%)
                                    </option>
                                    <option value="fixed" <?php echo ($edit_coupon && $edit_coupon['discount_type'] === 'fixed') ? 'selected' : ''; ?>>
                                        Fixed Amount (₹)
                                    </option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="discount_value" class="form-label">Discount Value</label>
                                <input type="number" class="form-control" id="discount_value" name="discount_value" 
                                       value="<?php echo $edit_coupon ? $edit_coupon['discount_value'] : ''; ?>" 
                                       required min="1" step="0.01">
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="min_order_amount" class="form-label">Minimum Order Amount (₹)</label>
                                <input type="number" class="form-control" id="min_order_amount" name="min_order_amount" 
                                       value="<?php echo $edit_coupon ? $edit_coupon['min_order_amount'] : '0'; ?>" 
                                       min="0" step="0.01" value="0">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="max_uses" class="form-label">Maximum Uses (0 = unlimited)</label>
                                <input type="number" class="form-control" id="max_uses" name="max_uses" 
                                       value="<?php echo $edit_coupon ? $edit_coupon['max_uses'] : '0'; ?>" 
                                       min="0">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="expiry_date" class="form-label">Expiry Date</label>
                            <input type="date" class="form-control" id="expiry_date" name="expiry_date" 
                                   value="<?php echo $edit_coupon ? $edit_coupon['expiry_date'] : ''; ?>" 
                                   required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status" required>
                                <option value="active" <?php echo ($edit_coupon && $edit_coupon['status'] === 'active') ? 'selected' : ''; ?>>
                                    Active
                                </option>
                                <option value="inactive" <?php echo ($edit_coupon && $edit_coupon['status'] === 'inactive') ? 'selected' : ''; ?>>
                                    Inactive
                                </option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-save"></i> <?php echo $edit_coupon ? 'Update Coupon' : 'Create Coupon'; ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-show modal if editing or if there's a message
        <?php if ($edit_coupon || !empty($usage_history)): ?>
            <?php if ($edit_coupon): ?>
                var couponModal = new bootstrap.Modal(document.getElementById('couponModal'));
                couponModal.show();
            <?php endif; ?>
            <?php if (!empty($usage_history)): ?>
                var usageModal = new bootstrap.Modal(document.getElementById('usageModal'));
                usageModal.show();
            <?php endif; ?>
        <?php endif; ?>
        
        // Convert coupon code to uppercase while typing
        document.getElementById('coupon_code').addEventListener('input', function(e) {
            e.target.value = e.target.value.toUpperCase();
        });
        
        // Set minimum date to today
        document.getElementById('expiry_date').setAttribute('min', new Date().toISOString().split('T')[0]);
    </script>
</body>
</html>
