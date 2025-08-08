# ملف: /src/app/Models/Message.php
<?php
namespace App\Models;

use PDO;
use PDOException;

class Message {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function send($senderId, $receiverId, $content, $mediaPath = null, $mediaType = 'none') {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO messages 
                (sender_id, receiver_id, content, media_path, media_type) 
                VALUES (:sender_id, :receiver_id, :content, :media_path, :media_type)
            ");
            
            $stmt->bindParam(':sender_id', $senderId, PDO::PARAM_INT);
            $stmt->bindParam(':receiver_id', $receiverId, PDO::PARAM_INT);
            $stmt->bindParam(':content', $content);
            $stmt->bindParam(':media_path', $mediaPath);
            $stmt->bindParam(':media_type', $mediaType);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Send Message Error: " . $e->getMessage());
            return false;
        }
    }

    public function getConversation($user1Id, $user2Id, $limit = 20, $offset = 0) {
        try {
            $stmt = $this->db->prepare("
                SELECT m.*, 
                u1.username as sender_username, u1.profile_pic as sender_profile_pic,
                u2.username as receiver_username, u2.profile_pic as receiver_profile_pic
                FROM messages m
                JOIN users u1 ON m.sender_id = u1.id
                JOIN users u2 ON m.receiver_id = u2.id
                WHERE (m.sender_id = :user1_id AND m.receiver_id = :user2_id)
                OR (m.sender_id = :user2_id AND m.receiver_id = :user1_id)
                ORDER BY m.created_at DESC
                LIMIT :limit OFFSET :offset
            ");
            
            $stmt->bindParam(':user1_id', $user1Id, PDO::PARAM_INT);
            $stmt->bindParam(':user2_id', $user2Id, PDO::PARAM_INT);
            $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            
            return array_reverse($stmt->fetchAll(PDO::FETCH_ASSOC)); // الأحدث أولاً
        } catch (PDOException $e) {
            error_log("Get Conversation Error: " . $e->getMessage());
            return [];
        }
    }

    public function markAsRead($messageIds, $userId) {
        if (empty($messageIds)) return true;
        
        try {
            $placeholders = implode(',', array_fill(0, count($messageIds), '?'));
            $sql = "UPDATE messages SET is_read = 1 WHERE id IN ($placeholders) AND receiver_id = ?";
            
            $stmt = $this->db->prepare($sql);
            $params = array_merge($messageIds, [$userId]);
            
            return $stmt->execute($params);
        } catch (PDOException $e) {
            error_log("Mark as Read Error: " . $e->getMessage());
            return false;
        }
    }

    public function getRecentConversations($userId) {
        try {
            $stmt = $this->db->prepare("
                SELECT u.id as other_user_id, u.username, u.profile_pic,
                MAX(m.created_at) as last_message_time,
                SUM(CASE WHEN m.is_read = 0 AND m.receiver_id = :user_id THEN 1 ELSE 0 END) as unread_count
                FROM messages m
                JOIN users u ON (m.sender_id = u.id OR m.receiver_id = u.id) AND u.id != :user_id
                WHERE m.sender_id = :user_id OR m.receiver_id = :user_id
                GROUP BY other_user_id, u.username, u.profile_pic
                ORDER BY last_message_time DESC
                LIMIT 10
            ");
            
            $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Recent Conversations Error: " . $e->getMessage());
            return [];
        }
    }
}
# إضافة إلى /src/app/Models/Message.php
public function getUnreadConversationsCount($userId) {
    try {
        $stmt = $this->db->prepare("
            SELECT COUNT(DISTINCT sender_id) as count
            FROM messages
            WHERE receiver_id = :user_id AND is_read = 0
        ");
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();
        
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['count'] ?? 0;
    } catch (PDOException $e) {
        error_log("Unread Conversations Count Error: " . $e->getMessage());
        return 0;
    }
}

public function getLastMessage($user1Id, $user2Id) {
    try {
        $stmt = $this->db->prepare("
            SELECT m.*, u.username as sender_username
            FROM messages m
            JOIN users u ON m.sender_id = u.id
            WHERE (m.sender_id = :user1_id AND m.receiver_id = :user2_id)
            OR (m.sender_id = :user2_id AND m.receiver_id = :user1_id)
            ORDER BY m.created_at DESC
            LIMIT 1
        ");
        $stmt->bindParam(':user1_id', $user1Id, PDO::PARAM_INT);
        $stmt->bindParam(':user2_id', $user2Id, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Get Last Message Error: " . $e->getMessage());
        return null;
    }
}