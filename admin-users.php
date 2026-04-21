
<?php
session_start();
include 'config/database.php';
include 'includes/functions.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin-login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        // Handle user actions
        switch ($_POST['action']) {
            case 'delete':
                $user_id = intval($_POST['user_id']);
                $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND user_type != 'admin'");
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                break;
case 'update_role':
                $user_id = intval($_POST['user_id']);
                $role = $_POST['user_type'];
                $stmt = $conn->prepare("UPDATE users SET user_type = ? WHERE id = ? AND user_type != 'admin'");
                $stmt->bind_param("si", $role, $user_id);
                $stmt->execute();
                break;
            case 'toggle_block':
                $user_id = intval($_POST['user_id']);
                $current_status = $_POST['current_blocked_status'];
                $new_status = $current_status == 1 ? 0 : 1;
                $stmt = $conn->prepare("UPDATE users SET is_blocked = ? WHERE id = ? AND user_type != 'admin'");
                $stmt->bind_param("ii", $new_status, $user_id);
                if ($stmt->execute()) {
                    header("Location: admin-users.php?blocked_msg=" . ($new_status == 1 ? 'blocked' : 'unblocked'));
                    exit();
                }
                break;
        }
    }
}

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Search & Blocked filter
$search = isset($_GET['search']) ? $_GET['search'] : '';
$show_blocked = isset($_GET['blocked']) ? 1 : 0;
$where = '';
$params = [];

if ($search) {
    if ($show_blocked) {
        $where = " WHERE (name LIKE ? OR username LIKE ? OR email LIKE ?) AND user_type != 'admin' AND is_blocked = 1";
    } else {
        $where = " WHERE (name LIKE ? OR username LIKE ? OR email LIKE ?) AND user_type != 'admin'";
    }
    $params = ["%$search%", "%$search%", "%$search%"];
} else {
    if ($show_blocked) {
        $where = " WHERE user_type != 'admin' AND is_blocked = 1";
    } else {
        $where = " WHERE user_type != 'admin'";
    }
}

// Get users
$sql = "SELECT id, name, username, email, user_type, is_blocked, phone, address, created_at FROM users $where ORDER BY created_at DESC LIMIT ? OFFSET ?";
$stmt = $conn->prepare($sql);
if ($search) {
    $stmt->bind_param("sssii", $params[0], $params[1], $params[2], $limit, $offset);
} else {
    $stmt->bind_param("ii", $limit, $offset);
}
$stmt->execute();
$users = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get total users count
$count_sql = "SELECT COUNT(*) FROM users $where";
$count_stmt = $conn->prepare($count_sql);
if ($search) {
    $count_stmt->bind_param("sss", $params[0], $params[1], $params[2]);
}
$count_stmt->execute();
$total_users = $count_stmt->get_result()->fetch_row()[0];
$total_pages = ceil($total_users / $limit);

// Get blocked users count for display
$blocked_count_sql = "SELECT COUNT(*) FROM users WHERE user_type != 'admin' AND is_blocked = 1";
$blocked_count_result = $conn->query($blocked_count_sql);
$blocked_count = $blocked_count_result->fetch_row()[0] ?? 0;
$count_stmt->execute();
$total_users = $count_stmt->get_result()->fetch_row()[0];
$total_pages = ceil($total_users / $limit);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Users - Farmers Market</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

    <!-- No sidebar styles - uses config/admin_sidebar.php -->

</head>
<body>
    <div class="container-fluid">
        <div class="row">
<?php $active_page = 'users'; include 'config/admin_sidebar.php'; ?>

            <!-- Main Content -->
            <div class="col-md-9 col-lg-10">
                <div class="p-4">
<div class="d-flex justify-content-between align-items-center mb-4">
    
    <h1>User Management</h1>
          <button class="btn btn-secondary me-2" onclick="history.back()">
            <i class="fas fa-arrow-left"></i> Back
        </button>
        
    </div>
</div>

                    <!-- Stats Info -->
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="card bg-light">
                                <div class="card-body">
                                    <h6>Total Users: <?php echo $total_users; ?></h6>
                                    <h6>Blocked Users: <span class="badge bg-danger"><?php echo $blocked_count; ?></span></h6>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Search Form -->
                    <form method="GET" class="mb-4">
                        <div class="input-group">
                            <input type="text" name="search" class="form-control" placeholder="Search users..." value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                            <button type="submit" class="btn btn-outline-secondary">
                                <i class="fas fa-search"></i> Search
                            </button>
                        </div>
                    </form>

                    <!-- Users Table -->
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Type</th>
<th>Phone</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($users as $user): ?>
                                <tr>
                                    <td><?php echo $user['id']; ?></td>
                                    <td><?php echo htmlspecialchars($user['name']); ?></td>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo $user['user_type'] == 'farmer' ? 'primary' : ($user['user_type'] == 'vendor' ? 'warning' : 'secondary'); ?>">
                                            <?php echo ucfirst($user['user_type']); ?>
                                        </span>
                                    </td>
<td><?php echo htmlspecialchars($user['phone']); ?></td>
<td>
                                        <span class="badge bg-<?php echo $user['is_blocked'] == 1 ? 'danger' : 'success'; ?>">
                                            <?php echo $user['is_blocked'] == 1 ? 'Blocked' : 'Active'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to <?php echo $user['is_blocked'] == 1 ? 'unblock' : 'block'; ?> this user?');">
                                                <input type="hidden" name="action" value="toggle_block">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <input type="hidden" name="current_blocked_status" value="<?php echo $user['is_blocked']; ?>">
                                                <button type="submit" class="btn btn-sm <?php echo $user['is_blocked'] == 1 ? 'btn-outline-success' : 'btn-outline-danger'; ?>">
                                                    <i class="fas fa-<?php echo $user['is_blocked'] == 1 ? 'lock-open' : 'lock'; ?>"></i>
                                                    <?php echo $user['is_blocked'] == 1 ? 'Unblock' : 'Block'; ?>
                                                </button>
                                            </form>
                                            <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to DELETE this user?');">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                        <nav aria-label="Page navigation">
                            <ul class="pagination justify-content-center">
                                <?php for($i = 1; $i <= $total_pages; $i++): ?>
                                    <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $i; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>"><?php echo $i; ?></a>
                                    </li>
                                <?php endfor; ?>
                            </ul>
                        </nav>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
