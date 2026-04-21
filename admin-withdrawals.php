<?php
session_start();
include 'config/database.php';
include 'includes/wallet_functions.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id']) || !isset($_SESSION['is_admin'])) {
    header("Location: admin-login.php");
    exit();
}

// Verify admin email
$allowed_emails = ['ravi@gmail.com', 'ram@gmail.com', 'jay@gmail.com', 'karan@gmail.com'];
if (!in_array($_SESSION['admin_email'], $allowed_emails)) {
    session_destroy();
    header("Location: admin-login.php");
    exit();
}

// Handle withdrawal actions
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $withdrawal_id = intval($_POST['withdrawal_id']);
    $action = $_POST['action'];
    
    // Get withdrawal details
    $stmt = $conn->prepare("SELECT * FROM withdrawals WHERE id = ?");
    $stmt->bind_param("i", $withdrawal_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $withdrawal = $result->fetch_assoc();
    $stmt->close();
    
    if ($withdrawal) {
        if ($action == 'approve') {
            // Process Razorpay payout
            include 'config/razorpay.php';
            
            $key_id = get_razorpay_key_id();
            $key_secret = get_razorpay_key_secret();
            $api_url = get_razorpay_api_url();
            
            // Get user details
            $user_stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
            $user_stmt->bind_param("i", $withdrawal['user_id']);
            $user_stmt->execute();
            $user_result = $user_stmt->get_result();
            $user = $user_result->fetch_assoc();
            $user_stmt->close();
            
            $success = false;
            $razorpay_response = '';
            $razorpay_payout_id = '';
            
            try {
                // Create Razorpay Contact
                $contact_data = [
                    'name' => $user['name'],
                    'email' => $user['email'] ?: 'farmer@farmersmarket.com',
                    'contact' => $user['phone'] ?: '9999999999',
                    'type' => 'individual'
                ];
                
                $ch = curl_init($api_url . 'contacts');
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($contact_data));
                curl_setopt($ch, CURLOPT_HTTPHEADER, [
                    'Content-Type: application/json',
                    'Authorization: Basic ' . base64_encode($key_id . ':' . $key_secret)
                ]);
                
                $contact_response = curl_exec($ch);
                $contact_http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);
                
                $contact_data = json_decode($contact_response, true);
                
                if (isset($contact_data['id'])) {
                    $contact_id = $contact_data['id'];
                    
                    // Create Fund Account
                    $fund_account_data = [
                        'contact_id' => $contact_id,
                        'account_type' => 'bank_account',
                        'bank_account' => [
                            'name' => $withdrawal['account_holder'] ?: $user['name'],
                            'ifsc' => $withdrawal['ifsc'] ?: 'UTIB0000000',
                            'account_number' => $withdrawal['account_number'] ?: '9999999999'
                        ]
                    ];
                    
                    $ch = curl_init($api_url . 'fund_accounts');
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                    curl_setopt($ch, CURLOPT_POST, true);
                    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($fund_account_data));
                    curl_setopt($ch, CURLOPT_HTTPHEADER, [
                        'Content-Type: application/json',
                        'Authorization: Basic ' . base64_encode($key_id . ':' . $key_secret)
                    ]);
                    
                    $fund_response = curl_exec($ch);
                    $fund_http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                    curl_close($ch);
                    
                    $fund_data = json_decode($fund_response, true);
                    
                    if (isset($fund_data['id'])) {
                        $fund_account_id = $fund_data['id'];
                        
                        // Create Payout
                        $payout_data = [
                            'account_number' => '7878780039',
                            'fund_account_id' => $fund_account_id,
                            'amount' => floatval($withdrawal['amount']) * 100,
                            'currency' => 'INR',
                            'mode' => 'IMPS',
                            'purpose' => 'payout',
                            'queue_if_low_balance' => true,
                            'reference_id' => 'WD-' . $withdrawal_id . '-' . time()
                        ];
                        
                        $ch = curl_init($api_url . 'payouts');
                        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                        curl_setopt($ch, CURLOPT_POST, true);
                        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payout_data));
                        curl_setopt($ch, CURLOPT_HTTPHEADER, [
                            'Content-Type: application/json',
                            'Authorization: Basic ' . base64_encode($key_id . ':' . $key_secret)
                        ]);
                        
                        $payout_response = curl_exec($ch);
                        $payout_http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                        curl_close($ch);
                        
                        $payout_data_result = json_decode($payout_response, true);
                        $razorpay_response = json_encode($payout_data_result);
                        
                        if (isset($payout_data_result['id'])) {
                            $razorpay_payout_id = $payout_data_result['id'];
                            $success = true;
                        } else {
                            $razorpay_response = 'Payout Error: ' . $payout_response;
                        }
                    } else {
                        $razorpay_response = 'Fund Account Error: ' . $fund_response;
                    }
                } else {
                    $razorpay_response = 'Contact Error: ' . $contact_response;
                }
            } catch (Exception $e) {
                $razorpay_response = 'Exception: ' . $e->getMessage();
            }
            
            if ($success) {
                // Update withdrawal status
                $update_stmt = $conn->prepare("UPDATE withdrawals SET status = 'approved', razorpay_payout_id = ?, razorpay_response = ?, payout_status = 'processing', processed_at = NOW() WHERE id = ?");
                $update_stmt->bind_param("ssi", $razorpay_payout_id, $razorpay_response, $withdrawal_id);
                $update_stmt->execute();
                $update_stmt->close();
                
                $message = "Withdrawal approved and payout initiated! Payout ID: " . $razorpay_payout_id;
                $message_type = 'success';
            } else {
                // Update with error but still approve (for demo purposes)
                $update_stmt = $conn->prepare("UPDATE withdrawals SET status = 'approved', razorpay_payout_id = ?, razorpay_response = ?, payout_status = 'failed', processed_at = NOW(), admin_note = ? WHERE id = ?");
                $admin_note = "Approved but payout failed: " . $razorpay_response;
                $update_stmt->bind_param("sssi", $razorpay_payout_id, $razorpay_response, $admin_note, $withdrawal_id);
                $update_stmt->execute();
                $update_stmt->close();
                
                $message = "Withdrawal approved (Razorpay Error: " . substr($razorpay_response, 0, 100) . "...)";
                $message_type = 'warning';
            }
            
        } elseif ($action == 'reject') {
            // Refund amount to wallet
            credit_wallet($conn, $withdrawal['user_id'], $withdrawal['amount'], "Withdrawal request #$withdrawal_id rejected - amount refunded", $withdrawal_id, 'withdrawal_refund');
            
            // Update withdrawal status
            $admin_note = $_POST['reject_reason'] ?: 'Rejected by admin';
            $update_stmt = $conn->prepare("UPDATE withdrawals SET status = 'rejected', admin_note = ?, processed_at = NOW() WHERE id = ?");
            $update_stmt->bind_param("si", $admin_note, $withdrawal_id);
            $update_stmt->execute();
            $update_stmt->close();
            
            $message = "Withdrawal rejected and amount refunded to wallet.";
            $message_type = 'info';
        }
    } else {
        $message = "Withdrawal not found.";
        $message_type = 'danger';
    }
}

// Get all withdrawals
$withdrawals = $conn->query("
    SELECT w.*, u.name as user_name, u.email as user_email, u.phone as user_phone
    FROM withdrawals w
    JOIN users u ON w.user_id = u.id
    ORDER BY w.created_at DESC
");

// Get stats
$stats = [
    'total' => $conn->query("SELECT COUNT(*) as count FROM withdrawals")->fetch_assoc()['count'],
    'pending' => $conn->query("SELECT COUNT(*) as count FROM withdrawals WHERE status = 'pending'")->fetch_assoc()['count'],
    'approved' => $conn->query("SELECT COUNT(*) as count FROM withdrawals WHERE status = 'approved'")->fetch_assoc()['count'],
    'rejected' => $conn->query("SELECT COUNT(*) as count FROM withdrawals WHERE status = 'rejected'")->fetch_assoc()['count'],
    'total_amount' => $conn->query("SELECT SUM(amount) as total FROM withdrawals WHERE status = 'pending'")->fetch_assoc()['total'] ?: 0
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Withdrawal Requests - Farmers Market Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
    </style>

</head>
<body>
    <div class="container-fluid">
        <div class="row">
<?php $active_page = 'withdrawals'; include 'config/admin_sidebar.php'; ?>


            <!-- Main Content -->
            <div class="col-md-9 col-lg-10">
                <div class="p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h1><i class="fas fa-wallet"></i> Withdrawal Requests</h1>
                            <p class="text-muted">Manage farmer withdrawal requests</p>
                        </div>
                    </div>

                    <?php if($message): ?>
                        <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show">
                            <?php echo htmlspecialchars($message); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <!-- Stats Cards -->
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <div class="stat-card text-center">
                                <i class="fas fa-list text-primary fa-2x mb-3"></i>
                                <h4><?php echo $stats['total']; ?></h4>
                                <p class="text-muted mb-0">Total Requests</p>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="stat-card text-center">
                                <i class="fas fa-clock text-warning fa-2x mb-3"></i>
                                <h4><?php echo $stats['pending']; ?></h4>
                                <p class="text-muted mb-0">Pending</p>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="stat-card text-center">
                                <i class="fas fa-check-circle text-success fa-2x mb-3"></i>
                                <h4><?php echo $stats['approved']; ?></h4>
                                <p class="text-muted mb-0">Approved</p>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="stat-card text-center">
                                <i class="fas fa-times-circle text-danger fa-2x mb-3"></i>
                                <h4><?php echo $stats['rejected']; ?></h4>
                                <p class="text-muted mb-0">Rejected</p>
                            </div>
                        </div>
                    </div>

                    <!-- Pending Amount Alert -->
                    <?php if($stats['pending'] > 0): ?>
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle"></i>
                            <strong>Pending Withdrawals:</strong> <?php echo $stats['pending']; ?> requests worth ₹<?php echo number_format($stats['total_amount'], 2); ?>
                        </div>
                    <?php endif; ?>

                    <!-- Withdrawals Table -->
                    <div class="card">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0"><i class="fas fa-list"></i> All Withdrawal Requests</h5>
                        </div>
                        <div class="card-body">
                            <?php if($withdrawals->num_rows == 0): ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-inbox text-muted fa-3x"></i>
                                    <p class="text-muted mt-3">No withdrawal requests yet</p>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>ID</th>
                                                <th>Farmer</th>
                                                <th>Amount</th>
                                                <th>Method</th>
                                                <th>Details</th>
                                                <th>Status</th>
                                                <th>Date</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php while($wd = $withdrawals->fetch_assoc()): ?>
                                            <tr>
                                                <td>#<?php echo $wd['id']; ?></td>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($wd['user_name']); ?></strong><br>
                                                    <small class="text-muted"><?php echo htmlspecialchars($wd['user_email']); ?></small>
                                                </td>
                                                <td>₹<?php echo number_format($wd['amount'], 2); ?></td>
                                                <td><?php echo ucfirst(str_replace('_', ' ', $wd['method'])); ?></td>
                                                <td>
                                                    <?php if($wd['method'] == 'upi'): ?>
                                                        <small><?php echo htmlspecialchars($wd['upi_id']); ?></small>
                                                    <?php else: ?>
                                                        <small>
                                                            A/C: <?php echo htmlspecialchars(substr($wd['account_number'], -4)); ?><br>
                                                            IFSC: <?php echo htmlspecialchars($wd['ifsc']); ?>
                                                        </small>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php 
                                                    $status_class = 'secondary';
                                                    if($wd['status'] == 'approved') $status_class = 'success';
                                                    elseif($wd['status'] == 'pending') $status_class = 'warning';
                                                    elseif($wd['status'] == 'rejected') $status_class = 'danger';
                                                    ?>
                                                    <span class="badge bg-<?php echo $status_class; ?>">
                                                        <?php echo ucfirst($wd['status']); ?>
                                                    </span>
                                                    <?php if($wd['razorpay_payout_id']): ?>
                                                        <br><small class="text-muted">Payout: <?php echo substr($wd['razorpay_payout_id'], 0, 15); ?>...</small>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo date('M j, Y g:i A', strtotime($wd['created_at'])); ?></td>
                                                <td>
                                                    <?php if($wd['status'] == 'pending'): ?>
                                                        <form method="POST" class="d-inline">
                                                            <input type="hidden" name="withdrawal_id" value="<?php echo $wd['id']; ?>">
                                                            <input type="hidden" name="action" value="approve">
                                                            <button type="submit" class="btn btn-success btn-sm" onclick="return confirm('Approve this withdrawal and process payout via Razorpay?')">
                                                                <i class="fas fa-check"></i> Approve
                                                            </button>
                                                        </form>
                                                        <button class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#rejectModal<?php echo $wd['id']; ?>">
                                                            <i class="fas fa-times"></i> Reject
                                                        </button>
                                                        
                                                        <!-- Reject Modal -->
                                                        <div class="modal fade" id="rejectModal<?php echo $wd['id']; ?>" tabindex="-1">
                                                            <div class="modal-dialog">
                                                                <div class="modal-content">
                                                                    <form method="POST">
                                                                        <div class="modal-header">
                                                                            <h5 class="modal-title">Reject Withdrawal #<?php echo $wd['id']; ?></h5>
                                                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                                        </div>
                                                                        <div class="modal-body">
                                                                            <p>Are you sure you want to reject this withdrawal request of ₹<?php echo number_format($wd['amount'], 2); ?>?</p>
                                                                            <p class="text-muted">The amount will be refunded to the farmer's wallet.</p>
                                                                            <div class="mb-3">
                                                                                <label class="form-label">Reason (optional)</label>
                                                                                <input type="text" class="form-control" name="reject_reason" placeholder="Enter rejection reason">
                                                                            </div>
                                                                            <input type="hidden" name="withdrawal_id" value="<?php echo $wd['id']; ?>">
                                                                            <input type="hidden" name="action" value="reject">
                                                                        </div>
                                                                        <div class="modal-footer">
                                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                                            <button type="submit" class="btn btn-danger">Reject & Refund</button>
                                                                        </div>
                                                                    </form>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    <?php else: ?>
                                                        <?php if($wd['admin_note']): ?>
                                                            <small class="text-muted" title="<?php echo htmlspecialchars($wd['admin_note']); ?>">
                                                                <i class="fas fa-info-circle"></i> Note
                                                            </small>
                                                        <?php endif; ?>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                            <?php endwhile; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
