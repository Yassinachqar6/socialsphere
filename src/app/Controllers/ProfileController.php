# ملف: /src/app/Controllers/ProfileController.php
<?php
namespace App\Controllers;

use App\Models\Profile;
use App\Models\Friendship;
use App\Helpers\AuthHelper;

class ProfileController {
    private $profileModel;
    private $friendshipModel;
    private $auth;

    public function __construct($db) {
        $this->profileModel = new Profile($db);
        $this->friendshipModel = new Friendship($db);
        $this->auth = new AuthHelper();
    }

    public function getProfile($userId, $currentUserId = null) {
        // التحقق من صلاحية الوصول إلى الملف الشخصي
        if (!$this->auth->checkProfileAccess($userId, $currentUserId)) {
            return ['success' => false, 'message' => 'غير مسموح بالوصول إلى هذا الملف الشخصي'];
        }

        $profileData = $this->profileModel->getProfileData($userId);
        
        if (!$profileData) {
            return ['success' => false, 'message' => 'المستخدم غير موجود'];
        }
        
        $response = [
            'success' => true,
            'profile' => $profileData,
            'profile_completeness' => $this->profileModel->getProfileCompleteness($userId)
        ];
        
        // إضافة معلومات الصداقة إذا كان المستخدم الحالي مختلف
        if ($currentUserId && $currentUserId != $userId) {
            $response['friendship_status'] = $this->friendshipModel->getFriendshipStatus($currentUserId, $userId);
            $response['mutual_friends'] = $this->profileModel->getMutualFriends($userId, $currentUserId);
        }
        
        return $response;
    }

    public function getProfileActivity($userId, $currentUserId, $limit = 10, $offset = 0) {
        // التحقق من صلاحية الوصول إلى الملف الشخصي
        if (!$this->auth->checkProfileAccess($userId, $currentUserId)) {
            return ['success' => false, 'message' => 'غير مسموح بالوصول إلى هذا الملف الشخصي'];
        }

        $activity = $this->profileModel->getUserActivity($userId, $limit, $offset);
        
        // تحسين بيانات النشاط
        $enhancedActivity = [];
        foreach ($activity as $item) {
            $enhancedItem = $item;
            
            if ($item['type'] === 'post') {
                $enhancedItem['title'] = 'نشر منشور جديد';
                $enhancedItem['icon'] = 'fa-pen';
            } elseif ($item['type'] === 'comment') {
                $enhancedItem['title'] = 'أضاف تعليق';
                $enhancedItem['icon'] = 'fa-comment';
            } elseif ($item['type'] === 'like') {
                $enhancedItem['title'] = 'أعجب بمنشور';
                $enhancedItem['icon'] = 'fa-thumbs-up';
            }
            
            $enhancedActivity[] = $enhancedItem;
        }
        
        return ['success' => true, 'activity' => $enhancedActivity];
    }

    public function updateProfile($userId, $data, $files = null) {
        $allowedFields = ['first_name', 'last_name', 'bio', 'birth_date', 'gender'];
        $updateData = [];
        
        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $updateData[$field] = $data[$field];
            }
        }
        
        // معالجة صورة الملف الشخصي إذا تم تحميلها
        if ($files && isset($files['profile_pic'])) {
            $uploadHelper = new \App\Helpers\UploadHelper();
            $uploadResult = $uploadHelper->uploadProfilePic($files['profile_pic'], $userId);
            
            if ($uploadResult['success']) {
                $updateData['profile_pic'] = $uploadResult['path'];
            } else {
                return $uploadResult;
            }
        }
        
        if (empty($updateData)) {
            return ['success' => false, 'message' => 'لا توجد بيانات لتحديثها'];
        }
        
        try {
            $query = "UPDATE users SET ";
            $params = [];
            
            foreach ($updateData as $key => $value) {
                $query .= "$key = :$key, ";
                $params[":$key"] = $value;
            }
            
            $query = rtrim($query, ', ') . " WHERE id = :user_id";
            $params[':user_id'] = $userId;
            
            $stmt = $this->db->prepare($query);
            
            if ($stmt->execute($params)) {
                // تحديث جلسة المستخدم إذا تم تحديث صورة الملف الشخصي
                if (isset($updateData['profile_pic'])) {
                    $this->auth->updateSessionUser($userId);
                }
                
                return ['success' => true, 'message' => 'تم تحديث الملف الشخصي'];
            }
            
            return ['success' => false, 'message' => 'فشل في تحديث الملف الشخصي'];
        } catch (PDOException $e) {
            error_log("Update Profile Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'خطأ في قاعدة البيانات'];
        }
    }
}