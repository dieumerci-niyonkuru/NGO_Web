<?php
class MessageModel {
    private $db;
    
    public function __construct($mysqli) {
        $this->db = $mysqli;
    }

    // Send message
    public function create($sender_id, $receiver_id, $content) {
        $stmt = $this->db->prepare("INSERT INTO messages (sender_id, receiver_id, content) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $sender_id, $receiver_id, $content);
        
        if ($stmt->execute()) {
            return ['success' => true, 'msg_id' => $this->db->insert_id];
        } else {
            return ['success' => false, 'error' => $stmt->error];
        }
    }

    // Get message by ID
    public function getById($msg_id) {
        $stmt = $this->db->prepare("
            SELECT m.*, 
                   sender.name as sender_name,
                   receiver.name as receiver_name
            FROM messages m
            JOIN users sender ON m.sender_id = sender.user_id
            JOIN users receiver ON m.receiver_id = receiver.user_id
            WHERE m.msg_id = ?
        ");
        $stmt->bind_param("i", $msg_id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }

    // Get conversations for a user
    public function getConversations($user_id) {
        $stmt = $this->db->prepare("
            SELECT 
                u.user_id as other_user_id,
                u.name as other_user_name,
                u.role as other_user_role,
                u.organization as other_user_organization,
                last_msg.content as last_message,
                last_msg.created_at as last_message_time,
                unread.count as unread_count
            FROM users u
            INNER JOIN (
                SELECT 
                    CASE 
                        WHEN sender_id = ? THEN receiver_id 
                        ELSE sender_id 
                    END as other_user_id,
                    MAX(created_at) as max_time
                FROM messages 
                WHERE sender_id = ? OR receiver_id = ?
                GROUP BY other_user_id
            ) conv ON u.user_id = conv.other_user_id
            INNER JOIN messages last_msg ON (
                (last_msg.sender_id = ? AND last_msg.receiver_id = u.user_id) OR 
                (last_msg.sender_id = u.user_id AND last_msg.receiver_id = ?)
            ) AND last_msg.created_at = conv.max_time
            LEFT JOIN (
                SELECT 
                    sender_id,
                    COUNT(*) as count
                FROM messages 
                WHERE receiver_id = ? AND is_read = 0
                GROUP BY sender_id
            ) unread ON u.user_id = unread.sender_id
            ORDER BY last_msg.created_at DESC
        ");
        
        $stmt->bind_param("iiiiii", $user_id, $user_id, $user_id, $user_id, $user_id, $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    // Get messages between two users
    public function getMessages($user1_id, $user2_id, $limit = 50, $offset = 0) {
        $stmt = $this->db->prepare("
            SELECT m.*, 
                   sender.name as sender_name,
                   receiver.name as receiver_name
            FROM messages m
            JOIN users sender ON m.sender_id = sender.user_id
            JOIN users receiver ON m.receiver_id = receiver.user_id
            WHERE (m.sender_id = ? AND m.receiver_id = ?) 
               OR (m.sender_id = ? AND m.receiver_id = ?)
            ORDER BY m.created_at DESC
            LIMIT ? OFFSET ?
        ");
        $stmt->bind_param("iiiiii", $user1_id, $user2_id, $user2_id, $user1_id, $limit, $offset);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    // Mark messages as read
    public function markAsRead($sender_id, $receiver_id) {
        $stmt = $this->db->prepare("
            UPDATE messages 
            SET is_read = 1 
            WHERE sender_id = ? AND receiver_id = ? AND is_read = 0
        ");
        $stmt->bind_param("ii", $sender_id, $receiver_id);
        
        if ($stmt->execute()) {
            return ['success' => true, 'affected_rows' => $stmt->affected_rows];
        } else {
            return ['success' => false, 'error' => $stmt->error];
        }
    }

    // Get unread message count
    public function getUnreadCount($user_id) {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) as unread_count
            FROM messages 
            WHERE receiver_id = ? AND is_read = 0
        ");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc()['unread_count'];
    }

    // Get users that current user can message (based on projects)
    public function getMessageableUsers($user_id, $user_role) {
        if ($user_role === 'volunteer') {
            // Volunteers can message NGOs of projects they're approved for
            $stmt = $this->db->prepare("
                SELECT DISTINCT u.user_id, u.name, u.role, u.organization
                FROM users u
                JOIN projects p ON u.user_id = p.ngo_id
                JOIN applications a ON p.project_id = a.project_id
                WHERE a.volunteer_id = ? AND a.status = 'approved'
                ORDER BY u.name
            ");
            $stmt->bind_param("i", $user_id);
        } elseif ($user_role === 'ngo') {
            // NGOs can message volunteers approved for their projects
            $stmt = $this->db->prepare("
                SELECT DISTINCT u.user_id, u.name, u.role, u.organization
                FROM users u
                JOIN applications a ON u.user_id = a.volunteer_id
                JOIN projects p ON a.project_id = p.project_id
                WHERE p.ngo_id = ? AND a.status = 'approved'
                ORDER BY u.name
            ");
            $stmt->bind_param("i", $user_id);
        } else {
            // Admin can message everyone
            $stmt = $this->db->prepare("
                SELECT user_id, name, role, organization
                FROM users 
                WHERE user_id != ?
                ORDER BY name
            ");
            $stmt->bind_param("i", $user_id);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }
}
?>