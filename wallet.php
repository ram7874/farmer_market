<?php
session_start();
include 'config/database.php';
include 'includes/wallet_functions.php';

// Check if farmer is logged in
if(!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'farmer') {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];

// Check if user is blocked
$stmt = $conn->prepare("SELECT is_blocked FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_blocked = $stmt->get_result()->fetch_assoc()['is_blocked'] ?? 0;

// Initialize wallet if not exists
initialize_wallet($conn, $user_id);

// Get wallet data
$wallet = get_wallet($conn, $user_id);
$transactions = get_wallet_transactions($conn, $user_id);

// Calculate available balance
$available_balance = calculate_available_balance($conn, $user_id);

// Handle message
$message = '';
$message_type = '';

if(isset($_SESSION['wallet_message'])) {
    $message = $_SESSION['wallet_message'];
    $message_type = $_SESSION['wallet_message_type'];
    unset($_SESSION['wallet_message']);
    unset($_SESSION['wallet_message_type']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Wallet - Farmers Market</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .wallet-card {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            color: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        .balance-amount {
            font-size: 3rem;
            font-weight: bold;
        }
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .transaction-credit {
            color: #28a745;
        }
        .transaction-debit {
            color: #dc3545;
        }
    </style>
</head>
<body>
    <?php include 'includes/navigation.php'; ?>

    <section class="py-5">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1><i class="fas fa-wallet"></i> My Wallet</h1>
                    <p class="text-muted">Manage your earnings and withdrawals</p>
                </div>
                <a href="dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>

            <?php if($message): ?>
                <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show">
                    <?php echo htmlspecialchars($message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Wallet Balance Card -->
            <div class="row mb-4">
                <div class="col-md-12">
                    <div class="wallet-card">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <p class="mb-1"><i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($user_name); ?></p>
                                <p class="mb-0 opacity-75">Available Balance</p>
                                <div class="balance-amount">₹<?php echo number_format($available_balance, 2); ?></div>
                            </div>
                            <div class="col-md-4 text-md-end">
                                <?php if($user_blocked == 0): ?>
                                    <a href="withdrawal-request.php" class="btn btn-light btn-lg">
                                        <i class="fas fa-money-bill-wave"></i> Withdraw
                                    </a>
                                <?php else: ?>
                                    <button class="btn btn-light btn-lg" disabled title="Account Blocked">
                                        <i class="fas fa-money-bill-wave"></i> Withdraw
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Stats Cards -->
            <div class="row mb-4">
                <div class="col-md-4">
                    <div class="stat-card text-center">
                        <i class="fas fa-chart-line text-success fa-2x mb-3"></i>
                        <h4>₹<?php echo number_format($wallet['total_earnings'], 2); ?></h4>
                        <p class="text-muted mb-0">Total Earnings</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card text-center">
                        <i class="fas fa-wallet text-primary fa-2x mb-3"></i>
                        <h4>₹<?php echo number_format($wallet['balance'], 2); ?></h4>
                        <p class="text-muted mb-0">Current Balance</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card text-center">
                        <i class="fas fa-arrow-up text-warning fa-2x mb-3"></i>
                        <h4>₹<?php echo number_format($wallet['total_withdrawn'], 2); ?></h4>
                        <p class="text-muted mb-0">Total Withdrawn</p>
                    </div>
                </div>
            </div>

            <!-- Transaction History -->
            <div class="row">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0"><i class="fas fa-history"></i> Transaction History</h5>
                        </div>
                        <div class="card-body">
                            <?php if(empty($transactions)): ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-inbox text-muted fa-3x"></i>
                                    <p class="text-muted mt-3">No transactions yet</p>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Date</th>
                                                <th>Description</th>
                                                <th>Type</th>
                                                <th>Amount</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach($transactions as $txn): ?>
                                            <tr>
                                                <td><?php echo date('M j, Y g:i A', strtotime($txn['created_at'])); ?></td>
                                                <td><?php echo htmlspecialchars($txn['description']); ?></td>
                                                <td>
                                                    <?php if($txn['type'] == 'credit'): ?>
                                                        <span class="badge bg-success"><i class="fas fa-arrow-down"></i> Credit</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-danger"><i class="fas fa-arrow-up"></i> Debit</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="<?php echo $txn['type'] == 'credit' ? 'transaction-credit' : 'transaction-debit'; ?>">
                                                    <?php echo $txn['type'] == 'credit' ? '+' : '-'; ?>₹<?php echo number_format($txn['amount'], 2); ?>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php
// Close database connection
$conn->close();
?>
