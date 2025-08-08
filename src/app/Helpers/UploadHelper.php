# ملف: /src/app/Helpers/UploadHelper.php
<?php
namespace App\Helpers;

class UploadHelper {
    private $allowedTypes;
    private $maxSize;
    private $uploadPath;

    public function __construct() {
        $this->allowedTypes = explode(',', env('ALLOWED_FILE_TYPES'));
        $this->maxSize = env('MAX_UPLOAD_SIZE') * 1024; // تحويل إلى كيلوبايت
        $this->uploadPath = $_SERVER['DOCUMENT_ROOT'] . '/' . env('UPLOAD_PATH');
    }

    public function uploadProfilePic($file, $userId) {
        return $this->uploadFile($file, "profile_pics/$userId");
    }

    public function uploadPostMedia($file, $userId) {
        return $this->uploadFile($file, "posts/$userId");
    }

    public function uploadMessageMedia($file, $userId) {
        return $this->uploadFile($file, "messages/$userId");
    }

    private function uploadFile($file, $subdir) {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['success' => false, 'message' => 'Upload error'];
        }

        // التحقق من نوع الملف
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mime, $this->allowedTypes)) {
            return ['success' => false, 'message' => 'File type not allowed'];
        }

        // التحقق من حجم الملف
        if ($file['size'] > $this->maxSize) {
            return ['success' => false, 'message' => 'File too large'];
        }

        // إنشاء الدليل إذا لم يكن موجوداً
        $targetDir = $this->uploadPath . '/' . $subdir;
        if (!file_exists($targetDir)) {
            mkdir($targetDir, 0777, true);
        }

        // إنشاء اسم فريد للملف
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = uniqid() . '.' . $ext;
        $targetPath = $targetDir . '/' . $filename;

        // نقل الملف
        if (move_uploaded_file($file['tmp_name'], $targetPath)) {
            $relativePath = str_replace($_SERVER['DOCUMENT_ROOT'], '', $targetPath);
            return [
                'success' => true,
                'path' => $relativePath,
                'full_path' => $targetPath,
                'type' => strpos($mime, 'image/') === 0 ? 'image' : 'video'
            ];
        }

        return ['success' => false, 'message' => 'Failed to move uploaded file'];
    }
}