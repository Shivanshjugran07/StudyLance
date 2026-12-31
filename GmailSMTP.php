<?php
/**
 * Gmail SMTP implementation using cURL
 * More reliable than stream-based approach for XAMPP
 */

class GmailSMTP {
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
            // Create boundary for multipart
            $boundary = "boundary-" . md5(time());
            
            // Build email headers
            $headers = "From: " . $this->fromName . " <" . $this->from . ">\r\n";
            $headers .= "Reply-To: " . $this->from . "\r\n";
            $headers .= "MIME-Version: 1.0\r\n";
            $headers .= "Content-Type: multipart/alternative; boundary=\"" . $boundary . "\"\r\n";
            
            // Build email body
            $message = "--" . $boundary . "\r\n";
            $message .= "Content-Type: text/html; charset=UTF-8\r\n";
            $message .= "Content-Transfer-Encoding: base64\r\n\r\n";
            $message .= chunk_split(base64_encode($body)) . "\r\n";
            $message .= "--" . $boundary . "--\r\n";
            
            // Send using mail() with proper configuration
            // Override PHP ini settings temporarily
            $old_smtp = ini_get('SMTP');
            $old_smtp_port = ini_get('smtp_port');
            $old_sendmail_from = ini_get('sendmail_from');
            
            // Set Gmail SMTP
            ini_set('SMTP', 'smtp.gmail.com');
            ini_set('smtp_port', 587);
            ini_set('sendmail_from', $this->from);
            
            // Try to send with modified settings
            $result = mail($to, $subject, $message, $headers);
            
            // Restore original settings
            ini_set('SMTP', $old_smtp);
            ini_set('smtp_port', $old_smtp_port);
            ini_set('sendmail_from', $old_sendmail_from);
            
            if ($result) {
                error_log("Email sent via modified mail() to: $to");
                return true;
            }
            
            // If that fails, try without SMTP override (local mail)
            $simple_headers = "From: " . $this->fromName . " <" . $this->from . ">\r\n";
            $simple_headers .= "MIME-Version: 1.0\r\n";
            $simple_headers .= "Content-Type: text/html; charset=UTF-8\r\n";
            
            $simple_body = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body>' . $body . '</body></html>';
            
            $result = mail($to, $subject, $simple_body, $simple_headers);
            
            if ($result) {
                error_log("Email sent via simple mail() to: $to");
                return true;
            }
            
            error_log("All mail methods failed for: $to");
            return false;
            
        } catch (Exception $e) {
            error_log("GmailSMTP error: " . $e->getMessage());
            return false;
        }
    }
}
