<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

include '../config/database.php';
include '../includes/functions.php';

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

try {
    switch ($method) {
        case 'GET':
            if (isset($_GET['id'])) {
                // Get single user
                $id = (int)$_GET['id'];
                $user = get_user_by_id($conn, $id);
                
                if ($user) {
                    // Get user's products
                    $user['products'] = get_user_products($conn, $id);
                    echo json_encode(['success' => true, 'data' => $user]);
                } else {
                    http_response_code(404);
                    echo json_encode(['success' => false, 'message' => 'User not found']);
                }
            } else {
                // Get all users with pagination
                $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
                $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
                $offset = ($page - 1) * $limit;
                
                $users = get_users($conn, $limit, $offset);
                $total = get_total_users($conn);
                
                echo json_encode([
                    'success' => true,
                    'data' => $users,
                    'pagination' => [
                        'page' => $page,
                        'limit' => $limit,
                        'total' => $total,
                        'pages' => ceil($total / $limit)
                    ]
                ]);
            }
            break;

        case 'POST':
            // Create new user
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Invalid input']);
                break;
            }
            
            // Validate required fields
            $required = ['name', 'email', 'password', 'user_type', 'phone', 'address'];
            foreach ($required as $field) {
                if (empty($input[$field])) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'message' => "Missing required field: $field"]);
                    break 2;
                }
            }
            
            // Validate email
            if (!validate_email($input['email'])) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Invalid email format']);
                break;
            }
            
            // Check if email exists
            $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->bind_param("s", $input['email']);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) {
                http_response_code(409);
                echo json_encode(['success' => false, 'message' => 'Email already exists']);
                break;
            }
            
            // Hash password
            $hashed_password = password_hash($input['password'], PASSWORD_DEFAULT);
            
            // Insert user
            $stmt = $conn->prepare("INSERT INTO users (name, email, password, user_type, phone, address) 
                                   VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssss", 
                $input['name'], 
                $input['email'], 
                $hashed_password, 
                $input['user_type'], 
                $input['phone'], 
                $input['address']
            );
            
            if ($stmt->execute()) {
                $user_id = $conn->insert_id;
                $user = get_user_by_id($conn, $user_id);
                echo json_encode(['success' => true, 'data' => $user]);
            } else {
                http_response_code(500);
                echo json_encode(['success' => false, 'message' => 'Failed to create user']);
            }
            break;

        case 'PUT':
            // Update user
            $input = json_decode(file_get_contents('php://input'), true);
            $id = (int)($_GET['id'] ?? 0);
            
            if (!$id || !$input) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Invalid input']);
                break;
            }
            
            // Build dynamic update query
            $updates = [];
            $params = [];
            $types = "";
            
            if (isset($input['name'])) {
                $updates[] = "name = ?";
                $params[] = $input['name'];
                $types .= "s";
            }
            
            if (isset($input['email'])) {
                if (!validate_email($input['email'])) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'message' => 'Invalid email format']);
                    break;
                }
                $updates[] = "email = ?";
                $params[] = $input['email'];
                $types .= "s";
            }
            
            if (isset($input['phone'])) {
                $updates[] = "phone = ?";
                $params[] = $input['phone'];
                $types .= "s";
            }
            
            if (isset($input['address'])) {
                $updates[] = "address = ?";
                $params[] = $input['address'];
                $types .= "s";
            }
            
            if (isset($input['user_type'])) {
                $updates[] = "user_type = ?";
                $params[] = $input['user_type'];
                $types .= "s";
            }
            
            if (empty($updates)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'No fields to update']);
                break;
            }
            
            $updates[] = "updated_at = CURRENT_TIMESTAMP";
            $params[] = $id;
            $types .= "i";
            
            $sql = "UPDATE users SET " . implode(", ", $updates) . " WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param($types, ...$params);
            
            if ($stmt->execute()) {
                $user = get_user_by_id($conn, $id);
                echo json_encode(['success' => true, 'data' => $user]);
            } else {
                http_response_code(500);
                echo json_encode(['success' => false, 'message' => 'Failed to update user']);
            }
            break;

        case 'DELETE':
            // Delete user
            $id = (int)($_GET['id'] ?? 0);
            
            if (!$id) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Invalid user ID']);
                break;
            }
            
            $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
            $stmt->bind_param("i", $id);
            
            if ($stmt->execute()) {
                echo json_encode(['success' => true, 'message' => 'User deleted successfully']);
            } else {
                http_response_code(500);
                echo json_encode(['success' => false, 'message' => 'Failed to delete user']);
            }
            break;

        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
?>
