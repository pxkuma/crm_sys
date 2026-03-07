<?php
define('NO_AUTH', true);
session_start();

// If already logged in, go to dashboard
if (!empty($_SESSION['auth_user'])) {
    header('Location: index.php');
    exit;
}

// Check if OTP was verified
if (!isset($_SESSION['otp_verified']) || !$_SESSION['otp_verified']) {
    header('Location: forgot_password.php');
    exit;
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'reset_password') {
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        // Validate passwords
        if (empty($new_password) || strlen($new_password) < 6) {
            $error = 'Password must be at least 6 characters long.';
        } elseif ($new_password !== $confirm_password) {
            $error = 'Passwords do not match.';
        } else {
            // Update password in credentials file
            $creds = require __DIR__ . '/credentials.php';
            $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
            
            $content = "<?php\nreturn [\n    'username' => '" . addslashes($creds['username']) . "',\n    'password_hash' => '" . addslashes($new_hash) . "',\n    'recovery_hash' => '" . addslashes($creds['recovery_hash'] ?? '') . "'\n];\n?>\n";
            
            $tmp = __DIR__ . '/credentials.php.tmp';
            if (file_put_contents($tmp, $content, LOCK_EX) !== false && rename($tmp, __DIR__ . '/credentials.php')) {
                // Clear OTP session
                unset($_SESSION['password_reset_otp']);
                unset($_SESSION['password_reset_expiry']);
                unset($_SESSION['password_reset_attempts']);
                unset($_SESSION['otp_verified']);
                
                $message = 'Password has been reset successfully! You can now login with your new password.';
                
                // Redirect to login after 3 seconds
                header('refresh:3;url=login.php');
            } else {
                @unlink($tmp);
                $error = 'Failed to update password. Please try again.';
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
    <title>Reset Password - CRM</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { 
            background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .reset-card { 
            max-width: 450px; 
            margin: 20px;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
        }
        .card-header {
            background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
            color: white;
            border-radius: 20px 20px 0 0 !important;
            padding: 30px;
            text-align: center;
        }
        .card-body {
            padding: 40px;
        }
        .btn-primary {
            background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
            border: none;
            border-radius: 10px;
            padding: 12px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(52, 152, 219, 0.3);
        }
        .form-control {
            border-radius: 10px;
            border: 2px solid #e9ecef;
            padding: 12px 15px;
            transition: all 0.3s ease;
        }
        .form-control:focus {
            border-color: #3498db;
            box-shadow: 0 0 0 0.2rem rgba(52, 152, 219, 0.25);
        }
        .back-link {
            color: #3498db;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        .back-link:hover {
            color: #2c3e50;
            text-decoration: underline;
        }
        .alert {
            border-radius: 10px;
            border: none;
        }
        .alert-success {
            background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
            color: #155724;
        }
        .alert-danger {
            background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%);
            color: #721c24;
        }
        .password-strength {
            margin-top: 5px;
            font-size: 12px;
        }
        .strength-weak { color: #dc3545; }
        .strength-medium { color: #ffc107; }
        .strength-strong { color: #28a745; }
    </style>
</head>
<body>
    <div class="card reset-card shadow-lg">
        <div class="card-header">
            <h4 class="mb-0">
                <i class="fas fa-key me-2"></i>
                Reset Password
            </h4>
            <p class="mb-0 mt-2 opacity-75">Create your new password</p>
        </div>
        <div class="card-body">
            <?php if (!empty($message)) : ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle me-2"></i>
                <?php echo htmlspecialchars($message); ?>
                <br><small>Redirecting to login page...</small>
            </div>
            <?php endif; ?>
            
            <?php if (!empty($error)) : ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle me-2"></i>
                <?php echo htmlspecialchars($error); ?>
            </div>
            <?php endif; ?>
            
            <?php if (empty($message)) : ?>
            <form method="POST">
                <input type="hidden" name="action" value="reset_password">
                <div class="mb-4">
                    <label class="form-label fw-bold">New Password</label>
                    <input type="password" class="form-control" name="new_password" id="new_password" required minlength="6">
                    <div class="password-strength" id="password-strength"></div>
                    <small class="text-muted">Minimum 6 characters</small>
                </div>
                <div class="mb-4">
                    <label class="form-label fw-bold">Confirm Password</label>
                    <input type="password" class="form-control" name="confirm_password" id="confirm_password" required minlength="6">
                    <div class="password-strength" id="confirm-strength"></div>
                </div>
                <button type="submit" class="btn btn-primary w-100 mb-3">
                    <i class="fas fa-save me-2"></i>
                    Reset Password
                </button>
            </form>
            <?php endif; ?>
            
            <div class="text-center">
                <a href="/pages/login.php" class="back-link">
                    <i class="fas fa-arrow-left me-1"></i>
                    Back to Login
                </a>
            </div>
        </div>
    </div>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/js/all.min.js"></script>
    <script>
        // Password strength checker
        document.addEventListener('DOMContentLoaded', function() {
            const newPassword = document.getElementById('new_password');
            const confirmPassword = document.getElementById('confirm_password');
            const passwordStrength = document.getElementById('password-strength');
            const confirmStrength = document.getElementById('confirm-strength');
            
            if (newPassword) {
                newPassword.addEventListener('input', function() {
                    const password = this.value;
                    const strength = checkPasswordStrength(password);
                    passwordStrength.textContent = strength.text;
                    passwordStrength.className = 'password-strength ' + strength.class;
                });
            }
            
            if (confirmPassword) {
                confirmPassword.addEventListener('input', function() {
                    const newPass = newPassword.value;
                    const confirmPass = this.value;
                    
                    if (confirmPass.length > 0) {
                        if (newPass === confirmPass) {
                            confirmStrength.textContent = '✓ Passwords match';
                            confirmStrength.className = 'password-strength strength-strong';
                        } else {
                            confirmStrength.textContent = '✗ Passwords do not match';
                            confirmStrength.className = 'password-strength strength-weak';
                        }
                    } else {
                        confirmStrength.textContent = '';
                        confirmStrength.className = 'password-strength';
                    }
                });
            }
            
            function checkPasswordStrength(password) {
                if (password.length < 6) {
                    return { text: 'Too short', class: 'strength-weak' };
                } else if (password.length < 8) {
                    return { text: 'Weak', class: 'strength-weak' };
                } else if (password.length < 12) {
                    return { text: 'Medium', class: 'strength-medium' };
                } else {
                    return { text: 'Strong', class: 'strength-strong' };
                }
            }
        });
    </script>
</body>
</html>
