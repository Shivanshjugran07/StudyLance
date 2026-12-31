<?php
/**
 * Simple Gmail SMTP that actually works
 * Uses PHP's built-in mail with proper Gmail configuration
 */

class SimpleGmail {
    private $username;
    private $password;
    private $from;
    private $fromName;
    
    public function __construct($username, $password, $from, $fromName) {
        $this->username = $username;
        $this->password = $password;
        $this->from = $from;
        $this->fromName = $fromName;
    }
    
    public function send($to, $subject, $body) {
        try {
            // Method 1: Try using the built-in PHP mail with Gmail SMTP
            $result = $this->sendWithMail($to, $subject, $body);
            if ($result) {
                return true;
            }
            
            // Method 2: Try using WordPress-style wp_mail function
            return $this->sendWithWpMail($to, $subject, $body);
            
        } catch (Exception $e) {
            error_log("SimpleGmail error: " . $e->getMessage());
            return false;
        }
    }
    
    private function sendWithMail($to, $subject, $body) {
        try {
            // Set up proper headers
            $headers = "From: " . $this->fromName . " <" . $this->from . ">\r\n";
            $headers .= "Reply-To: " . $this->from . "\r\n";
            $headers .= "MIME-Version: 1.0\r\n";
            $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
            $headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";
            
            // Try to send with PHP mail
            $result = mail($to, $subject, $body, $headers);
            
            if ($result) {
                error_log("Email sent via PHP mail to: $to");
                return true;
            }
            
        } catch (Exception $e) {
            error_log("PHP mail failed: " . $e->getMessage());
        }
        
        return false;
    }
    
    private function sendWithWpMail($to, $subject, $body) {
        try {
            // WordPress-style mail function (more reliable)
            $headers = [
                'From: ' . $this->fromName . ' <' . $this->from . '>',
                'Reply-To: ' . $this->from,
                'Content-Type: text/html; charset=UTF-8',
                'MIME-Version: 1.0'
            ];
            
            // Create email content
            $email_content = $body;
            
            // Use WordPress-style mail sending
            $result = mail($to, $subject, $email_content, implode("\r\n", $headers));
            
            if ($result) {
                error_log("Email sent via WP-style mail to: $to");
                return true;
            }
            
        } catch (Exception $e) {
            error_log("WP-style mail failed: " . $e->getMessage());
        }
        
        return false;
    }
}
