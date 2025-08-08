# ملف: /src/app/Controllers/SettingsController.php
<?php
namespace App\Controllers;

use App\Models\UserSettings;
use App\Helpers\AuthHelper;

class SettingsController {
    private $settingsModel;
    private $auth;

    public function __construct($db) {
        $this->settingsModel = new UserSettings($db);
        $this->auth = new AuthHelper();
    }

    public function getSettings($userId) {
        $settings = $this->settingsModel->getSettings($userId);
        
        if ($settings === null) {
            return ['success' => false, 'message' => 'Failed to load settings'];
        }
        
        return ['success' => true, 'settings' => $settings];
    }

    public function updateSettings($userId, $request) {
        // تصفية البيانات المسموح بها
        $allowedSettings = [
            'privacy_profile', // public, friends, private
            'privacy_posts', // public, friends, only_me
            'notification_email', // true, false
            'notification_push', // true, false
            'language', // ar, en, etc.
            'theme' // light, dark
        ];
        
        $validatedSettings = [];
        
        foreach ($allowedSettings as $setting) {
            if (isset($request[$setting])) {
                $validatedSettings[$setting] = $this->validateSetting($setting, $request[$setting]);
            }
        }
        
        if (empty($validatedSettings)) {
            return ['success' => false, 'message' => 'No valid settings provided'];
        }
        
        if ($this->settingsModel->updateSettings($userId, $validatedSettings)) {
            // تحديث جلسة المستخدم إذا كانت الإعدادات تتعلق بالمظهر
            if (isset($validatedSettings['theme']) || isset($validatedSettings['language'])) {
                $this->auth->updateSessionSettings($userId);
            }
            
            return ['success' => true, 'message' => 'Settings updated'];
        }
        
        return ['success' => false, 'message' => 'Failed to update settings'];
    }

    public function checkPostPrivacy($postOwnerId, $viewerId) {
        if ($postOwnerId == $viewerId) {
            return true; // المستخدم يمكنه رؤية منشوراته الخاصة
        }
        
        $privacy = $this->settingsModel->checkPrivacy($postOwnerId, 'privacy_posts');
        
        switch ($privacy) {
            case 'public':
                return true;
            case 'friends':
                return $this->isFriend($postOwnerId, $viewerId);
            case 'only_me':
                return false;
            default:
                return false;
        }
    }

    public function checkProfilePrivacy($profileOwnerId, $viewerId) {
        if ($profileOwnerId == $viewerId) {
            return true; // المستخدم يمكنه رؤية ملفه الشخصي
        }
        
        $privacy = $this->settingsModel->checkPrivacy($profileOwnerId, 'privacy_profile');
        
        switch ($privacy) {
            case 'public':
                return true;
            case 'friends':
                return $this->isFriend($profileOwnerId, $viewerId);
            case 'private':
                return false;
            default:
                return true; // افتراضي عام للخصوصية
        }
    }

    private function isFriend($user1Id, $user2Id) {
        // هذه الدالة تحتاج إلى اتصال بنموذج الصداقات
        // يمكنك استدعاء FriendshipModel هنا أو تمريرها عبر constructor
        // هذا تنفيذ مبسط:
        try {
            $stmt = $this->db->prepare("
                SELECT 1 FROM friendships
                WHERE ((user1_id = :user1_id AND user2_id = :user2_id)
                OR (user1_id = :user2_id AND user2_id = :user1_id))
                AND status = 'accepted'
                LIMIT 1
            ");
            $stmt->bindParam(':user1_id', $user1Id, PDO::PARAM_INT);
            $stmt->bindParam(':user2_id', $user2Id, PDO::PARAM_INT);
            $stmt->execute();
            
            return (bool) $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Check Friend Error: " . $e->getMessage());
            return false;
        }
    }

    private function validateSetting($setting, $value) {
        switch ($setting) {
            case 'privacy_profile':
                return in_array($value, ['public', 'friends', 'private']) ? $value : 'public';
            case 'privacy_posts':
                return in_array($value, ['public', 'friends', 'only_me']) ? $value : 'friends';
            case 'notification_email':
            case 'notification_push':
                return (bool) $value;
            case 'language':
                return in_array($value, ['ar', 'en', 'fr', 'es']) ? $value : 'ar';
            case 'theme':
                return in_array($value, ['light', 'dark']) ? $value : 'light';
            default:
                return null;
        }
    }
}