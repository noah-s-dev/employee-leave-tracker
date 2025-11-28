<?php
/**
 * Team Overview Page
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
$employees = [];
$leaveCalendar = [];

// Date range for calendar (current month by default)
$currentMonth = isset($_GET['month']) ? sanitizeInput($_GET['month']) : date('Y-m');
$monthStart = $currentMonth . '-01';
$monthEnd = date('Y-m-t', strtotime($monthStart));

try {
    $userModel = new User();
    $leaveRequestModel = new LeaveRequest();
    
    // Get all employees
    $employees = $userModel->getAllEmployees();
    
    // Get approved leave requests for the month
    $approvedLeaves = $leaveRequestModel->getApprovedLeavesForPeriod($monthStart, $monthEnd);
    
    // Build calendar data
    $leaveCalendar = [];
    foreach ($approvedLeaves as $leave) {
        $startDate = new DateTime($leave['start_date']);
        $endDate = new DateTime($leave['end_date']);
        
        // Add each day of the leave to the calendar
        $currentDate = clone $startDate;
        while ($currentDate <= $endDate) {
            $dateKey = $currentDate->format('Y-m-d');
            if (!isset($leaveCalendar[$dateKey])) {
                $leaveCalendar[$dateKey] = [];
            }
            $leaveCalendar[$dateKey][] = [
                'employee_name' => $leave['employee_name'],
                'leave_type' => $leave['leave_type_name'],
                'department' => $leave['department']
            ];
            $currentDate->add(new DateInterval('P1D'));
        }
    }
    
    // Get employee statistics
    $employeeStats = [];
    foreach ($employees as $employee) {
        $employeeRequests = $leaveRequestModel->getByUserId($employee['id']);
        $employeeStats[$employee['id']] = [
            'total_requests' => count($employeeRequests),
            'pending_requests' => count(array_filter($employeeRequests, fn($r) => $r['status'] === 'pending')),
            'approved_requests' => count(array_filter($employeeRequests, fn($r) => $r['status'] === 'approved')),
            'total_days_taken' => array_sum(array_map(fn($r) => $r['status'] === 'approved' ? $r['total_days'] : 0, $employeeRequests))
        ];
    }
    
} catch (Exception $e) {
    $error = "Error loading team overview: " . $e->getMessage();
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
    <title>Team Overview - <?php echo APP_NAME; ?></title>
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
                <li><a href="team-overview.php" class="active">Team Overview</a></li>
                <li><a href="reports.php">Reports</a></li>
                <li><a href="../employee/profile.php">My Profile</a></li>
                <li><a href="../auth/logout.php">Logout</a></li>
            </ul>
        </nav>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Top Bar -->
            <div class="topbar">
                <h2>Team Overview</h2>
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

                <!-- Month Navigation -->
                <div class="card">
                    <div class="card-body">
                        <div class="month-navigation">
                            <a href="?month=<?php echo date('Y-m', strtotime($currentMonth . ' -1 month')); ?>" 
                               class="btn btn-secondary">← Previous Month</a>
                            
                            <h3 class="current-month"><?php echo date('F Y', strtotime($currentMonth)); ?></h3>
                            
                            <a href="?month=<?php echo date('Y-m', strtotime($currentMonth . ' +1 month')); ?>" 
                               class="btn btn-secondary">Next Month →</a>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <!-- Leave Calendar -->
                    <div class="col-lg-8">
                        <div class="card">
                            <div class="card-header">
                                <h4 class="card-title">Leave Calendar - <?php echo date('F Y', strtotime($currentMonth)); ?></h4>
                            </div>
                            <div class="card-body">
                                <div class="calendar">
                                    <div class="calendar-header">
                                        <div class="calendar-day-header">Sun</div>
                                        <div class="calendar-day-header">Mon</div>
                                        <div class="calendar-day-header">Tue</div>
                                        <div class="calendar-day-header">Wed</div>
                                        <div class="calendar-day-header">Thu</div>
                                        <div class="calendar-day-header">Fri</div>
                                        <div class="calendar-day-header">Sat</div>
                                    </div>
                                    <div class="calendar-body">
                                        <?php
                                        $firstDay = new DateTime($monthStart);
                                        $lastDay = new DateTime($monthEnd);
                                        $startOfWeek = clone $firstDay;
                                        $startOfWeek->modify('last sunday');
                                        
                                        $currentCalendarDay = clone $startOfWeek;
                                        $today = new DateTime();
                                        
                                        while ($currentCalendarDay <= $lastDay || $currentCalendarDay->format('w') != 0):
                                            $dateKey = $currentCalendarDay->format('Y-m-d');
                                            $isCurrentMonth = $currentCalendarDay->format('Y-m') === $currentMonth;
                                            $isToday = $currentCalendarDay->format('Y-m-d') === $today->format('Y-m-d');
                                            $hasLeaves = isset($leaveCalendar[$dateKey]) && !empty($leaveCalendar[$dateKey]);
                                        ?>
                                            <div class="calendar-day <?php echo $isCurrentMonth ? 'current-month' : 'other-month'; ?> <?php echo $isToday ? 'today' : ''; ?> <?php echo $hasLeaves ? 'has-leaves' : ''; ?>">
                                                <div class="day-number"><?php echo $currentCalendarDay->format('j'); ?></div>
                                                <?php if ($hasLeaves): ?>
                                                    <div class="leave-indicators">
                                                        <?php foreach (array_slice($leaveCalendar[$dateKey], 0, 3) as $leave): ?>
                                                            <div class="leave-indicator" title="<?php echo htmlspecialchars($leave['employee_name'] . ' - ' . $leave['leave_type']); ?>">
                                                                <?php echo htmlspecialchars(substr($leave['employee_name'], 0, 1)); ?>
                                                            </div>
                                                        <?php endforeach; ?>
                                                        <?php if (count($leaveCalendar[$dateKey]) > 3): ?>
                                                            <div class="leave-indicator more">+<?php echo count($leaveCalendar[$dateKey]) - 3; ?></div>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        <?php
                                            $currentCalendarDay->add(new DateInterval('P1D'));
                                        endwhile;
                                        ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Team Statistics -->
                    <div class="col-lg-4">
                        <div class="card">
                            <div class="card-header">
                                <h4 class="card-title">Team Statistics</h4>
                            </div>
                            <div class="card-body">
                                <div class="team-stats">
                                    <div class="stat-item">
                                        <div class="stat-number"><?php echo count($employees); ?></div>
                                        <div class="stat-label">Total Employees</div>
                                    </div>
                                    <div class="stat-item">
                                        <div class="stat-number"><?php echo count(array_filter($leaveCalendar, fn($leaves) => !empty($leaves))); ?></div>
                                        <div class="stat-label">Days with Leave</div>
                                    </div>
                                    <div class="stat-item">
                                        <div class="stat-number"><?php echo array_sum(array_map('count', $leaveCalendar)); ?></div>
                                        <div class="stat-label">Total Leave Days</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Department Breakdown -->
                        <div class="card">
                            <div class="card-header">
                                <h4 class="card-title">Department Breakdown</h4>
                            </div>
                            <div class="card-body">
                                <?php
                                $departments = [];
                                foreach ($employees as $employee) {
                                    $dept = $employee['department'] ?: 'Unassigned';
                                    if (!isset($departments[$dept])) {
                                        $departments[$dept] = 0;
                                    }
                                    $departments[$dept]++;
                                }
                                ?>
                                <div class="department-list">
                                    <?php foreach ($departments as $dept => $count): ?>
                                        <div class="department-item">
                                            <span class="department-name"><?php echo htmlspecialchars($dept); ?></span>
                                            <span class="department-count"><?php echo $count; ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Employee List -->
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title">Employee Leave Summary</h4>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Employee</th>
                                        <th>Department</th>
                                        <th>Total Requests</th>
                                        <th>Pending</th>
                                        <th>Approved</th>
                                        <th>Days Taken</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($employees as $employee): ?>
                                        <?php $stats = $employeeStats[$employee['id']]; ?>
                                        <tr>
                                            <td>
                                                <div class="employee-info">
                                                    <strong><?php echo htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']); ?></strong>
                                                    <br><small class="text-muted"><?php echo htmlspecialchars($employee['email']); ?></small>
                                                </div>
                                            </td>
                                            <td><?php echo htmlspecialchars($employee['department'] ?: 'Unassigned'); ?></td>
                                            <td>
                                                <span class="badge badge-info"><?php echo $stats['total_requests']; ?></span>
                                            </td>
                                            <td>
                                                <?php if ($stats['pending_requests'] > 0): ?>
                                                    <span class="badge badge-warning"><?php echo $stats['pending_requests']; ?></span>
                                                <?php else: ?>
                                                    <span class="text-muted">0</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($stats['approved_requests'] > 0): ?>
                                                    <span class="badge badge-success"><?php echo $stats['approved_requests']; ?></span>
                                                <?php else: ?>
                                                    <span class="text-muted">0</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <strong><?php echo $stats['total_days_taken']; ?></strong> days
                                            </td>
                                            <td>
                                                <?php if ($stats['pending_requests'] > 0): ?>
                                                    <span class="status-indicator pending">Needs Review</span>
                                                <?php else: ?>
                                                    <span class="status-indicator active">Active</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="action-buttons">
                                                    <a href="all-requests.php?employee=<?php echo urlencode($employee['first_name'] . ' ' . $employee['last_name']); ?>" 
                                                       class="btn btn-sm btn-primary">View Requests</a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
        .month-navigation {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .current-month {
            margin: 0;
            color: #495057;
        }
        
        .calendar {
            width: 100%;
        }
        
        .calendar-header {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 1px;
            margin-bottom: 1px;
        }
        
        .calendar-day-header {
            background-color: #f8f9fa;
            padding: 0.75rem;
            text-align: center;
            font-weight: 600;
            color: #495057;
            border: 1px solid #dee2e6;
        }
        
        .calendar-body {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 1px;
        }
        
        .calendar-day {
            min-height: 80px;
            padding: 0.5rem;
            border: 1px solid #dee2e6;
            background-color: #fff;
            position: relative;
            cursor: pointer;
            transition: background-color 0.2s ease;
        }
        
        .calendar-day:hover {
            background-color: #f8f9fa;
        }
        
        .calendar-day.other-month {
            background-color: #f8f9fa;
            color: #adb5bd;
        }
        
        .calendar-day.today {
            background-color: #e3f2fd;
            border-color: #2196f3;
        }
        
        .calendar-day.has-leaves {
            background-color: #fff3cd;
        }
        
        .day-number {
            font-weight: 600;
            margin-bottom: 0.25rem;
        }
        
        .leave-indicators {
            display: flex;
            flex-wrap: wrap;
            gap: 2px;
        }
        
        .leave-indicator {
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background-color: #007bff;
            color: white;
            font-size: 0.75rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
        }
        
        .leave-indicator.more {
            background-color: #6c757d;
            font-size: 0.6rem;
        }
        
        .team-stats {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }
        
        .stat-item {
            text-align: center;
            padding: 1rem;
            background-color: #f8f9fa;
            border-radius: 8px;
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: #007bff;
            margin-bottom: 0.5rem;
        }
        
        .stat-label {
            color: #6c757d;
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .department-list {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }
        
        .department-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.75rem;
            background-color: #f8f9fa;
            border-radius: 6px;
        }
        
        .department-name {
            font-weight: 500;
        }
        
        .department-count {
            background-color: #007bff;
            color: white;
            padding: 0.25rem 0.5rem;
            border-radius: 12px;
            font-size: 0.875rem;
            font-weight: 600;
        }
        
        .employee-info {
            min-width: 200px;
        }
        
        .status-indicator {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.875rem;
            font-weight: 500;
        }
        
        .status-indicator.active {
            background-color: #d4edda;
            color: #155724;
        }
        
        .status-indicator.pending {
            background-color: #fff3cd;
            color: #856404;
        }
        
        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }
        
        @media (max-width: 768px) {
            .month-navigation {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }
            
            .calendar-day {
                min-height: 60px;
                padding: 0.25rem;
            }
            
            .calendar-day-header {
                padding: 0.5rem 0.25rem;
                font-size: 0.875rem;
            }
            
            .leave-indicator {
                width: 16px;
                height: 16px;
                font-size: 0.6rem;
            }
            
            .team-stats {
                flex-direction: row;
                justify-content: space-around;
            }
            
            .stat-item {
                flex: 1;
                margin: 0 0.25rem;
            }
            
            .stat-number {
                font-size: 1.5rem;
            }
            
            .action-buttons {
                flex-direction: column;
            }
        }
    </style>
</body>
</html>

