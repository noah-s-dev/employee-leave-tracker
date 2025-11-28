<?php
/**
 * Leave Request Model Class
 * Employee Leave Tracker CMS
 */

require_once __DIR__ . '/../config/config.php';

class LeaveRequest {
    private $pdo;
    
    public function __construct() {
        $this->pdo = getDB();
    }
    
    /**
     * Create a new leave request
     */
    public function create($data) {
        try {
            // Calculate total days
            $totalDays = calculateDays($data['start_date'], $data['end_date']);
            
            $sql = "INSERT INTO leave_requests (user_id, leave_type_id, start_date, end_date, total_days, reason) 
                    VALUES (:user_id, :leave_type_id, :start_date, :end_date, :total_days, :reason)";
            
            $stmt = $this->pdo->prepare($sql);
            
            $stmt->execute([
                ':user_id' => $data['user_id'],
                ':leave_type_id' => $data['leave_type_id'],
                ':start_date' => $data['start_date'],
                ':end_date' => $data['end_date'],
                ':total_days' => $totalDays,
                ':reason' => $data['reason']
            ]);
            
            return $this->pdo->lastInsertId();
        } catch (PDOException $e) {
            throw new Exception("Error creating leave request: " . $e->getMessage());
        }
    }
    
    /**
     * Get leave requests by user ID
     */
    public function getByUserId($userId, $limit = null, $offset = 0) {
        try {
            $sql = "SELECT lr.*, lt.name as leave_type_name, 
                           CONCAT(m.first_name, ' ', m.last_name) as manager_name
                    FROM leave_requests lr
                    JOIN leave_types lt ON lr.leave_type_id = lt.id
                    LEFT JOIN users m ON lr.manager_id = m.id
                    WHERE lr.user_id = :user_id
                    ORDER BY lr.applied_at DESC";
            
            if ($limit) {
                $sql .= " LIMIT :limit OFFSET :offset";
            }
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            
            if ($limit) {
                $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
                $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
            }
            
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new Exception("Error fetching user leave requests: " . $e->getMessage());
        }
    }
    
    /**
     * Get all leave requests (for managers)
     */
    public function getAll($status = null, $limit = null, $offset = 0) {
        try {
            $sql = "SELECT lr.*, lt.name as leave_type_name,
                           CONCAT(u.first_name, ' ', u.last_name) as employee_name,
                           u.department,
                           CONCAT(m.first_name, ' ', m.last_name) as manager_name
                    FROM leave_requests lr
                    JOIN leave_types lt ON lr.leave_type_id = lt.id
                    JOIN users u ON lr.user_id = u.id
                    LEFT JOIN users m ON lr.manager_id = m.id";
            
            $params = [];
            
            if ($status) {
                $sql .= " WHERE lr.status = :status";
                $params[':status'] = $status;
            }
            
            $sql .= " ORDER BY lr.applied_at DESC";
            
            if ($limit) {
                $sql .= " LIMIT :limit OFFSET :offset";
            }
            
            $stmt = $this->pdo->prepare($sql);
            
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            
            if ($limit) {
                $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
                $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
            }
            
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new Exception("Error fetching leave requests: " . $e->getMessage());
        }
    }
    
    /**
     * Get pending leave requests
     */
    public function getPendingRequests($limit = null) {
        return $this->getAll('pending', $limit);
    }
    
    /**
     * Get leave request by ID
     */
    public function getById($id) {
        try {
            $sql = "SELECT lr.*, lt.name as leave_type_name,
                           CONCAT(u.first_name, ' ', u.last_name) as employee_name,
                           u.department, u.email,
                           CONCAT(m.first_name, ' ', m.last_name) as manager_name
                    FROM leave_requests lr
                    JOIN leave_types lt ON lr.leave_type_id = lt.id
                    JOIN users u ON lr.user_id = u.id
                    LEFT JOIN users m ON lr.manager_id = m.id
                    WHERE lr.id = :id";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':id' => $id]);
            
            return $stmt->fetch();
        } catch (PDOException $e) {
            throw new Exception("Error fetching leave request: " . $e->getMessage());
        }
    }
    
    /**
     * Update leave request status
     */
    public function updateStatus($id, $status, $managerId, $comments = null) {
        try {
            $sql = "UPDATE leave_requests SET 
                    status = :status,
                    manager_id = :manager_id,
                    manager_comments = :comments,
                    reviewed_at = CURRENT_TIMESTAMP
                    WHERE id = :id";
            
            $stmt = $this->pdo->prepare($sql);
            
            $result = $stmt->execute([
                ':status' => $status,
                ':manager_id' => $managerId,
                ':comments' => $comments,
                ':id' => $id
            ]);
            
            // Update leave balance if approved
            if ($result && $status === 'approved') {
                $this->updateLeaveBalance($id);
            }
            
            return $result;
        } catch (PDOException $e) {
            throw new Exception("Error updating leave request status: " . $e->getMessage());
        }
    }
    
    /**
     * Update leave balance when request is approved
     */
    private function updateLeaveBalance($requestId) {
        try {
            // Get leave request details
            $request = $this->getById($requestId);
            if (!$request) return;
            
            $year = date('Y', strtotime($request['start_date']));
            
            // Update leave balance
            $sql = "UPDATE leave_balance SET 
                    used_days = used_days + :total_days,
                    remaining_days = remaining_days - :total_days
                    WHERE user_id = :user_id 
                    AND leave_type_id = :leave_type_id 
                    AND year = :year";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':total_days' => $request['total_days'],
                ':user_id' => $request['user_id'],
                ':leave_type_id' => $request['leave_type_id'],
                ':year' => $year
            ]);
        } catch (PDOException $e) {
            // Log error but don't throw exception
            error_log("Error updating leave balance: " . $e->getMessage());
        }
    }
    
    /**
     * Check for overlapping leave requests
     */
    public function hasOverlappingRequests($userId, $startDate, $endDate, $excludeId = null) {
        try {
            $sql = "SELECT COUNT(*) FROM leave_requests 
                    WHERE user_id = :user_id 
                    AND status IN ('pending', 'approved')
                    AND (
                        (start_date <= :start_date AND end_date >= :start_date) OR
                        (start_date <= :end_date AND end_date >= :end_date) OR
                        (start_date >= :start_date AND end_date <= :end_date)
                    )";
            
            $params = [
                ':user_id' => $userId,
                ':start_date' => $startDate,
                ':end_date' => $endDate
            ];
            
            if ($excludeId) {
                $sql .= " AND id != :exclude_id";
                $params[':exclude_id'] = $excludeId;
            }
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            
            return $stmt->fetchColumn() > 0;
        } catch (PDOException $e) {
            throw new Exception("Error checking overlapping requests: " . $e->getMessage());
        }
    }
    
    /**
     * Get leave statistics for user
     */
    public function getUserLeaveStats($userId, $year = null) {
        try {
            if (!$year) {
                $year = date('Y');
            }
            
            $sql = "SELECT 
                        lt.name as leave_type,
                        lb.allocated_days,
                        lb.used_days,
                        lb.remaining_days,
                        COUNT(lr.id) as total_requests,
                        SUM(CASE WHEN lr.status = 'approved' THEN 1 ELSE 0 END) as approved_requests,
                        SUM(CASE WHEN lr.status = 'pending' THEN 1 ELSE 0 END) as pending_requests,
                        SUM(CASE WHEN lr.status = 'rejected' THEN 1 ELSE 0 END) as rejected_requests
                    FROM leave_balance lb
                    JOIN leave_types lt ON lb.leave_type_id = lt.id
                    LEFT JOIN leave_requests lr ON lb.user_id = lr.user_id 
                        AND lb.leave_type_id = lr.leave_type_id 
                        AND YEAR(lr.start_date) = lb.year
                    WHERE lb.user_id = :user_id AND lb.year = :year
                    GROUP BY lb.id, lt.name
                    ORDER BY lt.name";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':user_id' => $userId,
                ':year' => $year
            ]);
            
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new Exception("Error fetching leave statistics: " . $e->getMessage());
        }
    }
    
    /**
     * Get recent leave requests
     */
    public function getRecentRequests($limit = 10) {
        try {
            $sql = "SELECT lr.*, lt.name as leave_type_name,
                           CONCAT(u.first_name, ' ', u.last_name) as employee_name,
                           u.department
                    FROM leave_requests lr
                    JOIN leave_types lt ON lr.leave_type_id = lt.id
                    JOIN users u ON lr.user_id = u.id
                    ORDER BY lr.applied_at DESC
                    LIMIT :limit";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new Exception("Error fetching recent requests: " . $e->getMessage());
        }
    }
    
    /**
     * Delete leave request (only if pending)
     */
    public function delete($id, $userId) {
        try {
            $sql = "DELETE FROM leave_requests 
                    WHERE id = :id AND user_id = :user_id AND status = 'pending'";
            
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([
                ':id' => $id,
                ':user_id' => $userId
            ]);
        } catch (PDOException $e) {
            throw new Exception("Error deleting leave request: " . $e->getMessage());
        }
    }
    
    /**
     * Get approved leave requests for a specific period
     */
    public function getApprovedLeavesForPeriod($startDate, $endDate) {
        try {
            $sql = "SELECT lr.*, lt.name as leave_type_name,
                           CONCAT(u.first_name, ' ', u.last_name) as employee_name,
                           u.department
                    FROM leave_requests lr
                    JOIN leave_types lt ON lr.leave_type_id = lt.id
                    JOIN users u ON lr.user_id = u.id
                    WHERE lr.status = 'approved' 
                    AND lr.start_date >= :start_date 
                    AND lr.end_date <= :end_date
                    ORDER BY lr.start_date ASC";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':start_date' => $startDate,
                ':end_date' => $endDate
            ]);
            
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new Exception("Error fetching approved leaves for period: " . $e->getMessage());
        }
    }
}
?>

