# ملف: /src/app/Helpers/AuthHelper.php
<?php
namespace App\Helpers;

class AuthHelper {
    // ... الدوال الموجودة سابقاً ...

    public function updateSessionSettings($userId) {
        // جلب الإعدادات المحدثة من قاعدة البيانات
        $settingsModel = new \App\Models\UserSettings($this->db);
        $settings = $settingsModel->getSettings($userId);
        
        if ($settings) {
            $_SESSION['user_settings'] = $settings;
            
            // تحديث cookie اللغة إذا تم تغييرها
            if (isset($settings['language'])) {
                setcookie('lang', $settings['language'], time() + (86400 * 30), "/");
            }
            
            return true;
        }
        
        return false;
    }

    public function checkPostAccess($postOwnerId, $viewerId) {
        $settingsController = new \App\Controllers\SettingsController($this->db);
        return $settingsController->checkPostPrivacy($postOwnerId, $viewerId);
    }

    public function checkProfileAccess($profileOwnerId, $viewerId) {
        $settingsController = new \App\Controllers\SettingsController($this->db);
        return $settingsController->checkProfilePrivacy($profileOwnerId, $viewerId);
    }
}