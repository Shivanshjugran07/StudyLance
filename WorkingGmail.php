<?php
/**
 * Working Gmail SMTP implementation
 * Configures PHP settings to use Gmail SMTP
 */

class WorkingGmail {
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
            // Save current PHP settings
            $old_smtp = ini_get('SMTP');
            $old_smtp_port = ini_get('smtp_port');
            $old_sendmail_from = ini_get('sendmail_from');
            
            // Configure PHP to use Gmail SMTP
            ini_set('SMTP', 'smtp.gmail.com');
            ini_set('smtp_port', 587);
            ini_set('sendmail_from', $this->from);
            
            // Set up proper headers for Gmail
            $headers = "From: " . $this->fromName . " <" . $this->from . ">\r\n";
            $headers .= "Reply-To: " . $this->from . "\r\n";
            $headers .= "MIME-Version: 1.0\r\n";
            $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
            $headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";
            $headers .= "X-Priority: 3\r\n";
            $headers .= "X-MSMail-Priority: Normal\r\n";
            
            // Try to send email
            $result = mail($to, $subject, $body, $headers);
            
            // Restore original PHP settings
            ini_set('SMTP', $old_smtp);
            ini_set('smtp_port', $old_smtp_port);
            ini_set('sendmail_from', $old_sendmail_from);
            
            if ($result) {
                error_log("Email sent via WorkingGmail to: $to");
                return true;
            } else {
                error_log("WorkingGmail failed for: $to");
                return false;
            }
            
        } catch (Exception $e) {
            error_log("WorkingGmail error: " . $e->getMessage());
            return false;
        }
    }
}
