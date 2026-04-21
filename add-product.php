<?php
session_start();
include 'config/database.php';
include 'includes/functions.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Check if user is a farmer
if ($_SESSION['user_type'] != 'farmer') {
    header("Location: dashboard.php");
    exit();
}

// Check if user is blocked
$stmt = $conn->prepare("SELECT is_blocked FROM users WHERE id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$is_blocked = $stmt->get_result()->fetch_assoc()['is_blocked'] ?? 0;
if ($is_blocked == 1) {
    header("Location: dashboard.php");
    exit();
}

$errors = [];
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get form data
    $name = sanitize_input($_POST['name']);
    $category = sanitize_input($_POST['category']);
    $description = sanitize_input($_POST['description']);
    $price = floatval($_POST['price']);
    $min_order = intval($_POST['min_order']);
    $quantity = intval($_POST['quantity']);
    
    // Validate data
    $errors = validate_product_data([
        'name' => $name,
        'category' => $category,
        'description' => $description,
        'price' => $price,
        'min_order' => $min_order,
        'quantity' => $quantity
    ]);
    
    // Handle image upload
    $image_path = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] == UPLOAD_ERR_OK) {
        $upload_result = upload_product_image($_FILES['image']);
        if (!$upload_result['success']) {
            $errors[] = $upload_result['error'];
        } else {
            $image_path = $upload_result['image_path'];
        }
    } else {
        $errors[] = "Product image is required";
    }
    
    // If no errors, insert product
    if (empty($errors)) {
        $result = add_farmer_product($conn, [
            'name' => $name,
            'category' => $category,
            'description' => $description,
            'price' => $price,
            'min_order' => $min_order,
            'quantity' => $quantity,
            'image' => $image_path,
            'farmer_id' => $_SESSION['user_id']
        ]);
        
        if ($result['success']) {
            $success = "Product added successfully!";
            // Clear form data on success
            $name = $category = $description = '';
            $price = $quantity = 0;
            $min_order = 1;
        } else {
            $errors[] = "Error adding product: " . $result['error'];
        }
    }
}

// Get categories for dropdown
$categories = get_product_categories();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Product - Farmers Market</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .card {
            border: none;
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
        }
        .form-label {
            font-weight: 500;
        }
        .preview-image {
            max-width: 200px;
            max-height: 200px;
            object-fit: cover;
            border-radius: 8px;
            display: none;
        }
    </style>
</head>
<body>
    <?php include 'includes/navigation.php'; ?>

    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h4 class="mb-0"><i class="fas fa-plus-circle"></i> Add New Product</h4>
                    </div>
                    <div class="card-body">
                        <!-- Success Message -->
                        <?php if ($success): ?>
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <!-- Error Messages -->
                        <?php if (!empty($errors)): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <i class="fas fa-exclamation-circle"></i>
                                <strong>Please fix the following errors:</strong>
                                <ul class="mb-0 mt-2">
                                    <?php foreach ($errors as $error): ?>
                                        <li><?php echo $error; ?></li>
                                    <?php endforeach; ?>
                                </ul>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <!-- Product Form -->
                        <form method="POST" enctype="multipart/form-data" class="needs-validation" novalidate>
                            <!-- Product Name -->
                            <div class="mb-3">
                                <label for="name" class="form-label">Product Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="name" name="name" 
                                       value="<?php echo isset($name) ? htmlspecialchars($name) : ''; ?>" 
                                       required maxlength="100">
                                <div class="invalid-feedback">Please enter a product name.</div>
                            </div>

                            <!-- Category -->
                            <div class="mb-3">
                                <label for="category" class="form-label">Category <span class="text-danger">*</span></label>
                                <select class="form-select" id="category" name="category" required>
                                    <option value="">Select Category</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?php echo $cat; ?>" 
                                            <?php echo (isset($category) && $category == $cat) ? 'selected' : ''; ?>>
                                            <?php echo ucfirst($cat); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="invalid-feedback">Please select a category.</div>
                            </div>

                            <!-- Description -->
                            <div class="mb-3">
                                <label for="description" class="form-label">Description <span class="text-danger">*</span></label>
                                <textarea class="form-control" id="description" name="description" rows="4" 
                                          required><?php echo isset($description) ? htmlspecialchars($description) : ''; ?></textarea>
                                <div class="invalid-feedback">Please enter a product description.</div>
                            </div>

                            <!-- Price and Quantity -->
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label for="price" class="form-label">Price (₹) <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text">₹</span>
                                        <input type="number" class="form-control" id="price" name="price" 
                                               value="<?php echo isset($price) ? $price : ''; ?>" 
                                               min="0.01" step="0.01" required>
                                        <div class="invalid-feedback">Please enter a valid price.</div>
                                    </div>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label for="min_order" class="form-label">Min Order (kg) <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control" id="min_order" name="min_order" 
                                           value="<?php echo isset($min_order) ? $min_order : '1'; ?>" 
                                           min="1" required>
                                    <div class="invalid-feedback">Please enter minimum order.</div>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label for="quantity" class="form-label">Quantity <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control" id="quantity" name="quantity" 
                                           value="<?php echo isset($quantity) ? $quantity : ''; ?>" 
                                           min="0" required>
                                    <div class="form-text">Stock status will be auto-calculated based on quantity.</div>
                                    <div class="invalid-feedback">Please enter quantity.</div>
                                </div>
                            </div>

                            <!-- Stock Status Info -->
                            <div class="alert alert-info mb-3">
                                <i class="fas fa-info-circle"></i> 
                                <strong>Stock Status:</strong>
                                <ul class="mb-0 mt-1">
                                    <li>In Stock: Quantity > 10</li>
                                    <li>Low Stock: Quantity 1-10</li>
                                    <li>Out of Stock: Quantity = 0</li>
                                </ul>
                            </div>

                            <!-- Image Upload -->
                            <div class="mb-4">
                                <label for="image" class="form-label">Product Image <span class="text-danger">*</span></label>
                                <input type="file" class="form-control" id="image" name="image" 
                                       accept="image/jpeg,image/png,image/jpg" required>
                                <div class="form-text">Allowed formats: JPG, PNG. Max size: 5MB</div>
                                <div class="invalid-feedback">Please upload a product image.</div>
                                
                                <!-- Image Preview -->
                                <img id="imagePreview" class="preview-image mt-2" alt="Image Preview">
                            </div>

                            <!-- Submit Buttons -->
                            <div class="d-flex justify-content-between">
                                <a href="my-products.php" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left"></i> Back to Products
                                </a>
                                <button type="submit" class="btn btn-success">
                                    <i class="fas fa-save"></i> Add Product
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Image preview
        document.getElementById('image').addEventListener('change', function(e) {
            const file = e.target.files[0];
            const preview = document.getElementById('imagePreview');
            
            if (file) {
                const reader = new FileReader();
                    preview.style.display = 'block';
                };
                reader.onload = function(e) {
                    preview.src = e.target.result;
                reader.readAsDataURL(file);
            } else {
                preview.style.display = 'none';
            }
        });

        // Form validation
        (function () {
            'use strict'
            const forms = document.querySelectorAll('.needs-validation')
            Array.prototype.slice.call(forms).forEach(function (form) {
                form.addEventListener('submit', function (event) {
                    if (!form.checkValidity()) {
                        event.preventDefault()
                        event.stopPropagation()
                    }
                    form.classList.add('was-validated')
                }, false)
            })
        })()
    </script>
</body>
</html>
