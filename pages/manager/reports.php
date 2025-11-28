<?php
/**
 * Reports Page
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
$reportData = [];
$reportType = isset($_GET['type']) ? sanitizeInput($_GET['type']) : '';

// Date range for reports
$dateFrom = isset($_GET['date_from']) ? sanitizeInput($_GET['date_from']) : date('Y-m-01');
$dateTo = isset($_GET['date_to']) ? sanitizeInput($_GET['date_to']) : date('Y-m-t');

try {
    $leaveRequestModel = new LeaveRequest();
    $userModel = new User();
    $leaveTypeModel = new LeaveType();
    
    // Get all data for reports
    $allRequests = $leaveRequestModel->getAll();
    $employees = $userModel->getAllEmployees();
    $leaveTypes = $leaveTypeModel->getAll();
    
    // Filter requests by date range
    $filteredRequests = array_filter($allRequests, function($request) use ($dateFrom, $dateTo) {
        return $request['start_date'] >= $dateFrom && $request['start_date'] <= $dateTo;
    });
    
    // Generate report based on type
    switch ($reportType) {
        case 'summary':
            $reportData = generateSummaryReport($filteredRequests, $employees, $leaveTypes);
            break;
        case 'department':
            $reportData = generateDepartmentReport($filteredRequests, $employees);
            break;
        case 'leave_type':
            $reportData = generateLeaveTypeReport($filteredRequests, $leaveTypes);
            break;
        case 'employee':
            $reportData = generateEmployeeReport($filteredRequests, $employees);
            break;
        case 'trends':
            $reportData = generateTrendsReport($allRequests);
            break;
    }
    
} catch (Exception $e) {
    $error = "Error generating report: " . $e->getMessage();
    error_log($error);
}

function generateSummaryReport($requests, $employees, $leaveTypes) {
    $summary = [
        'total_requests' => count($requests),
        'approved_requests' => count(array_filter($requests, fn($r) => $r['status'] === 'approved')),
        'rejected_requests' => count(array_filter($requests, fn($r) => $r['status'] === 'rejected')),
        'pending_requests' => count(array_filter($requests, fn($r) => $r['status'] === 'pending')),
        'total_days' => array_sum(array_map(fn($r) => $r['status'] === 'approved' ? $r['total_days'] : 0, $requests)),
        'average_days_per_request' => 0,
        'most_common_leave_type' => '',
        'busiest_month' => ''
    ];
    
    if ($summary['approved_requests'] > 0) {
        $summary['average_days_per_request'] = round($summary['total_days'] / $summary['approved_requests'], 1);
    }
    
    // Find most common leave type
    $leaveTypeCounts = [];
    foreach ($requests as $request) {
        if ($request['status'] === 'approved') {
            $type = $request['leave_type_name'];
            $leaveTypeCounts[$type] = ($leaveTypeCounts[$type] ?? 0) + 1;
        }
    }
    if (!empty($leaveTypeCounts)) {
        $summary['most_common_leave_type'] = array_keys($leaveTypeCounts, max($leaveTypeCounts))[0];
    }
    
    // Find busiest month
    $monthCounts = [];
    foreach ($requests as $request) {
        if ($request['status'] === 'approved') {
            $month = date('Y-m', strtotime($request['start_date']));
            $monthCounts[$month] = ($monthCounts[$month] ?? 0) + 1;
        }
    }
    if (!empty($monthCounts)) {
        $busiestMonth = array_keys($monthCounts, max($monthCounts))[0];
        $summary['busiest_month'] = date('F Y', strtotime($busiestMonth));
    }
    
    return $summary;
}

function generateDepartmentReport($requests, $employees) {
    $departments = [];
    
    foreach ($employees as $employee) {
        $dept = $employee['department'] ?: 'Unassigned';
        if (!isset($departments[$dept])) {
            $departments[$dept] = [
                'total_employees' => 0,
                'total_requests' => 0,
                'approved_requests' => 0,
                'rejected_requests' => 0,
                'pending_requests' => 0,
                'total_days' => 0
            ];
        }
        $departments[$dept]['total_employees']++;
    }
    
    foreach ($requests as $request) {
        $dept = $request['department'] ?: 'Unassigned';
        if (isset($departments[$dept])) {
            $departments[$dept]['total_requests']++;
            if ($request['status'] === 'approved') {
                $departments[$dept]['approved_requests']++;
                $departments[$dept]['total_days'] += $request['total_days'];
            } elseif ($request['status'] === 'rejected') {
                $departments[$dept]['rejected_requests']++;
            } elseif ($request['status'] === 'pending') {
                $departments[$dept]['pending_requests']++;
            }
        }
    }
    
    return $departments;
}

function generateLeaveTypeReport($requests, $leaveTypes) {
    $leaveTypeData = [];
    
    foreach ($leaveTypes as $type) {
        $leaveTypeData[$type['name']] = [
            'total_requests' => 0,
            'approved_requests' => 0,
            'rejected_requests' => 0,
            'pending_requests' => 0,
            'total_days' => 0,
            'average_duration' => 0
        ];
    }
    
    foreach ($requests as $request) {
        $typeName = $request['leave_type_name'];
        if (isset($leaveTypeData[$typeName])) {
            $leaveTypeData[$typeName]['total_requests']++;
            if ($request['status'] === 'approved') {
                $leaveTypeData[$typeName]['approved_requests']++;
                $leaveTypeData[$typeName]['total_days'] += $request['total_days'];
            } elseif ($request['status'] === 'rejected') {
                $leaveTypeData[$typeName]['rejected_requests']++;
            } elseif ($request['status'] === 'pending') {
                $leaveTypeData[$typeName]['pending_requests']++;
            }
        }
    }
    
    // Calculate average duration
    foreach ($leaveTypeData as $type => &$data) {
        if ($data['approved_requests'] > 0) {
            $data['average_duration'] = round($data['total_days'] / $data['approved_requests'], 1);
        }
    }
    
    return $leaveTypeData;
}

function generateEmployeeReport($requests, $employees) {
    $employeeData = [];
    
    foreach ($employees as $employee) {
        $employeeData[$employee['id']] = [
            'name' => $employee['first_name'] . ' ' . $employee['last_name'],
            'department' => $employee['department'] ?: 'Unassigned',
            'email' => $employee['email'],
            'total_requests' => 0,
            'approved_requests' => 0,
            'rejected_requests' => 0,
            'pending_requests' => 0,
            'total_days' => 0
        ];
    }
    
    foreach ($requests as $request) {
        $userId = $request['user_id'];
        if (isset($employeeData[$userId])) {
            $employeeData[$userId]['total_requests']++;
            if ($request['status'] === 'approved') {
                $employeeData[$userId]['approved_requests']++;
                $employeeData[$userId]['total_days'] += $request['total_days'];
            } elseif ($request['status'] === 'rejected') {
                $employeeData[$userId]['rejected_requests']++;
            } elseif ($request['status'] === 'pending') {
                $employeeData[$userId]['pending_requests']++;
            }
        }
    }
    
    // Sort by total days taken (descending)
    uasort($employeeData, function($a, $b) {
        return $b['total_days'] - $a['total_days'];
    });
    
    return $employeeData;
}

function generateTrendsReport($allRequests) {
    $monthlyData = [];
    $currentYear = date('Y');
    
    // Initialize 12 months of data
    for ($i = 1; $i <= 12; $i++) {
        $month = sprintf('%s-%02d', $currentYear, $i);
        $monthlyData[$month] = [
            'month_name' => date('F', mktime(0, 0, 0, $i, 1)),
            'total_requests' => 0,
            'approved_requests' => 0,
            'total_days' => 0
        ];
    }
    
    foreach ($allRequests as $request) {
        $month = date('Y-m', strtotime($request['start_date']));
        if (isset($monthlyData[$month])) {
            $monthlyData[$month]['total_requests']++;
            if ($request['status'] === 'approved') {
                $monthlyData[$month]['approved_requests']++;
                $monthlyData[$month]['total_days'] += $request['total_days'];
            }
        }
    }
    
    return $monthlyData;
}

// Get flash message
$flash = getFlashMessage();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - <?php echo APP_NAME; ?></title>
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
                <li><a href="reports.php" class="active">Reports</a></li>
                <li><a href="../employee/profile.php">My Profile</a></li>
                <li><a href="../auth/logout.php">Logout</a></li>
            </ul>
        </nav>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Top Bar -->
            <div class="topbar">
                <h2>Leave Reports</h2>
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

                <!-- Report Selection -->
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title">Generate Report</h4>
                    </div>
                    <div class="card-body">
                        <form method="GET" class="report-form">
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="type">Report Type</label>
                                    <select id="type" name="type" required>
                                        <option value="">Select Report Type</option>
                                        <option value="summary" <?php echo $reportType === 'summary' ? 'selected' : ''; ?>>Summary Report</option>
                                        <option value="department" <?php echo $reportType === 'department' ? 'selected' : ''; ?>>Department Analysis</option>
                                        <option value="leave_type" <?php echo $reportType === 'leave_type' ? 'selected' : ''; ?>>Leave Type Analysis</option>
                                        <option value="employee" <?php echo $reportType === 'employee' ? 'selected' : ''; ?>>Employee Report</option>
                                        <option value="trends" <?php echo $reportType === 'trends' ? 'selected' : ''; ?>>Monthly Trends</option>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label for="date_from">From Date</label>
                                    <input type="date" id="date_from" name="date_from" 
                                           value="<?php echo htmlspecialchars($dateFrom); ?>" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="date_to">To Date</label>
                                    <input type="date" id="date_to" name="date_to" 
                                           value="<?php echo htmlspecialchars($dateTo); ?>" required>
                                </div>
                                
                                <div class="form-group">
                                    <label>&nbsp;</label>
                                    <button type="submit" class="btn btn-primary">Generate Report</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Report Results -->
                <?php if ($reportType && !empty($reportData)): ?>
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title">
                                <?php
                                $reportTitles = [
                                    'summary' => 'Summary Report',
                                    'department' => 'Department Analysis',
                                    'leave_type' => 'Leave Type Analysis',
                                    'employee' => 'Employee Report',
                                    'trends' => 'Monthly Trends'
                                ];
                                echo $reportTitles[$reportType] ?? 'Report';
                                ?>
                                <small class="text-muted">(<?php echo formatDate($dateFrom); ?> to <?php echo formatDate($dateTo); ?>)</small>
                            </h4>
                            <button onclick="printReport()" class="btn btn-secondary btn-sm">Print Report</button>
                        </div>
                        <div class="card-body" id="reportContent">
                            <?php if ($reportType === 'summary'): ?>
                                <!-- Summary Report -->
                                <div class="summary-report">
                                    <div class="summary-grid">
                                        <div class="summary-card">
                                            <div class="summary-number"><?php echo $reportData['total_requests']; ?></div>
                                            <div class="summary-label">Total Requests</div>
                                        </div>
                                        <div class="summary-card">
                                            <div class="summary-number text-success"><?php echo $reportData['approved_requests']; ?></div>
                                            <div class="summary-label">Approved</div>
                                        </div>
                                        <div class="summary-card">
                                            <div class="summary-number text-danger"><?php echo $reportData['rejected_requests']; ?></div>
                                            <div class="summary-label">Rejected</div>
                                        </div>
                                        <div class="summary-card">
                                            <div class="summary-number text-warning"><?php echo $reportData['pending_requests']; ?></div>
                                            <div class="summary-label">Pending</div>
                                        </div>
                                        <div class="summary-card">
                                            <div class="summary-number"><?php echo $reportData['total_days']; ?></div>
                                            <div class="summary-label">Total Days</div>
                                        </div>
                                        <div class="summary-card">
                                            <div class="summary-number"><?php echo $reportData['average_days_per_request']; ?></div>
                                            <div class="summary-label">Avg Days/Request</div>
                                        </div>
                                    </div>
                                    
                                    <div class="summary-insights">
                                        <h5>Key Insights</h5>
                                        <ul>
                                            <li><strong>Approval Rate:</strong> <?php echo $reportData['total_requests'] > 0 ? round(($reportData['approved_requests'] / $reportData['total_requests']) * 100, 1) : 0; ?>%</li>
                                            <?php if ($reportData['most_common_leave_type']): ?>
                                                <li><strong>Most Common Leave Type:</strong> <?php echo htmlspecialchars($reportData['most_common_leave_type']); ?></li>
                                            <?php endif; ?>
                                            <?php if ($reportData['busiest_month']): ?>
                                                <li><strong>Busiest Month:</strong> <?php echo htmlspecialchars($reportData['busiest_month']); ?></li>
                                            <?php endif; ?>
                                        </ul>
                                    </div>
                                </div>

                            <?php elseif ($reportType === 'department'): ?>
                                <!-- Department Report -->
                                <div class="table-responsive">
                                    <table class="table table-striped">
                                        <thead>
                                            <tr>
                                                <th>Department</th>
                                                <th>Employees</th>
                                                <th>Total Requests</th>
                                                <th>Approved</th>
                                                <th>Rejected</th>
                                                <th>Pending</th>
                                                <th>Total Days</th>
                                                <th>Avg Days/Employee</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($reportData as $dept => $data): ?>
                                                <tr>
                                                    <td><strong><?php echo htmlspecialchars($dept); ?></strong></td>
                                                    <td><?php echo $data['total_employees']; ?></td>
                                                    <td><?php echo $data['total_requests']; ?></td>
                                                    <td><span class="badge badge-success"><?php echo $data['approved_requests']; ?></span></td>
                                                    <td><span class="badge badge-danger"><?php echo $data['rejected_requests']; ?></span></td>
                                                    <td><span class="badge badge-warning"><?php echo $data['pending_requests']; ?></span></td>
                                                    <td><?php echo $data['total_days']; ?></td>
                                                    <td><?php echo $data['total_employees'] > 0 ? round($data['total_days'] / $data['total_employees'], 1) : 0; ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>

                            <?php elseif ($reportType === 'leave_type'): ?>
                                <!-- Leave Type Report -->
                                <div class="table-responsive">
                                    <table class="table table-striped">
                                        <thead>
                                            <tr>
                                                <th>Leave Type</th>
                                                <th>Total Requests</th>
                                                <th>Approved</th>
                                                <th>Rejected</th>
                                                <th>Pending</th>
                                                <th>Total Days</th>
                                                <th>Avg Duration</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($reportData as $type => $data): ?>
                                                <tr>
                                                    <td><strong><?php echo htmlspecialchars($type); ?></strong></td>
                                                    <td><?php echo $data['total_requests']; ?></td>
                                                    <td><span class="badge badge-success"><?php echo $data['approved_requests']; ?></span></td>
                                                    <td><span class="badge badge-danger"><?php echo $data['rejected_requests']; ?></span></td>
                                                    <td><span class="badge badge-warning"><?php echo $data['pending_requests']; ?></span></td>
                                                    <td><?php echo $data['total_days']; ?></td>
                                                    <td><?php echo $data['average_duration']; ?> days</td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>

                            <?php elseif ($reportType === 'employee'): ?>
                                <!-- Employee Report -->
                                <div class="table-responsive">
                                    <table class="table table-striped">
                                        <thead>
                                            <tr>
                                                <th>Employee</th>
                                                <th>Department</th>
                                                <th>Total Requests</th>
                                                <th>Approved</th>
                                                <th>Rejected</th>
                                                <th>Pending</th>
                                                <th>Total Days</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($reportData as $empData): ?>
                                                <tr>
                                                    <td>
                                                        <strong><?php echo htmlspecialchars($empData['name']); ?></strong>
                                                        <br><small class="text-muted"><?php echo htmlspecialchars($empData['email']); ?></small>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($empData['department']); ?></td>
                                                    <td><?php echo $empData['total_requests']; ?></td>
                                                    <td><span class="badge badge-success"><?php echo $empData['approved_requests']; ?></span></td>
                                                    <td><span class="badge badge-danger"><?php echo $empData['rejected_requests']; ?></span></td>
                                                    <td><span class="badge badge-warning"><?php echo $empData['pending_requests']; ?></span></td>
                                                    <td><strong><?php echo $empData['total_days']; ?></strong></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>

                            <?php elseif ($reportType === 'trends'): ?>
                                <!-- Trends Report -->
                                <div class="trends-chart">
                                    <canvas id="trendsChart" width="400" height="200"></canvas>
                                </div>
                                <div class="table-responsive mt-4">
                                    <table class="table table-striped">
                                        <thead>
                                            <tr>
                                                <th>Month</th>
                                                <th>Total Requests</th>
                                                <th>Approved Requests</th>
                                                <th>Total Days</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($reportData as $month => $data): ?>
                                                <tr>
                                                    <td><strong><?php echo htmlspecialchars($data['month_name']); ?></strong></td>
                                                    <td><?php echo $data['total_requests']; ?></td>
                                                    <td><span class="badge badge-success"><?php echo $data['approved_requests']; ?></span></td>
                                                    <td><?php echo $data['total_days']; ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php elseif ($reportType): ?>
                    <div class="card">
                        <div class="card-body">
                            <div class="empty-state">
                                <div class="empty-icon">📊</div>
                                <h4>No Data Available</h4>
                                <p class="text-muted">No data found for the selected date range and report type.</p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        function printReport() {
            const printContent = document.getElementById('reportContent').innerHTML;
            const originalContent = document.body.innerHTML;
            
            document.body.innerHTML = `
                <div style="padding: 20px;">
                    <h1><?php echo APP_NAME; ?> - Leave Report</h1>
                    <p>Generated on: ${new Date().toLocaleDateString()}</p>
                    <p>Period: <?php echo formatDate($dateFrom); ?> to <?php echo formatDate($dateTo); ?></p>
                    <hr>
                    ${printContent}
                </div>
            `;
            
            window.print();
            document.body.innerHTML = originalContent;
            location.reload();
        }
        
        // Simple chart for trends (if needed)
        <?php if ($reportType === 'trends' && !empty($reportData)): ?>
        document.addEventListener('DOMContentLoaded', function() {
            const canvas = document.getElementById('trendsChart');
            if (canvas) {
                const ctx = canvas.getContext('2d');
                const data = <?php echo json_encode(array_values($reportData)); ?>;
                
                // Simple line chart implementation
                const width = canvas.width;
                const height = canvas.height;
                const padding = 40;
                
                // Clear canvas
                ctx.clearRect(0, 0, width, height);
                
                // Draw axes
                ctx.strokeStyle = '#dee2e6';
                ctx.lineWidth = 1;
                ctx.beginPath();
                ctx.moveTo(padding, padding);
                ctx.lineTo(padding, height - padding);
                ctx.lineTo(width - padding, height - padding);
                ctx.stroke();
                
                // Draw data
                if (data.length > 0) {
                    const maxValue = Math.max(...data.map(d => d.total_requests));
                    const stepX = (width - 2 * padding) / (data.length - 1);
                    const stepY = (height - 2 * padding) / maxValue;
                    
                    ctx.strokeStyle = '#007bff';
                    ctx.lineWidth = 2;
                    ctx.beginPath();
                    
                    data.forEach((item, index) => {
                        const x = padding + index * stepX;
                        const y = height - padding - item.total_requests * stepY;
                        
                        if (index === 0) {
                            ctx.moveTo(x, y);
                        } else {
                            ctx.lineTo(x, y);
                        }
                        
                        // Draw point
                        ctx.fillStyle = '#007bff';
                        ctx.fillRect(x - 2, y - 2, 4, 4);
                    });
                    
                    ctx.stroke();
                }
            }
        });
        <?php endif; ?>
    </script>

    <style>
        .report-form .form-row {
            display: flex;
            gap: 1rem;
            align-items: end;
        }
        
        .report-form .form-group {
            flex: 1;
        }
        
        .summary-report {
            display: flex;
            flex-direction: column;
            gap: 2rem;
        }
        
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
        }
        
        .summary-card {
            text-align: center;
            padding: 1.5rem;
            background-color: #f8f9fa;
            border-radius: 8px;
            border-left: 4px solid #007bff;
        }
        
        .summary-number {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            color: #495057;
        }
        
        .summary-number.text-success {
            color: #28a745;
        }
        
        .summary-number.text-danger {
            color: #dc3545;
        }
        
        .summary-number.text-warning {
            color: #ffc107;
        }
        
        .summary-label {
            color: #6c757d;
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .summary-insights {
            background-color: #e3f2fd;
            padding: 1.5rem;
            border-radius: 8px;
        }
        
        .summary-insights h5 {
            margin-bottom: 1rem;
            color: #1976d2;
        }
        
        .summary-insights ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .summary-insights li {
            padding: 0.5rem 0;
            border-bottom: 1px solid rgba(25, 118, 210, 0.1);
        }
        
        .summary-insights li:last-child {
            border-bottom: none;
        }
        
        .trends-chart {
            background-color: #f8f9fa;
            padding: 1rem;
            border-radius: 8px;
            text-align: center;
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
        
        @media (max-width: 768px) {
            .report-form .form-row {
                flex-direction: column;
                align-items: stretch;
            }
            
            .summary-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .summary-number {
                font-size: 2rem;
            }
        }
        
        @media print {
            .sidebar,
            .topbar,
            .btn,
            .card-header .btn {
                display: none !important;
            }
            
            .main-content {
                margin-left: 0 !important;
            }
            
            .card {
                border: none !important;
                box-shadow: none !important;
            }
        }
    </style>
</body>
</html>

