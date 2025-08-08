# ملف: /src/app/Controllers/MessageController.php
<?php
namespace App\Controllers;

use App\Models\Message;
use App\Models\Notification;
use App\Helpers\UploadHelper;

class MessageController {
    private $messageModel;
    private $notificationController;
    private $uploader;

    public function __construct($db) {
        $this->messageModel = new Message($db);
        $this->notificationController = new NotificationController($db);
        $this->uploader = new UploadHelper();
    }

    public function sendMessage($senderId, $receiverId, $content, $file = null) {
        if ($senderId == $receiverId) {
            return ['success' => false, 'message' => 'Cannot send message to yourself'];
        }

        $mediaPath = null;
        $mediaType = 'none';

        if ($file && $file['error'] === UPLOAD_ERR_OK) {
            $uploadResult = $this->uploader->uploadMessageMedia($file, $senderId);
            if (!$uploadResult['success']) {
                return $uploadResult;
            }
            $mediaPath = $uploadResult['path'];
            $mediaType = $uploadResult['type'];
        }

        if (empty($content) && empty($mediaPath)) {
            return ['success' => false, 'message' => 'Message cannot be empty'];
        }

        $result = $this->messageModel->send($senderId, $receiverId, $content, $mediaPath, $mediaType);
        
        if ($result) {
            // إرسال إشعار للمستقبل
            $this->notificationController->createNotification(
                $receiverId,
                $senderId,
                'message',
                $this->messageModel->getLastMessageId($senderId, $receiverId)
            );
            
            return ['success' => true, 'message' => 'Message sent'];
        }
        
        return ['success' => false, 'message' => 'Failed to send message'];
    }

    public function getConversation($user1Id, $user2Id, $limit = 20, $offset = 0) {
        $messages = $this->messageModel->getConversation($user1Id, $user2Id, $limit, $offset);
        
        // تحديد الرسائل كمقروءة
        $unreadIds = [];
        foreach ($messages as $msg) {
            if ($msg['receiver_id'] == $user1Id && !$msg['is_read']) {
                $unreadIds[] = $msg['id'];
            }
        }
        
        if (!empty($unreadIds)) {
            $this->messageModel->markAsRead($unreadIds, $user1Id);
        }
        
        return ['success' => true, 'messages' => $messages];
    }

    public function getRecentConversations($userId) {
        $conversations = $this->messageModel->getRecentConversations($userId);
        
        // إضافة آخر رسالة لكل محادثة
        foreach ($conversations as &$conv) {
            $lastMessage = $this->messageModel->getLastMessage($userId, $conv['other_user_id']);
            $conv['last_message'] = $lastMessage ? $this->formatLastMessage($lastMessage) : null;
        }
        
        return [
            'success' => true,
            'conversations' => $conversations,
            'unread_count' => $this->messageModel->getUnreadConversationsCount($userId)
        ];
    }

    private function formatLastMessage($message) {
        $content = $message['content'];
        if (strlen($content) > 30) {
            $content = substr($content, 0, 30) . '...';
        }
        
        if ($message['media_type'] != 'none') {
            $content = $message['media_type'] == 'image' ? 'صورة' : 'فيديو';
        }
        
        return [
            'content' => $content,
            'time' => $message['created_at'],
            'is_sender' => $message['sender_id'] == $_SESSION['user_id'],
            'is_read' => $message['is_read']
        ];
    }

    private function getLastMessageId($senderId, $receiverId) {
        try {
            $stmt = $this->db->prepare("
                SELECT id FROM messages
                WHERE sender_id = :sender_id AND receiver_id = :receiver_id
                ORDER BY created_at DESC
                LIMIT 1
            ");
            $stmt->bindParam(':sender_id', $senderId, PDO::PARAM_INT);
            $stmt->bindParam(':receiver_id', $receiverId, PDO::PARAM_INT);
            $stmt->execute();
            
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result ? $result['id'] : null;
        } catch (PDOException $e) {
            error_log("Get Last Message ID Error: " . $e->getMessage());
            return null;
        }
    }
}