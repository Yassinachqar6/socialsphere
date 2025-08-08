# ملف: /src/app/Models/UserSettings.php
<?php
namespace App\Models;

use PDO;
use PDOException;

class UserSettings {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function getSettings($userId) {
        try {
            $stmt = $this->db->prepare("
                SELECT 
                    privacy_profile, 
                    privacy_posts,
                    notification_email,
                    notification_push,
                    language,
                    theme
                FROM user_settings
                WHERE user_id = :user_id
            ");
            $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            $stmt->execute();
            
            $settings = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // الإعدادات الافتراضية إذا لم تكن موجودة
            return $settings ?: [
                'privacy_profile' => 'public',
                'privacy_posts' => 'friends',
                'notification_email' => true,
                'notification_push' => true,
                'language' => 'ar',
                'theme' => 'light'
            ];
        } catch (PDOException $e) {
            error_log("Get User Settings Error: " . $e->getMessage());
            return null;
        }
    }

    public function updateSettings($userId, $settings) {
        try {
            // التحقق من وجود إعدادات للمستخدم
            $stmt = $this->db->prepare("
                SELECT 1 FROM user_settings WHERE user_id = :user_id
            ");
            $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            $stmt->execute();
            
            $exists = $stmt->fetch();
            
            if ($exists) {
                // تحديث الإعدادات الموجودة
                $query = "UPDATE user_settings SET ";
                $params = [];
                
                foreach ($settings as $key => $value) {
                    $query .= "$key = :$key, ";
                    $params[":$key"] = $value;
                }
                
                $query = rtrim($query, ', ') . " WHERE user_id = :user_id";
                $params[':user_id'] = $userId;
                
                $stmt = $this->db->prepare($query);
                return $stmt->execute($params);
            } else {
                // إنشاء إعدادات جديدة
                $keys = array_keys($settings);
                $fields = implode(', ', $keys);
                $placeholders = ':' . implode(', :', $keys);
                
                $stmt = $this->db->prepare("
                    INSERT INTO user_settings (user_id, $fields)
                    VALUES (:user_id, $placeholders)
                ");
                
                $settings['user_id'] = $userId;
                return $stmt->execute($settings);
            }
        } catch (PDOException $e) {
            error_log("Update User Settings Error: " . $e->getMessage());
            return false;
        }
    }

    public function checkPrivacy($userId, $settingType) {
        try {
            $stmt = $this->db->prepare("
                SELECT $settingType FROM user_settings
                WHERE user_id = :user_id
            ");
            $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            $stmt->execute();
            
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // القيم الافتراضية إذا لم تكن الإعدادات موجودة
            $defaults = [
                'privacy_profile' => 'public',
                'privacy_posts' => 'friends'
            ];
            
            return $result ? $result[$settingType] : ($defaults[$settingType] ?? null);
        } catch (PDOException $e) {
            error_log("Check Privacy Error: " . $e->getMessage());
            return null;
        }
    }
}