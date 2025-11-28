<?php
/**
 * Main Index Page
 * Employee Leave Tracker CMS
 */

require_once 'config/config.php';

// Check if user is logged in and redirect accordingly
if (SessionManager::isValidSession()) {
    $user = SessionManager::getCurrentUser();
    
    if ($user['role'] === 'manager') {
        redirect('pages/manager/dashboard.php');
    } else {
        redirect('pages/employee/dashboard.php');
    }
} else {
    redirect('pages/auth/login.php');
}
?>

