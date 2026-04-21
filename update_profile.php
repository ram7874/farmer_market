<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

include 'config/database.php';
include 'includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = (int)$_POST['user_id'];
    
    // Verify user owns this update
    if ($user_id !== $_SESSION['user_id']) {
        $_SESSION['error'] = 'Unauthorized access.';
        header('Location: profile.php');
        exit();
    }
    
    $name = sanitize_input($_POST['name']);
    $email = sanitize_input($_POST['email']);
    $mobile = sanitize_input($_POST['mobile']);
    $address = sanitize_input($_POST['address']);
    
    $errors = [];
    
    // Validation
    if (empty($name) || strlen($name) > 100) {
        $errors[] = 'Name is required and must be less than 100 characters.';
    }
    
    if (empty($email) || !validate_email($email)) {
        $errors[] = 'Valid email is required.';
    }
    
    if (empty($mobile) || !validate_phone($mobile)) {
        $errors[] = 'Valid 10-digit mobile number is required.';
    }
    
    if (empty($address)) {
        $errors[] = 'Address is required.';
    }
    
    if (empty($errors)) {
        // Check if email exists for other user
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->bind_param("si", $email, $user_id);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $errors[] = 'Email already exists for another account.';
        } else {
            // Update profile
            $sql = "UPDATE users SET name = ?, email = ?, phone = ?, address = ?, updated_at = NOW() WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sssii", $name, $email, $mobile, $address, $user_id);
            
            if ($stmt->execute()) {
                // Update session
                $_SESSION['user_name'] = $name;
                $_SESSION['success'] = 'Profile updated successfully!';
                header('Location: profile.php');
                exit();
            } else {
                $errors[] = 'Failed to update profile. Please try again.';
            }
        }
    }
    
    if (!empty($errors)) {
        $_SESSION['error'] = implode(' ', $errors);
    }
}

header('Location: profile.php');
exit();
?>

