<?php
/**
 * Employee Profile Page
 * Employee Leave Tracker CMS
 */

require_once '../../config/config.php';
require_once '../../includes/User.php';

// Require employee login
SessionManager::requireLogin();
$user = SessionManager::getCurrentUser();

// Redirect managers to their dashboard
if ($user['role'] === 'manager') {
    redirect('pages/manager/dashboard.php');
}

$error = '';
$success = '';

// Get full user data
try {
    $userModel = new User();
    $userData = $userModel->findById($user['id']);
} catch (Exception $e) {
    $error = "Error loading profile data.";
    error_log("Profile load error: " . $e->getMessage());
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'update_profile') {
            // Update profile
            $formData = [
                'first_name' => sanitizeInput($_POST['first_name'] ?? ''),
                'last_name' => sanitizeInput($_POST['last_name'] ?? ''),
                'email' => sanitizeInput($_POST['email'] ?? ''),
                'department' => sanitizeInput($_POST['department'] ?? ''),
                'phone' => sanitizeInput($_POST['phone'] ?? '')
            ];
            
            // Validation
            $errors = [];
            
            if (empty($formData['first_name'])) {
                $errors[] = 'First name is required.';
            }
            
            if (empty($formData['last_name'])) {
                $errors[] = 'Last name is required.';
            }
            
            if (empty($formData['email'])) {
                $errors[] = 'Email is required.';
            } elseif (!validateEmail($formData['email'])) {
                $errors[] = 'Please enter a valid email address.';
            }
            
            // Check if email exists for other users
            if (empty($errors)) {
                try {
                    if ($userModel->emailExists($formData['email'], $user['id'])) {
                        $errors[] = 'Email already exists. Please use a different email address.';
                    }
                } catch (Exception $e) {
                    $errors[] = 'Error validating email.';
                    error_log("Email validation error: " . $e->getMessage());
                }
            }
            
            // Update profile if no errors
            if (empty($errors)) {
                try {
                    if ($userModel->updateProfile($user['id'], $formData)) {
                        // Update session data
                        $_SESSION['first_name'] = $formData['first_name'];
                        $_SESSION['last_name'] = $formData['last_name'];
                        $_SESSION['email'] = $formData['email'];
                        $_SESSION['department'] = $formData['department'];
                        
                        // Refresh user data
                        $userData = $userModel->findById($user['id']);
                        $success = 'Profile updated successfully!';
                    } else {
                        $error = 'Failed to update profile. Please try again.';
                    }
                } catch (Exception $e) {
                    $error = 'Failed to update profile. Please try again.';
                    error_log("Profile update error: " . $e->getMessage());
                }
            } else {
                $error = implode('<br>', $errors);
            }
            
        } elseif ($_POST['action'] === 'change_password') {
            // Change password
            $currentPassword = $_POST['current_password'] ?? '';
            $newPassword = $_POST['new_password'] ?? '';
            $confirmPassword = $_POST['confirm_password'] ?? '';
            
            // Validation
            $errors = [];
            
            if (empty($currentPassword)) {
                $errors[] = 'Current password is required.';
            }
            
            if (empty($newPassword)) {
                $errors[] = 'New password is required.';
            } elseif (strlen($newPassword) < 6) {
                $errors[] = 'New password must be at least 6 characters long.';
            }
            
            if ($newPassword !== $confirmPassword) {
                $errors[] = 'New passwords do not match.';
            }
            
            // Verify current password
            if (empty($errors)) {
                try {
                    $authUser = $userModel->authenticate($user['username'], $currentPassword);
                    if (!$authUser) {
                        $errors[] = 'Current password is incorrect.';
                    }
                } catch (Exception $e) {
                    $errors[] = 'Error verifying current password.';
                    error_log("Password verification error: " . $e->getMessage());
                }
            }
            
            // Change password if no errors
            if (empty($errors)) {
                try {
                    if ($userModel->changePassword($user['id'], $newPassword)) {
                        $success = 'Password changed successfully!';
                    } else {
                        $error = 'Failed to change password. Please try again.';
                    }
                } catch (Exception $e) {
                    $error = 'Failed to change password. Please try again.';
                    error_log("Password change error: " . $e->getMessage());
                }
            } else {
                $error = implode('<br>', $errors);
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
    <title>My Profile - <?php echo APP_NAME; ?></title>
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
                <li><a href="leave-history.php">Leave History</a></li>
                <li><a href="profile.php" class="active">My Profile</a></li>
                <li><a href="../auth/logout.php">Logout</a></li>
            </ul>
        </nav>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Top Bar -->
            <div class="topbar">
                <h2>My Profile</h2>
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
                    <!-- Profile Information -->
                    <div class="col">
                        <div class="card">
                            <div class="card-header">
                                <h4 class="card-title">Profile Information</h4>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <input type="hidden" name="action" value="update_profile">
                                    
                                    <div class="form-row">
                                        <div class="form-group">
                                            <label for="first_name">First Name *</label>
                                            <input type="text" id="first_name" name="first_name" 
                                                   value="<?php echo htmlspecialchars($userData['first_name'] ?? ''); ?>" 
                                                   required>
                                        </div>
                                        
                                        <div class="form-group">
                                            <label for="last_name">Last Name *</label>
                                            <input type="text" id="last_name" name="last_name" 
                                                   value="<?php echo htmlspecialchars($userData['last_name'] ?? ''); ?>" 
                                                   required>
                                        </div>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="email">Email Address *</label>
                                        <input type="email" id="email" name="email" 
                                               value="<?php echo htmlspecialchars($userData['email'] ?? ''); ?>" 
                                               required>
                                    </div>
                                    
                                    <div class="form-row">
                                        <div class="form-group">
                                            <label for="department">Department</label>
                                            <select id="department" name="department">
                                                <option value="">Select Department</option>
                                                <option value="IT" <?php echo ($userData['department'] ?? '') === 'IT' ? 'selected' : ''; ?>>IT</option>
                                                <option value="HR" <?php echo ($userData['department'] ?? '') === 'HR' ? 'selected' : ''; ?>>HR</option>
                                                <option value="Sales" <?php echo ($userData['department'] ?? '') === 'Sales' ? 'selected' : ''; ?>>Sales</option>
                                                <option value="Marketing" <?php echo ($userData['department'] ?? '') === 'Marketing' ? 'selected' : ''; ?>>Marketing</option>
                                                <option value="Finance" <?php echo ($userData['department'] ?? '') === 'Finance' ? 'selected' : ''; ?>>Finance</option>
                                                <option value="Operations" <?php echo ($userData['department'] ?? '') === 'Operations' ? 'selected' : ''; ?>>Operations</option>
                                                <option value="Administration" <?php echo ($userData['department'] ?? '') === 'Administration' ? 'selected' : ''; ?>>Administration</option>
                                            </select>
                                        </div>
                                        
                                        <div class="form-group">
                                            <label for="phone">Phone Number</label>
                                            <input type="tel" id="phone" name="phone" 
                                                   value="<?php echo htmlspecialchars($userData['phone'] ?? ''); ?>" 
                                                   placeholder="555-0123">
                                        </div>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-primary">Update Profile</button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Account Information -->
                    <div class="col">
                        <div class="card">
                            <div class="card-header">
                                <h4 class="card-title">Account Information</h4>
                            </div>
                            <div class="card-body">
                                <div class="info-list">
                                    <div class="info-item">
                                        <strong>Username:</strong>
                                        <span><?php echo htmlspecialchars($userData['username'] ?? ''); ?></span>
                                    </div>
                                    
                                    <div class="info-item">
                                        <strong>Role:</strong>
                                        <span class="badge badge-info"><?php echo ucfirst($userData['role'] ?? ''); ?></span>
                                    </div>
                                    
                                    <div class="info-item">
                                        <strong>Hire Date:</strong>
                                        <span><?php echo $userData['hire_date'] ? formatDate($userData['hire_date']) : 'Not set'; ?></span>
                                    </div>
                                    
                                    <div class="info-item">
                                        <strong>Account Created:</strong>
                                        <span><?php echo formatDate($userData['created_at'] ?? '', 'M j, Y g:i A'); ?></span>
                                    </div>
                                    
                                    <div class="info-item">
                                        <strong>Last Updated:</strong>
                                        <span><?php echo formatDate($userData['updated_at'] ?? '', 'M j, Y g:i A'); ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Change Password -->
                        <div class="card">
                            <div class="card-header">
                                <h4 class="card-title">Change Password</h4>
                            </div>
                            <div class="card-body">
                                <form method="POST" id="passwordForm">
                                    <input type="hidden" name="action" value="change_password">
                                    
                                    <div class="form-group">
                                        <label for="current_password">Current Password *</label>
                                        <input type="password" id="current_password" name="current_password" required>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="new_password">New Password *</label>
                                        <input type="password" id="new_password" name="new_password" required>
                                        <small>At least 6 characters</small>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="confirm_password">Confirm New Password *</label>
                                        <input type="password" id="confirm_password" name="confirm_password" required>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-warning">Change Password</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Password confirmation validation
        document.getElementById('confirm_password').addEventListener('input', function() {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = this.value;
            
            if (newPassword !== confirmPassword) {
                this.setCustomValidity('Passwords do not match');
            } else {
                this.setCustomValidity('');
            }
        });
        
        // Form submission confirmation for password change
        document.getElementById('passwordForm').addEventListener('submit', function(e) {
            if (!confirm('Are you sure you want to change your password?')) {
                e.preventDefault();
            }
        });
    </script>

    <style>
        .info-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        
        .info-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.75rem 0;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .info-item:last-child {
            border-bottom: none;
        }
        
        .info-item strong {
            color: #495057;
            font-weight: 600;
        }
        
        .info-item span {
            color: #6c757d;
        }
        
        @media (max-width: 768px) {
            .info-item {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.25rem;
            }
        }
    </style>
</body>
</html>

