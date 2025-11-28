<?php
/**
 * Review Request Page
 * Employee Leave Tracker CMS
 */

require_once '../../config/config.php';
require_once '../../includes/User.php';
require_once '../../includes/LeaveRequest.php';
require_once '../../includes/LeaveType.php';
require_once '../../includes/LeaveBalance.php';

// Require manager login
SessionManager::requireRole('manager');
$user = SessionManager::getCurrentUser();

$error = '';
$success = '';
$request = null;
$employeeBalance = [];

// Get request ID
$requestId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$requestId) {
    setFlashMessage('error', 'Invalid request ID.');
    redirect('pages/manager/pending-requests.php');
}

try {
    $leaveRequestModel = new LeaveRequest();
    $request = $leaveRequestModel->getById($requestId);
    
    if (!$request) {
        setFlashMessage('error', 'Leave request not found.');
        redirect('pages/manager/pending-requests.php');
    }
    
    // Get employee's leave balance
    $leaveBalance = new LeaveBalance();
    $employeeBalance = $leaveBalance->getUserBalance($request['user_id']);
    
    // Get employee's other requests for context
    $employeeRequests = $leaveRequestModel->getByUserId($request['user_id'], 5);
    
} catch (Exception $e) {
    $error = "Error loading request details: " . $e->getMessage();
    error_log($error);
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $comments = sanitizeInput($_POST['comments'] ?? '');
    
    if ($action === 'approve' || $action === 'reject') {
        // Validation
        if ($action === 'reject' && empty($comments)) {
            $error = 'Please provide a reason for rejecting this request.';
        } else {
            try {
                $status = $action === 'approve' ? 'approved' : 'rejected';
                
                if ($leaveRequestModel->updateStatus($requestId, $status, $user['id'], $comments)) {
                    $message = $action === 'approve' ? 'Leave request approved successfully.' : 'Leave request rejected successfully.';
                    setFlashMessage('success', $message);
                    redirect('pages/manager/pending-requests.php');
                } else {
                    $error = 'Failed to update request status. Please try again.';
                }
            } catch (Exception $e) {
                $error = 'Failed to update request status. Please try again.';
                error_log("Status update error: " . $e->getMessage());
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Review Request - <?php echo APP_NAME; ?></title>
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
                <li><a href="pending-requests.php">Pending Requests</a></li>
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
                <h2>Review Leave Request</h2>
                <div class="user-info">
                    <a href="pending-requests.php" class="btn btn-secondary btn-sm">← Back to Pending</a>
                </div>
            </div>

            <!-- Content Area -->
            <div class="content-area">
                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <?php echo htmlspecialchars($success); ?>
                    </div>
                <?php endif; ?>

                <?php if ($request): ?>
                    <div class="row">
                        <!-- Request Details -->
                        <div class="col">
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="card-title">Leave Request Details</h4>
                                    <span class="badge <?php echo getStatusBadgeClass($request['status']); ?>">
                                        <?php echo ucfirst($request['status']); ?>
                                    </span>
                                </div>
                                <div class="card-body">
                                    <div class="request-details">
                                        <div class="detail-section">
                                            <h5>Employee Information</h5>
                                            <div class="detail-grid">
                                                <div class="detail-item">
                                                    <strong>Name:</strong>
                                                    <span><?php echo htmlspecialchars($request['employee_name']); ?></span>
                                                </div>
                                                <div class="detail-item">
                                                    <strong>Department:</strong>
                                                    <span><?php echo htmlspecialchars($request['department']); ?></span>
                                                </div>
                                                <div class="detail-item">
                                                    <strong>Email:</strong>
                                                    <span><?php echo htmlspecialchars($request['email']); ?></span>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="detail-section">
                                            <h5>Leave Details</h5>
                                            <div class="detail-grid">
                                                <div class="detail-item">
                                                    <strong>Leave Type:</strong>
                                                    <span class="leave-type-badge"><?php echo htmlspecialchars($request['leave_type_name']); ?></span>
                                                </div>
                                                <div class="detail-item">
                                                    <strong>Start Date:</strong>
                                                    <span><?php echo formatDate($request['start_date'], 'l, F j, Y'); ?></span>
                                                </div>
                                                <div class="detail-item">
                                                    <strong>End Date:</strong>
                                                    <span><?php echo formatDate($request['end_date'], 'l, F j, Y'); ?></span>
                                                </div>
                                                <div class="detail-item">
                                                    <strong>Total Days:</strong>
                                                    <span class="badge badge-info"><?php echo $request['total_days']; ?> day<?php echo $request['total_days'] > 1 ? 's' : ''; ?></span>
                                                </div>
                                                <div class="detail-item">
                                                    <strong>Applied On:</strong>
                                                    <span><?php echo formatDate($request['applied_at'], 'F j, Y g:i A'); ?></span>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="detail-section">
                                            <h5>Reason for Leave</h5>
                                            <div class="reason-box">
                                                <?php echo nl2br(htmlspecialchars($request['reason'])); ?>
                                            </div>
                                        </div>

                                        <?php if ($request['status'] !== 'pending'): ?>
                                            <div class="detail-section">
                                                <h5>Review Information</h5>
                                                <div class="detail-grid">
                                                    <div class="detail-item">
                                                        <strong>Reviewed By:</strong>
                                                        <span><?php echo htmlspecialchars($request['manager_name'] ?: 'Unknown'); ?></span>
                                                    </div>
                                                    <div class="detail-item">
                                                        <strong>Reviewed On:</strong>
                                                        <span><?php echo $request['reviewed_at'] ? formatDate($request['reviewed_at'], 'F j, Y g:i A') : 'Not reviewed'; ?></span>
                                                    </div>
                                                </div>
                                                <?php if ($request['manager_comments']): ?>
                                                    <div class="comments-box">
                                                        <strong>Manager Comments:</strong>
                                                        <div class="comments-text">
                                                            <?php echo nl2br(htmlspecialchars($request['manager_comments'])); ?>
                                                        </div>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <!-- Review Actions -->
                            <?php if ($request['status'] === 'pending'): ?>
                                <div class="card">
                                    <div class="card-header">
                                        <h4 class="card-title">Review Actions</h4>
                                    </div>
                                    <div class="card-body">
                                        <form method="POST" id="reviewForm">
                                            <div class="form-group">
                                                <label for="comments">Comments (Optional for approval, required for rejection)</label>
                                                <textarea id="comments" name="comments" rows="4" 
                                                          placeholder="Add your comments about this leave request..."></textarea>
                                            </div>

                                            <div class="review-actions">
                                                <button type="submit" name="action" value="approve" 
                                                        class="btn btn-success btn-lg"
                                                        onclick="return confirm('Are you sure you want to approve this leave request?')">
                                                    ✓ Approve Request
                                                </button>
                                                
                                                <button type="submit" name="action" value="reject" 
                                                        class="btn btn-danger btn-lg"
                                                        onclick="return validateReject()">
                                                    ✗ Reject Request
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Employee Context -->
                        <div class="col">
                            <!-- Leave Balance -->
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="card-title">Employee Leave Balance</h4>
                                </div>
                                <div class="card-body">
                                    <?php if (!empty($employeeBalance)): ?>
                                        <div class="balance-list">
                                            <?php foreach ($employeeBalance as $balance): ?>
                                                <div class="balance-item <?php echo $balance['leave_type_id'] == $request['leave_type_id'] ? 'highlighted' : ''; ?>">
                                                    <div class="balance-header">
                                                        <strong><?php echo htmlspecialchars($balance['leave_type_name']); ?></strong>
                                                        <span class="badge <?php echo $balance['remaining_days'] > 0 ? 'badge-success' : 'badge-warning'; ?>">
                                                            <?php echo $balance['remaining_days']; ?> days left
                                                        </span>
                                                    </div>
                                                    <div class="balance-details">
                                                        <small>
                                                            Used: <?php echo $balance['used_days']; ?> / 
                                                            Allocated: <?php echo $balance['allocated_days']; ?>
                                                        </small>
                                                    </div>
                                                    <div class="progress-bar">
                                                        <div class="progress-fill" 
                                                             style="width: <?php echo $balance['allocated_days'] > 0 ? ($balance['used_days'] / $balance['allocated_days']) * 100 : 0; ?>%">
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php else: ?>
                                        <p class="text-muted">No leave balance data available.</p>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Recent Requests -->
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="card-title">Employee's Recent Requests</h4>
                                </div>
                                <div class="card-body">
                                    <?php if (!empty($employeeRequests)): ?>
                                        <div class="recent-requests">
                                            <?php foreach ($employeeRequests as $empRequest): ?>
                                                <div class="request-item <?php echo $empRequest['id'] == $requestId ? 'current' : ''; ?>">
                                                    <div class="request-header">
                                                        <span class="leave-type"><?php echo htmlspecialchars($empRequest['leave_type_name']); ?></span>
                                                        <span class="badge <?php echo getStatusBadgeClass($empRequest['status']); ?>">
                                                            <?php echo ucfirst($empRequest['status']); ?>
                                                        </span>
                                                    </div>
                                                    <div class="request-dates">
                                                        <?php echo formatDate($empRequest['start_date'], 'M j'); ?> - 
                                                        <?php echo formatDate($empRequest['end_date'], 'M j, Y'); ?>
                                                        (<?php echo $empRequest['total_days']; ?> days)
                                                    </div>
                                                    <?php if ($empRequest['id'] == $requestId): ?>
                                                        <small class="text-primary">← Current Request</small>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php else: ?>
                                        <p class="text-muted">No recent requests found.</p>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Guidelines -->
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="card-title">Review Guidelines</h4>
                                </div>
                                <div class="card-body">
                                    <ul class="guidelines-list">
                                        <li>Check employee's leave balance before approving</li>
                                        <li>Consider business needs and team coverage</li>
                                        <li>Verify dates don't conflict with critical projects</li>
                                        <li>Provide clear comments for rejections</li>
                                        <li>Be consistent with leave policies</li>
                                        <li>Consider employee's request history</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        function validateReject() {
            const comments = document.getElementById('comments').value.trim();
            if (!comments) {
                alert('Please provide a reason for rejecting this request.');
                document.getElementById('comments').focus();
                return false;
            }
            return confirm('Are you sure you want to reject this leave request?');
        }
    </script>

    <style>
        .request-details {
            display: flex;
            flex-direction: column;
            gap: 2rem;
        }
        
        .detail-section h5 {
            color: #495057;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #e9ecef;
        }
        
        .detail-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1rem;
        }
        
        .detail-item {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }
        
        .detail-item strong {
            color: #6c757d;
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .leave-type-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            background-color: #e3f2fd;
            color: #1976d2;
            border-radius: 20px;
            font-size: 0.875rem;
            font-weight: 500;
        }
        
        .reason-box {
            background-color: #f8f9fa;
            padding: 1.5rem;
            border-radius: 8px;
            border-left: 4px solid #007bff;
            line-height: 1.6;
            white-space: pre-wrap;
        }
        
        .comments-box {
            margin-top: 1rem;
        }
        
        .comments-text {
            background-color: #f8f9fa;
            padding: 1rem;
            border-radius: 6px;
            border-left: 4px solid #28a745;
            margin-top: 0.5rem;
            white-space: pre-wrap;
            line-height: 1.6;
        }
        
        .review-actions {
            display: flex;
            gap: 1rem;
            margin-top: 1.5rem;
        }
        
        .balance-item {
            padding: 1rem;
            margin-bottom: 1rem;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            transition: all 0.2s ease;
        }
        
        .balance-item.highlighted {
            background-color: #fff3cd;
            border-color: #ffc107;
        }
        
        .balance-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.5rem;
        }
        
        .balance-details {
            margin-bottom: 0.5rem;
        }
        
        .progress-bar {
            width: 100%;
            height: 6px;
            background-color: #e9ecef;
            border-radius: 3px;
            overflow: hidden;
        }
        
        .progress-fill {
            height: 100%;
            background-color: #007bff;
            transition: width 0.3s ease;
        }
        
        .recent-requests {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        
        .request-item {
            padding: 1rem;
            border: 1px solid #dee2e6;
            border-radius: 6px;
            transition: all 0.2s ease;
        }
        
        .request-item.current {
            background-color: #e3f2fd;
            border-color: #2196f3;
        }
        
        .request-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.5rem;
        }
        
        .leave-type {
            font-weight: 500;
        }
        
        .request-dates {
            color: #6c757d;
            font-size: 0.875rem;
        }
        
        .guidelines-list {
            list-style: none;
            padding: 0;
        }
        
        .guidelines-list li {
            padding: 0.5rem 0;
            border-bottom: 1px solid #f0f0f0;
            position: relative;
            padding-left: 1.5rem;
        }
        
        .guidelines-list li:before {
            content: "•";
            position: absolute;
            left: 0;
            color: #007bff;
            font-weight: bold;
        }
        
        @media (max-width: 768px) {
            .detail-grid {
                grid-template-columns: 1fr;
            }
            
            .review-actions {
                flex-direction: column;
            }
            
            .request-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.5rem;
            }
        }
    </style>
</body>
</html>

