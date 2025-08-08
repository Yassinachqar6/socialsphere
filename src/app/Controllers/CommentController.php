# ملف: /src/app/Controllers/CommentController.php
<?php
namespace App\Controllers;

use App\Models\Comment;
use App\Models\Notification;

class CommentController {
    private $commentModel;
    private $notificationController;

    public function __construct($db) {
        $this->commentModel = new Comment($db);
        $this->notificationController = new NotificationController($db);
    }

    public function addComment($postId, $userId, $content) {
        if (empty($content)) {
            return ['success' => false, 'message' => 'Comment cannot be empty'];
        }

        $commentId = $this->commentModel->create($postId, $userId, $content);
        
        if ($commentId) {
            // إرسال إشعار لصاحب المنشور (إذا لم يكن هو نفسه)
            $postOwner = $this->getPostOwner($postId);
            
            if ($postOwner && $postOwner != $userId) {
                $this->notificationController->createNotification(
                    $postOwner,
                    $userId,
                    'comment',
                    $postId
                );
            }
            
            return [
                'success' => true,
                'comment' => $this->getCommentDetails($commentId)
            ];
        }
        
        return ['success' => false, 'message' => 'Failed to add comment'];
    }

    public function getComments($postId, $limit = 10, $offset = 0) {
        $comments = $this->commentModel->getPostComments($postId, $limit, $offset);
        return ['success' => true, 'comments' => $comments];
    }

    public function deleteComment($commentId, $userId) {
        if ($this->commentModel->delete($commentId, $userId)) {
            return ['success' => true, 'message' => 'Comment deleted'];
        }
        return ['success' => false, 'message' => 'Failed to delete comment'];
    }

    public function updateComment($commentId, $userId, $content) {
        if (empty($content)) {
            return ['success' => false, 'message' => 'Comment cannot be empty'];
        }

        if ($this->commentModel->update($commentId, $userId, $content)) {
            return [
                'success' => true,
                'comment' => $this->getCommentDetails($commentId)
            ];
        }
        
        return ['success' => false, 'message' => 'Failed to update comment'];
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

    private function getCommentDetails($commentId) {
        try {
            $stmt = $this->db->prepare("
                SELECT c.*, u.username, u.profile_pic
                FROM comments c
                JOIN users u ON c.user_id = u.id
                WHERE c.id = :id
            ");
            $stmt->bindParam(':id', $commentId, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Get Comment Details Error: " . $e->getMessage());
            return null;
        }
    }
}