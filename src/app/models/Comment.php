# ملف: /src/app/Models/Comment.php
<?php
namespace App\Models;

use PDO;
use PDOException;

class Comment {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function create($postId, $userId, $content) {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO comments 
                (post_id, user_id, content) 
                VALUES (:post_id, :user_id, :content)
            ");
            
            $stmt->bindParam(':post_id', $postId, PDO::PARAM_INT);
            $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            $stmt->bindParam(':content', $content);
            
            if ($stmt->execute()) {
                return $this->db->lastInsertId();
            }
            return false;
        } catch (PDOException $e) {
            error_log("Comment Creation Error: " . $e->getMessage());
            return false;
        }
    }

    public function getPostComments($postId, $limit = 10, $offset = 0) {
        try {
            $stmt = $this->db->prepare("
                SELECT c.*, u.username, u.profile_pic
                FROM comments c
                JOIN users u ON c.user_id = u.id
                WHERE c.post_id = :post_id
                ORDER BY c.created_at DESC
                LIMIT :limit OFFSET :offset
            ");
            
            $stmt->bindParam(':post_id', $postId, PDO::PARAM_INT);
            $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Get Post Comments Error: " . $e->getMessage());
            return [];
        }
    }

    public function delete($commentId, $userId) {
        try {
            // التحقق من أن المستخدم هو صاحب التعليق
            $stmt = $this->db->prepare("
                SELECT user_id FROM comments WHERE id = :id
            ");
            $stmt->bindParam(':id', $commentId, PDO::PARAM_INT);
            $stmt->execute();
            
            $comment = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$comment || $comment['user_id'] != $userId) {
                return false;
            }
            
            // حذف التعليق
            $stmt = $this->db->prepare("
                DELETE FROM comments WHERE id = :id
            ");
            $stmt->bindParam(':id', $commentId, PDO::PARAM_INT);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Delete Comment Error: " . $e->getMessage());
            return false;
        }
    }

    public function update($commentId, $userId, $content) {
        try {
            // التحقق من أن المستخدم هو صاحب التعليق
            $stmt = $this->db->prepare("
                SELECT user_id FROM comments WHERE id = :id
            ");
            $stmt->bindParam(':id', $commentId, PDO::PARAM_INT);
            $stmt->execute();
            
            $comment = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$comment || $comment['user_id'] != $userId) {
                return false;
            }
            
            // تحديث التعليق
            $stmt = $this->db->prepare("
                UPDATE comments SET content = :content 
                WHERE id = :id
            ");
            $stmt->bindParam(':id', $commentId, PDO::PARAM_INT);
            $stmt->bindParam(':content', $content);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Update Comment Error: " . $e->getMessage());
            return false;
        }
    }

    public function countPostComments($postId) {
        try {
            $stmt = $this->db->prepare("
                SELECT COUNT(*) as count FROM comments 
                WHERE post_id = :post_id
            ");
            $stmt->bindParam(':post_id', $postId, PDO::PARAM_INT);
            $stmt->execute();
            
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['count'] ?? 0;
        } catch (PDOException $e) {
            error_log("Count Post Comments Error: " . $e->getMessage());
            return 0;
        }
    }
}