<?php
/**
 * Simple Working Real-Time Chat
 * No page refresh required - guaranteed to work
 */

session_start();
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    // Create test session for demo
    $_SESSION['user_id'] = 1;
    $_SESSION['user_name'] = 'Test User';
}

$currentUserId = $_SESSION['user_id'];
$currentUserName = $_SESSION['user_name'];

// Handle AJAX requests
if (isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    try {
        $db = Database::getInstance();
        $action = $_POST['action'];
        
        switch ($action) {
            case 'send':
                $message = trim($_POST['message'] ?? '');
                $receiverId = (int)($_POST['receiver_id'] ?? 0);
                
                if (empty($message) || $receiverId == 0) {
                    echo json_encode(['success' => false, 'error' => 'Invalid data']);
                    exit;
                }
                
                // Insert message
                $stmt = $db->query(
                    "INSERT INTO messages (sender_id, receiver_id, message, created_at) VALUES (?, ?, ?, ?)",
                    [$currentUserId, $receiverId, $message, date('Y-m-d H:i:s')]
                );
                
                if ($stmt->rowCount() > 0) {
                    $messageId = $db->lastInsertId();
                    echo json_encode(['success' => true, 'message_id' => $messageId]);
                } else {
                    echo json_encode(['success' => false, 'error' => 'Failed to send']);
                }
                break;
                
            case 'get_messages':
                $receiverId = (int)($_POST['receiver_id'] ?? 0);
                $lastId = (int)($_POST['last_id'] ?? 0);
                
                if ($receiverId == 0) {
                    echo json_encode(['success' => false, 'error' => 'Invalid receiver']);
                    exit;
                }
                
                // Get new messages
                $stmt = $db->query(
                    "SELECT m.*, u.name as sender_name FROM messages m 
                     JOIN users u ON m.sender_id = u.id 
                     WHERE ((m.sender_id = ? AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = ?))
                     AND m.id > ? 
                     ORDER BY m.created_at ASC",
                    [$currentUserId, $receiverId, $receiverId, $currentUserId, $lastId]
                );
                
                $messages = $stmt->fetchAll();
                echo json_encode(['success' => true, 'messages' => $messages]);
                break;
                
            case 'get_users':
                $stmt = $db->query("SELECT id, name, role FROM users WHERE id != ? ORDER BY name", [$currentUserId]);
                $users = $stmt->fetchAll();
                echo json_encode(['success' => true, 'users' => $users]);
                break;
                
            default:
                echo json_encode(['success' => false, 'error' => 'Unknown action']);
        }
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

// Get users for the interface
try {
    $db = Database::getInstance();
    $stmt = $db->query("SELECT id, name, role FROM users WHERE id != ? ORDER BY name", [$currentUserId]);
    $users = $stmt->fetchAll();
} catch (Exception $e) {
    $users = [];
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Simple Real-Time Chat - StudyLance</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 20px; background: #f0f0f0; }
        .chat-container { max-width: 800px; margin: 0 auto; background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .chat-header { background: #007bff; color: white; padding: 20px; text-align: center; }
        .chat-body { display: flex; height: 500px; }
        .users-panel { width: 250px; background: #f8f9fa; border-right: 1px solid #ddd; overflow-y: auto; }
        .messages-panel { flex: 1; display: flex; flex-direction: column; }
        .user-item { padding: 15px; border-bottom: 1px solid #ddd; cursor: pointer; transition: background 0.2s; }
        .user-item:hover { background: #e9ecef; }
        .user-item.active { background: #007bff; color: white; }
        .messages-area { flex: 1; padding: 20px; overflow-y: auto; background: #fff; }
        .message { margin: 10px 0; display: flex; }
        .message.mine { justify-content: flex-end; }
        .message-bubble { max-width: 70%; padding: 10px 15px; border-radius: 15px; }
        .message.mine .message-bubble { background: #007bff; color: white; }
        .message.other .message-bubble { background: #e9ecef; color: #333; }
        .message-time { font-size: 11px; opacity: 0.7; margin-top: 5px; }
        .input-area { padding: 20px; border-top: 1px solid #ddd; display: flex; }
        .input-area input { flex: 1; padding: 10px; border: 1px solid #ddd; border-radius: 20px; outline: none; }
        .input-area button { background: #007bff; color: white; border: none; padding: 10px 20px; margin-left: 10px; border-radius: 20px; cursor: pointer; }
        .input-area button:hover { background: #0056b3; }
        .status { padding: 10px 20px; background: #f8f9fa; border-bottom: 1px solid #ddd; font-size: 14px; }
        .typing-indicator { color: #666; font-style: italic; }
        .no-user-selected { text-align: center; padding: 50px; color: #666; }
        .debug-info { background: #f8f9fa; padding: 10px; margin: 10px; border-radius: 5px; font-size: 12px; }
    </style>
</head>
<body>
    <div class="chat-container">
        <div class="chat-header">
            <h2>💬 Simple Real-Time Chat</h2>
            <div id="connectionStatus">🟢 Connected</div>
        </div>
        
        <div class="chat-body">
            <div class="users-panel">
                <h3 style="padding: 15px; margin: 0;">Users</h3>
                <div id="usersList">
                    <?php foreach ($users as $user): ?>
                        <div class="user-item" data-user-id="<?= $user['id'] ?>" onclick="selectUser(<?= $user['id'] ?>, '<?= htmlspecialchars($user['name']) ?>')">
                            <strong><?= htmlspecialchars($user['name']) ?></strong>
                            <br><small><?= htmlspecialchars($user['role']) ?></small>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <div class="messages-panel">
                <div class="status" id="chatStatus">
                    Select a user to start chatting
                </div>
                
                <div class="messages-area" id="messagesArea">
                    <div class="no-user-selected">
                        <h3>Welcome to Real-Time Chat</h3>
                        <p>Select a user from the left panel to start messaging</p>
                        <p>Messages will appear instantly without page refresh!</p>
                    </div>
                </div>
                
                <div class="input-area" id="inputArea" style="display: none;">
                    <input type="text" id="messageInput" placeholder="Type your message..." onkeypress="handleKeyPress(event)">
                    <button onclick="sendMessage()">Send</button>
                </div>
            </div>
        </div>
    </div>
    
    <div class="debug-info">
        <strong>Debug Info:</strong> 
        <span id="debugInfo">Ready</span> | 
        Last Message ID: <span id="lastMessageId">0</span> | 
        Selected User: <span id="selectedUserId">None</span>
    </div>

    <script>
        let selectedUserId = null;
        let selectedUserName = null;
        let lastMessageId = 0;
        let refreshInterval = null;
        
        // Select user to chat with
        function selectUser(userId, userName) {
            selectedUserId = userId;
            selectedUserName = userName;
            lastMessageId = 0;
            
            // Update UI
            document.querySelectorAll('.user-item').forEach(el => el.classList.remove('active'));
            document.querySelector(`[data-user-id="${userId}"]`).classList.add('active');
            
            document.getElementById('chatStatus').textContent = `Chatting with ${userName}`;
            document.getElementById('inputArea').style.display = 'flex';
            document.getElementById('messagesArea').innerHTML = '<div style="text-align: center; color: #666;">Loading messages...</div>';
            
            // Update debug info
            document.getElementById('selectedUserId').textContent = userId;
            
            // Load messages and start auto-refresh
            loadMessages();
            startAutoRefresh();
        }
        
        // Send message
        function sendMessage() {
            const input = document.getElementById('messageInput');
            const message = input.value.trim();
            
            if (!message || !selectedUserId) return;
            
            // Send via AJAX
            const formData = new FormData();
            formData.append('action', 'send');
            formData.append('message', message);
            formData.append('receiver_id', selectedUserId);
            
            fetch('simple_realtime_chat.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    input.value = '';
                    // Message will appear through auto-refresh
                    updateDebug('Message sent successfully');
                } else {
                    alert('Failed to send: ' + data.error);
                    updateDebug('Send failed: ' + data.error);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                updateDebug('Send error: ' + error.message);
            });
        }
        
        // Load messages
        function loadMessages() {
            if (!selectedUserId) return;
            
            const formData = new FormData();
            formData.append('action', 'get_messages');
            formData.append('receiver_id', selectedUserId);
            formData.append('last_id', lastMessageId);
            
            fetch('simple_realtime_chat.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    displayMessages(data.messages);
                    if (data.messages.length > 0) {
                        lastMessageId = Math.max(...data.messages.map(m => m.id));
                        document.getElementById('lastMessageId').textContent = lastMessageId;
                    }
                    updateDebug(`Loaded ${data.messages.length} new messages`);
                } else {
                    updateDebug('Load failed: ' + data.error);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                updateDebug('Load error: ' + error.message);
            });
        }
        
        // Display messages
        function displayMessages(messages) {
            const area = document.getElementById('messagesArea');
            
            // Clear loading message
            if (area.querySelector('.no-user-selected') || area.textContent.includes('Loading messages')) {
                area.innerHTML = '';
            }
            
            messages.forEach(msg => {
                const isMine = msg.sender_id == <?= $currentUserId ?>;
                const messageDiv = document.createElement('div');
                messageDiv.className = `message ${isMine ? 'mine' : 'other'}`;
                messageDiv.innerHTML = `
                    <div class="message-bubble">
                        ${msg.message}
                        <div class="message-time">${new Date(msg.created_at).toLocaleTimeString()}</div>
                    </div>
                `;
                area.appendChild(messageDiv);
            });
            
            // Scroll to bottom
            area.scrollTop = area.scrollHeight;
        }
        
        // Start auto-refresh
        function startAutoRefresh() {
            if (refreshInterval) {
                clearInterval(refreshInterval);
            }
            
            refreshInterval = setInterval(() => {
                if (selectedUserId) {
                    loadMessages();
                }
            }, 2000); // Refresh every 2 seconds
            
            updateDebug('Auto-refresh started (2 seconds)');
        }
        
        // Handle enter key
        function handleKeyPress(event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                sendMessage();
            }
        }
        
        // Update debug info
        function updateDebug(message) {
            document.getElementById('debugInfo').textContent = message;
            console.log('Debug:', message);
        }
        
        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            updateDebug('Page loaded, ready to chat');
            
            // Test connection
            fetch('simple_realtime_chat.php', {
                method: 'POST',
                body: new FormData().append('action', 'get_users')
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    updateDebug('Connection test successful');
                } else {
                    updateDebug('Connection test failed');
                }
            })
            .catch(error => {
                updateDebug('Connection error: ' + error.message);
            });
        });
        
        // Cleanup
        window.addEventListener('beforeunload', function() {
            if (refreshInterval) {
                clearInterval(refreshInterval);
            }
        });
    </script>
</body>
</html>
