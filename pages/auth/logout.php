<?php
/**
 * Logout Page
 * Employee Leave Tracker CMS
 */

require_once '../../config/config.php';

// Destroy session and redirect to login
SessionManager::destroySession();
setFlashMessage('success', 'You have been successfully logged out.');
redirect('pages/auth/login.php');
?>

