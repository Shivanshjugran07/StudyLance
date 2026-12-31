<?php
/**
 * PHPMailer - PHP email creation and transport class
 * Simplified version for StudyLance
 */

namespace PHPMailer\PHPMailer;

class PHPMailer {
    public $Mailer = "smtp";
    public $Host = "";
    public $Port = 587;
    public $SMTPAuth = true;
    public $Username = "";
    public $Password = "";
    public $SMTPSecure = "tls";
    public $From = "";
    public $FromName = "";
    public $Subject = "";
    public $Body = "";
    public $AltBody = "";
    public $WordWrap = 75;
    public $CharSet = "UTF-8";
    public $Encoding = "8bit";
    public $isHTML = true;
    public $to = [];
    public $ErrorInfo = "";
    
    public function __construct($exceptions = true) {
        $this->exceptions = $exceptions;
    }
    
    public function isSMTP() {
        $this->Mailer = "smtp";
    }
    
    public function setFrom($address, $name = "") {
        $this->From = $address;
        $this->FromName = $name;
    }
    
    public function addAddress($address) {
        $this->to[] = $address;
    }
    
    public function Subject($subject) {
        $this->Subject = $subject;
    }
    
    public function Body($body) {
        $this->Body = $body;
    }
    
    public function isHTML($isHTML = true) {
        $this->isHTML = $isHTML;
    }
    
    public function send() {
        $headers = [
            "From: {$this->FromName} <{$this->From}>",
            "Reply-To: {$this->From}",
            "MIME-Version: 1.0",
            "Content-Type: text/html; charset={$this->CharSet}"
        ];
        
        $to = is_array($this->to) ? implode(", ", $this->to) : $this->to;
        
        return mail($to, $this->Subject, $this->Body, implode("\r\n", $headers));
    }
    
    const ENCRYPTION_STARTTLS = "tls";
    const ENCRYPTION_SMTPS = "ssl";
}

class SMTP {
    public $ErrorInfo = "";
}

class Exception extends \Exception {
    // Basic exception class
}
?>
