# ملف: /src/app/Controllers/UserController.php
<?php
namespace App\Controllers;

use App\Models\User;
use App\Helpers\AuthHelper;
use App\Helpers\UploadHelper;

class UserController {
    private $userModel;
    private $auth;
    private $uploader;

    public function __construct($db) {
        $this->userModel = new User($db);
        $this->auth = new AuthHelper();
        $this->uploader = new UploadHelper();
    }

    public function register($request) {
        // التحقق من صحة البيانات
        $required = ['username', 'email', 'password', 'first_name', 'last_name'];
        foreach ($required as $field) {
            if (empty($request[$field])) {
                return ['success' => false, 'message' => "$field is required"];
            }
        }

        // التحقق من أن البريد الإلكتروني أو اسم المستخدم غير مستخدم
        $existingUser = $this->userModel->findByEmailOrUsername($request['email']);
        if ($existingUser) {
            return ['success' => false, 'message' => 'Email already exists'];
        }

        $existingUser = $this->userModel->findByEmailOrUsername($request['username']);
        if ($existingUser) {
            return ['success' => false, 'message' => 'Username already exists'];
        }

        // تشفير كلمة المرور
        $request['password'] = password_hash($request['password'], PASSWORD_BCRYPT);

        // إنشاء المستخدم
        if ($this->userModel->create($request)) {
            return ['success' => true, 'message' => 'Registration successful'];
        }

        return ['success' => false, 'message' => 'Registration failed'];
    }

    public function login($request) {
        $user = $this->userModel->findByEmailOrUsername($request['identifier']);
        
        if (!$user || !password_verify($request['password'], $user['password'])) {
            return ['success' => false, 'message' => 'Invalid credentials'];
        }

        // إنشاء token للجلسة
        $token = $this->auth->generateToken($user['id']);
        
        return [
            'success' => true,
            'token' => $token,
            'user' => [
                'id' => $user['id'],
                'username' => $user['username'],
                'email' => $user['email'],
                'profile_pic' => $user['profile_pic']
            ]
        ];
    }

    public function updateProfile($userId, $request, $files = null) {
        $data = [];
        
        // تحديث البيانات الأساسية
        if (!empty($request['first_name'])) $data['first_name'] = $request['first_name'];
        if (!empty($request['last_name'])) $data['last_name'] = $request['last_name'];
        if (!empty($request['bio'])) $data['bio'] = $request['bio'];
        
        // تحديث صورة الملف الشخصي
        if ($files && isset($files['profile_pic'])) {
            $uploadResult = $this->uploader->uploadProfilePic($files['profile_pic'], $userId);
            if ($uploadResult['success']) {
                $data['profile_pic'] = $uploadResult['path'];
            } else {
                return $uploadResult;
            }
        }
        
        if (!empty($data)) {
            if ($this->userModel->updateProfile($userId, $data)) {
                return ['success' => true, 'message' => 'Profile updated'];
            }
            return ['success' => false, 'message' => 'Update failed'];
        }
        
        return ['success' => false, 'message' => 'No data to update'];
    }

    public function getUserProfile($userId, $currentUserId = null) {
        $user = $this->userModel->findById($userId);
        if (!$user) {
            return ['success' => false, 'message' => 'User not found'];
        }

        // إزالة البيانات الحساسة
        unset($user['password']);
        unset($user['email']);

        // إضافة معلومات الصداقة إذا كان المستخدم الحالي مختلف
        $friendshipStatus = null;
        if ($currentUserId && $currentUserId != $userId) {
            $friendshipStatus = $this->getFriendshipStatus($currentUserId, $userId);
        }

        return [
            'success' => true,
            'user' => $user,
            'friendship_status' => $friendshipStatus
        ];
    }

    private function getFriendshipStatus($user1Id, $user2Id) {
        // سأترك هذا للجزء الخاص بإدارة الصداقات
        return null;
    }
}