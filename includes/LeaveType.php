<?php
/**
 * Leave Type Model Class
 * Employee Leave Tracker CMS
 */

require_once __DIR__ . '/../config/config.php';

class LeaveType {
    private $pdo;
    
    public function __construct() {
        $this->pdo = getDB();
    }
    
    /**
     * Get all active leave types
     */
    public function getAll() {
        try {
            $sql = "SELECT * FROM leave_types WHERE is_active = 1 ORDER BY name";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute();
            
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new Exception("Error fetching leave types: " . $e->getMessage());
        }
    }
    
    /**
     * Get leave type by ID
     */
    public function getById($id) {
        try {
            $sql = "SELECT * FROM leave_types WHERE id = :id AND is_active = 1";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':id' => $id]);
            
            return $stmt->fetch();
        } catch (PDOException $e) {
            throw new Exception("Error fetching leave type: " . $e->getMessage());
        }
    }
    
    /**
     * Create new leave type
     */
    public function create($data) {
        try {
            $sql = "INSERT INTO leave_types (name, description, max_days_per_year) 
                    VALUES (:name, :description, :max_days_per_year)";
            
            $stmt = $this->pdo->prepare($sql);
            
            $stmt->execute([
                ':name' => $data['name'],
                ':description' => $data['description'],
                ':max_days_per_year' => $data['max_days_per_year']
            ]);
            
            return $this->pdo->lastInsertId();
        } catch (PDOException $e) {
            throw new Exception("Error creating leave type: " . $e->getMessage());
        }
    }
    
    /**
     * Update leave type
     */
    public function update($id, $data) {
        try {
            $sql = "UPDATE leave_types SET 
                    name = :name,
                    description = :description,
                    max_days_per_year = :max_days_per_year
                    WHERE id = :id";
            
            $stmt = $this->pdo->prepare($sql);
            
            return $stmt->execute([
                ':name' => $data['name'],
                ':description' => $data['description'],
                ':max_days_per_year' => $data['max_days_per_year'],
                ':id' => $id
            ]);
        } catch (PDOException $e) {
            throw new Exception("Error updating leave type: " . $e->getMessage());
        }
    }
    
    /**
     * Deactivate leave type
     */
    public function deactivate($id) {
        try {
            $sql = "UPDATE leave_types SET is_active = 0 WHERE id = :id";
            $stmt = $this->pdo->prepare($sql);
            
            return $stmt->execute([':id' => $id]);
        } catch (PDOException $e) {
            throw new Exception("Error deactivating leave type: " . $e->getMessage());
        }
    }
    
    /**
     * Check if leave type name exists
     */
    public function nameExists($name, $excludeId = null) {
        try {
            $sql = "SELECT COUNT(*) FROM leave_types WHERE name = :name";
            $params = [':name' => $name];
            
            if ($excludeId) {
                $sql .= " AND id != :exclude_id";
                $params[':exclude_id'] = $excludeId;
            }
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            
            return $stmt->fetchColumn() > 0;
        } catch (PDOException $e) {
            throw new Exception("Error checking leave type name: " . $e->getMessage());
        }
    }
}
?>

