<?php
/**
 * Leave Balance Model
 * Employee Leave Tracker CMS
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/LeaveType.php';

class LeaveBalance {
    private $db;
    
    public function __construct() {
        $this->db = getDB();
    }
    
    /**
     * Get user's leave balance for all leave types
     */
    public function getUserBalance($userId) {
        try {
            $stmt = $this->db->prepare("
                SELECT 
                    lt.id as leave_type_id,
                    lt.name as leave_type_name,
                    lt.default_days as allocated_days,
                    COALESCE(SUM(CASE WHEN lr.status = 'approved' THEN lr.total_days ELSE 0 END), 0) as used_days,
                    (lt.default_days - COALESCE(SUM(CASE WHEN lr.status = 'approved' THEN lr.total_days ELSE 0 END), 0)) as remaining_days
                FROM leave_types lt
                LEFT JOIN leave_requests lr ON lt.id = lr.leave_type_id AND lr.user_id = ?
                GROUP BY lt.id, lt.name, lt.default_days
                ORDER BY lt.name
            ");
            
            $stmt->execute([$userId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("Error getting user balance: " . $e->getMessage());
            throw new Exception("Failed to get leave balance");
        }
    }
    
    /**
     * Get user's balance for a specific leave type
     */
    public function getUserBalanceByType($userId, $leaveTypeId) {
        try {
            $stmt = $this->db->prepare("
                SELECT 
                    lt.id as leave_type_id,
                    lt.name as leave_type_name,
                    lt.default_days as allocated_days,
                    COALESCE(SUM(CASE WHEN lr.status = 'approved' THEN lr.total_days ELSE 0 END), 0) as used_days,
                    (lt.default_days - COALESCE(SUM(CASE WHEN lr.status = 'approved' THEN lr.total_days ELSE 0 END), 0)) as remaining_days
                FROM leave_types lt
                LEFT JOIN leave_requests lr ON lt.id = lr.leave_type_id AND lr.user_id = ?
                WHERE lt.id = ?
                GROUP BY lt.id, lt.name, lt.default_days
            ");
            
            $stmt->execute([$userId, $leaveTypeId]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("Error getting user balance by type: " . $e->getMessage());
            throw new Exception("Failed to get leave balance");
        }
    }
    
    /**
     * Check if user has sufficient balance for a leave request
     */
    public function hasSufficientBalance($userId, $leaveTypeId, $requestedDays) {
        try {
            $balance = $this->getUserBalanceByType($userId, $leaveTypeId);
            return $balance && $balance['remaining_days'] >= $requestedDays;
            
        } catch (Exception $e) {
            error_log("Error checking balance: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get all employees' leave balance summary
     */
    public function getAllEmployeesBalance() {
        try {
            $stmt = $this->db->prepare("
                SELECT 
                    u.id as user_id,
                    CONCAT(u.first_name, ' ', u.last_name) as employee_name,
                    u.department,
                    lt.name as leave_type_name,
                    lt.default_days as allocated_days,
                    COALESCE(SUM(CASE WHEN lr.status = 'approved' THEN lr.total_days ELSE 0 END), 0) as used_days,
                    (lt.default_days - COALESCE(SUM(CASE WHEN lr.status = 'approved' THEN lr.total_days ELSE 0 END), 0)) as remaining_days
                FROM users u
                CROSS JOIN leave_types lt
                LEFT JOIN leave_requests lr ON u.id = lr.user_id AND lt.id = lr.leave_type_id
                WHERE u.role = 'employee'
                GROUP BY u.id, u.first_name, u.last_name, u.department, lt.id, lt.name, lt.default_days
                ORDER BY u.first_name, u.last_name, lt.name
            ");
            
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("Error getting all employees balance: " . $e->getMessage());
            throw new Exception("Failed to get employees balance");
        }
    }
    
    /**
     * Get department-wise leave balance summary
     */
    public function getDepartmentBalanceSummary() {
        try {
            $stmt = $this->db->prepare("
                SELECT 
                    COALESCE(u.department, 'Unassigned') as department,
                    lt.name as leave_type_name,
                    COUNT(u.id) as employee_count,
                    SUM(lt.default_days) as total_allocated_days,
                    COALESCE(SUM(CASE WHEN lr.status = 'approved' THEN lr.total_days ELSE 0 END), 0) as total_used_days,
                    (SUM(lt.default_days) - COALESCE(SUM(CASE WHEN lr.status = 'approved' THEN lr.total_days ELSE 0 END), 0)) as total_remaining_days
                FROM users u
                CROSS JOIN leave_types lt
                LEFT JOIN leave_requests lr ON u.id = lr.user_id AND lt.id = lr.leave_type_id
                WHERE u.role = 'employee'
                GROUP BY u.department, lt.id, lt.name
                ORDER BY u.department, lt.name
            ");
            
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("Error getting department balance summary: " . $e->getMessage());
            throw new Exception("Failed to get department balance summary");
        }
    }
    
    /**
     * Reset leave balances for a new year (admin function)
     */
    public function resetYearlyBalances() {
        try {
            // This would typically be run at the beginning of each year
            // For now, we'll just log the action as this is a demo
            error_log("Leave balances reset for new year");
            return true;
            
        } catch (Exception $e) {
            error_log("Error resetting yearly balances: " . $e->getMessage());
            throw new Exception("Failed to reset yearly balances");
        }
    }
    
    /**
     * Get leave utilization statistics
     */
    public function getUtilizationStats() {
        try {
            $stmt = $this->db->prepare("
                SELECT 
                    lt.name as leave_type_name,
                    COUNT(DISTINCT u.id) as total_employees,
                    SUM(lt.default_days) as total_allocated,
                    COALESCE(SUM(CASE WHEN lr.status = 'approved' THEN lr.total_days ELSE 0 END), 0) as total_used,
                    ROUND(
                        (COALESCE(SUM(CASE WHEN lr.status = 'approved' THEN lr.total_days ELSE 0 END), 0) / 
                         NULLIF(SUM(lt.default_days), 0)) * 100, 2
                    ) as utilization_percentage
                FROM leave_types lt
                CROSS JOIN users u
                LEFT JOIN leave_requests lr ON u.id = lr.user_id AND lt.id = lr.leave_type_id
                WHERE u.role = 'employee'
                GROUP BY lt.id, lt.name
                ORDER BY utilization_percentage DESC
            ");
            
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("Error getting utilization stats: " . $e->getMessage());
            throw new Exception("Failed to get utilization statistics");
        }
    }
    
    /**
     * Initialize leave balance for new user
     */
    public function initializeForUser($userId, $year = null) {
        try {
            if (!$year) {
                $year = date('Y');
            }
            
            // Get all active leave types
            $leaveTypes = new LeaveType();
            $types = $leaveTypes->getAll();
            
            foreach ($types as $type) {
                $this->createBalance($userId, $type['id'], $year, $type['max_days_per_year']);
            }
            
            return true;
        } catch (Exception $e) {
            throw new Exception("Error initializing leave balance: " . $e->getMessage());
        }
    }
    
    /**
     * Create leave balance entry
     */
    public function createBalance($userId, $leaveTypeId, $year, $allocatedDays) {
        try {
            $sql = "INSERT INTO leave_balance (user_id, leave_type_id, year, allocated_days, remaining_days)
                    VALUES (:user_id, :leave_type_id, :year, :allocated_days, :remaining_days)
                    ON DUPLICATE KEY UPDATE
                    allocated_days = :allocated_days,
                    remaining_days = :remaining_days";
            
            $stmt = $this->db->prepare($sql);
            
            return $stmt->execute([
                ':user_id' => $userId,
                ':leave_type_id' => $leaveTypeId,
                ':year' => $year,
                ':allocated_days' => $allocatedDays,
                ':remaining_days' => $allocatedDays
            ]);
        } catch (PDOException $e) {
            throw new Exception("Error creating leave balance: " . $e->getMessage());
        }
    }
}
?>

