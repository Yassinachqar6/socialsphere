# ملف: /src/app/Models/Notification.php
<?php
namespace App\Models;

use PDO;
use PDOException;

class Notification {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function create($userId, $fromUserId, $type, $relatedId = null) {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO notifications 
                (user_id, from_user_id, type, related_id) 
                VALUES (:user_id, :from_user_id, :type, :related_id)
            ");
            
            $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            $stmt->bindParam(':from_user_id', $fromUserId, PDO::PARAM_INT);
            $stmt->bindParam(':type', $type);
            $stmt->bindParam(':related_id', $relatedId, PDO::PARAM_INT);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Notification Creation Error: " . $e->getMessage());
            return false;
        }
    }

    public function getUserNotifications($userId, $limit = 10, $offset = 0) {
        try {
            $stmt = $this->db->prepare("
                SELECT n.*, u.username, u.profile_pic,
                CASE 
                    WHEN n.type = 'like' THEN 'أعجب بمنشورك'
                    WHEN n.type = 'comment' THEN 'علق على منشورك'
                    WHEN n.type = 'friend_request' THEN 'أرسل طلب صداقة'
                    WHEN n.type = 'message' THEN 'أرسل رسالة'
                    ELSE 'إشعار جديد'
                END AS message
                FROM notifications n
                JOIN users u ON n.from_user_id = u.id
                WHERE n.user_id = :user_id
                ORDER BY n.created_at DESC
                LIMIT :limit OFFSET :offset
            ");
            
            $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Get Notifications Error: " . $e->getMessage());
            return [];
        }
    }

    public function markAsRead($notificationIds, $userId) {
        if (empty($notificationIds)) return true;
        
        try {
            $placeholders = implode(',', array_fill(0, count($notificationIds), '?'));
            $sql = "UPDATE notifications SET is_read = 1 WHERE id IN ($placeholders) AND user_id = ?";
            
            $stmt = $this->db->prepare($sql);
            $params = array_merge($notificationIds, [$userId]);
            
            return $stmt->execute($params);
        } catch (PDOException $e) {
            error_log("Mark Notifications as Read Error: " . $e->getMessage());
            return false;
        }
    }

    public function getUnreadCount($userId) {
        try {
            $stmt = $this->db->prepare("
                SELECT COUNT(*) as count 
                FROM notifications 
                WHERE user_id = :user_id AND is_read = 0
            ");
            
            $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            $stmt->execute();
            
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['count'] ?? 0;
        } catch (PDOException $e) {
            error_log("Unread Notifications Count Error: " . $e->getMessage());
            return 0;
        }
    }
}