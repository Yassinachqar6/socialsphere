# ملف: /src/app/Models/User.php
<?php
namespace App\Models;

use PDO;
use PDOException;

class User {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function create($data) {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO users 
                (username, email, password, first_name, last_name, birth_date, gender) 
                VALUES (:username, :email, :password, :first_name, :last_name, :birth_date, :gender)
            ");
            
            $stmt->bindParam(':username', $data['username']);
            $stmt->bindParam(':email', $data['email']);
            $stmt->bindParam(':password', $data['password']);
            $stmt->bindParam(':first_name', $data['first_name']);
            $stmt->bindParam(':last_name', $data['last_name']);
            $stmt->bindParam(':birth_date', $data['birth_date']);
            $stmt->bindParam(':gender', $data['gender']);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("User Creation Error: " . $e->getMessage());
            return false;
        }
    }

    public function findByEmailOrUsername($identifier) {
        try {
            $stmt = $this->db->prepare("
                SELECT * FROM users 
                WHERE email = :identifier OR username = :identifier
                LIMIT 1
            ");
            
            $stmt->bindParam(':identifier', $identifier);
            $stmt->execute();
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("User Find Error: " . $e->getMessage());
            return false;
        }
    }

    public function findById($id) {
        try {
            $stmt = $this->db->prepare("
                SELECT * FROM users 
                WHERE id = :id
                LIMIT 1
            ");
            
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("User Find Error: " . $e->getMessage());
            return false;
        }
    }

    public function updateProfile($userId, $data) {
        try {
            $query = "UPDATE users SET ";
            $params = [];
            
            foreach ($data as $key => $value) {
                $query .= "$key = :$key, ";
                $params[":$key"] = $value;
            }
            
            $query = rtrim($query, ', ') . " WHERE id = :userId";
            $params[':userId'] = $userId;
            
            $stmt = $this->db->prepare($query);
            return $stmt->execute($params);
        } catch (PDOException $e) {
            error_log("Profile Update Error: " . $e->getMessage());
            return false;
        }
    }

    public function search($query, $excludeUserId = null) {
        try {
            $sql = "
                SELECT id, username, first_name, last_name, profile_pic 
                FROM users 
                WHERE username LIKE :query 
                OR CONCAT(first_name, ' ', last_name) LIKE :query
            ";
            
            if ($excludeUserId) {
                $sql .= " AND id != :excludeUserId";
            }
            
            $sql .= " LIMIT 10";
            
            $stmt = $this->db->prepare($sql);
            $searchQuery = "%$query%";
            $stmt->bindParam(':query', $searchQuery);
            
            if ($excludeUserId) {
                $stmt->bindParam(':excludeUserId', $excludeUserId, PDO::PARAM_INT);
            }
            
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("User Search Error: " . $e->getMessage());
            return [];
        }
    }
}