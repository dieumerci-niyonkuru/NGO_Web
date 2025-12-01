<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../models/MessageModel.php';

class MessageController {
    private $messageModel;
    
    public function __construct($mysqli) {
        $this->messageModel = new MessageModel($mysqli);
    }

    // Send message
    public function send($receiver_id, $content) {
        if (!isset($_SESSION['user'])) {
            return ['success' => false, 'message' => 'You must be logged in to send messages'];
        }

        if (empty($content)) {
            return ['success' => false, 'message' => 'Message content cannot be empty'];
        }

        // Validate receiver exists and is messageable
        $messageableUsers = $this->messageModel->getMessageableUsers($_SESSION['user']['user_id'], $_SESSION['user']['role']);
        $canMessage = false;
        foreach ($messageableUsers as $user) {
            if ($user['user_id'] == $receiver_id) {
                $canMessage = true;
                break;
            }
        }

        if (!$canMessage && $_SESSION['user']['role'] !== 'admin') {
            return ['success' => false, 'message' => 'You cannot message this user'];
        }

        $result = $this->messageModel->create(
            $_SESSION['user']['user_id'],
            $receiver_id,
            sanitize_input($content)
        );

        if ($result['success']) {
            return ['success' => true, 'message' => 'Message sent successfully', 'msg_id' => $result['msg_id']];
        } else {
            return ['success' => false, 'message' => 'Failed to send message: ' . $result['error']];
        }
    }

    // Get conversations
    public function getConversations() {
        if (!isset($_SESSION['user'])) {
            return ['success' => false, 'message' => 'You must be logged in to view messages'];
        }

        $conversations = $this->messageModel->getConversations($_SESSION['user']['user_id']);
        return ['success' => true, 'conversations' => $conversations];
    }

    // Get messages with a specific user
    public function getMessages($other_user_id, $limit = 50, $offset = 0) {
        if (!isset($_SESSION['user'])) {
            return ['success' => false, 'message' => 'You must be logged in to view messages'];
        }

        // Mark messages as read when viewing
        $this->messageModel->markAsRead($other_user_id, $_SESSION['user']['user_id']);

        $messages = $this->messageModel->getMessages($_SESSION['user']['user_id'], $other_user_id, $limit, $offset);
        return ['success' => true, 'messages' => $messages];
    }

    // Get messageable users
    public function getMessageableUsers() {
        if (!isset($_SESSION['user'])) {
            return ['success' => false, 'message' => 'You must be logged in to view users'];
        }

        $users = $this->messageModel->getMessageableUsers($_SESSION['user']['user_id'], $_SESSION['user']['role']);
        return ['success' => true, 'users' => $users];
    }

    // Get unread count
    public function getUnreadCount() {
        if (!isset($_SESSION['user'])) {
            return ['success' => false, 'message' => 'You must be logged in'];
        }

        $count = $this->messageModel->getUnreadCount($_SESSION['user']['user_id']);
        return ['success' => true, 'unread_count' => $count];
    }

    // Mark conversation as read
    public function markConversationAsRead($other_user_id) {
        if (!isset($_SESSION['user'])) {
            return ['success' => false, 'message' => 'You must be logged in'];
        }

        $result = $this->messageModel->markAsRead($other_user_id, $_SESSION['user']['user_id']);
        return ['success' => true, 'marked_read' => $result['affected_rows']];
    }
}

// Handle requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $messageController = new MessageController($mysqli);
    $input = json_decode(file_get_contents('php://input'), true);

    if ($_GET['action'] === 'send') {
        $receiver_id = $_GET['receiver_id'] ?? $input['receiver_id'] ?? 0;
        $content = $input['content'] ?? '';
        $result = $messageController->send($receiver_id, $content);
        json_response($result);
    } elseif ($_GET['action'] === 'mark_read') {
        $other_user_id = $_GET['user_id'] ?? $input['user_id'] ?? 0;
        $result = $messageController->markConversationAsRead($other_user_id);
        json_response($result);
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $messageController = new MessageController($mysqli);

    if ($_GET['action'] === 'get_conversations') {
        $result = $messageController->getConversations();
        json_response($result);
    } elseif ($_GET['action'] === 'get_messages') {
        $other_user_id = $_GET['user_id'] ?? 0;
        $limit = $_GET['limit'] ?? 50;
        $offset = $_GET['offset'] ?? 0;
        $result = $messageController->getMessages($other_user_id, $limit, $offset);
        json_response($result);
    } elseif ($_GET['action'] === 'get_messageable_users') {
        $result = $messageController->getMessageableUsers();
        json_response($result);
    } elseif ($_GET['action'] === 'get_unread_count') {
        $result = $messageController->getUnreadCount();
        json_response($result);
    }
}
?>
