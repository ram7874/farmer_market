
<?php
session_start();
include 'config/database.php';
include 'includes/functions.php';
include 'includes/feedback_functions.php';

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

// Get statistics
$avg_rating = get_average_rating($conn);
$total_feedback = get_total_feedback($conn);
$distribution = get_rating_distribution($conn);

// Get all feedback with pagination
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 20;
$offset = ($page - 1) * $limit;
$all_feedback = get_all_feedback($conn, $limit, $offset);

// Calculate total pages
$total_pages = ceil($total_feedback / $limit);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Feedback - Farmers Market Admin</title>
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
        .rating-badge {
            font-size: 1.2rem;
            padding: 5px 15px;
            border-radius: 20px;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
<?php $active_page = 'feedback'; include 'config/admin_sidebar.php'; ?>
            <!-- Main Content -->

            <!-- Main Content -->
            <div class="col-md-9 col-lg-10">
                <div class="p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h1><i class="fas fa-star text-warning"></i> Website Feedback</h1>
                            <p class="text-muted">Manage user feedback and ratings</p>
                        </div>
                    </div>

                    <!-- Statistics Cards -->
                    <div class="row mb-4">
                        <div class="col-md-4 mb-3">
                            <div class="stat-card">
                                <i class="fas fa-star text-warning stat-icon" style="font-size: 2rem;"></i>
                                <h3 class="mt-2"><?php echo number_format($avg_rating, 1); ?>/5</h3>
                                <p class="text-muted mb-0">Average Rating</p>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="stat-card">
                                <i class="fas fa-comments text-primary stat-icon" style="font-size: 2rem;"></i>
                                <h3 class="mt-2"><?php echo $total_feedback; ?></h3>
                                <p class="text-muted mb-0">Total Feedback</p>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="stat-card">
                                <i class="fas fa-chart-bar text-success stat-icon" style="font-size: 2rem;"></i>
                                <h3 class="mt-2">
                                    <?php 
                                    $five_star = isset($distribution[5]) ? $distribution[5] : 0;
                                    echo $five_star; 
                                    ?>
                                </h3>
                                <p class="text-muted mb-0">5-Star Reviews</p>
                            </div>
                        </div>
                    </div>

                    <!-- Rating Distribution -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0"><i class="fas fa-chart-bar"></i> Rating Distribution</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <?php for ($i = 5; $i >= 1; $i--): ?>
                                        <?php 
                                            $count = isset($distribution[$i]) ? $distribution[$i] : 0;
                                            $percentage = $total_feedback > 0 ? ($count / $total_feedback) * 100 : 0;
                                        ?>
                                        <div class="col-md-4 mb-3">
                                            <div class="d-flex align-items-center">
                                                <span class="me-2"><?php echo $i; ?> <i class="fas fa-star text-warning"></i></span>
                                                <div class="flex-grow-1 me-2">
                                                    <div class="progress" style="height: 20px;">
                                                        <div class="progress-bar bg-success" role="progressbar" 
                                                             style="width: <?php echo $percentage; ?>%;" 
                                                             aria-valuenow="<?php echo $percentage; ?>" 
                                                             aria-valuemin="0" 
                                                             aria-valuemax="100">
                                                            <?php echo round($percentage); ?>%
                                                        </div>
                                                    </div>
                                                </div>
                                                <span class="text-muted"><?php echo $count; ?></span>
                                            </div>
                                        </div>
                                        <?php endfor; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Feedback List -->
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-list"></i> All Feedback</h5>
                        </div>
                        <div class="card-body">
                            <?php if ($total_feedback > 0): ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>#</th>
                                                <th>User</th>
                                                <th>Rating</th>
                                                <th>Message</th>
                                                <th>Date</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php $serial = $offset + 1; ?>
                                            <?php foreach ($all_feedback as $feedback): ?>
                                            <tr>
                                                <td><?php echo $serial++; ?></td>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($feedback['user_name']); ?></strong><br>
                                                    <small class="text-muted"><?php echo htmlspecialchars($feedback['user_email']); ?></small>
                                                </td>
                                                <td>
                                                    <?php
                                                    for ($i = 1; $i <= 5; $i++) {
                                                        if ($i <= $feedback['rating']) {
                                                            echo '<i class="fas fa-star text-warning"></i>';
                                                        } else {
                                                            echo '<i class="far fa-star text-warning"></i>';
                                                        }
                                                    }
                                                    ?>
                                                    <span class="badge bg-success ms-1"><?php echo $feedback['rating']; ?>/5</span>
                                                </td>
                                                <td>
                                                    <?php if ($feedback['message']): ?>
                                                        <?php echo htmlspecialchars($feedback['message']); ?>
                                                    <?php else: ?>
                                                        <span class="text-muted"><em>No message</em></span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php echo date('d M Y, h:i A', strtotime($feedback['created_at'])); ?>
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
                                    <h4 class="mt-3 text-muted">No feedback yet</h4>
                                    <p>Users haven't submitted any feedback yet.</p>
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
