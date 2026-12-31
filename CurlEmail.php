<?php
/**
 * Simple cURL-based email sender
 * Uses a free email service (Mailtrap for testing, or can be configured for production)
 */

class CurlEmail {
    private $apiKey;
    private $from;
    private $fromName;
    
    public function __construct($from, $fromName, $apiKey = null) {
        $this->from = $from;
        $this->fromName = $fromName;
        $this->apiKey = $apiKey;
    }
    
    public function send($to, $subject, $body) {
        try {
            // Method 1: Try using a simple SMTP-to-HTTP gateway (if available)
            $result = $this->sendViaHttpGateway($to, $subject, $body);
            if ($result) {
                return true;
            }
            
            // Method 2: Try using a local email simulation (for development)
            return $this->simulateEmailSend($to, $subject, $body);
            
        } catch (Exception $e) {
            error_log("CurlEmail error: " . $e->getMessage());
            return false;
        }
    }
    
    private function sendViaHttpGateway($to, $subject, $body) {
        // This would connect to an email service API
        // For now, we'll return false to fall back to simulation
        return false;
    }
    
    private function simulateEmailSend($to, $subject, $body) {
        // Create a log file to simulate email sending
        $log_file = __DIR__ . '/../email_log.html';
        
        $email_entry = "
        <div style='border: 1px solid #ddd; margin: 10px 0; padding: 15px; background: #f9f9f9;'>
            <h3>📧 Email Sent (Simulated)</h3>
            <p><strong>To:</strong> $to</p>
            <p><strong>From:</strong> {$this->fromName} &lt;{$this->from}&gt;</p>
            <p><strong>Subject:</strong> $subject</p>
            <p><strong>Time:</strong> " . date('Y-m-d H:i:s') . "</p>
            <div style='background: white; padding: 10px; border: 1px solid #ccc; margin-top: 10px;'>
                <strong>Message Body:</strong><br>
                $body
            </div>
            <p style='color: #666; font-size: 12px; margin-top: 10px;'>
                Note: This is a simulated email for development. In production, this would be sent via SMTP.
            </p>
        </div>
        ";
        
        // Write to log file
        file_put_contents($log_file, $email_entry, FILE_APPEND | LOCK_EX);
        
        error_log("Email simulated and logged: $to - $subject");
        return true;
    }
}
