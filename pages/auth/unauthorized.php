<?php
/**
 * Unauthorized Access Page
 * Employee Leave Tracker CMS
 */

require_once '../../config/config.php';

// Check if user is logged in
if (!SessionManager::isValidSession()) {
    redirect('pages/auth/login.php');
}

$user = SessionManager::getCurrentUser();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Access Denied - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body class="error-page">
    <div class="error-container">
        <div class="error-card">
            <div class="error-icon">
                <span>🚫</span>
            </div>
            
            <h1>Access Denied</h1>
            <p>You don't have permission to access this page.</p>
            
            <div class="error-actions">
                <?php if ($user['role'] === 'manager'): ?>
                    <a href="<?php echo url('pages/manager/dashboard.php'); ?>" class="btn btn-primary">
                        Go to Manager Dashboard
                    </a>
                <?php else: ?>
                    <a href="<?php echo url('pages/employee/dashboard.php'); ?>" class="btn btn-primary">
                        Go to Employee Dashboard
                    </a>
                <?php endif; ?>
                
                <a href="<?php echo url('pages/auth/logout.php'); ?>" class="btn btn-secondary">
                    Logout
                </a>
            </div>
        </div>
    </div>
</body>
</html>

