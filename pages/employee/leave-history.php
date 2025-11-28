<?php
/**
 * Leave History Page
 * Employee Leave Tracker CMS
 */

require_once '../../config/config.php';
require_once '../../includes/User.php';
require_once '../../includes/LeaveRequest.php';
require_once '../../includes/LeaveType.php';

// Require employee login
SessionManager::requireLogin();
$user = SessionManager::getCurrentUser();

// Redirect managers to their dashboard
if ($user['role'] === 'manager') {
    redirect('pages/manager/dashboard.php');
}

$error = '';
$requests = [];

// Pagination settings
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Filter settings
$statusFilter = isset($_GET['status']) ? sanitizeInput($_GET['status']) : '';
$yearFilter = isset($_GET['year']) ? (int)$_GET['year'] : date('Y');

try {
    $leaveRequestModel = new LeaveRequest();
    
    // Get user's leave requests with pagination
    $allRequests = $leaveRequestModel->getByUserId($user['id']);
    
    // Apply filters
    $filteredRequests = array_filter($allRequests, function($request) use ($statusFilter, $yearFilter) {
        $matchesStatus = empty($statusFilter) || $request['status'] === $statusFilter;
        $matchesYear = date('Y', strtotime($request['start_date'])) == $yearFilter;
        return $matchesStatus && $matchesYear;
    });
    
    // Calculate pagination
    $totalRequests = count($filteredRequests);
    $totalPages = ceil($totalRequests / $limit);
    
    // Get requests for current page
    $requests = array_slice($filteredRequests, $offset, $limit);
    
    // Get available years for filter
    $years = [];
    foreach ($allRequests as $request) {
        $year = date('Y', strtotime($request['start_date']));
        if (!in_array($year, $years)) {
            $years[] = $year;
        }
    }
    sort($years, SORT_NUMERIC);
    
} catch (Exception $e) {
    $error = "Error loading leave history: " . $e->getMessage();
    error_log($error);
}

// Handle delete request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $requestId = (int)($_POST['request_id'] ?? 0);
    
    try {
        if ($leaveRequestModel->delete($requestId, $user['id'])) {
            setFlashMessage('success', 'Leave request deleted successfully.');
        } else {
            setFlashMessage('error', 'Failed to delete leave request. Only pending requests can be deleted.');
        }
        redirect('pages/employee/leave-history.php');
    } catch (Exception $e) {
        $error = 'Failed to delete leave request.';
        error_log("Delete error: " . $e->getMessage());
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
    <title>Leave History - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
    <div class="dashboard">
        <!-- Sidebar -->
        <nav class="sidebar">
            <div class="sidebar-header">
                <h3><?php echo APP_NAME; ?></h3>
                <p>Employee Portal</p>
            </div>
            <ul class="sidebar-nav">
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="apply-leave.php">Apply for Leave</a></li>
                <li><a href="leave-history.php" class="active">Leave History</a></li>
                <li><a href="profile.php">My Profile</a></li>
                <li><a href="../auth/logout.php">Logout</a></li>
            </ul>
        </nav>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Top Bar -->
            <div class="topbar">
                <h2>Leave History</h2>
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

                <!-- Filters -->
                <div class="card">
                    <div class="card-body">
                        <form method="GET" class="filter-form">
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="status">Status</label>
                                    <select id="status" name="status">
                                        <option value="">All Statuses</option>
                                        <option value="pending" <?php echo $statusFilter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                        <option value="approved" <?php echo $statusFilter === 'approved' ? 'selected' : ''; ?>>Approved</option>
                                        <option value="rejected" <?php echo $statusFilter === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label for="year">Year</label>
                                    <select id="year" name="year">
                                        <?php foreach ($years as $year): ?>
                                            <option value="<?php echo $year; ?>" <?php echo $yearFilter == $year ? 'selected' : ''; ?>>
                                                <?php echo $year; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label>&nbsp;</label>
                                    <button type="submit" class="btn btn-primary">Filter</button>
                                    <a href="leave-history.php" class="btn btn-secondary">Clear</a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Leave Requests Table -->
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title">
                            Your Leave Requests 
                            <?php if ($statusFilter || $yearFilter != date('Y')): ?>
                                <small class="text-muted">
                                    (<?php echo $statusFilter ? ucfirst($statusFilter) . ' ' : ''; ?>
                                    <?php echo $yearFilter; ?>)
                                </small>
                            <?php endif; ?>
                        </h4>
                        <a href="apply-leave.php" class="btn btn-primary btn-sm">Apply for Leave</a>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($requests)): ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Leave Type</th>
                                            <th>Start Date</th>
                                            <th>End Date</th>
                                            <th>Days</th>
                                            <th>Status</th>
                                            <th>Applied On</th>
                                            <th>Manager</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($requests as $request): ?>
                                            <tr>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($request['leave_type_name']); ?></strong>
                                                </td>
                                                <td><?php echo formatDate($request['start_date']); ?></td>
                                                <td><?php echo formatDate($request['end_date']); ?></td>
                                                <td>
                                                    <span class="badge badge-info">
                                                        <?php echo $request['total_days']; ?> day<?php echo $request['total_days'] > 1 ? 's' : ''; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="badge <?php echo getStatusBadgeClass($request['status']); ?>">
                                                        <?php echo ucfirst($request['status']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo formatDate($request['applied_at'], 'M j, Y g:i A'); ?></td>
                                                <td>
                                                    <?php if ($request['manager_name']): ?>
                                                        <?php echo htmlspecialchars($request['manager_name']); ?>
                                                    <?php else: ?>
                                                        <span class="text-muted">Not assigned</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div class="action-buttons">
                                                        <button type="button" class="btn btn-sm btn-info" 
                                                                onclick="viewDetails(<?php echo htmlspecialchars(json_encode($request)); ?>)">
                                                            View
                                                        </button>
                                                        
                                                        <?php if ($request['status'] === 'pending'): ?>
                                                            <form method="POST" style="display: inline;" 
                                                                  onsubmit="return confirm('Are you sure you want to delete this leave request?');">
                                                                <input type="hidden" name="action" value="delete">
                                                                <input type="hidden" name="request_id" value="<?php echo $request['id']; ?>">
                                                                <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                                            </form>
                                                        <?php endif; ?>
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
                                    <nav aria-label="Leave history pagination">
                                        <ul class="pagination">
                                            <?php if ($page > 1): ?>
                                                <li class="page-item">
                                                    <a class="page-link" href="?page=<?php echo $page - 1; ?>&status=<?php echo $statusFilter; ?>&year=<?php echo $yearFilter; ?>">
                                                        Previous
                                                    </a>
                                                </li>
                                            <?php endif; ?>
                                            
                                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                                <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                                    <a class="page-link" href="?page=<?php echo $i; ?>&status=<?php echo $statusFilter; ?>&year=<?php echo $yearFilter; ?>">
                                                        <?php echo $i; ?>
                                                    </a>
                                                </li>
                                            <?php endfor; ?>
                                            
                                            <?php if ($page < $totalPages): ?>
                                                <li class="page-item">
                                                    <a class="page-link" href="?page=<?php echo $page + 1; ?>&status=<?php echo $statusFilter; ?>&year=<?php echo $yearFilter; ?>">
                                                        Next
                                                    </a>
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
                                <div class="empty-icon">📋</div>
                                <h4>No Leave Requests Found</h4>
                                <p class="text-muted">
                                    <?php if ($statusFilter || $yearFilter != date('Y')): ?>
                                        No leave requests match your current filters.
                                    <?php else: ?>
                                        You haven't submitted any leave requests yet.
                                    <?php endif; ?>
                                </p>
                                <a href="apply-leave.php" class="btn btn-primary">Apply for Leave</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Request Details Modal -->
    <div id="detailsModal" class="modal" style="display: none;">
        <div class="modal-content">
            <div class="modal-header">
                <h4>Leave Request Details</h4>
                <span class="close" onclick="closeModal()">&times;</span>
            </div>
            <div class="modal-body" id="modalBody">
                <!-- Content will be populated by JavaScript -->
            </div>
        </div>
    </div>

    <script>
        function viewDetails(request) {
            const modal = document.getElementById('detailsModal');
            const modalBody = document.getElementById('modalBody');
            
            const statusClass = getStatusBadgeClass(request.status);
            
            modalBody.innerHTML = `
                <div class="request-details">
                    <div class="detail-row">
                        <strong>Leave Type:</strong>
                        <span>${request.leave_type_name}</span>
                    </div>
                    <div class="detail-row">
                        <strong>Duration:</strong>
                        <span>${formatDate(request.start_date)} to ${formatDate(request.end_date)}</span>
                    </div>
                    <div class="detail-row">
                        <strong>Total Days:</strong>
                        <span>${request.total_days} day${request.total_days > 1 ? 's' : ''}</span>
                    </div>
                    <div class="detail-row">
                        <strong>Status:</strong>
                        <span class="badge ${statusClass}">${request.status.charAt(0).toUpperCase() + request.status.slice(1)}</span>
                    </div>
                    <div class="detail-row">
                        <strong>Applied On:</strong>
                        <span>${formatDateTime(request.applied_at)}</span>
                    </div>
                    ${request.manager_name ? `
                        <div class="detail-row">
                            <strong>Reviewed By:</strong>
                            <span>${request.manager_name}</span>
                        </div>
                    ` : ''}
                    ${request.reviewed_at ? `
                        <div class="detail-row">
                            <strong>Reviewed On:</strong>
                            <span>${formatDateTime(request.reviewed_at)}</span>
                        </div>
                    ` : ''}
                    <div class="detail-row">
                        <strong>Reason:</strong>
                        <div class="reason-text">${request.reason}</div>
                    </div>
                    ${request.manager_comments ? `
                        <div class="detail-row">
                            <strong>Manager Comments:</strong>
                            <div class="comments-text">${request.manager_comments}</div>
                        </div>
                    ` : ''}
                </div>
            `;
            
            modal.style.display = 'block';
        }
        
        function closeModal() {
            document.getElementById('detailsModal').style.display = 'none';
        }
        
        function getStatusBadgeClass(status) {
            switch (status) {
                case 'approved': return 'badge-success';
                case 'rejected': return 'badge-danger';
                case 'pending':
                default: return 'badge-warning';
            }
        }
        
        function formatDate(dateString) {
            const date = new Date(dateString);
            return date.toLocaleDateString('en-US', { 
                year: 'numeric', 
                month: 'short', 
                day: 'numeric' 
            });
        }
        
        function formatDateTime(dateString) {
            const date = new Date(dateString);
            return date.toLocaleDateString('en-US', { 
                year: 'numeric', 
                month: 'short', 
                day: 'numeric',
                hour: 'numeric',
                minute: '2-digit',
                hour12: true
            });
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('detailsModal');
            if (event.target === modal) {
                closeModal();
            }
        }
    </script>

    <style>
        .filter-form .form-row {
            align-items: end;
            gap: 1rem;
        }
        
        .action-buttons {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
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
            margin: 5% auto;
            padding: 0;
            border-radius: 8px;
            width: 90%;
            max-width: 600px;
            max-height: 80vh;
            overflow-y: auto;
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
        
        .request-details {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        
        .detail-row {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }
        
        .detail-row strong {
            color: #495057;
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .reason-text,
        .comments-text {
            background-color: #f8f9fa;
            padding: 1rem;
            border-radius: 6px;
            border-left: 4px solid #007bff;
            white-space: pre-wrap;
            line-height: 1.6;
        }
        
        .comments-text {
            border-left-color: #28a745;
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
            .filter-form .form-row {
                flex-direction: column;
                align-items: stretch;
            }
            
            .pagination-wrapper {
                flex-direction: column;
                text-align: center;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .modal-content {
                margin: 10% auto;
                width: 95%;
            }
            
            .detail-row {
                flex-direction: column;
            }
        }
    </style>
</body>
</html>

