# ملف: /src/app/Models/Profile.php
<?php
namespace App\Models;

use PDO;
use PDOException;

class Profile {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function getProfileData($userId) {
        try {
            $stmt = $this->db->prepare("
                SELECT 
                    u.id, u.username, u.first_name, u.last_name, u.profile_pic, u.bio, u.birth_date, u.gender, u.created_at,
                    (SELECT COUNT(*) FROM friendships f WHERE (f.user1_id = u.id OR f.user2_id = u.id) AND f.status = 'accepted') as friends_count,
                    (SELECT COUNT(*) FROM posts p WHERE p.user_id = u.id) as posts_count
                FROM users u
                WHERE u.id = :user_id
            ");
            $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Get Profile Data Error: " . $e->getMessage());
            return null;
        }
    }

    public function getUserActivity($userId, $limit = 10, $offset = 0) {
        try {
            // الحصول على المنشورات والتعليقات والإعجابات
            $stmt = $this->db->prepare("
                (SELECT 'post' as type, id, user_id, content, media_path, media_type, created_at
                FROM posts 
                WHERE user_id = :user_id
                ORDER BY created_at DESC)
                
                UNION ALL
                
                (SELECT 'comment' as type, c.id, c.user_id, c.content, NULL as media_path, NULL as media_type, c.created_at
                FROM comments c
                WHERE c.user_id = :user_id
                ORDER BY c.created_at DESC)
                
                UNION ALL
                
                (SELECT 'like' as type, l.id, l.user_id, NULL as content, NULL as media_path, NULL as media_type, l.created_at
                FROM likes l
                JOIN posts p ON l.post_id = p.id
                WHERE l.user_id = :user_id AND p.user_id != :user_id
                ORDER BY l.created_at DESC)
                
                ORDER BY created_at DESC
                LIMIT :limit OFFSET :offset
            ");
            
            $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Get User Activity Error: " . $e->getMessage());
            return [];
        }
    }

    public function getMutualFriends($userId, $currentUserId) {
        try {
            $stmt = $this->db->prepare("
                SELECT u.id, u.username, u.profile_pic
                FROM friendships f1
                JOIN friendships f2 ON 
                    (f1.user1_id = f2.user1_id OR f1.user1_id = f2.user2_id OR 
                     f1.user2_id = f2.user1_id OR f1.user2_id = f2.user2_id)
                JOIN users u ON 
                    (u.id = f2.user1_id OR u.id = f2.user2_id) AND 
                    u.id != :user_id AND u.id != :current_user_id
                WHERE 
                    ((f1.user1_id = :user_id AND f1.user2_id = :current_user_id) OR 
                     (f1.user1_id = :current_user_id AND f1.user2_id = :user_id)) AND
                    f1.status = 'accepted' AND f2.status = 'accepted'
                GROUP BY u.id
                LIMIT 10
            ");
            
            $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            $stmt->bindParam(':current_user_id', $currentUserId, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Get Mutual Friends Error: " . $e->getMessage());
            return [];
        }
    }

    public function getProfileCompleteness($userId) {
        try {
            $stmt = $this->db->prepare("
                SELECT 
                    username, first_name, last_name, profile_pic, bio, birth_date, gender
                FROM users
                WHERE id = :user_id
            ");
            $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            $stmt->execute();
            
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$user) return 0;
            
            $totalFields = 6;
            $completedFields = 0;
            
            foreach ($user as $field => $value) {
                if (!empty($value)) $completedFields++;
            }
            
            return round(($completedFields / $totalFields) * 100);
        } catch (PDOException $e) {
            error_log("Get Profile Completeness Error: " . $e->getMessage());
            return 0;
        }
    }
}