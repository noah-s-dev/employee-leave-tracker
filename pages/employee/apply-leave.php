<?php
/**
 * Apply for Leave Page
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

$error = '';
$success = '';
$formData = [];

try {
    // Get leave types
    $leaveTypeModel = new LeaveType();
    $leaveTypes = $leaveTypeModel->getAll();
    
    // Get user's leave balance
    $leaveBalance = new LeaveBalance();
    $userBalance = $leaveBalance->getUserBalance($user['id']);
    
} catch (Exception $e) {
    $error = "Error loading form data: " . $e->getMessage();
    error_log($error);
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize input data
    $formData = [
        'leave_type_id' => (int)($_POST['leave_type_id'] ?? 0),
        'start_date' => sanitizeInput($_POST['start_date'] ?? ''),
        'end_date' => sanitizeInput($_POST['end_date'] ?? ''),
        'reason' => sanitizeInput($_POST['reason'] ?? '')
    ];
    
    // Validation
    $errors = [];
    
    if (empty($formData['leave_type_id'])) {
        $errors[] = 'Please select a leave type.';
    }
    
    if (empty($formData['start_date'])) {
        $errors[] = 'Please select a start date.';
    }
    
    if (empty($formData['end_date'])) {
        $errors[] = 'Please select an end date.';
    }
    
    if (empty($formData['reason'])) {
        $errors[] = 'Please provide a reason for your leave.';
    }
    
    // Date validation
    if (!empty($formData['start_date']) && !empty($formData['end_date'])) {
        $startDate = new DateTime($formData['start_date']);
        $endDate = new DateTime($formData['end_date']);
        $today = new DateTime();
        
        if ($startDate < $today) {
            $errors[] = 'Start date cannot be in the past.';
        }
        
        if ($endDate < $startDate) {
            $errors[] = 'End date cannot be before start date.';
        }
        
        // Calculate total days
        $totalDays = calculateDays($formData['start_date'], $formData['end_date']);
        
        if ($totalDays > 365) {
            $errors[] = 'Leave duration cannot exceed 365 days.';
        }
    }
    
    // Check for overlapping requests and sufficient balance
    if (empty($errors)) {
        try {
            $leaveRequestModel = new LeaveRequest();
            
            // Check for overlapping requests
            if ($leaveRequestModel->hasOverlappingRequests($user['id'], $formData['start_date'], $formData['end_date'])) {
                $errors[] = 'You have overlapping leave requests for the selected dates.';
            }
            
            // Check leave balance
            if (!$leaveBalance->hasSufficientBalance($user['id'], $formData['leave_type_id'], $totalDays)) {
                $balance = $leaveBalance->getUserBalanceByType($user['id'], $formData['leave_type_id']);
                $remainingDays = $balance ? $balance['remaining_days'] : 0;
                $errors[] = "Insufficient leave balance. You have {$remainingDays} days remaining for this leave type.";
            }
            
        } catch (Exception $e) {
            $errors[] = 'Error validating leave request. Please try again.';
            error_log("Leave validation error: " . $e->getMessage());
        }
    }
    
    // Create leave request if no errors
    if (empty($errors)) {
        try {
            $formData['user_id'] = $user['id'];
            $requestId = $leaveRequestModel->create($formData);
            
            if ($requestId) {
                setFlashMessage('success', 'Leave request submitted successfully! You will be notified once it is reviewed.');
                redirect('pages/employee/dashboard.php');
            } else {
                $error = 'Failed to submit leave request. Please try again.';
            }
        } catch (Exception $e) {
            $error = 'Failed to submit leave request. Please try again.';
            error_log("Leave creation error: " . $e->getMessage());
        }
    } else {
        $error = implode('<br>', $errors);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Apply for Leave - <?php echo APP_NAME; ?></title>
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
                <li><a href="apply-leave.php" class="active">Apply for Leave</a></li>
                <li><a href="leave-history.php">Leave History</a></li>
                <li><a href="profile.php">My Profile</a></li>
                <li><a href="../auth/logout.php">Logout</a></li>
            </ul>
        </nav>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Top Bar -->
            <div class="topbar">
                <h2>Apply for Leave</h2>
                <div class="user-info">
                    <strong><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></strong>
                </div>
            </div>

            <!-- Content Area -->
            <div class="content-area">
                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <?php echo htmlspecialchars($success); ?>
                    </div>
                <?php endif; ?>

                <div class="row">
                    <!-- Leave Application Form -->
                    <div class="col">
                        <div class="card">
                            <div class="card-header">
                                <h4 class="card-title">Leave Application Form</h4>
                            </div>
                            <div class="card-body">
                                <form method="POST" id="leaveForm">
                                    <div class="form-group">
                                        <label for="leave_type_id">Leave Type *</label>
                                        <select id="leave_type_id" name="leave_type_id" required>
                                            <option value="">Select Leave Type</option>
                                            <?php foreach ($leaveTypes as $type): ?>
                                                <option value="<?php echo $type['id']; ?>" 
                                                        <?php echo ($formData['leave_type_id'] ?? 0) == $type['id'] ? 'selected' : ''; ?>
                                                        data-max-days="<?php echo $type['max_days_per_year']; ?>">
                                                    <?php echo htmlspecialchars($type['name']); ?>
                                                    <?php if ($type['description']): ?>
                                                        - <?php echo htmlspecialchars($type['description']); ?>
                                                    <?php endif; ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="form-row">
                                        <div class="form-group">
                                            <label for="start_date">Start Date *</label>
                                            <input type="date" id="start_date" name="start_date" 
                                                   value="<?php echo htmlspecialchars($formData['start_date'] ?? ''); ?>" 
                                                   min="<?php echo date('Y-m-d'); ?>" required>
                                        </div>

                                        <div class="form-group">
                                            <label for="end_date">End Date *</label>
                                            <input type="date" id="end_date" name="end_date" 
                                                   value="<?php echo htmlspecialchars($formData['end_date'] ?? ''); ?>" 
                                                   min="<?php echo date('Y-m-d'); ?>" required>
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label for="total_days">Total Days</label>
                                        <input type="text" id="total_days" readonly 
                                               class="form-control-readonly" value="0">
                                        <small>This will be calculated automatically based on your selected dates</small>
                                    </div>

                                    <div class="form-group">
                                        <label for="reason">Reason for Leave *</label>
                                        <textarea id="reason" name="reason" rows="4" required 
                                                  placeholder="Please provide a detailed reason for your leave request..."><?php echo htmlspecialchars($formData['reason'] ?? ''); ?></textarea>
                                    </div>

                                    <div class="form-actions">
                                        <button type="submit" class="btn btn-primary">Submit Leave Request</button>
                                        <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Leave Balance Sidebar -->
                    <div class="col">
                        <div class="card">
                            <div class="card-header">
                                <h4 class="card-title">Your Leave Balance</h4>
                            </div>
                            <div class="card-body">
                                <?php if (!empty($userBalance)): ?>
                                    <div class="balance-list">
                                        <?php foreach ($userBalance as $balance): ?>
                                            <div class="balance-item" data-leave-type="<?php echo $balance['leave_type_id']; ?>">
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

                        <!-- Leave Guidelines -->
                        <div class="card">
                            <div class="card-header">
                                <h4 class="card-title">Leave Guidelines</h4>
                            </div>
                            <div class="card-body">
                                <ul class="guidelines-list">
                                    <li>Submit leave requests at least 2 weeks in advance</li>
                                    <li>Emergency leave can be applied retroactively with proper documentation</li>
                                    <li>Leave requests are subject to manager approval</li>
                                    <li>You will receive email notification once your request is reviewed</li>
                                    <li>Check your leave balance before applying</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Calculate total days when dates change
        function calculateTotalDays() {
            const startDate = document.getElementById('start_date').value;
            const endDate = document.getElementById('end_date').value;
            const totalDaysField = document.getElementById('total_days');
            
            if (startDate && endDate) {
                const start = new Date(startDate);
                const end = new Date(endDate);
                
                if (end >= start) {
                    const timeDiff = end.getTime() - start.getTime();
                    const daysDiff = Math.ceil(timeDiff / (1000 * 3600 * 24)) + 1;
                    totalDaysField.value = daysDiff;
                } else {
                    totalDaysField.value = 0;
                }
            } else {
                totalDaysField.value = 0;
            }
        }
        
        // Update end date minimum when start date changes
        function updateEndDateMin() {
            const startDate = document.getElementById('start_date').value;
            const endDateField = document.getElementById('end_date');
            
            if (startDate) {
                endDateField.min = startDate;
                if (endDateField.value && endDateField.value < startDate) {
                    endDateField.value = startDate;
                }
            }
            calculateTotalDays();
        }
        
        // Event listeners
        document.getElementById('start_date').addEventListener('change', updateEndDateMin);
        document.getElementById('end_date').addEventListener('change', calculateTotalDays);
        
        // Highlight selected leave type balance
        document.getElementById('leave_type_id').addEventListener('change', function() {
            const selectedType = this.value;
            const balanceItems = document.querySelectorAll('.balance-item');
            
            balanceItems.forEach(item => {
                if (item.dataset.leaveType === selectedType) {
                    item.style.backgroundColor = '#e3f2fd';
                    item.style.border = '2px solid #2196f3';
                } else {
                    item.style.backgroundColor = '';
                    item.style.border = '';
                }
            });
        });
        
        // Form validation
        document.getElementById('leaveForm').addEventListener('submit', function(e) {
            const startDate = new Date(document.getElementById('start_date').value);
            const endDate = new Date(document.getElementById('end_date').value);
            const today = new Date();
            today.setHours(0, 0, 0, 0);
            
            if (startDate < today) {
                e.preventDefault();
                alert('Start date cannot be in the past.');
                return;
            }
            
            if (endDate < startDate) {
                e.preventDefault();
                alert('End date cannot be before start date.');
                return;
            }
            
            const totalDays = parseInt(document.getElementById('total_days').value);
            if (totalDays <= 0) {
                e.preventDefault();
                alert('Please select valid dates.');
                return;
            }
        });
    </script>

    <style>
        .form-control-readonly {
            background-color: #f8f9fa;
            border: 2px solid #e9ecef;
            color: #6c757d;
        }
        
        .balance-item {
            padding: 1rem;
            margin-bottom: 1rem;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            transition: all 0.2s ease;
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
            content: "✓";
            position: absolute;
            left: 0;
            color: #28a745;
            font-weight: bold;
        }
        
        .form-actions {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
        }
        
        @media (max-width: 768px) {
            .form-actions {
                flex-direction: column;
            }
            
            .form-actions .btn {
                width: 100%;
            }
        }
    </style>
</body>
</html>

