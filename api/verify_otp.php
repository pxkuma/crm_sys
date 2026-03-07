<?php
define('NO_AUTH', true);
session_start();

// If already logged in, go to dashboard
if (!empty($_SESSION['auth_user'])) {
    header('Location: index.php');
    exit;
}

$message = '';
$error = '';

// Check if OTP session exists
if (!isset($_SESSION['password_reset_otp']) || !isset($_SESSION['password_reset_expiry'])) {
    header('Location: forgot_password.php');
    exit;
}

// Check if OTP has expired
if (time() > $_SESSION['password_reset_expiry']) {
    unset($_SESSION['password_reset_otp']);
    unset($_SESSION['password_reset_expiry']);
    unset($_SESSION['password_reset_attempts']);
    header('Location: forgot_password.php?expired=1');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'verify_otp') {
        $entered_otp = trim($_POST['otp'] ?? '');
        
        // Check attempt limit
        if (!isset($_SESSION['password_reset_attempts'])) {
            $_SESSION['password_reset_attempts'] = 0;
        }
        
        if ($_SESSION['password_reset_attempts'] >= 3) {
            $error = 'Too many failed attempts. Please request a new OTP.';
            unset($_SESSION['password_reset_otp']);
            unset($_SESSION['password_reset_expiry']);
            unset($_SESSION['password_reset_attempts']);
        } else {
            if ($entered_otp === $_SESSION['password_reset_otp']) {
                // OTP verified successfully
                $_SESSION['otp_verified'] = true;
                header('Location: reset_password.php');
                exit;
            } else {
                $_SESSION['password_reset_attempts']++;
                $remaining_attempts = 3 - $_SESSION['password_reset_attempts'];
                if ($remaining_attempts > 0) {
                    $error = "Invalid OTP. You have {$remaining_attempts} attempt(s) remaining.";
                } else {
                    $error = 'Invalid OTP. Maximum attempts reached. Please request a new OTP.';
                    unset($_SESSION['password_reset_otp']);
                    unset($_SESSION['password_reset_expiry']);
                    unset($_SESSION['password_reset_attempts']);
                }
            }
        }
    }
}

// Calculate remaining time
$remaining_time = $_SESSION['password_reset_expiry'] - time();
$remaining_minutes = max(0, floor($remaining_time / 60));
$remaining_seconds = max(0, $remaining_time % 60);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify OTP - CRM</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { 
            background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .verify-card { 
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
        .otp-input {
            font-size: 24px;
            text-align: center;
            letter-spacing: 10px;
            font-weight: bold;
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
        .timer {
            background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%);
            color: #856404;
            padding: 15px;
            border-radius: 10px;
            text-align: center;
            margin-bottom: 20px;
            font-weight: 600;
        }
        .timer-expired {
            background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%);
            color: #721c24;
        }
    </style>
</head>
<body>
    <div class="card verify-card shadow-lg">
        <div class="card-header">
            <h4 class="mb-0">
                <i class="fas fa-shield-alt me-2"></i>
                Verify OTP
            </h4>
            <p class="mb-0 mt-2 opacity-75">Enter the 6-digit code from your email</p>
        </div>
        <div class="card-body">
            <div class="timer" id="timer">
                <i class="fas fa-clock me-2"></i>
                OTP expires in: <span id="countdown"><?php echo sprintf('%02d:%02d', $remaining_minutes, $remaining_seconds); ?></span>
            </div>
            
            <?php if (!empty($error)) : ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle me-2"></i>
                <?php echo htmlspecialchars($error); ?>
            </div>
            <?php endif; ?>
            
            <form method="POST">
                <input type="hidden" name="action" value="verify_otp">
                <div class="mb-4">
                    <label class="form-label fw-bold">Enter 6-Digit OTP</label>
                    <input type="text" class="form-control otp-input" name="otp" maxlength="6" pattern="[0-9]{6}" required autocomplete="off">
                    <small class="text-muted">Check your email for the verification code</small>
                </div>
                <button type="submit" class="btn btn-primary w-100 mb-3">
                    <i class="fas fa-check me-2"></i>
                    Verify OTP
                </button>
            </form>
            
            <div class="text-center">
                <a href="forgot_password.php" class="back-link">
                    <i class="fas fa-arrow-left me-1"></i>
                    Back to Forgot Password
                </a>
            </div>
        </div>
    </div>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/js/all.min.js"></script>
    <script>
        // Auto-format OTP input
        document.addEventListener('DOMContentLoaded', function() {
            const otpInput = document.querySelector('.otp-input');
            if (otpInput) {
                otpInput.addEventListener('input', function(e) {
                    // Remove non-numeric characters
                    e.target.value = e.target.value.replace(/[^0-9]/g, '');
                });
                
                // Focus on OTP input when page loads
                otpInput.focus();
            }
            
            // Countdown timer
            let timeLeft = <?php echo $remaining_time; ?>;
            const timerElement = document.getElementById('countdown');
            const timerContainer = document.getElementById('timer');
            
            const countdown = setInterval(function() {
                const minutes = Math.floor(timeLeft / 60);
                const seconds = timeLeft % 60;
                
                timerElement.textContent = `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
                
                if (timeLeft <= 0) {
                    clearInterval(countdown);
                    timerContainer.className = 'timer timer-expired';
                    timerElement.textContent = 'EXPIRED';
                    // Redirect to forgot password page
                    setTimeout(function() {
                        window.location.href = 'forgot_password.php?expired=1';
                    }, 2000);
                }
                
                timeLeft--;
            }, 1000);
        });
    </script>
</body>
</html>
