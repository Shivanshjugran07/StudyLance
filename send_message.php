<?php
// Start output buffering to catch any unwanted output
ob_start();

// Suppress all errors/warnings from outputting before JSON
error_reporting(0);
ini_set('display_errors', 0);

session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    ob_end_clean();
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

include 'database.php';

header('Content-Type: application/json');
header('X-Content-Type-Options: nosniff');

$errors = [];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $receiver_id = trim($_POST['receiver_id']);
    $message = trim($_POST['message']);
    $job_id = trim($_POST['job_id'] ?? null);
    
    // Validation
    if (empty($receiver_id) || !is_numeric($receiver_id)) {
        $errors[] = "Valid receiver ID is required";
    }
    
    if (empty($message)) {
        $errors[] = "Message cannot be empty";
    } elseif (strlen($message) > 1000) {
        $errors[] = "Message is too long (max 1000 characters)";
    }
    
    // Verify receiver exists
    if (empty($errors)) {
        $sql = "SELECT id, name FROM users WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $receiver_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows == 0) {
            $errors[] = "Receiver not found";
        }
        $stmt->close();
    }
    
    // Verify job_id if provided
    if (!empty($job_id) && empty($errors)) {
        $sql = "SELECT id FROM jobs WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $job_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows == 0) {
            $errors[] = "Job not found";
        }
        $stmt->close();
    }
    
    // Insert message if no errors
    if (empty($errors)) {
        $sql = "INSERT INTO messages (sender_id, receiver_id, message, job_id) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        
        if ($job_id) {
            $stmt->bind_param("iisi", $_SESSION['user_id'], $receiver_id, $message, $job_id);
        } else {
            $stmt->bind_param("iis", $_SESSION['user_id'], $receiver_id, $message);
        }
        
        if ($stmt->execute()) {
            $message_id = $conn->insert_id;
        } else {
            // Database error - return detailed error for debugging
            ob_end_clean();
            echo json_encode([
                'success' => false, 
                'error' => 'Database error: ' . $stmt->error,
                'errno' => $stmt->errno
            ]);
            $stmt->close();
            $conn->close();
            exit();
        }
        
        // Get the inserted message details
        $sql = "SELECT m.*, u.name as sender_name, u.role as sender_role FROM messages m 
                JOIN users u ON m.sender_id = u.id 
                WHERE m.id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $message_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $message_data = $result->fetch_assoc();
        $stmt->close();
        
        // Format for consistent API response
        $formatted_message = [
            'id' => $message_data['id'],
            'sender_id' => $message_data['sender_id'],
            'sender_name' => $message_data['sender_name'],
            'sender_role' => $message_data['sender_role'],
            'message' => $message_data['message'],
            'job_id' => $message_data['job_id'],
            'created_at' => $message_data['created_at'],
            'is_read' => (bool)$message_data['is_read']
        ];
        
        ob_end_clean();
        echo json_encode([
            'success' => true,
            'message' => $formatted_message,
            'timestamp' => date('Y-m-d H:i:s')
        ]);
    } else {
        ob_end_clean();
        echo json_encode(['success' => false, 'errors' => $errors]);
    }
} else {
    ob_end_clean();
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
}

$conn->close();
?>
