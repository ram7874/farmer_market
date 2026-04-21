<?php
/**
 * Database Migration: Add stock_status to products table
 * Run this file once to add the stock_status column to the products table
 */

include 'config/database.php';

// Check if column already exists
$result = $conn->query("SHOW COLUMNS FROM products LIKE 'stock_status'");

if ($result->num_rows == 0) {
    // Add stock_status column
    $sql = "ALTER TABLE products ADD COLUMN stock_status VARCHAR(20) DEFAULT 'in_stock' AFTER quantity";
    
    if ($conn->query($sql) === TRUE) {
        echo "Column 'stock_status' added successfully.<br>";
        
        // Update existing products with appropriate stock status based on stock value
        $update_sql = "UPDATE products SET 
            stock_status = CASE 
                WHEN stock > 10 THEN 'in_stock'
                WHEN stock > 0 AND stock <= 10 THEN 'low_stock'
                ELSE 'out_of_stock'
            END";
        
        if ($conn->query($update_sql) === TRUE) {
            echo "Existing products updated with stock status.";
        } else {
            echo "Error updating products: " . $conn->error;
        }
    } else {
        echo "Error adding column: " . $conn->error;
    }
} else {
    echo "Column 'stock_status' already exists.";
}

// Also create uploads directory if it doesn't exist
$upload_dir = 'uploads/products';
if (!file_exists($upload_dir)) {
    if (mkdir($upload_dir, 0777, true)) {
        echo "<br>Created uploads/products directory.";
    } else {
        echo "<br>Failed to create uploads/products directory.";
    }
} else {
    echo "<br>uploads/products directory already exists.";
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Migration</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <div class="alert alert-success">
            <h4>Migration Complete!</h4>
            <p>The database has been updated with the stock_status field.</p>
            <a href="index.php" class="btn btn-primary">Go to Home</a>
        </div>
    </div>
</body>
</html>
