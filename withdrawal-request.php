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
$is_blocked = $stmt->get_result()->fetch_assoc()['is_blocked'] ?? 0;
if ($is_blocked == 1) {
    header("Location: dashboard.php");
    exit();
}

// Initialize wallet if not exists
initialize_wallet($conn, $user_id);

// Get wallet data
$wallet = get_wallet($conn, $user_id);
$available_balance = calculate_available_balance($conn, $user_id);

// Minimum withdrawal amount
$MIN_WITHDRAWAL = 100;

// Handle form submission
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $amount = floatval($_POST['amount']);
    
    // Validation
    if ($amount <= 0) {
        $message = "Please enter a valid amount.";
        $message_type = 'danger';
    } elseif ($amount < $MIN_WITHDRAWAL) {
        $message = "Minimum withdrawal amount is ₹" . $MIN_WITHDRAWAL;
        $message_type = 'danger';
    } elseif ($amount > $available_balance) {
        $message = "Requested amount exceeds your available balance of ₹" . number_format($available_balance, 2);
        $message_type = 'danger';
    } else {
        // Get payment details
        $method = $_POST['method'];
        
        // Prepare bank/UPI details
        $bank_account = '';
        $ifsc = '';
        $account_holder = '';
        
        if ($method == 'bank_transfer') {
            $bank_account = trim($_POST['account_number']);
            $ifsc = trim($_POST['ifsc']);
            $account_holder = trim($_POST['account_holder']);
            
            // Basic validation
            if (empty($bank_account) || empty($ifsc) || empty($account_holder)) {
                $message = "Please fill in all bank details.";
                $message_type = 'danger';
            } else {
                // Insert withdrawal request
                $stmt = $conn->prepare("INSERT INTO withdrawals (user_id, amount, method, details, status, created_at, account_number, ifsc, account_holder) VALUES (?, ?, ?, ?, 'pending', NOW(), ?, ?, ?)");
                $details = "Bank Transfer to A/C: " . $bank_account;
                $stmt->bind_param("idsssss", $user_id, $amount, $method, $details, $bank_account, $ifsc, $account_holder);
                
                if ($stmt->execute()) {
                    // Deduct from wallet (hold the amount)
                    $withdrawal_id = $stmt->insert_id;
                    debit_wallet($conn, $user_id, $amount, "Withdrawal request #$withdrawal_id", $withdrawal_id, 'withdrawal');
                    
                    $message = "Withdrawal request submitted successfully! Amount ₹" . number_format($amount, 2) . " has been debited from your wallet.";
                    $message_type = 'success';
                    
                    // Refresh wallet data
                    $wallet = get_wallet($conn, $user_id);
                    $available_balance = calculate_available_balance($conn, $user_id);
                } else {
                    $message = "Error submitting request. Please try again.";
                    $message_type = 'danger';
                }
                $stmt->close();
            }
        } elseif ($method == 'upi') {
            $upi_id = trim($_POST['upi_id']);
            
            if (empty($upi_id)) {
                $message = "Please enter your UPI ID.";
                $message_type = 'danger';
            } else {
                // Insert withdrawal request
                $stmt = $conn->prepare("INSERT INTO withdrawals (user_id, amount, method, details, status, created_at, upi_id) VALUES (?, ?, ?, ?, 'pending', NOW(), ?)");
                $details = "UPI: " . $upi_id;
                $stmt->bind_param("idsss", $user_id, $amount, $method, $details, $upi_id);
                
                if ($stmt->execute()) {
                    // Deduct from wallet (hold the amount)
                    $withdrawal_id = $stmt->insert_id;
                    debit_wallet($conn, $user_id, $amount, "Withdrawal request #$withdrawal_id", $withdrawal_id, 'withdrawal');
                    
                    $message = "Withdrawal request submitted successfully! Amount ₹" . number_format($amount, 2) . " has been debited from your wallet.";
                    $message_type = 'success';
                    
                    // Refresh wallet data
                    $wallet = get_wallet($conn, $user_id);
                    $available_balance = calculate_available_balance($conn, $user_id);
                } else {
                    $message = "Error submitting request. Please try again.";
                    $message_type = 'danger';
                }
                $stmt->close();
            }
        } else {
            $message = "Please select a valid payment method.";
            $message_type = 'danger';
        }
    }
}

// Get withdrawal history
$withdrawal_history = $conn->query("SELECT * FROM withdrawals WHERE user_id = $user_id ORDER BY created_at DESC LIMIT 20");

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Withdrawal Request - Farmers Market</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/navigation.php'; ?>

    <section class="py-5">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1><i class="fas fa-money-bill-wave"></i> Withdrawal Request</h1>
                    <p class="text-muted">Request withdrawal of your earnings</p>
                </div>
                <div>
                    <a href="wallet.php" class="btn btn-info me-2">
                        <i class="fas fa-wallet"></i> My Wallet
                    </a>
                    <a href="dashboard.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Dashboard
                    </a>
                </div>
            </div>

            <!-- Wallet Balance Display -->
            <div class="row mb-4">
                <div class="col-md-12">
                    <div class="card bg-light">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-4">
                                    <p class="mb-1 text-muted">Available Balance</p>
                                    <h3 class="text-success">₹<?php echo number_format($available_balance, 2); ?></h3>
                                </div>
                                <div class="col-md-4">
                                    <p class="mb-1 text-muted">Current Wallet Balance</p>
                                    <h3>₹<?php echo number_format($wallet['balance'], 2); ?></h3>
                                </div>
                                <div class="col-md-4">
                                    <p class="mb-1 text-muted">Minimum Withdrawal</p>
                                    <h3>₹<?php echo $MIN_WITHDRAWAL; ?></h3>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <?php if($message): ?>
                <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show">
                    <?php echo htmlspecialchars($message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="row">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header bg-primary text-white">
                            <h5><i class="fas fa-money-bill-wave"></i> Request Withdrawal</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <div class="mb-3">
                                    <label for="amount" class="form-label">Amount (₹)</label>
                                    <input type="number" class="form-control" id="amount" name="amount" step="0.01" min="<?php echo $MIN_WITHDRAWAL; ?>" max="<?php echo $available_balance; ?>" required>
                                    <small class="text-muted">Minimum: ₹<?php echo $MIN_WITHDRAWAL; ?></small>
                                </div>
                                <div class="mb-3">
                                    <label for="method" class="form-label">Payment Method</label>
                                    <select class="form-select" id="method" name="method" required>
                                        <option value="">Select Method</option>
                                        <option value="upi">UPI</option>
                                        <option value="bank_transfer">Bank Transfer</option>
                                    </select>
                                </div>

                                <!-- UPI Fields -->
                                <div id="upi-fields" style="display: none;">
                                    <div class="mb-3">
                                        <label for="upi_id" class="form-label">UPI ID</label>
                                        <input type="text" class="form-control" id="upi_id" name="upi_id" placeholder="e.g., yourname@paytm">
                                        <small class="text-muted">Enter your registered UPI ID</small>
                                    </div>
                                </div>

                                <!-- Bank Transfer Fields -->
                                <div id="bank-fields" style="display: none;">
                                    <div class="mb-3">
                                        <label for="account_number" class="form-label">Account Number</label>
                                        <input type="text" class="form-control" id="account_number" name="account_number" placeholder="Enter account number">
                                    </div>
                                    <div class="mb-3">
                                        <label for="ifsc" class="form-label">IFSC Code</label>
                                        <input type="text" class="form-control" id="ifsc" name="ifsc" placeholder="e.g., SBIN0001234">
                                    </div>
                                    <div class="mb-3">
                                        <label for="account_holder" class="form-label">Account Holder Name</label>
                                        <input type="text" class="form-control" id="account_holder" name="account_holder" placeholder="Enter name as per bank records">
                                    </div>
                                </div>

                                <button type="submit" class="btn btn-primary" id="submit-btn" disabled>
                                    <i class="fas fa-paper-plane"></i> Submit Request
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header bg-success text-white">
                            <h5><i class="fas fa-history"></i> Withdrawal History</h5>
                        </div>
                        <div class="card-body">
                            <?php if($withdrawal_history->num_rows == 0): ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-inbox text-muted fa-3x"></i>
                                    <p class="text-muted mt-3">No withdrawal history</p>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                                    <table class="table table-striped table-sm">
                                        <thead>
                                            <tr>
                                                <th>Date</th>
                                                <th>Amount</th>
                                                <th>Method</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php while($withdrawal = $withdrawal_history->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo date('M j, Y', strtotime($withdrawal['created_at'])); ?></td>
                                                <td>₹<?php echo number_format($withdrawal['amount'], 2); ?></td>
                                                <td><?php echo ucfirst(str_replace('_', ' ', $withdrawal['method'])); ?></td>
                                                <td>
                                                    <?php 
                                                    $status_class = 'secondary';
                                                    if($withdrawal['status'] == 'approved') $status_class = 'success';
                                                    elseif($withdrawal['status'] == 'pending') $status_class = 'warning';
                                                    elseif($withdrawal['status'] == 'rejected') $status_class = 'danger';
                                                    ?>
                                                    <span class="badge bg-<?php echo $status_class; ?>">
                                                        <?php echo ucfirst($withdrawal['status']); ?>
                                                    </span>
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
    </section>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const methodSelect = document.getElementById('method');
        const submitBtn = document.getElementById('submit-btn');
        
        const upiFields = document.getElementById('upi-fields');
        const bankFields = document.getElementById('bank-fields');
        
        const upiInput = document.getElementById('upi_id');
        const accountNumber = document.getElementById('account_number');
        const ifsc = document.getElementById('ifsc');
        const accountHolder = document.getElementById('account_holder');
        
        function showFields(container) {
            upiFields.style.display = 'none';
            bankFields.style.display = 'none';
            if (container) {
                container.style.display = 'block';
            }
        }
        
        function checkFormValidity() {
            const method = methodSelect.value;
            const amount = parseFloat(document.getElementById('amount').value);
            const minAmount = <?php echo $MIN_WITHDRAWAL; ?>;
            const maxAmount = <?php echo $available_balance; ?>;
            let isValid = false;
            
            if (method && amount >= minAmount && amount <= maxAmount && amount > 0) {
                if (method === 'upi' && upiInput.value.trim()) {
                    isValid = true;
                } else if (method === 'bank_transfer' && 
                    accountNumber.value.trim() && 
                    ifsc.value.trim() && 
                    accountHolder.value.trim()) {
                    isValid = true;
                }
            }
            
            submitBtn.disabled = !isValid;
        }
        
        methodSelect.addEventListener('change', function() {
            const method = this.value;
            if (!method) {
                showFields(null);
                submitBtn.disabled = true;
                return;
            }
            
            if (method === 'upi') {
                showFields(upiFields);
            } else if (method === 'bank_transfer') {
                showFields(bankFields);
            }
            
            checkFormValidity();
        });
        
        // Add event listeners to all form fields
        [upiInput, accountNumber, ifsc, accountHolder].forEach(field => {
            field.addEventListener('input', checkFormValidity);
        });
        
        document.getElementById('amount').addEventListener('input', checkFormValidity);
    </script>
</body>
</html>
<?php
// Close database connection
$conn->close();
?>
