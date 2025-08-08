# ملف: /src/app/Controllers/NotificationController.php
<?php
namespace App\Controllers;

use App\Models\Notification;

class NotificationController {
    private $notificationModel;

    public function __construct($db) {
        $this->notificationModel = new Notification($db);
    }

    public function getNotifications($userId) {
        $notifications = $this->notificationModel->getUserNotifications($userId);
        
        return [
            'success' => true,
            'notifications' => $notifications,
            'unread_count' => $this->notificationModel->getUnreadCount($userId)
        ];
    }

    public function markAsRead($userId, $request) {
        if (empty($request['notification_ids'])) {
            return ['success' => false, 'message' => 'No notifications specified'];
        }
        
        if ($this->notificationModel->markAsRead($request['notification_ids'], $userId)) {
            return ['success' => true, 'message' => 'Notifications marked as read'];
        }
        
        return ['success' => false, 'message' => 'Failed to mark notifications'];
    }

    public function createNotification($userId, $fromUserId, $type, $relatedId = null) {
        if ($userId == $fromUserId) {
            return false; // لا تنشئ إشعارات لأنشطة المستخدم الخاصة به
        }
        
        return $this->notificationModel->create($userId, $fromUserId, $type, $relatedId);
    }
}