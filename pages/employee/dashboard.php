<?php
/**
 * Employee Dashboard
 * Employee Leave Tracker CMS
 */

require_once '../../config/config.php';
require_once '../../includes/User.php';
require_once '../../includes/LeaveRequest.php';
require_once '../../includes/LeaveType.php';
require_once '../../includes/LeaveBalance.php';

// Require employee login
SessionManager::requireLogin();
$user = SessionManager::getCurrentUser();

// Redirect managers to their dashboard
if ($user['role'] === 'manager') {
    redirect('pages/manager/dashboard.php');
}

// Initialize variables with default values
$userBalance = [];
$recentRequests = [];
$leaveStats = [];
$totalAllocated = 0;
$totalUsed = 0;
$totalRemaining = 0;
$pendingCount = 0;
$approvedCount = 0;
$rejectedCount = 0;

try {
    // Get user's leave balance
    $leaveBalance = new LeaveBalance();
    $userBalance = $leaveBalance->getUserBalance($user['id']);
    
    // Get user's recent leave requests
    $leaveRequest = new LeaveRequest();
    $recentRequests = $leaveRequest->getByUserId($user['id'], 5);
    
    // Get leave statistics
    $leaveStats = $leaveRequest->getUserLeaveStats($user['id']);
    
    // Calculate totals
    $totalAllocated = array_sum(array_column($userBalance, 'allocated_days'));
    $totalUsed = array_sum(array_column($userBalance, 'used_days'));
    $totalRemaining = array_sum(array_column($userBalance, 'remaining_days'));
    
    // Count requests by status
    $pendingCount = 0;
    $approvedCount = 0;
    $rejectedCount = 0;
    
    foreach ($recentRequests as $request) {
        switch ($request['status']) {
            case 'pending':
                $pendingCount++;
                break;
            case 'approved':
                $approvedCount++;
                break;
            case 'rejected':
                $rejectedCount++;
                break;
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
    <title>Employee Dashboard - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <script src="../../assets/js/app.js" defer></script>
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
                <li><a href="dashboard.php" class="active">Dashboard</a></li>
                <li><a href="apply-leave.php">Apply for Leave</a></li>
                <li><a href="leave-history.php">Leave History</a></li>
                <li><a href="profile.php">My Profile</a></li>
                <li><a href="../auth/logout.php">Logout</a></li>
            </ul>
        </nav>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Top Bar -->
            <div class="topbar">
                <h2>Dashboard</h2>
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

                <?php if (isset($error)): ?>
                    <div class="alert alert-error">
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <!-- Stats Cards -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-number text-primary"><?php echo $totalRemaining; ?></div>
                        <div class="stat-label">Days Remaining</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number text-warning"><?php echo $pendingCount; ?></div>
                        <div class="stat-label">Pending Requests</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number text-success"><?php echo $approvedCount; ?></div>
                        <div class="stat-label">Approved Requests</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number text-danger"><?php echo $totalUsed; ?></div>
                        <div class="stat-label">Days Used</div>
                    </div>
                </div>

                <div class="row">
                    <!-- Leave Balance -->
                    <div class="col">
                        <div class="card">
                            <div class="card-header">
                                <h4 class="card-title">Leave Balance (<?php echo date('Y'); ?>)</h4>
                            </div>
                            <div class="card-body">
                                <?php if (!empty($userBalance)): ?>
                                    <div class="table-responsive">
                                        <table class="table">
                                            <thead>
                                                <tr>
                                                    <th>Leave Type</th>
                                                    <th>Allocated</th>
                                                    <th>Used</th>
                                                    <th>Remaining</th>
                                                    <th>Progress</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($userBalance as $balance): ?>
                                                    <?php 
                                                    $percentage = $balance['allocated_days'] > 0 ? 
                                                        ($balance['used_days'] / $balance['allocated_days']) * 100 : 0;
                                                    ?>
                                                    <tr>
                                                        <td><strong><?php echo htmlspecialchars($balance['leave_type_name']); ?></strong></td>
                                                        <td><?php echo $balance['allocated_days']; ?></td>
                                                        <td><?php echo $balance['used_days']; ?></td>
                                                        <td>
                                                            <span class="badge <?php echo $balance['remaining_days'] > 0 ? 'badge-success' : 'badge-warning'; ?>">
                                                                <?php echo $balance['remaining_days']; ?>
                                                            </span>
                                                        </td>
                                                        <td>
                                                            <div class="progress-bar">
                                                                <div class="progress-fill" style="width: <?php echo min($percentage, 100); ?>%"></div>
                                                            </div>
                                                            <small><?php echo number_format($percentage, 1); ?>% used</small>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <p class="text-muted">No leave balance data available.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Requests -->
                    <div class="col">
                        <div class="card">
                            <div class="card-header">
                                <h4 class="card-title">Recent Leave Requests</h4>
                                <a href="apply-leave.php" class="btn btn-primary btn-sm">Apply for Leave</a>
                            </div>
                            <div class="card-body">
                                <?php if (!empty($recentRequests)): ?>
                                    <div class="table-responsive">
                                        <table class="table">
                                            <thead>
                                                <tr>
                                                    <th>Leave Type</th>
                                                    <th>Dates</th>
                                                    <th>Days</th>
                                                    <th>Status</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($recentRequests as $request): ?>
                                                    <tr>
                                                        <td><?php echo htmlspecialchars($request['leave_type_name']); ?></td>
                                                        <td>
                                                            <?php echo formatDate($request['start_date'], 'M j'); ?> - 
                                                            <?php echo formatDate($request['end_date'], 'M j, Y'); ?>
                                                        </td>
                                                        <td><?php echo $request['total_days']; ?></td>
                                                        <td>
                                                            <span class="badge <?php echo getStatusBadgeClass($request['status']); ?>">
                                                                <?php echo ucfirst($request['status']); ?>
                                                            </span>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                    <div class="text-center mt-3">
                                        <a href="leave-history.php" class="btn btn-secondary btn-sm">View All Requests</a>
                                    </div>
                                <?php else: ?>
                                    <p class="text-muted text-center">No leave requests found.</p>
                                    <div class="text-center">
                                        <a href="apply-leave.php" class="btn btn-primary">Apply for Your First Leave</a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title">Quick Actions</h4>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col text-center">
                                <a href="apply-leave.php" class="btn btn-primary btn-lg">
                                    Apply for Leave
                                </a>
                                <p class="mt-2 text-muted">Submit a new leave request</p>
                            </div>
                            <div class="col text-center">
                                <a href="leave-history.php" class="btn btn-secondary btn-lg">
                                    View History
                                </a>
                                <p class="mt-2 text-muted">Check your leave history</p>
                            </div>
                            <div class="col text-center">
                                <a href="profile.php" class="btn btn-info btn-lg">
                                    Update Profile
                                </a>
                                <p class="mt-2 text-muted">Manage your account</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
        .progress-bar {
            width: 100%;
            height: 8px;
            background-color: #e9ecef;
            border-radius: 4px;
            overflow: hidden;
            margin-bottom: 4px;
        }
        
        .progress-fill {
            height: 100%;
            background-color: #007bff;
            transition: width 0.3s ease;
        }
        
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .table-responsive {
            overflow-x: auto;
        }
        
        @media (max-width: 768px) {
            .row {
                flex-direction: column;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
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

