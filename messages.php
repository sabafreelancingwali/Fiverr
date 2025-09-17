<?php
require_once 'db.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirectTo('login.php');
}

$currentUser = getCurrentUser();
$chatUserId = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;

// Get all conversations
$conversationsQuery = "
    SELECT DISTINCT 
        CASE 
            WHEN m.sender_id = ? THEN m.receiver_id 
            ELSE m.sender_id 
        END as other_user_id,
        u.username, u.first_name, u.last_name, u.profile_image,
        MAX(m.created_at) as last_message_time,
        (SELECT message FROM messages m2 WHERE 
            (m2.sender_id = ? AND m2.receiver_id = other_user_id) OR 
            (m2.sender_id = other_user_id AND m2.receiver_id = ?) 
            ORDER BY m2.created_at DESC LIMIT 1) as last_message,
        COUNT(CASE WHEN m.receiver_id = ? AND m.is_read = 0 THEN 1 END) as unread_count
    FROM messages m
    JOIN users u ON u.id = CASE WHEN m.sender_id = ? THEN m.receiver_id ELSE m.sender_id END
    WHERE m.sender_id = ? OR m.receiver_id = ?
    GROUP BY other_user_id, u.username, u.first_name, u.last_name, u.profile_image
    ORDER BY last_message_time DESC
";

$conversations = $database->getMultiple($conversationsQuery, [
    $currentUser['id'], $currentUser['id'], $currentUser['id'], 
    $currentUser['id'], $currentUser['id'], $currentUser['id'], $currentUser['id']
]);

// Get messages for selected conversation
$messages = [];
$chatUser = null;

if ($chatUserId) {
    // Get chat user info
    $chatUserQuery = "SELECT * FROM users WHERE id = ?";
    $chatUser = $database->getSingle($chatUserQuery, [$chatUserId]);
    
    if ($chatUser) {
        // Get messages
        $messagesQuery = "
            SELECT m.*, u.username, u.first_name, u.last_name 
            FROM messages m
            JOIN users u ON m.sender_id = u.id
            WHERE (m.sender_id = ? AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = ?)
            ORDER BY m.created_at ASC
        ";
        $messages = $database->getMultiple($messagesQuery, [$currentUser['id'], $chatUserId, $chatUserId, $currentUser['id']]);
        
        // Mark messages as read
        $markReadQuery = "UPDATE messages SET is_read = 1 WHERE sender_id = ? AND receiver_id = ?";
        $database->update($markReadQuery, [$chatUserId, $currentUser['id']]);
    }
}

// Handle new message submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['message'])) {
    $message = $database->sanitize($_POST['message']);
    $receiverId = (int)$_POST['receiver_id'];
    
    if (!empty($message) && $receiverId) {
        $insertQuery = "INSERT INTO messages (sender_id, receiver_id, message) VALUES (?, ?, ?)";
        $messageId = $database->insert($insertQuery, [$currentUser['id'], $receiverId, $message]);
        
        if ($messageId) {
            // Send notification
            $notificationQuery = "INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, 'message')";
            $database->insert($notificationQuery, [
                $receiverId,
                'New Message',
                "You have a new message from " . $currentUser['first_name']
            ]);
            
            // Redirect to refresh messages
            redirectTo("messages.php?user_id=$receiverId");
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - Fiverr Clone</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f8f9fa;
            line-height: 1.6;
            height: 100vh;
            overflow: hidden;
        }

        .header {
            background: #fff;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 15px 0;
            position: relative;
            z-index: 1000;
        }

        .nav-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .logo {
            font-size: 2rem;
            font-weight: 700;
            color: #1dbf73;
            text-decoration: none;
        }

        .nav-actions a {
            color: #666;
            text-decoration: none;
            margin-left: 20px;
            font-weight: 500;
        }

        .messages-container {
            height: calc(100vh - 80px);
            display: flex;
            background: white;
        }

        .conversations-sidebar {
            width: 350px;
            border-right: 1px solid #e1e5e9;
            display: flex;
            flex-direction: column;
        }

        .sidebar-header {
            padding: 20px;
            border-bottom: 1px solid #e1e5e9;
            background: #f8f9fa;
        }

        .sidebar-header h2 {
            color: #333;
            font-size: 1.3rem;
        }

        .conversations-list {
            flex: 1;
            overflow-y: auto;
        }

        .conversation-item {
            padding: 15px 20px;
            border-bottom: 1px solid #f0f0f0;
            cursor: pointer;
            transition: background 0.3s ease;
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: inherit;
        }

        .conversation-item:hover {
            background: #f8f9fa;
        }

        .conversation-item.active {
            background: #e8f5e8;
            border-right: 3px solid #1dbf73;
        }

        .user-avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: #1dbf73;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 1.1rem;
            flex-shrink: 0;
        }

        .conversation-info {
            flex: 1;
            min-width: 0;
        }

        .conversation-name {
            font-weight: 600;
            color: #333;
            margin-bottom: 3px;
        }

        .last-message {
            color: #666;
            font-size: 0.9rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .conversation-meta {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 5px;
        }

        .message-time {
            font-size: 0.8rem;
            color: #999;
        }

        .unread-badge {
            background: #1dbf73;
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.7rem;
            font-weight: 600;
        }

        .chat-area {
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        .chat-header {
            padding: 20px;
            border-bottom: 1px solid #e1e5e9;
            background: #f8f9fa;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .chat-header h3 {
            color: #333;
            font-size: 1.2rem;
        }

        .chat-messages {
            flex: 1;
            padding: 20px;
            overflow-y: auto;
            background: #fff;
        }

        .message {
            margin-bottom: 20px;
            display: flex;
            gap: 12px;
        }

        .message.own {
            flex-direction: row-reverse;
        }

        .message-avatar {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            background: #1dbf73;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 0.9rem;
            flex-shrink: 0;
        }

        .message.own .message-avatar {
            background: #007bff;
        }

        .message-content {
            max-width: 70%;
        }

        .message-bubble {
            background: #f1f3f4;
            padding: 12px 16px;
            border-radius: 18px;
            color: #333;
            line-height: 1.4;
        }

        .message.own .message-bubble {
            background: #1dbf73;
            color: white;
        }

        .message-time {
            font-size: 0.8rem;
            color: #999;
            margin-top: 5px;
            text-align: left;
        }

        .message.own .message-time {
            text-align: right;
        }

        .chat-input {
            padding: 20px;
            border-top: 1px solid #e1e5e9;
            background: #f8f9fa;
        }

        .input-form {
            display: flex;
            gap: 10px;
            align-items: flex-end;
        }

        .message-input {
            flex: 1;
            padding: 12px 16px;
            border: 2px solid #e1e5e9;
            border-radius: 25px;
            resize: none;
            max-height: 100px;
            min-height: 45px;
            font-family: inherit;
            font-size: 1rem;
            outline: none;
            transition: border-color 0.3s ease;
        }

        .message-input:focus {
            border-color: #1dbf73;
        }

        .send-btn {
            width: 45px;
            height: 45px;
            background: #1dbf73;
            color: white;
            border: none;
            border-radius: 50%;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            transition: all 0.3s ease;
        }

        .send-btn:hover {
            background: #00b22d;
            transform: scale(1.05);
        }

        .empty-chat {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #666;
            text-align: center;
        }

        .empty-chat i {
            font-size: 4rem;
            color: #ddd;
            margin-bottom: 20px;
        }

        .empty-conversations {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #666;
            text-align: center;
            padding: 40px 20px;
        }

        .empty-conversations i {
            font-size: 3rem;
            color: #ddd;
            margin-bottom: 15px;
        }

        @media (max-width: 768px) {
            .conversations-sidebar {
                width: 100%;
                position: absolute;
                left: 0;
                top: 0;
                height: 100%;
                background: white;
                z-index: 100;
                transform: translateX(-100%);
                transition: transform 0.3s ease;
            }

            .conversations-sidebar.show {
                transform: translateX(0);
            }

            .chat-area {
                width: 100%;
            }

            .mobile-back {
                display: block;
                background: none;
                border: none;
                font-size: 1.2rem;
                color: #666;
                cursor: pointer;
                padding: 5px;
            }
        }

        .mobile-back {
            display: none;
        }

        .typing-indicator {
            display: none;
            padding: 10px 0;
            color: #666;
            font-style: italic;
            font-size: 0.9rem;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="nav-container">
            <a href="index.php" class="logo">Fiverr</a>
            <div class="nav-actions">
                <a href="index.php">Home</a>
                <a href="dashboard.php">Dashboard</a>
                <a href="orders.php">Orders</a>
                <a href="logout.php">Logout</a>
            </div>
        </div>
    </header>

    <div class="messages-container">
        <!-- Conversations Sidebar -->
        <div class="conversations-sidebar" id="sidebar">
            <div class="sidebar-header">
                <h2>Messages</h2>
            </div>
            
            <div class="conversations-list">
                <?php if (empty($conversations)): ?>
                <div class="empty-conversations">
                    <div>
                        <i class="fas fa-comments"></i>
                        <h3>No conversations yet</h3>
                        <p>Start messaging with sellers and buyers</p>
                    </div>
                </div>
                <?php else: ?>
                    <?php foreach ($conversations as $conversation): ?>
                    <a href="messages.php?user_id=<?php echo $conversation['other_user_id']; ?>" 
                       class="conversation-item <?php echo $chatUserId == $conversation['other_user_id'] ? 'active' : ''; ?>">
                        <div class="user-avatar">
                            <?php echo strtoupper(substr($conversation['username'], 0, 2)); ?>
                        </div>
                        <div class="conversation-info">
                            <div class="conversation-name">
                                <?php echo htmlspecialchars($conversation['first_name'] . ' ' . $conversation['last_name']); ?>
                            </div>
                            <div class="last-message">
                                <?php echo htmlspecialchars(substr($conversation['last_message'], 0, 50)) . (strlen($conversation['last_message']) > 50 ? '...' : ''); ?>
                            </div>
                        </div>
                        <div class="conversation-meta">
                            <div class="message-time">
                                <?php echo timeAgo($conversation['last_message_time']); ?>
                            </div>
                            <?php if ($conversation['unread_count'] > 0): ?>
                            <div class="unread-badge"><?php echo $conversation['unread_count']; ?></div>
                            <?php endif; ?>
                        </div>
                    </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Chat Area -->
        <div class="chat-area">
            <?php if (!$chatUser): ?>
            <div class="empty-chat">
                <div>
                    <i class="fas fa-comment-dots"></i>
                    <h3>Select a conversation</h3>
                    <p>Choose a conversation from the sidebar to start messaging</p>
                </div>
            </div>
            <?php else: ?>
            <!-- Chat Header -->
            <div class="chat-header">
                <button class="mobile-back" onclick="toggleSidebar()">
                    <i class="fas fa-arrow-left"></i>
                </button>
                <div class="user-avatar">
                    <?php echo strtoupper(substr($chatUser['username'], 0, 2)); ?>
                </div>
                <div>
                    <h3><?php echo htmlspecialchars($chatUser['first_name'] . ' ' . $chatUser['last_name']); ?></h3>
                    <div style="color: #666; font-size: 0.9rem;">@<?php echo htmlspecialchars($chatUser['username']); ?></div>
                </div>
            </div>

            <!-- Messages -->
            <div class="chat-messages" id="messagesContainer">
                <?php if (empty($messages)): ?>
                <div style="text-align: center; color: #666; padding: 40px;">
                    <i class="fas fa-comment" style="font-size: 2rem; margin-bottom: 10px;"></i>
                    <p>No messages yet. Start the conversation!</p>
                </div>
                <?php else: ?>
                    <?php foreach ($messages as $message): ?>
                    <div class="message <?php echo $message['sender_id'] == $currentUser['id'] ? 'own' : ''; ?>">
                        <div class="message-avatar">
                            <?php echo strtoupper(substr($message['username'], 0, 2)); ?>
                        </div>
                        <div class="message-content">
                            <div class="message-bubble">
                                <?php echo nl2br(htmlspecialchars($message['message'])); ?>
                            </div>
                            <div class="message-time">
                                <?php echo date('M j, Y g:i A', strtotime($message['created_at'])); ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
                
                <div class="typing-indicator" id="typingIndicator">
                    Someone is typing...
                </div>
            </div>

            <!-- Message Input -->
            <div class="chat-input">
                <form class="input-form" method="POST" action="">
                    <input type="hidden" name="receiver_id" value="<?php echo $chatUser['id']; ?>">
                    <textarea name="message" class="message-input" 
                              placeholder="Type your message..." 
                              rows="1" required></textarea>
                    <button type="submit" class="send-btn">
                        <i class="fas fa-paper-plane"></i>
                    </button>
                </form>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Auto-resize textarea
        const messageInput = document.querySelector('.message-input');
        if (messageInput) {
            messageInput.addEventListener('input', function() {
                this.style.height = 'auto';
                this.style.height = Math.min(this.scrollHeight, 100) + 'px';
            });

            // Handle Enter key
            messageInput.addEventListener('keydown', function(e) {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    this.closest('form').submit();
                }
            });
        }

        // Scroll to bottom of messages
        const messagesContainer = document.getElementById('messagesContainer');
        if (messagesContainer) {
            messagesContainer.scrollTop = messagesContainer.scrollHeight;
        }

        // Mobile sidebar toggle
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('show');
        }

        // Auto-refresh messages every 10 seconds
        setInterval(() => {
            if (!document.hidden && window.location.search.includes('user_id=')) {
                // Only refresh if user is actively chatting
                const currentScroll = messagesContainer.scrollTop;
                const maxScroll = messagesContainer.scrollHeight - messagesContainer.clientHeight;
                
                // Only refresh if user is at bottom (to avoid interrupting reading)
                if (currentScroll >= maxScroll - 50) {
                    location.reload();
                }
            }
        }, 10000);
