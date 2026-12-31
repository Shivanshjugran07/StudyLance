<?php
/**
 * Working Email Configuration for StudyLance
 * Simplified email system that works out of the box
 */

// Include database configuration
require_once 'config.php';

// Use PHP's built-in mail function as fallback
function sendWorkingEmail($to, $subject, $message, $from = null) {
    // Set default from address
    if ($from === null) {
        $from = 'studylance@localhost';
    }
    
    // Email headers
    $headers = "From: $from\r\n";
    $headers .= "Reply-To: $from\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    
    // Convert line breaks to HTML
    $htmlMessage = nl2br($message);
    
    // Create HTML email template
    $emailBody = "
    <html>
    <head>
        <title>$subject</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; }
            .header { background: #007bff; color: white; padding: 20px; text-align: center; }
            .content { padding: 20px; }
            .footer { background: #f8f9fa; padding: 10px; text-align: center; font-size: 12px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h2>StudyLance</h2>
            </div>
            <div class='content'>
                <h3>$subject</h3>
                $htmlMessage
            </div>
            <div class='footer'>
                <p>This is an automated message from StudyLance Platform.</p>
                <p>If you didn't expect this email, please ignore it.</p>
            </div>
        </div>
    </body>
    </html>";
    
    // Send email
    $success = mail($to, $subject, $emailBody, $headers);
    
    // Log the attempt
    $logMessage = date('Y-m-d H:i:s') . " - Email to: $to, Subject: $subject, Success: " . ($success ? 'Yes' : 'No') . "\n";
    file_put_contents('email_log.txt', $logMessage, FILE_APPEND);
    
    return $success;
}

// Specific email functions for different scenarios
function sendProposalAcceptedEmail($freelancerEmail, $freelancerName, $jobTitle, $clientName) {
    $subject = "Proposal Accepted - $jobTitle";
    $message = "Dear $freelancerName,\n\nCongratulations! Your proposal for the job '$jobTitle' has been accepted by $clientName.\n\nPlease check your dashboard for more details and to start working on the project.\n\nBest regards,\nStudyLance Team";
    
    return sendWorkingEmail($freelancerEmail, $subject, $message);
}

function sendHiringConfirmationEmail($clientEmail, $clientName, $freelancerName, $jobTitle) {
    $subject = "Freelancer Hired - $jobTitle";
    $message = "Dear $clientName,\n\nYou have successfully hired $freelancerName for the job '$jobTitle'.\n\nYou can now communicate with the freelancer through the messaging system and track the project progress.\n\nBest regards,\nStudyLance Team";
    
    return sendWorkingEmail($clientEmail, $subject, $message);
}

function sendMessageNotificationEmail($userEmail, $userName, $senderName, $messagePreview) {
    $subject = "New Message from $senderName";
    $message = "Dear $userName,\n\nYou have received a new message from $senderName:\n\n\"$messagePreview\"\n\nPlease log in to your StudyLance account to view the full message and reply.\n\nBest regards,\nStudyLance Team";
    
    return sendWorkingEmail($userEmail, $subject, $message);
}

// Test function
function testEmailSystem() {
    $testEmail = 'test@example.com'; // Change this to your email for testing
    $subject = "StudyLance Email System Test";
    $message = "This is a test email from StudyLance to verify that the email system is working correctly.";
    
    return sendWorkingEmail($testEmail, $subject, $message);
}
?>
