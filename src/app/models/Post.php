# ملف: /src/app/Models/Post.php
<?php
namespace App\Models;

use PDO;
use PDOException;

class Post {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function create($userId, $content, $mediaPath = null, $mediaType = 'none') {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO posts 
                (user_id, content, media_path, media_type) 
                VALUES (:user_id, :content, :media_path, :media_type)
            ");
            
            $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            $stmt->bindParam(':content', $content);
            $stmt->bindParam(':media_path', $mediaPath);
            $stmt->bindParam(':media_type', $mediaType);
            
            if ($stmt->execute()) {
                return $this->db->lastInsertId();
            }
            return false;
        } catch (PDOException $e) {
            error_log("Post Creation Error: " . $e->getMessage());
            return false;
        }
    }

    public function getFeedPosts($userId, $limit = 10, $offset = 0) {
        try {
            // هذا استعلام مبسط، في الواقع يجب أن يحصل على منشورات الأصدقاء أيضاً
            $stmt = $this->db->prepare("
                SELECT p.*, u.username, u.profile_pic,
                (SELECT COUNT(*) FROM likes WHERE post_id = p.id) AS like_count,
                (SELECT COUNT(*) FROM comments WHERE post_id = p.id) AS comment_count,
                EXISTS(SELECT 1 FROM likes WHERE post_id = p.id AND user_id = :user_id) AS is_liked
                FROM posts p
                JOIN users u ON p.user_id = u.id
                ORDER BY p.created_at DESC
                LIMIT :limit OFFSET :offset
            ");
            
            $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Feed Posts Error: " . $e->getMessage());
            return [];
        }
    }

    public function getUserPosts($userId, $limit = 10, $offset = 0) {
        try {
            $stmt = $this->db->prepare("
                SELECT p.*, u.username, u.profile_pic,
                (SELECT COUNT(*) FROM likes WHERE post_id = p.id) AS like_count,
                (SELECT COUNT(*) FROM comments WHERE post_id = p.id) AS comment_count,
                EXISTS(SELECT 1 FROM likes WHERE post_id = p.id AND user_id = :user_id) AS is_liked
                FROM posts p
                JOIN users u ON p.user_id = u.id
                WHERE p.user_id = :profile_id
                ORDER BY p.created_at DESC
                LIMIT :limit OFFSET :offset
            ");
            
            $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            $stmt->bindParam(':profile_id', $userId, PDO::PARAM_INT);
            $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("User Posts Error: " . $e->getMessage());
            return [];
        }
    }

    public function likePost($userId, $postId) {
        try {
            // التحقق من عدم وجود إعجاب مسبق
            $checkStmt = $this->db->prepare("
                SELECT 1 FROM likes 
                WHERE user_id = :user_id AND post_id = :post_id
            ");
            $checkStmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            $checkStmt->bindParam(':post_id', $postId, PDO::PARAM_INT);
            $checkStmt->execute();
            
            if ($checkStmt->fetch()) {
                return false; // الإعجاب موجود مسبقاً
            }
            
            // إضافة الإعجاب
            $stmt = $this->db->prepare("
                INSERT INTO likes (user_id, post_id) 
                VALUES (:user_id, :post_id)
            ");
            $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            $stmt->bindParam(':post_id', $postId, PDO::PARAM_INT);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Like Post Error: " . $e->getMessage());
            return false;
        }
    }

    public function unlikePost($userId, $postId) {
        try {
            $stmt = $this->db->prepare("
                DELETE FROM likes 
                WHERE user_id = :user_id AND post_id = :post_id
            ");
            $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            $stmt->bindParam(':post_id', $postId, PDO::PARAM_INT);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Unlike Post Error: " . $e->getMessage());
            return false;
        }
    }
}