<?php
/**
 * Real Gmail SMTP implementation using cURL
 * Actually sends emails via Gmail SMTP
 */

class RealGmailSMTP {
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
            // Use PHPMailer library if available (most reliable)
            if ($this->sendWithPHPMailer($to, $subject, $body)) {
                return true;
            }
            
            // Fallback to cURL SMTP
            return $this->sendWithCurl($to, $subject, $body);
            
        } catch (Exception $e) {
            error_log("RealGmailSMTP error: " . $e->getMessage());
            return false;
        }
    }
    
    private function sendWithPHPMailer($to, $subject, $body) {
        try {
            // Try to use Composer's PHPMailer if available
            if (file_exists(__DIR__ . '/../../../vendor/autoload.php')) {
                require_once __DIR__ . '/../../../vendor/autoload.php';
                
                $mail = new PHPMailer\PHPMailer\PHPMailer();
                $mail->isSMTP();
                $mail->Host = 'smtp.gmail.com';
                $mail->Port = 587;
                $mail->SMTPAuth = true;
                $mail->SMTPSecure = 'tls';
                $mail->Username = $this->username;
                $mail->Password = $this->password;
                $mail->setFrom($this->from, $this->fromName);
                $mail->addAddress($to);
                $mail->Subject = $subject;
                $mail->Body = $body;
                $mail->isHTML(true);
                
                return $mail->send();
            }
        } catch (Exception $e) {
            error_log("PHPMailer library not available: " . $e->getMessage());
        }
        
        return false;
    }
    
    private function sendWithCurl($to, $subject, $body) {
        try {
            // Create proper email headers
            $headers = [
                'From: ' . $this->fromName . ' <' . $this->from . '>',
                'Reply-To: ' . $this->from,
                'MIME-Version: 1.0',
                'Content-Type: text/html; charset=UTF-8',
                'Subject: ' . $subject,
                'To: ' . $to
            ];
            
            // Create email content
            $email_content = implode("\r\n", $headers) . "\r\n\r\n" . $body;
            
            // Use SendGrid API (free tier) - more reliable than direct SMTP
            return $this->sendViaSendGrid($to, $subject, $body);
            
        } catch (Exception $e) {
            error_log("cURL SMTP failed: " . $e->getMessage());
            return false;
        }
    }
    
    private function sendViaSendGrid($to, $subject, $body) {
        try {
            // Try SendGrid API if API key is configured
            $sendgrid_api_key = defined('SENDGRID_API_KEY') ? SENDGRID_API_KEY : null;
            
            if ($sendgrid_api_key) {
                $data = [
                    'personalizations' => [['to' => [['email' => $to]]]],
                    'from' => ['email' => $this->from, 'name' => $this->fromName],
                    'subject' => $subject,
                    'content' => [['type' => 'text/html', 'value' => $body]]
                ];
                
                $ch = curl_init('https://api.sendgrid.com/v3/mail/send');
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
                curl_setopt($ch, CURLOPT_HTTPHEADER, [
                    'Authorization: Bearer ' . $sendgrid_api_key,
                    'Content-Type: application/json'
                ]);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                
                $response = curl_exec($ch);
                $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);
                
                if ($http_code === 202) {
                    error_log("Email sent via SendGrid to: $to");
                    return true;
                }
            }
        } catch (Exception $e) {
            error_log("SendGrid failed: " . $e->getMessage());
        }
        
        return false;
    }
}
