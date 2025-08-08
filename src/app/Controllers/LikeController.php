# ملف: /src/app/Controllers/LikeController.php
<?php
namespace App\Controllers;

use App\Models\Like;
use App\Models\Notification;

class LikeController {
    private $likeModel;
    private $notificationController;

    public function __construct($db) {
        $this->likeModel = new Like($db);
        $this->notificationController = new NotificationController($db);
    }

    public function toggleLike($postId, $userId) {
        $result = $this->likeModel->toggleLike($postId, $userId);
        
        if ($result['success'] && $result['action'] === 'like') {
            // إرسال إشعار لصاحب المنشور (إذا لم يكن هو نفسه)
            $postOwner = $this->getPostOwner($postId);
            
            if ($postOwner && $postOwner != $userId) {
                $this->notificationController->createNotification(
                    $postOwner,
                    $userId,
                    'like',
                    $postId
                );
            }
        }
        
        return [
            'success' => $result['success'],
            'action' => $result['action'],
            'likes_count' => $this->likeModel->countPostLikes($postId)
        ];
    }

    public function getLikes($postId, $limit = 10, $offset = 0) {
        $likes = $this->likeModel->getPostLikes($postId, $limit, $offset);
        return ['success' => true, 'likes' => $likes];
    }

    public function getLikeStatus($postId, $userId) {
        return [
            'success' => true,
            'has_liked' => $this->likeModel->hasLiked($postId, $userId),
            'likes_count' => $this->likeModel->countPostLikes($postId)
        ];
    }

    private function getPostOwner($postId) {
        try {
            $stmt = $this->db->prepare("
                SELECT user_id FROM posts WHERE id = :id
            ");
            $stmt->bindParam(':id', $postId, PDO::PARAM_INT);
            $stmt->execute();
            
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result ? $result['user_id'] : null;
        } catch (PDOException $e) {
            error_log("Get Post Owner Error: " . $e->getMessage());
            return null;
        }
    }
}