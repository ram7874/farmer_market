<?php
session_start();
include 'config/database.php';
include 'includes/functions.php';
include 'includes/review_functions.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id']) || !isset($_SESSION['is_admin'])) {
    header("Location: admin-login.php");
    exit();
}

// Verify admin email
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

// Get statistics
$total_reviews = get_total_review_count($conn);

// Get all reviews with pagination
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 20;
$offset = ($page - 1) * $limit;
$all_reviews = get_all_reviews($conn, $limit, $offset);
$total_pages = ceil($total_reviews / $limit);

// Handle delete action
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_review_id'])) {
    $delete_id = intval($_POST['delete_review_id']);
    if (delete_product_review($conn, $delete_id)) {
        $success_message = "Review deleted successfully!";
    } else {
        $error_message = "Failed to delete review.";
    }
    // Refresh the page
    header("Location: admin-reviews.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Reviews - Farmers Market Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
        }
    </style>

</head>
<body>
    <div class="container-fluid">
        <div class="row">
<?php $active_page = 'reviews'; include 'config/admin_sidebar.php'; ?>


            <!-- Main Content -->
            <div class="col-md-9 col-lg-10">
                <div class="p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h1><i class="fas fa-star text-warning"></i> Product Reviews</h1>
                            <p class="text-muted">Manage user product reviews</p>
                        </div>
                    </div>

                    <!-- Statistics -->
                    <div class="row mb-4">
                        <div class="col-md-4 mb-3">
                            <div class="stat-card">
                                <i class="fas fa-comments text-primary stat-icon" style="font-size: 2rem;"></i>
                                <h3 class="mt-2"><?php echo $total_reviews; ?></h3>
                                <p class="text-muted mb-0">Total Reviews</p>
                            </div>
                        </div>
                    </div>

                    <!-- Messages -->
                    <?php if (isset($success_message)): ?>
                        <div class="alert alert-success"><?php echo $success_message; ?></div>
                    <?php endif; ?>
                    <?php if (isset($error_message)): ?>
                        <div class="alert alert-danger"><?php echo $error_message; ?></div>
                    <?php endif; ?>

                    <!-- Reviews List -->
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-list"></i> All Product Reviews</h5>
                        </div>
                        <div class="card-body">
                            <?php if ($total_reviews > 0): ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>#</th>
                                                <th>Product</th>
                                                <th>User</th>
                                                <th>Rating</th>
                                                <th>Review</th>
                                                <th>Date</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php $serial = $offset + 1; ?>
                                            <?php foreach ($all_reviews as $review): ?>
                                            <tr>
                                                <td><?php echo $serial++; ?></td>
                                                <td>
                                                    <?php echo htmlspecialchars($review['product_name']); ?>
                                                </td>
                                                <td><?php echo htmlspecialchars($review['user_name']); ?></td>
                                                <td>
                                                    <?php
                                                    for ($i = 1; $i <= 5; $i++) {
                                                        if ($i <= $review['rating']) {
                                                            echo '<i class="fas fa-star text-warning"></i>';
                                                        } else {
                                                            echo '<i class="far fa-star text-warning"></i>';
                                                        }
                                                    }
                                                    ?>
                                                </td>
                                                <td>
                                                    <?php if ($review['review']): ?>
                                                        <?php echo htmlspecialchars(substr($review['review'], 0, 100)); ?>
                                                        <?php if (strlen($review['review']) > 100): ?>...<?php endif; ?>
                                                    <?php else: ?>
                                                        <span class="text-muted"><em>No text</em></span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo date('d M Y', strtotime($review['created_at'])); ?></td>
                                                <td>
                                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this review?');">
                                                        <input type="hidden" name="delete_review_id" value="<?php echo $review['id']; ?>">
                                                        <button type="submit" class="btn btn-danger btn-sm">
                                                            <i class="fas fa-trash"></i> Delete
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>

                                <!-- Pagination -->
                                <?php if ($total_pages > 1): ?>
                                <nav>
                                    <ul class="pagination justify-content-center">
                                        <?php if ($page > 1): ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?page=<?php echo $page - 1; ?>">Previous</a>
                                        </li>
                                        <?php endif; ?>
                                        
                                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                        <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                            <a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                                        </li>
                                        <?php endfor; ?>
                                        
                                        <?php if ($page < $total_pages): ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?page=<?php echo $page + 1; ?>">Next</a>
                                        </li>
                                        <?php endif; ?>
                                    </ul>
                                </nav>
                                <?php endif; ?>
                            <?php else: ?>
                                <div class="text-center py-5">
                                    <i class="fas fa-star text-muted" style="font-size: 4rem;"></i>
                                    <h4 class="mt-3 text-muted">No reviews yet</h4>
                                    <p>Users haven't reviewed any products yet.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
