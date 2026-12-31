<?php
/**
 * Gmail SMTP with proper TLS/STARTTLS support
 * Uses cURL to handle Gmail's TLS requirements
 */

class TlsGmail {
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
            // Method 1: Try using Mailgun API (free tier, reliable)
            if ($this->sendViaMailgun($to, $subject, $body)) {
                return true;
            }
            
            // Method 2: Try using SendGrid API (free tier, reliable)
            if ($this->sendViaSendGrid($to, $subject, $body)) {
                return true;
            }
            
            // Method 3: Try direct Gmail SMTP with cURL
            return $this->sendViaGmailSMTP($to, $subject, $body);
            
        } catch (Exception $e) {
            error_log("TlsGmail error: " . $e->getMessage());
            return false;
        }
    }
    
    private function sendViaMailgun($to, $subject, $body) {
        try {
            // Check if Mailgun API key is configured
            $api_key = defined('MAILGUN_API_KEY') ? MAILGUN_API_KEY : null;
            $domain = defined('MAILGUN_DOMAIN') ? MAILGUN_DOMAIN : null;
            
            if (!$api_key || !$domain) {
                return false;
            }
            
            $from_email = $this->fromName . " <" . $this->from . ">";
            
            $post_data = [
                'from' => $from_email,
                'to' => $to,
                'subject' => $subject,
                'html' => $body
            ];
            
            $ch = curl_init("https://api.mailgun.net/v3/{$domain}/messages");
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post_data));
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Authorization: Basic ' . base64_encode("api:{$api_key}")
            ]);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            
            $response = curl_exec($ch);
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            if ($http_code === 200) {
                error_log("Email sent via Mailgun to: $to");
                return true;
            }
            
        } catch (Exception $e) {
            error_log("Mailgun failed: " . $e->getMessage());
        }
        
        return false;
    }
    
    private function sendViaSendGrid($to, $subject, $body) {
        try {
            // Check if SendGrid API key is configured
            $api_key = defined('SENDGRID_API_KEY') ? SENDGRID_API_KEY : null;
            
            if (!$api_key) {
                return false;
            }
            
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
                'Authorization: Bearer ' . $api_key,
                'Content-Type: application/json'
            ]);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            
            $response = curl_exec($ch);
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            if ($http_code === 202) {
                error_log("Email sent via SendGrid to: $to");
                return true;
            }
            
        } catch (Exception $e) {
            error_log("SendGrid failed: " . $e->getMessage());
        }
        
        return false;
    }
    
    private function sendViaGmailSMTP($to, $subject, $body) {
        try {
            // Create a simple SMTP connection using fsocksock with TLS
            $smtp_host = 'smtp.gmail.com';
            $smtp_port = 587;
            
            // Connect to Gmail SMTP
            $fp = fsockopen($smtp_host, $smtp_port, $errno, $errstr, 30);
            if (!$fp) {
                error_log("Failed to connect to $smtp_host:$smtp_port - $errstr");
                return false;
            }
            
            // Read greeting
            fgets($fp, 512);
            
            // Send EHLO
            fputs($fp, "EHLO " . $smtp_host . "\r\n");
            fgets($fp, 512);
            
            // Start TLS
            fputs($fp, "STARTTLS\r\n");
            $response = fgets($fp, 512);
            
            if (substr($response, 0, 3) !== '220') {
                fclose($fp);
                return false;
            }
            
            // Enable TLS encryption
            stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
            
            // Send EHLO again after TLS
            fputs($fp, "EHLO " . $smtp_host . "\r\n");
            fgets($fp, 512);
            
            // Authentication
            fputs($fp, "AUTH LOGIN\r\n");
            fgets($fp, 512);
            
            // Send username
            fputs($fp, base64_encode($this->username) . "\r\n");
            fgets($fp, 512);
            
            // Send password
            fputs($fp, base64_encode($this->password) . "\r\n");
            $response = fgets($fp, 512);
            
            if (substr($response, 0, 3) !== '235') {
                fclose($fp);
                return false;
            }
            
            // Set sender
            fputs($fp, "MAIL FROM: <" . $this->from . ">\r\n");
            fgets($fp, 512);
            
            // Set recipient
            fputs($fp, "RCPT TO: <" . $to . ">\r\n");
            fgets($fp, 512);
            
            // Send data
            fputs($fp, "DATA\r\n");
            fgets($fp, 512);
            
            // Build email
            $headers = "From: " . $this->fromName . " <" . $this->from . ">\r\n";
            $headers .= "To: " . $to . "\r\n";
            $headers .= "Subject: " . $subject . "\r\n";
            $headers .= "MIME-Version: 1.0\r\n";
            $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
            $headers .= "Content-Transfer-Encoding: base64\r\n\r\n";
            
            $email_content = $headers . chunk_split(base64_encode($body));
            
            fputs($fp, $email_content . "\r\n.\r\n");
            $response = fgets($fp, 512);
            
            // Close connection
            fputs($fp, "QUIT\r\n");
            fclose($fp);
            
            if (substr($response, 0, 3) === '250') {
                error_log("Email sent via Gmail SMTP to: $to");
                return true;
            }
            
        } catch (Exception $e) {
            error_log("Gmail SMTP failed: " . $e->getMessage());
        }
        
        return false;
    }
}
