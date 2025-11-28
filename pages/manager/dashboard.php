<?php
/**
 * Manager Dashboard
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
$stats = [];

try {
    $leaveRequestModel = new LeaveRequest();
    $userModel = new User();
    
    // Get pending requests
    $pendingRequests = $leaveRequestModel->getPendingRequests(10);
    
    // Get recent requests
    $recentRequests = $leaveRequestModel->getRecentRequests(10);
    
    // Get all employees
    $employees = $userModel->getAllEmployees();
    
    // Calculate statistics
    $allRequests = $leaveRequestModel->getAll();
    
    $stats = [
        'total_employees' => count($employees),
        'pending_requests' => count($pendingRequests),
        'total_requests_this_month' => 0,
        'approved_this_month' => 0,
        'rejected_this_month' => 0
    ];
    
    // Calculate monthly stats
    $currentMonth = date('Y-m');
    foreach ($allRequests as $request) {
        $requestMonth = date('Y-m', strtotime($request['applied_at']));
        if ($requestMonth === $currentMonth) {
            $stats['total_requests_this_month']++;
            if ($request['status'] === 'approved') {
                $stats['approved_this_month']++;
            } elseif ($request['status'] === 'rejected') {
                $stats['rejected_this_month']++;
            }
        }
    }
    
    // Get department-wise statistics
    $departmentStats = [];
    foreach ($employees as $employee) {
        $dept = $employee['department'] ?: 'Unassigned';
        if (!isset($departmentStats[$dept])) {
            $departmentStats[$dept] = [
                'employees' => 0,
                'pending_requests' => 0,
                'approved_requests' => 0
            ];
        }
        $departmentStats[$dept]['employees']++;
    }
    
    // Count requests by department
    foreach ($allRequests as $request) {
        $dept = $request['department'] ?: 'Unassigned';
        if (isset($departmentStats[$dept])) {
            if ($request['status'] === 'pending') {
                $departmentStats[$dept]['pending_requests']++;
            } elseif ($request['status'] === 'approved') {
                $departmentStats[$dept]['approved_requests']++;
            }
        }
    }
    
} catch (Exception $e) {
    $error = "Error loading dashboard data: " . $e->getMessage();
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
    <title>Manager Dashboard - <?php echo APP_NAME; ?></title>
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
                <li><a href="dashboard.php" class="active">Dashboard</a></li>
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
                <h2>Manager Dashboard</h2>
                <div class="user-info">
                    Welcome, <strong><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></strong>
                    <span class="text-muted">(<?php echo htmlspecialchars($user['department']); ?>)</span>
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

                <!-- Stats Cards -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-number text-primary"><?php echo $stats['total_employees']; ?></div>
                        <div class="stat-label">Total Employees</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number text-warning"><?php echo $stats['pending_requests']; ?></div>
                        <div class="stat-label">Pending Requests</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number text-info"><?php echo $stats['total_requests_this_month']; ?></div>
                        <div class="stat-label">Requests This Month</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number text-success"><?php echo $stats['approved_this_month']; ?></div>
                        <div class="stat-label">Approved This Month</div>
                    </div>
                </div>

                <div class="row">
                    <!-- Pending Requests -->
                    <div class="col">
                        <div class="card">
                            <div class="card-header">
                                <h4 class="card-title">
                                    Pending Leave Requests
                                    <?php if ($stats['pending_requests'] > 0): ?>
                                        <span class="badge badge-warning"><?php echo $stats['pending_requests']; ?></span>
                                    <?php endif; ?>
                                </h4>
                                <a href="pending-requests.php" class="btn btn-primary btn-sm">View All</a>
                            </div>
                            <div class="card-body">
                                <?php if (!empty($pendingRequests)): ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Employee</th>
                                                    <th>Leave Type</th>
                                                    <th>Dates</th>
                                                    <th>Days</th>
                                                    <th>Applied</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach (array_slice($pendingRequests, 0, 5) as $request): ?>
                                                    <tr>
                                                        <td>
                                                            <strong><?php echo htmlspecialchars($request['employee_name']); ?></strong>
                                                            <br><small class="text-muted"><?php echo htmlspecialchars($request['department']); ?></small>
                                                        </td>
                                                        <td><?php echo htmlspecialchars($request['leave_type_name']); ?></td>
                                                        <td>
                                                            <?php echo formatDate($request['start_date'], 'M j'); ?> - 
                                                            <?php echo formatDate($request['end_date'], 'M j'); ?>
                                                        </td>
                                                        <td>
                                                            <span class="badge badge-info"><?php echo $request['total_days']; ?></span>
                                                        </td>
                                                        <td><?php echo formatDate($request['applied_at'], 'M j'); ?></td>
                                                        <td>
                                                            <div class="action-buttons">
                                                                <a href="review-request.php?id=<?php echo $request['id']; ?>" 
                                                                   class="btn btn-sm btn-primary">Review</a>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                    <?php if (count($pendingRequests) > 5): ?>
                                        <div class="text-center mt-3">
                                            <a href="pending-requests.php" class="btn btn-secondary btn-sm">
                                                View All <?php echo count($pendingRequests); ?> Pending Requests
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <div class="empty-state">
                                        <div class="empty-icon">✅</div>
                                        <h5>No Pending Requests</h5>
                                        <p class="text-muted">All leave requests have been reviewed.</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Activity -->
                    <div class="col">
                        <div class="card">
                            <div class="card-header">
                                <h4 class="card-title">Recent Activity</h4>
                                <a href="all-requests.php" class="btn btn-secondary btn-sm">View All</a>
                            </div>
                            <div class="card-body">
                                <?php if (!empty($recentRequests)): ?>
                                    <div class="activity-list">
                                        <?php foreach (array_slice($recentRequests, 0, 8) as $request): ?>
                                            <div class="activity-item">
                                                <div class="activity-content">
                                                    <strong><?php echo htmlspecialchars($request['employee_name']); ?></strong>
                                                    applied for <?php echo htmlspecialchars($request['leave_type_name']); ?>
                                                    <div class="activity-meta">
                                                        <span class="badge <?php echo getStatusBadgeClass($request['status']); ?>">
                                                            <?php echo ucfirst($request['status']); ?>
                                                        </span>
                                                        <small class="text-muted">
                                                            <?php echo formatDate($request['applied_at'], 'M j, g:i A'); ?>
                                                        </small>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <p class="text-muted text-center">No recent activity.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Department Overview -->
                <?php if (!empty($departmentStats)): ?>
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title">Department Overview</h4>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Department</th>
                                            <th>Employees</th>
                                            <th>Pending Requests</th>
                                            <th>Approved Requests</th>
                                            <th>Activity</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($departmentStats as $dept => $data): ?>
                                            <tr>
                                                <td><strong><?php echo htmlspecialchars($dept); ?></strong></td>
                                                <td><?php echo $data['employees']; ?></td>
                                                <td>
                                                    <?php if ($data['pending_requests'] > 0): ?>
                                                        <span class="badge badge-warning"><?php echo $data['pending_requests']; ?></span>
                                                    <?php else: ?>
                                                        <span class="text-muted">0</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($data['approved_requests'] > 0): ?>
                                                        <span class="badge badge-success"><?php echo $data['approved_requests']; ?></span>
                                                    <?php else: ?>
                                                        <span class="text-muted">0</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div class="activity-bar">
                                                        <div class="activity-fill" 
                                                             style="width: <?php echo $data['employees'] > 0 ? (($data['pending_requests'] + $data['approved_requests']) / $data['employees']) * 100 : 0; ?>%">
                                                        </div>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Quick Actions -->
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title">Quick Actions</h4>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col text-center">
                                <a href="pending-requests.php" class="btn btn-warning btn-lg">
                                    Review Requests
                                    <?php if ($stats['pending_requests'] > 0): ?>
                                        <span class="badge badge-light"><?php echo $stats['pending_requests']; ?></span>
                                    <?php endif; ?>
                                </a>
                                <p class="mt-2 text-muted">Review pending leave requests</p>
                            </div>
                            <div class="col text-center">
                                <a href="team-overview.php" class="btn btn-info btn-lg">
                                    Team Overview
                                </a>
                                <p class="mt-2 text-muted">View team leave schedules</p>
                            </div>
                            <div class="col text-center">
                                <a href="reports.php" class="btn btn-success btn-lg">
                                    Generate Reports
                                </a>
                                <p class="mt-2 text-muted">Create leave reports</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
        .activity-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        
        .activity-item {
            padding: 1rem;
            border-left: 4px solid #007bff;
            background-color: #f8f9fa;
            border-radius: 0 6px 6px 0;
        }
        
        .activity-content {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        
        .activity-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .activity-bar {
            width: 100%;
            height: 8px;
            background-color: #e9ecef;
            border-radius: 4px;
            overflow: hidden;
        }
        
        .activity-fill {
            height: 100%;
            background: linear-gradient(90deg, #28a745, #ffc107);
            transition: width 0.3s ease;
        }
        
        .empty-state {
            text-align: center;
            padding: 2rem 1rem;
        }
        
        .empty-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
        }
        
        .empty-state h5 {
            margin-bottom: 0.5rem;
            color: #495057;
        }
        
        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }
        
        .badge-light {
            background-color: rgba(255, 255, 255, 0.8);
            color: #495057;
            margin-left: 0.5rem;
        }
        
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .activity-meta {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.25rem;
            }
            
            .action-buttons {
                flex-direction: column;
            }
        }
    </style>
    
    <div class="text-center my-2">
        <div>
            <span>© 2025 .  </span>
            <span class="text- ">Developed by </span>
            <a href="https://rivertheme.com" class="fw-bold text-decoration-none" target="_blank" rel="noopener">RiverTheme</a>
        </div>
    </div>
</body>
</html>

