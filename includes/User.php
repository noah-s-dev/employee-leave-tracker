<?php
/**
 * User Model Class
 * Employee Leave Tracker CMS
 */

require_once __DIR__ . '/../config/config.php';

class User {
    private $pdo;
    
    public function __construct() {
        $this->pdo = getDB();
    }
    
    /**
     * Create a new user
     */
    public function create($data) {
        try {
            $sql = "INSERT INTO users (username, email, password, first_name, last_name, role, department, phone, hire_date) 
                    VALUES (:username, :email, :password, :first_name, :last_name, :role, :department, :phone, :hire_date)";
            
            $stmt = $this->pdo->prepare($sql);
            
            $hashedPassword = hashPassword($data['password']);
            
            $stmt->execute([
                ':username' => $data['username'],
                ':email' => $data['email'],
                ':password' => $hashedPassword,
                ':first_name' => $data['first_name'],
                ':last_name' => $data['last_name'],
                ':role' => $data['role'] ?? 'employee',
                ':department' => $data['department'] ?? null,
                ':phone' => $data['phone'] ?? null,
                ':hire_date' => $data['hire_date'] ?? date('Y-m-d')
            ]);
            
            return $this->pdo->lastInsertId();
        } catch (PDOException $e) {
            throw new Exception("Error creating user: " . $e->getMessage());
        }
    }
    
    /**
     * Find user by username
     */
    public function findByUsername($username) {
        try {
            $sql = "SELECT * FROM users WHERE username = :username AND is_active = 1";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':username' => $username]);
            
            return $stmt->fetch();
        } catch (PDOException $e) {
            throw new Exception("Error finding user: " . $e->getMessage());
        }
    }
    
    /**
     * Find user by email
     */
    public function findByEmail($email) {
        try {
            $sql = "SELECT * FROM users WHERE email = :email AND is_active = 1";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':email' => $email]);
            
            return $stmt->fetch();
        } catch (PDOException $e) {
            throw new Exception("Error finding user: " . $e->getMessage());
        }
    }
    
    /**
     * Find user by ID
     */
    public function findById($id) {
        try {
            $sql = "SELECT * FROM users WHERE id = :id AND is_active = 1";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':id' => $id]);
            
            return $stmt->fetch();
        } catch (PDOException $e) {
            throw new Exception("Error finding user: " . $e->getMessage());
        }
    }
    
    /**
     * Authenticate user
     */
    public function authenticate($username, $password) {
        try {
            $user = $this->findByUsername($username);
            
            if ($user && verifyPassword($password, $user['password'])) {
                // Update last login time
                $this->updateLastLogin($user['id']);
                return $user;
            }
            
            return false;
        } catch (Exception $e) {
            throw new Exception("Authentication error: " . $e->getMessage());
        }
    }
    
    /**
     * Update last login time
     */
    private function updateLastLogin($userId) {
        try {
            $sql = "UPDATE users SET updated_at = CURRENT_TIMESTAMP WHERE id = :id";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':id' => $userId]);
        } catch (PDOException $e) {
            // Log error but don't throw exception for non-critical operation
            error_log("Error updating last login: " . $e->getMessage());
        }
    }
    
    /**
     * Get all employees
     */
    public function getAllEmployees() {
        try {
            $sql = "SELECT id, username, email, first_name, last_name, department, phone, hire_date 
                    FROM users WHERE role = 'employee' AND is_active = 1 ORDER BY first_name, last_name";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute();
            
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new Exception("Error fetching employees: " . $e->getMessage());
        }
    }
    
    /**
     * Get all managers
     */
    public function getAllManagers() {
        try {
            $sql = "SELECT id, username, email, first_name, last_name, department, phone, hire_date 
                    FROM users WHERE role = 'manager' AND is_active = 1 ORDER BY first_name, last_name";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute();
            
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new Exception("Error fetching managers: " . $e->getMessage());
        }
    }
    
    /**
     * Update user profile
     */
    public function updateProfile($userId, $data) {
        try {
            $sql = "UPDATE users SET 
                    first_name = :first_name,
                    last_name = :last_name,
                    email = :email,
                    department = :department,
                    phone = :phone
                    WHERE id = :id";
            
            $stmt = $this->pdo->prepare($sql);
            
            return $stmt->execute([
                ':first_name' => $data['first_name'],
                ':last_name' => $data['last_name'],
                ':email' => $data['email'],
                ':department' => $data['department'],
                ':phone' => $data['phone'],
                ':id' => $userId
            ]);
        } catch (PDOException $e) {
            throw new Exception("Error updating profile: " . $e->getMessage());
        }
    }
    
    /**
     * Change password
     */
    public function changePassword($userId, $newPassword) {
        try {
            $sql = "UPDATE users SET password = :password WHERE id = :id";
            $stmt = $this->pdo->prepare($sql);
            
            $hashedPassword = hashPassword($newPassword);
            
            return $stmt->execute([
                ':password' => $hashedPassword,
                ':id' => $userId
            ]);
        } catch (PDOException $e) {
            throw new Exception("Error changing password: " . $e->getMessage());
        }
    }
    
    /**
     * Check if username exists
     */
    public function usernameExists($username, $excludeId = null) {
        try {
            $sql = "SELECT COUNT(*) FROM users WHERE username = :username";
            $params = [':username' => $username];
            
            if ($excludeId) {
                $sql .= " AND id != :exclude_id";
                $params[':exclude_id'] = $excludeId;
            }
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            
            return $stmt->fetchColumn() > 0;
        } catch (PDOException $e) {
            throw new Exception("Error checking username: " . $e->getMessage());
        }
    }
    
    /**
     * Check if email exists
     */
    public function emailExists($email, $excludeId = null) {
        try {
            $sql = "SELECT COUNT(*) FROM users WHERE email = :email";
            $params = [':email' => $email];
            
            if ($excludeId) {
                $sql .= " AND id != :exclude_id";
                $params[':exclude_id'] = $excludeId;
            }
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            
            return $stmt->fetchColumn() > 0;
        } catch (PDOException $e) {
            throw new Exception("Error checking email: " . $e->getMessage());
        }
    }
}
?>

