<?php
/**
 * Main Configuration File
 * Employee Leave Tracker CMS
 */

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Application configuration
define('APP_NAME', 'Employee Leave Tracker');
define('APP_VERSION', '1.0.0');
define('APP_URL', 'http://localhost/employee-leave-tracker');

// Security settings
define('SESSION_TIMEOUT', 3600); // 1 hour in seconds
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_TIME', 900); // 15 minutes in seconds

// Date and time settings
define('DEFAULT_TIMEZONE', 'America/New_York');
date_default_timezone_set(DEFAULT_TIMEZONE);

// Include database configuration
require_once __DIR__ . '/database.php';

/**
 * Session Management Class
 */
class SessionManager {
    
    /**
     * Start secure session
     */
    public static function startSession() {
        if (session_status() == PHP_SESSION_NONE) {
            // Set secure session parameters
            ini_set('session.cookie_httponly', 1);
            ini_set('session.use_only_cookies', 1);
            ini_set('session.cookie_secure', 0); // Set to 1 for HTTPS
            
            session_start();
            
            // Regenerate session ID periodically
            if (!isset($_SESSION['created'])) {
                $_SESSION['created'] = time();
            } else if (time() - $_SESSION['created'] > 1800) {
                session_regenerate_id(true);
                $_SESSION['created'] = time();
            }
        }
    }
    
    /**
     * Check if user is logged in
     */
    public static function isLoggedIn() {
        return isset($_SESSION['user_id']) && isset($_SESSION['username']);
    }
    
    /**
     * Check if session is valid
     */
    public static function isValidSession() {
        if (!self::isLoggedIn()) {
            return false;
        }
        
        // Check session timeout
        if (isset($_SESSION['last_activity']) && 
            (time() - $_SESSION['last_activity'] > SESSION_TIMEOUT)) {
            self::destroySession();
            return false;
        }
        
        // Update last activity time
        $_SESSION['last_activity'] = time();
        return true;
    }
    
    /**
     * Get current user data
     */
    public static function getCurrentUser() {
        if (!self::isValidSession()) {
            return null;
        }
        
        return [
            'id' => $_SESSION['user_id'],
            'username' => $_SESSION['username'],
            'email' => $_SESSION['email'],
            'first_name' => $_SESSION['first_name'],
            'last_name' => $_SESSION['last_name'],
            'role' => $_SESSION['role'],
            'department' => $_SESSION['department']
        ];
    }
    
    /**
     * Check if user has specific role
     */
    public static function hasRole($role) {
        return self::isValidSession() && $_SESSION['role'] === $role;
    }
    
    /**
     * Check if user is manager
     */
    public static function isManager() {
        return self::hasRole('manager');
    }
    
    /**
     * Check if user is employee
     */
    public static function isEmployee() {
        return self::hasRole('employee');
    }
    
    /**
     * Set user session data
     */
    public static function setUserSession($user) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['first_name'] = $user['first_name'];
        $_SESSION['last_name'] = $user['last_name'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['department'] = $user['department'];
        $_SESSION['last_activity'] = time();
        $_SESSION['login_time'] = time();
    }
    
    /**
     * Destroy session
     */
    public static function destroySession() {
        session_unset();
        session_destroy();
        
        // Clear session cookie
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
    }
    
    /**
     * Redirect to login if not authenticated
     */
    public static function requireLogin() {
        if (!self::isValidSession()) {
            redirect('pages/auth/login.php');
        }
    }
    
    /**
     * Require specific role
     */
    public static function requireRole($role) {
        self::requireLogin();
        if (!self::hasRole($role)) {
            redirect('pages/auth/unauthorized.php');
        }
    }
}

/**
 * Utility Functions
 */

/**
 * Build URL using APP_URL
 */
function url($path = '') {
    $baseUrl = rtrim(APP_URL, '/');
    $path = ltrim($path, '/');
    return $baseUrl . ($path ? '/' . $path : '');
}

/**
 * Redirect to a page
 */
function redirect($url) {
    // If URL doesn't start with http:// or https://, treat it as a relative path
    if (!preg_match('/^https?:\/\//', $url)) {
        $url = url($url);
    }
    header("Location: $url");
    exit();
}

/**
 * Display flash message
 */
function setFlashMessage($type, $message) {
    $_SESSION['flash_message'] = [
        'type' => $type,
        'message' => $message
    ];
}

/**
 * Get and clear flash message
 */
function getFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $message;
    }
    return null;
}

/**
 * Format date for display
 */
function formatDate($date, $format = 'M d, Y') {
    return date($format, strtotime($date));
}

/**
 * Calculate days between two dates
 */
function calculateDays($start_date, $end_date) {
    $start = new DateTime($start_date);
    $end = new DateTime($end_date);
    $interval = $start->diff($end);
    return $interval->days + 1; // Include both start and end dates
}

/**
 * Get leave status badge class
 */
function getStatusBadgeClass($status) {
    switch ($status) {
        case 'approved':
            return 'badge-success';
        case 'rejected':
            return 'badge-danger';
        case 'pending':
        default:
            return 'badge-warning';
    }
}

// Initialize session
SessionManager::startSession();
?>

