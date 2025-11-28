<?php
/**
 * All Requests Page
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
$limit = 20;
$offset = ($page - 1) * $limit;

// Filter settings
$statusFilter = isset($_GET['status']) ? sanitizeInput($_GET['status']) : '';
$employeeFilter = isset($_GET['employee']) ? sanitizeInput($_GET['employee']) : '';
$leaveTypeFilter = isset($_GET['leave_type']) ? (int)$_GET['leave_type'] : 0;
$dateFromFilter = isset($_GET['date_from']) ? sanitizeInput($_GET['date_from']) : '';
$dateToFilter = isset($_GET['date_to']) ? sanitizeInput($_GET['date_to']) : '';

try {
    $leaveRequestModel = new LeaveRequest();
    $userModel = new User();
    $leaveTypeModel = new LeaveType();
    
    // Get all requests
    $allRequests = $leaveRequestModel->getAll();
    
    // Get employees and leave types for filters
    $employees = $userModel->getAllEmployees();
    $leaveTypes = $leaveTypeModel->getAll();
    
    // Apply filters
    $filteredRequests = array_filter($allRequests, function($request) use ($statusFilter, $employeeFilter, $leaveTypeFilter, $dateFromFilter, $dateToFilter) {
        $matchesStatus = empty($statusFilter) || $request['status'] === $statusFilter;
        $matchesEmployee = empty($employeeFilter) || stripos($request['employee_name'], $employeeFilter) !== false;
        $matchesLeaveType = empty($leaveTypeFilter) || $request['leave_type_id'] == $leaveTypeFilter;
        
        $matchesDateFrom = true;
        $matchesDateTo = true;
        
        if (!empty($dateFromFilter)) {
            $matchesDateFrom = $request['start_date'] >= $dateFromFilter;
        }
        
        if (!empty($dateToFilter)) {
            $matchesDateTo = $request['start_date'] <= $dateToFilter;
        }
        
        return $matchesStatus && $matchesEmployee && $matchesLeaveType && $matchesDateFrom && $matchesDateTo;
    });
    
    // Calculate pagination
    $totalRequests = count($filteredRequests);
    $totalPages = ceil($totalRequests / $limit);
    
    // Get requests for current page
    $requests = array_slice($filteredRequests, $offset, $limit);
    
    // Calculate statistics
    $stats = [
        'total' => count($allRequests),
        'pending' => count(array_filter($allRequests, fn($r) => $r['status'] === 'pending')),
        'approved' => count(array_filter($allRequests, fn($r) => $r['status'] === 'approved')),
        'rejected' => count(array_filter($allRequests, fn($r) => $r['status'] === 'rejected')),
        'filtered' => $totalRequests
    ];
    
} catch (Exception $e) {
    $error = "Error loading requests: " . $e->getMessage();
    error_log($error);
}

// Get flash message
$flash = getFlashMessage();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Requests - <?php echo APP_NAME; ?></title>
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
                <li><a href="all-requests.php" class="active">All Requests</a></li>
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
                <h2>All Leave Requests</h2>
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

                <!-- Statistics -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-number text-info"><?php echo $stats['total']; ?></div>
                        <div class="stat-label">Total Requests</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number text-warning"><?php echo $stats['pending']; ?></div>
                        <div class="stat-label">Pending</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number text-success"><?php echo $stats['approved']; ?></div>
                        <div class="stat-label">Approved</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number text-danger"><?php echo $stats['rejected']; ?></div>
                        <div class="stat-label">Rejected</div>
                    </div>
                </div>

                <!-- Filters -->
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title">Filter Requests</h4>
                        <div class="filter-info">
                            <?php if ($stats['filtered'] != $stats['total']): ?>
                                Showing <?php echo $stats['filtered']; ?> of <?php echo $stats['total']; ?> requests
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="card-body">
                        <form method="GET" class="filter-form">
                            <div class="filter-row">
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
                                    <label for="employee">Employee</label>
                                    <input type="text" id="employee" name="employee" 
                                           value="<?php echo htmlspecialchars($employeeFilter); ?>" 
                                           placeholder="Search by name...">
                                </div>
                                
                                <div class="form-group">
                                    <label for="leave_type">Leave Type</label>
                                    <select id="leave_type" name="leave_type">
                                        <option value="">All Types</option>
                                        <?php foreach ($leaveTypes as $type): ?>
                                            <option value="<?php echo $type['id']; ?>" 
                                                    <?php echo $leaveTypeFilter == $type['id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($type['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="filter-row">
                                <div class="form-group">
                                    <label for="date_from">Start Date From</label>
                                    <input type="date" id="date_from" name="date_from" 
                                           value="<?php echo htmlspecialchars($dateFromFilter); ?>">
                                </div>
                                
                                <div class="form-group">
                                    <label for="date_to">Start Date To</label>
                                    <input type="date" id="date_to" name="date_to" 
                                           value="<?php echo htmlspecialchars($dateToFilter); ?>">
                                </div>
                                
                                <div class="form-group filter-actions">
                                    <label>&nbsp;</label>
                                    <div class="button-group">
                                        <button type="submit" class="btn btn-primary">Apply Filters</button>
                                        <a href="all-requests.php" class="btn btn-secondary">Clear</a>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Requests Table -->
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title">
                            Leave Requests
                            <?php if ($stats['filtered'] != $stats['total']): ?>
                                <span class="badge badge-info"><?php echo $stats['filtered']; ?> filtered</span>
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
                                            <th>Status</th>
                                            <th>Applied</th>
                                            <th>Reviewed By</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($requests as $request): ?>
                                            <tr class="request-row <?php echo $request['status']; ?>">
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
                                                        <?php echo $request['total_days']; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="badge <?php echo getStatusBadgeClass($request['status']); ?>">
                                                        <?php echo ucfirst($request['status']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="date-info">
                                                        <?php echo formatDate($request['applied_at'], 'M j, Y'); ?>
                                                        <br><small class="text-muted"><?php echo formatDate($request['applied_at'], 'g:i A'); ?></small>
                                                    </div>
                                                </td>
                                                <td>
                                                    <?php if ($request['manager_name']): ?>
                                                        <div class="manager-info">
                                                            <?php echo htmlspecialchars($request['manager_name']); ?>
                                                            <?php if ($request['reviewed_at']): ?>
                                                                <br><small class="text-muted"><?php echo formatDate($request['reviewed_at'], 'M j'); ?></small>
                                                            <?php endif; ?>
                                                        </div>
                                                    <?php else: ?>
                                                        <span class="text-muted">Not reviewed</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div class="action-buttons">
                                                        <?php if ($request['status'] === 'pending'): ?>
                                                            <a href="review-request.php?id=<?php echo $request['id']; ?>" 
                                                               class="btn btn-sm btn-primary">Review</a>
                                                        <?php else: ?>
                                                            <button type="button" class="btn btn-sm btn-info" 
                                                                    onclick="viewDetails(<?php echo htmlspecialchars(json_encode($request)); ?>)">
                                                                View
                                                            </button>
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
                                    <nav aria-label="All requests pagination">
                                        <ul class="pagination">
                                            <?php if ($page > 1): ?>
                                                <li class="page-item">
                                                    <a class="page-link" href="?page=<?php echo $page - 1; ?>&<?php echo http_build_query($_GET); ?>">
                                                        Previous
                                                    </a>
                                                </li>
                                            <?php endif; ?>
                                            
                                            <?php 
                                            $startPage = max(1, $page - 2);
                                            $endPage = min($totalPages, $page + 2);
                                            ?>
                                            
                                            <?php if ($startPage > 1): ?>
                                                <li class="page-item">
                                                    <a class="page-link" href="?page=1&<?php echo http_build_query($_GET); ?>">1</a>
                                                </li>
                                                <?php if ($startPage > 2): ?>
                                                    <li class="page-item disabled">
                                                        <span class="page-link">...</span>
                                                    </li>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                            
                                            <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
                                                <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                                    <a class="page-link" href="?page=<?php echo $i; ?>&<?php echo http_build_query($_GET); ?>">
                                                        <?php echo $i; ?>
                                                    </a>
                                                </li>
                                            <?php endfor; ?>
                                            
                                            <?php if ($endPage < $totalPages): ?>
                                                <?php if ($endPage < $totalPages - 1): ?>
                                                    <li class="page-item disabled">
                                                        <span class="page-link">...</span>
                                                    </li>
                                                <?php endif; ?>
                                                <li class="page-item">
                                                    <a class="page-link" href="?page=<?php echo $totalPages; ?>&<?php echo http_build_query($_GET); ?>">
                                                        <?php echo $totalPages; ?>
                                                    </a>
                                                </li>
                                            <?php endif; ?>
                                            
                                            <?php if ($page < $totalPages): ?>
                                                <li class="page-item">
                                                    <a class="page-link" href="?page=<?php echo $page + 1; ?>&<?php echo http_build_query($_GET); ?>">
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
                                <h4>No Requests Found</h4>
                                <p class="text-muted">
                                    <?php if ($statusFilter || $employeeFilter || $leaveTypeFilter || $dateFromFilter || $dateToFilter): ?>
                                        No requests match your current filters. Try adjusting your search criteria.
                                    <?php else: ?>
                                        No leave requests have been submitted yet.
                                    <?php endif; ?>
                                </p>
                                <?php if ($statusFilter || $employeeFilter || $leaveTypeFilter || $dateFromFilter || $dateToFilter): ?>
                                    <a href="all-requests.php" class="btn btn-secondary">Clear Filters</a>
                                <?php endif; ?>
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
                <h4>Request Details</h4>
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
                        <strong>Employee:</strong>
                        <span>${request.employee_name} (${request.department})</span>
                    </div>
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
        .filter-form {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        
        .filter-row {
            display: flex;
            gap: 1rem;
            align-items: end;
        }
        
        .filter-row .form-group {
            flex: 1;
        }
        
        .filter-actions {
            flex: none;
        }
        
        .button-group {
            display: flex;
            gap: 0.5rem;
        }
        
        .filter-info {
            color: #6c757d;
            font-size: 0.875rem;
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
        
        .date-info {
            min-width: 100px;
        }
        
        .manager-info {
            min-width: 120px;
        }
        
        .request-row.pending {
            background-color: rgba(255, 193, 7, 0.1);
        }
        
        .request-row.approved {
            background-color: rgba(40, 167, 69, 0.1);
        }
        
        .request-row.rejected {
            background-color: rgba(220, 53, 69, 0.1);
        }
        
        .action-buttons {
            display: flex;
            gap: 0.5rem;
            min-width: 80px;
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
        
        .page-item.disabled .page-link {
            color: #6c757d;
            pointer-events: none;
            background-color: #fff;
            border-color: #dee2e6;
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
            .filter-row {
                flex-direction: column;
                align-items: stretch;
            }
            
            .button-group {
                flex-direction: column;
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
        }
    </style>
</body>
</html>

