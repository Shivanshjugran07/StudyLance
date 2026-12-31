<?php
/**
 * Simple PHPMailer implementation for Gmail SMTP
 * This is a simplified version for StudyLance project
 */

class PHPMailer {
    public $From;
    public $FromName;
    public $Host;
    public $Port;
    public $Username;
    public $Password;
    public $SMTPAuth = true;
    public $SMTPSecure = 'tls';
    public $CharSet = 'UTF-8';
    public $ContentType = 'text/html';
    
    private $to = [];
    private $subject;
    private $body;
    private $error;
    
    public function addAddress($email, $name = '') {
        $this->to[] = ['email' => $email, 'name' => $name];
        return true;
    }
    
    public function setFrom($email, $name = '') {
        $this->From = $email;
        $this->FromName = $name;
    }
    
    public function Subject($subject) {
        $this->subject = $subject;
    }
    
    public function Body($body) {
        $this->body = $body;
    }
    
    public function isSMTP() {
        // Enable SMTP
        return true;
    }
    
    public function SMTPAuth($enabled = true) {
        $this->SMTPAuth = $enabled;
    }
    
    public function send() {
        try {
            // Create SMTP context with SSL options
            $context = stream_context_create([
                'ssl' => [
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true,
                    'crypto_method' => STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT
                ]
            ]);
            
            // Create SMTP connection
            $smtp_conn = stream_socket_client(
                $this->Host . ':' . $this->Port, 
                $errno, 
                $errstr, 
                30, 
                STREAM_CLIENT_CONNECT, 
                $context
            );
            
            if (!$smtp_conn) {
                $this->error = "SMTP connection failed: $errstr ($errno)";
                return false;
            }
            
            // Read greeting
            fgets($smtp_conn, 512);
            
            // Send EHLO
            fputs($smtp_conn, "EHLO " . $this->Host . "\r\n");
            fgets($smtp_conn, 512);
            
            // Start TLS
            if ($this->SMTPSecure == 'tls') {
                fputs($smtp_conn, "STARTTLS\r\n");
                fgets($smtp_conn, 512);
                
                // Enable TLS encryption with proper method
                if (!stream_socket_enable_crypto($smtp_conn, true, STREAM_CRYPTO_METHOD_ANY_CLIENT)) {
                    $this->error = "TLS encryption failed";
                    fclose($smtp_conn);
                    return false;
                }
                
                // Send EHLO again after TLS
                fputs($smtp_conn, "EHLO " . $this->Host . "\r\n");
                fgets($smtp_conn, 512);
            }
            
            // Authentication
            if ($this->SMTPAuth) {
                fputs($smtp_conn, "AUTH LOGIN\r\n");
                fgets($smtp_conn, 512);
                
                // Send username (base64 encoded)
                fputs($smtp_conn, base64_encode($this->Username) . "\r\n");
                fgets($smtp_conn, 512);
                
                // Send password (base64 encoded)
                fputs($smtp_conn, base64_encode($this->Password) . "\r\n");
                $response = fgets($smtp_conn, 512);
                
                if (substr($response, 0, 3) != '235') {
                    $this->error = "SMTP authentication failed";
                    fclose($smtp_conn);
                    return false;
                }
            }
            
            // Set sender
            fputs($smtp_conn, "MAIL FROM: <" . $this->From . ">\r\n");
            fgets($smtp_conn, 512);
            
            // Add recipients
            foreach ($this->to as $recipient) {
                fputs($smtp_conn, "RCPT TO: <" . $recipient['email'] . ">\r\n");
                fgets($smtp_conn, 512);
            }
            
            // Send data
            fputs($smtp_conn, "DATA\r\n");
            fgets($smtp_conn, 512);
            
            // Build email headers
            $headers = "From: " . $this->FromName . " <" . $this->From . ">\r\n";
            $headers .= "To: " . $this->to[0]['email'] . "\r\n";
            $headers .= "Subject: " . $this->subject . "\r\n";
            $headers .= "MIME-Version: 1.0\r\n";
            $headers .= "Content-Type: text/html; charset=" . $this->CharSet . "\r\n";
            
            // Send email content
            $email_content = $headers . "\r\n" . $this->body;
            fputs($smtp_conn, $email_content . "\r\n.\r\n");
            
            $response = fgets($smtp_conn, 512);
            
            // Close connection
            fputs($smtp_conn, "QUIT\r\n");
            fclose($smtp_conn);
            
            if (substr($response, 0, 3) == '250') {
                return true;
            } else {
                $this->error = "Email sending failed: $response";
                return false;
            }
            
        } catch (Exception $e) {
            $this->error = $e->getMessage();
            return false;
        }
    }
    
    public function ErrorInfo() {
        return $this->error;
    }
}
