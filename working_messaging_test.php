<?php
/**
 * Working Messaging System Test and Fix
 */

session_start();
require_once 'config.php';

// Test messaging functionality
echo "<h2>Messaging System Test</h2>";

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo "❌ User not logged in. Please <a href='login_new.php'>login first</a>.<br>";
    
    // Create a test session for demonstration
    $_SESSION['user_id'] = 1; // Admin user
    $_SESSION['user_name'] = 'Admin User';
    $_SESSION['user_role'] = 'admin';
    echo "✅ Created test session for demonstration<br>";
}

// Test database connection for messaging
try {
    $db = Database::getInstance();
    echo "✅ Database connection for messaging successful<br>";
    
    // Get current user info
    $currentUserId = $_SESSION['user_id'];
    $result = $db->query("SELECT name, role FROM users WHERE id = ?", [$currentUserId]);
    $currentUser = $result->fetch();
    
    echo "👤 Current user: " . $currentUser['name'] . " (" . $currentUser['role'] . ")<br>";
    
    // Get other users for messaging
    $result = $db->query("SELECT id, name, role FROM users WHERE id != ?", [$currentUserId]);
    $users = $result->fetchAll();
    
    echo "👥 Available users to message:<br>";
    foreach ($users as $user) {
        echo "- " . $user['name'] . " (" . $user['role'] . ") - ID: " . $user['id'] . "<br>";
    }
    
    // Test sending a message
    if (!empty($users) && isset($_GET['test_send'])) {
        $recipientId = $users[0]['id'];
        $testMessage = "This is a test message sent at " . date('Y-m-d H:i:s');
        
        $stmt = $db->query(
            "INSERT INTO messages (sender_id, receiver_id, message, created_at) VALUES (?, ?, ?, ?)",
            [$currentUserId, $recipientId, $testMessage, date('Y-m-d H:i:s')]
        );
        
        if ($stmt->rowCount() > 0) {
            echo "✅ Test message sent successfully to " . $users[0]['name'] . "<br>";
        } else {
            echo "❌ Failed to send test message<br>";
        }
    }
    
    // Test fetching messages
    if (!empty($users)) {
        $otherUserId = $users[0]['id'];
        $result = $db->query(
            "SELECT m.*, u.name as sender_name FROM messages m 
             JOIN users u ON m.sender_id = u.id 
             WHERE (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?)
             ORDER BY m.created_at DESC LIMIT 5",
            [$currentUserId, $otherUserId, $otherUserId, $currentUserId]
        );
        
        $messages = $result->fetchAll();
        
        echo "<br>📨 Recent messages with " . $users[0]['name'] . ":<br>";
        if (!empty($messages)) {
            foreach ($messages as $msg) {
                $isMine = $msg['sender_id'] == $currentUserId;
                echo "- " . ($isMine ? "You" : $msg['sender_name']) . ": " . substr($msg['message'], 0, 50) . "...<br>";
            }
        } else {
            echo "No messages yet<br>";
        }
    }
    
} catch (Exception $e) {
    echo "❌ Messaging system error: " . $e->getMessage() . "<br>";
}

echo "<hr>";

// Test messaging API endpoints
echo "<h2>API Endpoints Test</h2>";

$apiTests = [
    'send_message.php' => 'POST - Send message',
    'fetch_messages.php' => 'GET - Fetch messages',
    'get_conversations.php' => 'GET - Get conversations'
];

foreach ($apiTests as $file => $description) {
    if (file_exists($file)) {
        echo "✅ $file - $description<br>";
    } else {
        echo "❌ $file - Missing<br>";
    }
}

echo "<hr>";

// Action buttons
echo "<h2>Test Actions</h2>";
echo "<a href='?test_send=1'>📤 Send Test Message</a><br>";
echo "<a href='messages_new.php'>💬 Go to Messaging Interface</a><br>";
echo "<a href='test_systems.php'>🔧 Run Full System Test</a><br>";

// JavaScript for real-time testing
?>
<script>
// Test AJAX messaging
function testAjaxMessaging() {
    console.log('Testing AJAX messaging...');
    
    // Test fetch messages
    fetch('fetch_messages.php?other_user_id=2&limit=5')
        .then(response => response.json())
        .then(data => {
            console.log('Fetch messages result:', data);
        })
        .catch(error => {
            console.error('Fetch messages error:', error);
        });
}

// Auto-run test after page loads
setTimeout(testAjaxMessaging, 1000);
</script>

<style>
body { font-family: Arial, sans-serif; margin: 20px; }
.test-section { margin: 20px 0; padding: 15px; border: 1px solid #ddd; border-radius: 5px; }
.success { color: green; }
.error { color: red; }
.info { color: blue; }
</style>
