# ملف: /src/app/Models/Like.php
<?php
namespace App\Models;

use PDO;
use PDOException;

class Like {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function toggleLike($postId, $userId) {
        try {
            // التحقق من وجود إعجاب مسبق
            $stmt = $this->db->prepare("
                SELECT id FROM likes 
                WHERE post_id = :post_id AND user_id = :user_id
            ");
            $stmt->bindParam(':post_id', $postId, PDO::PARAM_INT);
            $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            $stmt->execute();
            
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($existing) {
                // إزالة الإعجاب
                $stmt = $this->db->prepare("
                    DELETE FROM likes 
                    WHERE id = :id
                ");
                $stmt->bindParam(':id', $existing['id'], PDO::PARAM_INT);
                $stmt->execute();
                
                return ['action' => 'unlike', 'success' => true];
            } else {
                // إضافة إعجاب جديد
                $stmt = $this->db->prepare("
                    INSERT INTO likes 
                    (post_id, user_id) 
                    VALUES (:post_id, :user_id)
                ");
                $stmt->bindParam(':post_id', $postId, PDO::PARAM_INT);
                $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
                $stmt->execute();
                
                return ['action' => 'like', 'success' => true];
            }
        } catch (PDOException $e) {
            error_log("Toggle Like Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Database error'];
        }
    }

    public function getPostLikes($postId, $limit = 10, $offset = 0) {
        try {
            $stmt = $this->db->prepare("
                SELECT l.*, u.username, u.profile_pic
                FROM likes l
                JOIN users u ON l.user_id = u.id
                WHERE l.post_id = :post_id
                ORDER BY l.created_at DESC
                LIMIT :limit OFFSET :offset
            ");
            
            $stmt->bindParam(':post_id', $postId, PDO::PARAM_INT);
            $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Get Post Likes Error: " . $e->getMessage());
            return [];
        }
    }

    public function countPostLikes($postId) {
        try {
            $stmt = $this->db->prepare("
                SELECT COUNT(*) as count FROM likes 
                WHERE post_id = :post_id
            ");
            $stmt->bindParam(':post_id', $postId, PDO::PARAM_INT);
            $stmt->execute();
            
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['count'] ?? 0;
        } catch (PDOException $e) {
            error_log("Count Post Likes Error: " . $e->getMessage());
            return 0;
        }
    }

    public function hasLiked($postId, $userId) {
        try {
            $stmt = $this->db->prepare("
                SELECT 1 FROM likes 
                WHERE post_id = :post_id AND user_id = :user_id
                LIMIT 1
            ");
            $stmt->bindParam(':post_id', $postId, PDO::PARAM_INT);
            $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            $stmt->execute();
            
            return (bool) $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Check Like Error: " . $e->getMessage());
            return false;
        }
    }
}