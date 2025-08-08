# ملف: /src/app/Controllers/FriendshipController.php
<?php
namespace App\Controllers;

use App\Models\Friendship;
use App\Models\Notification;

class FriendshipController {
    private $friendshipModel;
    private $notificationController;

    public function __construct($db) {
        $this->friendshipModel = new Friendship($db);
        $this->notificationController = new NotificationController($db);
    }

    public function sendRequest($senderId, $receiverId) {
        if ($senderId == $receiverId) {
            return ['success' => false, 'message' => 'Cannot send request to yourself'];
        }

        $result = $this->friendshipModel->sendRequest($senderId, $receiverId, $senderId);
        
        if ($result['success']) {
            // إرسال إشعار للمستقبل
            $this->notificationController->createNotification(
                $receiverId,
                $senderId,
                'friend_request',
                $this->getFriendshipId($senderId, $receiverId)
            );
        }
        
        return $result;
    }

    public function respondToRequest($userId, $requestId, $response) {
        // التحقق من أن المستخدم لديه صلاحية الرد على هذا الطلب
        $request = $this->getRequestById($requestId);
        
        if (!$request || ($request['user1_id'] != $userId && $request['user2_id'] != $userId)) {
            return ['success' => false, 'message' => 'Invalid request'];
        }
        
        if ($request['status'] != 'pending') {
            return ['success' => false, 'message' => 'Request already processed'];
        }
        
        if ($response != 'accept' && $response != 'reject') {
            return ['success' => false, 'message' => 'Invalid response'];
        }
        
        $status = $response == 'accept' ? 'accepted' : 'rejected';
        $result = $this->friendshipModel->updateRequest($requestId, $status, $userId);
        
        if ($result['success'] && $status == 'accepted') {
            // إرسال إشعار للمرسل بأن طلبه تم قبوله
            $otherUserId = $request['user1_id'] == $userId ? $request['user2_id'] : $request['user1_id'];
            $this->notificationController->createNotification(
                $otherUserId,
                $userId,
                'friend_request_accepted'
            );
        }
        
        return $result;
    }

    public function getFriends($userId) {
        $friends = $this->friendshipModel->getUserFriends($userId);
        return ['success' => true, 'friends' => $friends];
    }

    public function getPendingRequests($userId) {
        $requests = $this->friendshipModel->getPendingRequests($userId);
        return ['success' => true, 'requests' => $requests];
    }

    public function getSuggestedFriends($userId) {
        $suggestions = $this->friendshipModel->getSuggestedFriends($userId);
        return ['success' => true, 'suggestions' => $suggestions];
    }

    private function getRequestById($requestId) {
        try {
            $stmt = $this->db->prepare("
                SELECT * FROM friendships WHERE id = :id
            ");
            $stmt->bindParam(':id', $requestId, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Get Request By ID Error: " . $e->getMessage());
            return null;
        }
    }

    private function getFriendshipId($user1Id, $user2Id) {
        if ($user1Id > $user2Id) {
            list($user1Id, $user2Id) = array($user2Id, $user1Id);
        }

        try {
            $stmt = $this->db->prepare("
                SELECT id FROM friendships 
                WHERE user1_id = :user1_id AND user2_id = :user2_id
            ");
            $stmt->bindParam(':user1_id', $user1Id, PDO::PARAM_INT);
            $stmt->bindParam(':user2_id', $user2Id, PDO::PARAM_INT);
            $stmt->execute();
            
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result ? $result['id'] : null;
        } catch (PDOException $e) {
            error_log("Get Friendship ID Error: " . $e->getMessage());
            return null;
        }
    }
}