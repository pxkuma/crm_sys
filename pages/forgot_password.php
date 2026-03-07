<?php
define('NO_AUTH', true);
session_start();

// Include SMTP Email Class
require_once 'smtp_email.php';

// SMTP Email Function
function sendEmailSMTP($to, $subject, $message) {
    // Gmail SMTP Configuration
    $smtp = new SMTPEmail(
        'smtp.gmail.com', 
        587, 
        'info@handwriterspublication.com', // Your Gmail address
        'your_app_password_here', // Gmail App Password (not regular password)
        'tls'
    );
    
    return $smtp->send($to, $subject, $message, 'info@handwriterspublication.com', 'CRM System');
}

// If already logged in, go to dashboard
if (!empty($_SESSION['auth_user'])) {
    header('Location: index.php');
    exit;
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'send_otp') {
        // Generate 6-digit OTP
        $otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $otp_expiry = time() + (10 * 60); // 10 minutes
        
        // Store OTP in session
        $_SESSION['password_reset_otp'] = $otp;
        $_SESSION['password_reset_expiry'] = $otp_expiry;
        $_SESSION['password_reset_attempts'] = 0;
        
        // Email configuration - Using Gmail SMTP
        $to = 'info@handwriterspublication.com';
        $subject = 'Password Reset OTP - CRM System';
        $message_body = "
        <html>
        <head>
            <title>Password Reset OTP</title>
        </head>
        <body>
            <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;'>
                <h2 style='color: #333;'>Password Reset Request</h2>
                <p>You have requested to reset your password for the CRM system.</p>
                <div style='background-color: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0;'>
                    <h3 style='color: #007bff; margin: 0;'>Your OTP Code:</h3>
                    <h1 style='color: #28a745; font-size: 36px; margin: 10px 0; letter-spacing: 5px;'>$otp</h1>
                </div>
                <p><strong>Important:</strong></p>
                <ul>
                    <li>This OTP is valid for 10 minutes only</li>
                    <li>Do not share this code with anyone</li>
                    <li>If you didn't request this, please ignore this email</li>
                </ul>
                <hr style='margin: 30px 0;'>
                <p style='color: #666; font-size: 12px;'>This is an automated message from the CRM system.</p>
            </div>
        </body>
        </html>";
        
        // Send email using SMTP
        $email_sent = sendEmailSMTP($to, $subject, $message_body);
        
        if ($email_sent) {
            $message = 'OTP has been sent to info@handwriterspublication.com. Please check your email and enter the 6-digit code below.';
        } else {
            $error = 'Failed to send OTP. Please try again later.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - CRM</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { 
            background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .forgot-card { 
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
    </style>
</head>
<body>
    <div class="card forgot-card shadow-lg">
        <div class="card-header">
            <h4 class="mb-0">
                <i class="fas fa-key me-2"></i>
                Password Reset
            </h4>
            <p class="mb-0 mt-2 opacity-75">Enter your email to receive OTP</p>
        </div>
        <div class="card-body">
            <?php if (!empty($message)) : ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle me-2"></i>
                <?php echo htmlspecialchars($message); ?>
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
                <input type="hidden" name="action" value="send_otp">
                <div class="mb-4">
                    <label class="form-label fw-bold">Email Address</label>
                    <input type="email" class="form-control" value="info@handwriterspublication.com" readonly>
                    <small class="text-muted">OTP will be sent to this email address</small>
                </div>
                <button type="submit" class="btn btn-primary w-100 mb-3">
                    <i class="fas fa-paper-plane me-2"></i>
                    Send OTP
                </button>
            </form>
            <?php else : ?>
            <form method="POST" action="/api/verify_otp.php">
                <div class="mb-4">
                    <label class="form-label fw-bold">Enter 6-Digit OTP</label>
                    <input type="text" class="form-control otp-input" name="otp" maxlength="6" pattern="[0-9]{6}" required>
                    <small class="text-muted">Enter the 6-digit code sent to your email</small>
                </div>
                <button type="submit" class="btn btn-primary w-100 mb-3">
                    <i class="fas fa-check me-2"></i>
                    Verify OTP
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
        });
    </script>
</body>
</html>
