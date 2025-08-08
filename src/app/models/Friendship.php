# ملف: /src/app/Models/Friendship.php
<?php
namespace App\Models;

use PDO;
use PDOException;

class Friendship {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function sendRequest($user1Id, $user2Id, $actionUserId) {
        // التأكد من أن user1_id أصغر من user2_id لتجنب تكرار الصداقات
        if ($user1Id > $user2Id) {
            list($user1Id, $user2Id) = array($user2Id, $user1Id);
        }

        try {
            // التحقق من وجود طلب صداقة مسبق
            $stmt = $this->db->prepare("
                SELECT id, status FROM friendships 
                WHERE user1_id = :user1_id AND user2_id = :user2_id
            ");
            $stmt->bindParam(':user1_id', $user1Id, PDO::PARAM_INT);
            $stmt->bindParam(':user2_id', $user2Id, PDO::PARAM_INT);
            $stmt->execute();
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($existing) {
                if ($existing['status'] == 'pending') {
                    return ['success' => false, 'message' => 'Friend request already sent'];
                } elseif ($existing['status'] == 'accepted') {
                    return ['success' => false, 'message' => 'Already friends'];
                } elseif ($existing['status'] == 'rejected') {
                    // تحديث حالة الرفض إلى pending إذا أراد المستخدم إعادة الإرسال
                    return $this->updateRequest($existing['id'], 'pending', $actionUserId);
                }
            }

            // إنشاء طلب صداقة جديد
            $stmt = $this->db->prepare("
                INSERT INTO friendships 
                (user1_id, user2_id, status, action_user_id) 
                VALUES (:user1_id, :user2_id, 'pending', :action_user_id)
            ");
            $stmt->bindParam(':user1_id', $user1Id, PDO::PARAM_INT);
            $stmt->bindParam(':user2_id', $user2Id, PDO::PARAM_INT);
            $stmt->bindParam(':action_user_id', $actionUserId, PDO::PARAM_INT);
            
            if ($stmt->execute()) {
                return ['success' => true, 'message' => 'Friend request sent'];
            }
            
            return ['success' => false, 'message' => 'Failed to send friend request'];
        } catch (PDOException $e) {
            error_log("Send Friend Request Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Database error'];
        }
    }

    public function updateRequest($friendshipId, $status, $actionUserId) {
        try {
            $stmt = $this->db->prepare("
                UPDATE friendships 
                SET status = :status, 
                    action_user_id = :action_user_id,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = :id
            ");
            $stmt->bindParam(':status', $status);
            $stmt->bindParam(':action_user_id', $actionUserId, PDO::PARAM_INT);
            $stmt->bindParam(':id', $friendshipId, PDO::PARAM_INT);
            
            if ($stmt->execute()) {
                return ['success' => true, 'message' => "Friend request $status"];
            }
            
            return ['success' => false, 'message' => 'Failed to update friend request'];
        } catch (PDOException $e) {
            error_log("Update Friend Request Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Database error'];
        }
    }

    public function getFriendshipStatus($user1Id, $user2Id) {
        if ($user1Id > $user2Id) {
            list($user1Id, $user2Id) = array($user2Id, $user1Id);
        }

        try {
            $stmt = $this->db->prepare("
                SELECT status, action_user_id 
                FROM friendships 
                WHERE user1_id = :user1_id AND user2_id = :user2_id
            ");
            $stmt->bindParam(':user1_id', $user1Id, PDO::PARAM_INT);
            $stmt->bindParam(':user2_id', $user2Id, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Get Friendship Status Error: " . $e->getMessage());
            return null;
        }
    }

    public function getUserFriends($userId, $limit = 10, $offset = 0) {
        try {
            $stmt = $this->db->prepare("
                SELECT u.id, u.username, u.profile_pic, u.bio,
                CASE 
                    WHEN f.user1_id = :user_id THEN f.user2_id
                    ELSE f.user1_id
                END AS friend_id
                FROM friendships f
                JOIN users u ON (f.user1_id = u.id OR f.user2_id = u.id) AND u.id != :user_id
                WHERE (f.user1_id = :user_id OR f.user2_id = :user_id)
                AND f.status = 'accepted'
                ORDER BY f.updated_at DESC
                LIMIT :limit OFFSET :offset
            ");
            $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Get User Friends Error: " . $e->getMessage());
            return [];
        }
    }

    public function getPendingRequests($userId) {
        try {
            $stmt = $this->db->prepare("
                SELECT u.id, u.username, u.profile_pic, f.id AS request_id
                FROM friendships f
                JOIN users u ON (f.user1_id = u.id OR f.user2_id = u.id) AND u.id != :user_id
                WHERE (f.user1_id = :user_id OR f.user2_id = :user_id)
                AND f.status = 'pending'
                AND f.action_user_id != :user_id
                ORDER BY f.created_at DESC
            ");
            $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Get Pending Requests Error: " . $e->getMessage());
            return [];
        }
    }

    public function getSuggestedFriends($userId, $limit = 5) {
        try {
            // هذا استعلام مبسط، في الواقع يجب أن يكون أكثر تعقيداً بناء على اهتمامات مشتركة، أصدقاء مشتركين، إلخ
            $stmt = $this->db->prepare("
                SELECT u.id, u.username, u.profile_pic, u.bio
                FROM users u
                WHERE u.id != :user_id
                AND NOT EXISTS (
                    SELECT 1 FROM friendships f 
                    WHERE (f.user1_id = :user_id AND f.user2_id = u.id)
                    OR (f.user1_id = u.id AND f.user2_id = :user_id)
                )
                ORDER BY RAND()
                LIMIT :limit
            ");
            $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Get Suggested Friends Error: " . $e->getMessage());
            return [];
        }
    }
}