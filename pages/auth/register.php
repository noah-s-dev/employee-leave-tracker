<?php
/**
 * Registration Page
 * Employee Leave Tracker CMS
 */

require_once '../../config/config.php';
require_once '../../includes/User.php';
require_once '../../includes/LeaveBalance.php';

// Redirect if already logged in
if (SessionManager::isValidSession()) {
    $user = SessionManager::getCurrentUser();
    if ($user['role'] === 'manager') {
        redirect('pages/manager/dashboard.php');
    } else {
        redirect('pages/employee/dashboard.php');
    }
}

$error = '';
$success = '';
$formData = [];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize input data
    $formData = [
        'username' => sanitizeInput($_POST['username'] ?? ''),
        'email' => sanitizeInput($_POST['email'] ?? ''),
        'first_name' => sanitizeInput($_POST['first_name'] ?? ''),
        'last_name' => sanitizeInput($_POST['last_name'] ?? ''),
        'department' => sanitizeInput($_POST['department'] ?? ''),
        'phone' => sanitizeInput($_POST['phone'] ?? ''),
        'password' => $_POST['password'] ?? '',
        'confirm_password' => $_POST['confirm_password'] ?? ''
    ];
    
    // Validation
    $errors = [];
    
    if (empty($formData['username'])) {
        $errors[] = 'Username is required.';
    } elseif (strlen($formData['username']) < 3) {
        $errors[] = 'Username must be at least 3 characters long.';
    }
    
    if (empty($formData['email'])) {
        $errors[] = 'Email is required.';
    } elseif (!validateEmail($formData['email'])) {
        $errors[] = 'Please enter a valid email address.';
    }
    
    if (empty($formData['first_name'])) {
        $errors[] = 'First name is required.';
    }
    
    if (empty($formData['last_name'])) {
        $errors[] = 'Last name is required.';
    }
    
    if (empty($formData['password'])) {
        $errors[] = 'Password is required.';
    } elseif (strlen($formData['password']) < 6) {
        $errors[] = 'Password must be at least 6 characters long.';
    }
    
    if ($formData['password'] !== $formData['confirm_password']) {
        $errors[] = 'Passwords do not match.';
    }
    
    // Check for existing username/email
    if (empty($errors)) {
        try {
            $userModel = new User();
            
            if ($userModel->usernameExists($formData['username'])) {
                $errors[] = 'Username already exists. Please choose a different one.';
            }
            
            if ($userModel->emailExists($formData['email'])) {
                $errors[] = 'Email already exists. Please use a different email address.';
            }
        } catch (Exception $e) {
            $errors[] = 'Registration failed. Please try again.';
            error_log("Registration validation error: " . $e->getMessage());
        }
    }
    
    // Create user if no errors
    if (empty($errors)) {
        try {
            $userModel = new User();
            $userId = $userModel->create($formData);
            
            if ($userId) {
                // Initialize leave balance for new user
                $leaveBalance = new LeaveBalance();
                $leaveBalance->initializeForUser($userId);
                
                setFlashMessage('success', 'Registration successful! Please log in with your credentials.');
                redirect('pages/auth/login.php');
            } else {
                $error = 'Registration failed. Please try again.';
            }
        } catch (Exception $e) {
            $error = 'Registration failed. Please try again.';
            error_log("Registration error: " . $e->getMessage());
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
    <title>Create Account - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .register-container {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            position: relative;
            overflow: hidden;
        }
        
        .register-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grid" width="10" height="10" patternUnits="userSpaceOnUse"><path d="M 10 0 L 0 0 0 10" fill="none" stroke="rgba(255,255,255,0.1)" stroke-width="0.5"/></pattern></defs><rect width="100" height="100" fill="url(%23grid)"/></svg>');
            opacity: 0.3;
        }
        
        .register-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            padding: 50px 40px;
            width: 100%;
            max-width: 600px;
            position: relative;
            z-index: 1;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .register-header {
            text-align: center;
            margin-bottom: 40px;
        }
        
        .register-header .logo {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }
        
        .register-header .logo i {
            font-size: 2rem;
            color: white;
        }
        
        .register-header h1 {
            color: #2d3748;
            font-size: 2.2rem;
            font-weight: 700;
            margin-bottom: 10px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .register-header p {
            color: #718096;
            font-size: 1.1rem;
            margin: 0;
        }
        
        .form-row {
            display: flex;
            gap: 20px;
            margin-bottom: 25px;
        }
        
        .form-row .form-group {
            flex: 1;
        }
        
        .form-group {
            margin-bottom: 25px;
            text-align: left;
        }
        
        .form-group label {
            display: block;
            color: #4a5568;
            font-weight: 600;
            margin-bottom: 8px;
            font-size: 0.95rem;
        }
        
        .form-group .input-wrapper {
            position: relative;
        }
        
        .form-group .input-wrapper i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #a0aec0;
            font-size: 1.1rem;
        }
        
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 15px 15px 15px 45px;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: white;
            color: #2d3748;
        }
        
        .form-group select {
            padding-left: 15px;
        }
        
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
            transform: translateY(-1px);
        }
        
        .form-group input::placeholder {
            color: #a0aec0;
        }
        
        .btn-register {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 10px;
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }
        
        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 30px rgba(102, 126, 234, 0.4);
        }
        
        .btn-register:active {
            transform: translateY(0);
        }
        
        .register-footer {
            text-align: center;
            margin-top: 30px;
            padding-top: 25px;
            border-top: 1px solid #e2e8f0;
        }
        
        .register-footer p {
            color: #718096;
            margin: 0;
        }
        
        .register-footer a {
            color: #667eea;
            font-weight: 600;
            text-decoration: none;
            transition: color 0.3s ease;
        }
        
        .register-footer a:hover {
            color: #764ba2;
            text-decoration: underline;
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            font-weight: 500;
            border: none;
        }
        
        .alert-error {
            background: #fed7d7;
            color: #c53030;
            border-left: 4px solid #e53e3e;
        }
        
        .alert-success {
            background: #c6f6d5;
            color: #2f855a;
            border-left: 4px solid #38a169;
        }
        
        .required-field {
            color: #e53e3e;
            font-weight: 600;
        }
        
        .form-note {
            font-size: 0.9rem;
            color: #718096;
            margin-top: 5px;
        }
        
        @media (max-width: 768px) {
            .form-row {
                flex-direction: column;
                gap: 0;
            }
            
            .register-card {
                padding: 40px 30px;
                margin: 20px;
            }
        }
        
        @media (max-width: 480px) {
            .register-card {
                padding: 30px 20px;
            }
            
            .register-header h1 {
                font-size: 1.8rem;
            }
            
            .register-header .logo {
                width: 60px;
                height: 60px;
            }
            
            .register-header .logo i {
                font-size: 1.5rem;
            }
        }
        
        .text-center {
            text-align: center;
        }
        
        .my-2 {
            margin-top: 0.5rem;
            margin-bottom: 0.5rem;
        }
        
        .fw-bold {
            font-weight: bold;
        }
        
        .text-decoration-none {
            text-decoration: none;
        }
        
        .text-center.my-2 {
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid #e2e8f0;
        }
        
        .text-center.my-2 span {
            color: #718096;
            font-size: 0.9rem;
        }
        
        .text-center.my-2 a {
            color: #667eea;
            font-weight: 600;
            transition: color 0.3s ease;
        }
        
        .text-center.my-2 a:hover {
            color: #764ba2;
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="register-card">
            <div class="register-header">
                <div class="logo">
                    <i class="fas fa-user-plus"></i>
                </div>
                <h1>Create Account</h1>
                <p>Join <?php echo APP_NAME; ?> and start managing your leave requests</p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" class="register-form">
                <div class="form-row">
                    <div class="form-group">
                        <label for="first_name">First Name <span class="required-field">*</span></label>
                        <div class="input-wrapper">
                            <i class="fas fa-user"></i>
                            <input type="text" id="first_name" name="first_name" 
                                   value="<?php echo htmlspecialchars($formData['first_name'] ?? ''); ?>" 
                                   placeholder="Enter your first name"
                                   required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="last_name">Last Name <span class="required-field">*</span></label>
                        <div class="input-wrapper">
                            <i class="fas fa-user"></i>
                            <input type="text" id="last_name" name="last_name" 
                                   value="<?php echo htmlspecialchars($formData['last_name'] ?? ''); ?>" 
                                   placeholder="Enter your last name"
                                   required>
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="username">Username <span class="required-field">*</span></label>
                    <div class="input-wrapper">
                        <i class="fas fa-at"></i>
                        <input type="text" id="username" name="username" 
                               value="<?php echo htmlspecialchars($formData['username'] ?? ''); ?>" 
                               placeholder="Choose a username"
                               required autocomplete="username">
                    </div>
                    <div class="form-note">At least 3 characters, letters and numbers only</div>
                </div>
                
                <div class="form-group">
                    <label for="email">Email Address <span class="required-field">*</span></label>
                    <div class="input-wrapper">
                        <i class="fas fa-envelope"></i>
                        <input type="email" id="email" name="email" 
                               value="<?php echo htmlspecialchars($formData['email'] ?? ''); ?>" 
                               placeholder="Enter your email address"
                               required autocomplete="email">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="department">Department</label>
                        <div class="input-wrapper">
                            <i class="fas fa-building"></i>
                            <select id="department" name="department">
                                <option value="">Select Department</option>
                                <option value="IT" <?php echo ($formData['department'] ?? '') === 'IT' ? 'selected' : ''; ?>>IT</option>
                                <option value="HR" <?php echo ($formData['department'] ?? '') === 'HR' ? 'selected' : ''; ?>>HR</option>
                                <option value="Sales" <?php echo ($formData['department'] ?? '') === 'Sales' ? 'selected' : ''; ?>>Sales</option>
                                <option value="Marketing" <?php echo ($formData['department'] ?? '') === 'Marketing' ? 'selected' : ''; ?>>Marketing</option>
                                <option value="Finance" <?php echo ($formData['department'] ?? '') === 'Finance' ? 'selected' : ''; ?>>Finance</option>
                                <option value="Operations" <?php echo ($formData['department'] ?? '') === 'Operations' ? 'selected' : ''; ?>>Operations</option>
                                <option value="Administration" <?php echo ($formData['department'] ?? '') === 'Administration' ? 'selected' : ''; ?>>Administration</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="phone">Phone Number</label>
                        <div class="input-wrapper">
                            <i class="fas fa-phone"></i>
                            <input type="tel" id="phone" name="phone" 
                                   value="<?php echo htmlspecialchars($formData['phone'] ?? ''); ?>" 
                                   placeholder="Enter your phone number">
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="password">Password <span class="required-field">*</span></label>
                        <div class="input-wrapper">
                            <i class="fas fa-lock"></i>
                            <input type="password" id="password" name="password" 
                                   placeholder="Create a password"
                                   required>
                        </div>
                        <div class="form-note">Must be at least 6 characters long</div>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Confirm Password <span class="required-field">*</span></label>
                        <div class="input-wrapper">
                            <i class="fas fa-lock"></i>
                            <input type="password" id="confirm_password" name="confirm_password" 
                                   placeholder="Confirm your password"
                                   required>
                        </div>
                    </div>
                </div>
                
                <button type="submit" class="btn-register">
                    <i class="fas fa-user-plus"></i>
                    Create Account
                </button>
            </form>
            
            <div class="register-footer">
                <p>Already have an account? <a href="login.php">Sign in here</a></p>
            </div>
            
            <div class="text-center my-2">
                <div>
                    <span>© 2025 .  </span>
                    <span class="text- ">Developed by </span>
                    <a href="https://rivertheme.com" class="fw-bold text-decoration-none" target="_blank" rel="noopener">RiverTheme</a>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Password confirmation validation
        document.getElementById('confirm_password').addEventListener('input', function() {
            const password = document.getElementById('password').value;
            const confirmPassword = this.value;
            
            if (password !== confirmPassword) {
                this.setCustomValidity('Passwords do not match');
            } else {
                this.setCustomValidity('');
            }
        });
    </script>
</body>
</html>

