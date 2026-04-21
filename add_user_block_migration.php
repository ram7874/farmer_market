<?php
include 'config/database.php';

echo "<h3>User Block Status Migration</h3>";

// Check if column exists
$result = $conn->query("SHOW COLUMNS FROM users LIKE 'is_blocked'");
if ($result->num_rows > 0) {
    echo "<div class='alert alert-info'>Column 'is_blocked' already exists. Migration not needed.</div>";
} else {
    // Add the column
    $sql = "ALTER TABLE users ADD COLUMN is_blocked TINYINT(1) DEFAULT 0 AFTER user_type";
    if ($conn->query($sql) === TRUE) {
        echo "<div class='alert alert-success'>✅ Column 'is_blocked' added successfully!</div>";
    } else {
        echo "<div class='alert alert-danger'>❌ Error: " . $conn->error . "</div>";
    }
}

echo "<a href='index.php' class='btn btn-primary'>Go to Home</a>";
?>
<!DOCTYPE html>
<html>
<head>
    <title>Migration Result</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="container mt-5">
</body>
</html>
