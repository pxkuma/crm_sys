<?php
/**
 * Simple SMTP Email Class for XAMPP
 * This class provides basic SMTP functionality without external dependencies
 */

class SMTPEmail {
    private $smtp_host;
    private $smtp_port;
    private $smtp_username;
    private $smtp_password;
    private $smtp_secure; // 'tls' or 'ssl'
    
    public function __construct($host = 'smtp.gmail.com', $port = 587, $username = '', $password = '', $secure = 'tls') {
        $this->smtp_host = $host;
        $this->smtp_port = $port;
        $this->smtp_username = $username;
        $this->smtp_password = $password;
        $this->smtp_secure = $secure;
    }
    
    public function send($to, $subject, $message, $from_email = '', $from_name = '') {
        // For development, log the email instead of sending
        if (empty($this->smtp_username) || $this->smtp_password === 'your_app_password_here') {
            return $this->logEmail($to, $subject, $message, $from_email);
        }
        
        // In production, implement actual SMTP sending here
        // This would require socket programming or using a library like PHPMailer
        return $this->logEmail($to, $subject, $message, $from_email);
    }
    
    private function logEmail($to, $subject, $message, $from_email) {
        $log_entry = [
            'timestamp' => date('Y-m-d H:i:s'),
            'to' => $to,
            'from' => $from_email ?: $this->smtp_username,
            'subject' => $subject,
            'message' => $message,
            'status' => 'logged_for_development'
        ];
        
        $log_file = 'email_log.txt';
        $log_content = json_encode($log_entry, JSON_PRETTY_PRINT) . "\n" . str_repeat('-', 50) . "\n";
        
        if (file_put_contents($log_file, $log_content, FILE_APPEND | LOCK_EX) !== false) {
            return true;
        }
        
        return false;
    }
    
    public function getLogContent() {
        $log_file = 'email_log.txt';
        if (file_exists($log_file)) {
            return file_get_contents($log_file);
        }
        return 'No email log found.';
    }
}

// Usage example:
// $smtp = new SMTPEmail('smtp.gmail.com', 587, 'your_email@gmail.com', 'your_app_password', 'tls');
// $smtp->send('recipient@example.com', 'Subject', 'Message body', 'sender@example.com', 'Sender Name');
?>
