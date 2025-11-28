<?php
/**
 * Pending Requests Page
 * Employee Leave Tracker CMS
 */

require_once '../../config/config.php';
require_once '../../includes/User.php';
require_once '../../includes/LeaveRequest.php';
require_once '../../includes/LeaveType.php';

// Require manager login
SessionManager::requireRole('manager');
$user = SessionManager::getCurrentUser();

$error = '';
$requests = [];

// Pagination settings
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = 15;
$offset = ($page - 1) * $limit;

try {
    $leaveRequestModel = new LeaveRequest();
    
    // Get all pending requests
    $allPendingRequests = $leaveRequestModel->getPendingRequests();
    
    // Calculate pagination
    $totalRequests = count($allPendingRequests);
    $totalPages = ceil($totalRequests / $limit);
    
    // Get requests for current page
    $requests = array_slice($allPendingRequests, $offset, $limit);
    
} catch (Exception $e) {
    $error = "Error loading pending requests: " . $e->getMessage();
    error_log($error);
}

// Handle quick actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $requestId = (int)($_POST['request_id'] ?? 0);
    $action = $_POST['action'];
    
    try {
        if ($action === 'approve') {
            if ($leaveRequestModel->updateStatus($requestId, 'approved', $user['id'], 'Approved via quick action')) {
                setFlashMessage('success', 'Leave request approved successfully.');
            } else {
                setFlashMessage('error', 'Failed to approve leave request.');
            }
        } elseif ($action === 'reject') {
            $comments = sanitizeInput($_POST['comments'] ?? 'Rejected via quick action');
            if ($leaveRequestModel->updateStatus($requestId, 'rejected', $user['id'], $comments)) {
                setFlashMessage('success', 'Leave request rejected successfully.');
            } else {
                setFlashMessage('error', 'Failed to reject leave request.');
            }
        }
        
        redirect('pages/manager/pending-requests.php');
    } catch (Exception $e) {
        $error = 'Failed to process request.';
        error_log("Request processing error: " . $e->getMessage());
    }
}

// Get flash message
$flash = getFlashMessage();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pending Requests - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
    <div class="dashboard">
        <!-- Sidebar -->
        <nav class="sidebar">
            <div class="sidebar-header">
                <h3><?php echo APP_NAME; ?></h3>
                <p>Manager Portal</p>
            </div>
            <ul class="sidebar-nav">
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="pending-requests.php" class="active">Pending Requests</a></li>
                <li><a href="all-requests.php">All Requests</a></li>
                <li><a href="team-overview.php">Team Overview</a></li>
                <li><a href="reports.php">Reports</a></li>
                <li><a href="../employee/profile.php">My Profile</a></li>
                <li><a href="../auth/logout.php">Logout</a></li>
            </ul>
        </nav>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Top Bar -->
            <div class="topbar">
                <h2>Pending Leave Requests</h2>
                <div class="user-info">
                    <strong><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></strong>
                </div>
            </div>

            <!-- Content Area -->
            <div class="content-area">
                <?php if (isset($flash)): ?>
                    <div class="alert alert-<?php echo $flash['type']; ?>">
                        <?php echo htmlspecialchars($flash['message']); ?>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <!-- Summary Card -->
                <div class="card">
                    <div class="card-body">
                        <div class="summary-stats">
                            <div class="summary-item">
                                <div class="summary-number"><?php echo $totalRequests; ?></div>
                                <div class="summary-label">Pending Requests</div>
                            </div>
                            <div class="summary-item">
                                <div class="summary-number"><?php echo count(array_unique(array_column($allPendingRequests, 'user_id'))); ?></div>
                                <div class="summary-label">Employees</div>
                            </div>
                            <div class="summary-item">
                                <div class="summary-number"><?php echo array_sum(array_column($allPendingRequests, 'total_days')); ?></div>
                                <div class="summary-label">Total Days</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Pending Requests Table -->
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title">
                            Requests Awaiting Review
                            <?php if ($totalRequests > 0): ?>
                                <span class="badge badge-warning"><?php echo $totalRequests; ?></span>
                            <?php endif; ?>
                        </h4>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($requests)): ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Employee</th>
                                            <th>Leave Type</th>
                                            <th>Start Date</th>
                                            <th>End Date</th>
                                            <th>Days</th>
                                            <th>Applied On</th>
                                            <th>Reason</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($requests as $request): ?>
                                            <tr>
                                                <td>
                                                    <div class="employee-info">
                                                        <strong><?php echo htmlspecialchars($request['employee_name']); ?></strong>
                                                        <br><small class="text-muted"><?php echo htmlspecialchars($request['department']); ?></small>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="leave-type-badge">
                                                        <?php echo htmlspecialchars($request['leave_type_name']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo formatDate($request['start_date']); ?></td>
                                                <td><?php echo formatDate($request['end_date']); ?></td>
                                                <td>
                                                    <span class="badge badge-info">
                                                        <?php echo $request['total_days']; ?> day<?php echo $request['total_days'] > 1 ? 's' : ''; ?>
                                                    </span>
                                                </td>
                                                <td><?php echo formatDate($request['applied_at'], 'M j, Y'); ?></td>
                                                <td>
                                                    <div class="reason-preview" title="<?php echo htmlspecialchars($request['reason']); ?>">
                                                        <?php echo htmlspecialchars(substr($request['reason'], 0, 50)); ?>
                                                        <?php if (strlen($request['reason']) > 50): ?>...<?php endif; ?>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="action-buttons">
                                                        <a href="review-request.php?id=<?php echo $request['id']; ?>" 
                                                           class="btn btn-sm btn-primary">Review</a>
                                                        
                                                        <form method="POST" style="display: inline;" 
                                                              onsubmit="return confirm('Are you sure you want to approve this request?');">
                                                            <input type="hidden" name="action" value="approve">
                                                            <input type="hidden" name="request_id" value="<?php echo $request['id']; ?>">
                                                            <button type="submit" class="btn btn-sm btn-success">Quick Approve</button>
                                                        </form>
                                                        
                                                        <button type="button" class="btn btn-sm btn-danger" 
                                                                onclick="showRejectModal(<?php echo $request['id']; ?>, '<?php echo htmlspecialchars($request['employee_name']); ?>')">
                                                            Quick Reject
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>

                            <!-- Pagination -->
                            <?php if ($totalPages > 1): ?>
                                <div class="pagination-wrapper">
                                    <nav aria-label="Pending requests pagination">
                                        <ul class="pagination">
                                            <?php if ($page > 1): ?>
                                                <li class="page-item">
                                                    <a class="page-link" href="?page=<?php echo $page - 1; ?>">Previous</a>
                                                </li>
                                            <?php endif; ?>
                                            
                                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                                <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                                    <a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                                                </li>
                                            <?php endfor; ?>
                                            
                                            <?php if ($page < $totalPages): ?>
                                                <li class="page-item">
                                                    <a class="page-link" href="?page=<?php echo $page + 1; ?>">Next</a>
                                                </li>
                                            <?php endif; ?>
                                        </ul>
                                    </nav>
                                    
                                    <div class="pagination-info">
                                        Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $limit, $totalRequests); ?> 
                                        of <?php echo $totalRequests; ?> requests
                                    </div>
                                </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="empty-state">
                                <div class="empty-icon">✅</div>
                                <h4>No Pending Requests</h4>
                                <p class="text-muted">All leave requests have been reviewed. Great job!</p>
                                <a href="all-requests.php" class="btn btn-secondary">View All Requests</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Reject Modal -->
    <div id="rejectModal" class="modal" style="display: none;">
        <div class="modal-content">
            <div class="modal-header">
                <h4>Reject Leave Request</h4>
                <span class="close" onclick="closeRejectModal()">&times;</span>
            </div>
            <div class="modal-body">
                <form method="POST" id="rejectForm">
                    <input type="hidden" name="action" value="reject">
                    <input type="hidden" name="request_id" id="rejectRequestId">
                    
                    <p>Are you sure you want to reject the leave request for <strong id="rejectEmployeeName"></strong>?</p>
                    
                    <div class="form-group">
                        <label for="comments">Reason for Rejection *</label>
                        <textarea id="comments" name="comments" rows="4" required 
                                  placeholder="Please provide a reason for rejecting this request..."></textarea>
                    </div>
                    
                    <div class="modal-actions">
                        <button type="submit" class="btn btn-danger">Reject Request</button>
                        <button type="button" class="btn btn-secondary" onclick="closeRejectModal()">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function showRejectModal(requestId, employeeName) {
            document.getElementById('rejectRequestId').value = requestId;
            document.getElementById('rejectEmployeeName').textContent = employeeName;
            document.getElementById('comments').value = '';
            document.getElementById('rejectModal').style.display = 'block';
        }
        
        function closeRejectModal() {
            document.getElementById('rejectModal').style.display = 'none';
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('rejectModal');
            if (event.target === modal) {
                closeRejectModal();
            }
        }
    </script>

    <style>
        .summary-stats {
            display: flex;
            justify-content: space-around;
            text-align: center;
        }
        
        .summary-item {
            flex: 1;
        }
        
        .summary-number {
            font-size: 2rem;
            font-weight: 700;
            color: #007bff;
            margin-bottom: 0.5rem;
        }
        
        .summary-label {
            color: #6c757d;
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .employee-info {
            min-width: 150px;
        }
        
        .leave-type-badge {
            display: inline-block;
            padding: 0.25rem 0.5rem;
            background-color: #e3f2fd;
            color: #1976d2;
            border-radius: 4px;
            font-size: 0.875rem;
            font-weight: 500;
        }
        
        .reason-preview {
            max-width: 200px;
            cursor: help;
        }
        
        .action-buttons {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
            min-width: 120px;
        }
        
        .pagination-wrapper {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 1.5rem;
            flex-wrap: wrap;
            gap: 1rem;
        }
        
        .pagination {
            display: flex;
            list-style: none;
            margin: 0;
            padding: 0;
            gap: 0.25rem;
        }
        
        .page-item {
            display: block;
        }
        
        .page-link {
            display: block;
            padding: 0.5rem 0.75rem;
            color: #007bff;
            text-decoration: none;
            border: 1px solid #dee2e6;
            border-radius: 0.375rem;
            transition: all 0.2s ease;
        }
        
        .page-link:hover {
            background-color: #e9ecef;
            border-color: #adb5bd;
        }
        
        .page-item.active .page-link {
            background-color: #007bff;
            color: white;
            border-color: #007bff;
        }
        
        .pagination-info {
            color: #6c757d;
            font-size: 0.875rem;
        }
        
        .empty-state {
            text-align: center;
            padding: 3rem 1rem;
        }
        
        .empty-icon {
            font-size: 4rem;
            margin-bottom: 1rem;
        }
        
        .empty-state h4 {
            margin-bottom: 0.5rem;
            color: #495057;
        }
        
        .empty-state p {
            margin-bottom: 1.5rem;
        }
        
        /* Modal Styles */
        .modal {
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            animation: fadeIn 0.3s ease;
        }
        
        .modal-content {
            background-color: white;
            margin: 10% auto;
            padding: 0;
            border-radius: 8px;
            width: 90%;
            max-width: 500px;
            animation: slideIn 0.3s ease;
        }
        
        .modal-header {
            padding: 1.5rem;
            border-bottom: 1px solid #dee2e6;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .modal-header h4 {
            margin: 0;
        }
        
        .close {
            font-size: 1.5rem;
            font-weight: bold;
            cursor: pointer;
            color: #adb5bd;
            transition: color 0.2s ease;
        }
        
        .close:hover {
            color: #495057;
        }
        
        .modal-body {
            padding: 1.5rem;
        }
        
        .modal-actions {
            display: flex;
            gap: 1rem;
            margin-top: 1.5rem;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        @keyframes slideIn {
            from { transform: translateY(-50px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        
        @media (max-width: 768px) {
            .summary-stats {
                flex-direction: column;
                gap: 1rem;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .pagination-wrapper {
                flex-direction: column;
                text-align: center;
            }
            
            .modal-content {
                margin: 5% auto;
                width: 95%;
            }
            
            .modal-actions {
                flex-direction: column;
            }
        }
    </style>
</body>
</html>

