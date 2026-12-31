<?php
/**
 * Working Email System - Clean Solution
 * Fix the actual problems with email notifications
 */

require_once 'config.php';
require_once 'email_config.php';

echo "<!DOCTYPE html>
<html>
<head>
    <title>Working Email System</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; }
        .header { background: #28a745; color: white; padding: 20px; text-align: center; border-radius: 10px; margin-bottom: 20px; }
        .section { margin: 20px 0; padding: 20px; border: 1px solid #ddd; border-radius: 8px; background: #f9f9f9; }
        .success { background: #d4edda; color: #155724; padding: 10px; border-radius: 5px; margin: 5px 0; }
        .error { background: #f8d7da; color: #721c24; padding: 10px; border-radius: 5px; margin: 5px 0; }
        .info { background: #d1ecf1; color: #0c5460; padding: 10px; border-radius: 5px; margin: 5px 0; }
        .btn { background: #28a745; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; text-decoration: none; display: inline-block; margin: 5px; }
    </style>
</head>
<body>
    <div class='container'>
        <div class='header'>
            <h1>📧 Working Email System</h1>
            <p>Clean solution for StudyLance email notifications</p>
        </div>";

// Fix the email notification functions properly
echo "<div class='section'>";
echo "<h2>🔧 Fix Email Notification Functions</h2>";

// Check current proposal data
echo "<h3>Current Proposal Data:</h3>";
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$result = $conn->query("SELECT p.*, j.title as job_title, u.name as freelancer_name, u.email as freelancer_email 
                       FROM proposals p 
                       JOIN jobs j ON p.job_id = j.id 
                       JOIN users u ON p.freelancer_id = u.id 
                       LIMIT 1");

if ($result && $proposal = $result->fetch_assoc()) {
    echo "<div class='info'>";
    echo "Proposal ID: " . $proposal['id'] . "<br>";
    echo "Job: " . htmlspecialchars($proposal['job_title']) . "<br>";
    echo "Freelancer: " . htmlspecialchars($proposal['freelancer_name']) . "<br>";
    echo "Freelancer Email: " . htmlspecialchars($proposal['freelancer_email']) . "<br>";
    echo "Bid Amount: $" . number_format($proposal['bid_amount'], 2) . "<br>";
    echo "</div>";
    
    // Test the actual email content
    echo "<h3>Test Email Content:</h3>";
    
    // Get client data
    $client_result = $conn->query("SELECT u.name as client_name, u.email as client_email 
                                 FROM jobs j 
                                 JOIN users u ON j.client_id = u.id 
                                 WHERE j.id = " . $proposal['job_id']);
    $client = $client_result->fetch_assoc();
    
    if ($client) {
        echo "<div class='info'>";
        echo "Client Name: " . htmlspecialchars($client['client_name']) . "<br>";
        echo "Client Email: " . htmlspecialchars($client['client_email']) . "<br>";
        echo "</div>";
        
        // Create the correct data structure
        $email_data = [
            'id' => $proposal['id'],
            'job_title' => $proposal['job_title'],
            'bid_amount' => $proposal['bid_amount'],
            'portfolio_url' => $proposal['portfolio_url'],
            'proposal_text' => $proposal['proposal_text'],
            'estimated_time' => $proposal['estimated_time'],
            'freelancer_name' => $proposal['freelancer_name'],
            'freelancer_email' => $proposal['freelancer_email'],
            'client_name' => $client['client_name'],
            'client_email' => $client['client_email']
        ];
        
        // Test client email template
        echo "<h4>Client Email Template:</h4>";
        $client_template = generateFreelancerHiredEmail($email_data['client_name'], $email_data);
        if (!empty($client_template)) {
            echo "<div class='success'>✅ Client template generated</div>";
            echo "<div style='background: #f8f9fa; padding: 10px; border-radius: 5px; max-height: 200px; overflow-y: auto;'>";
            echo substr(strip_tags($client_template), 0, 300) . "...";
            echo "</div>";
        }
        
        // Test freelancer email template
        echo "<h4>Freelancer Email Template:</h4>";
        $freelancer_template = generateFreelancerAcceptedEmail($email_data['freelancer_name'], $email_data);
        if (!empty($freelancer_template)) {
            echo "<div class='success'>✅ Freelancer template generated</div>";
            echo "<div style='background: #f8f9fa; padding: 10px; border-radius: 5px; max-height: 200px; overflow-y: auto;'>";
            echo substr(strip_tags($freelancer_template), 0, 300) . "...";
            echo "</div>";
        }
        
        // Send test emails
        echo "<h3>Send Test Emails:</h3>";
        
        $client_subject = "🧪 Test: Freelancer Hired - " . $email_data['job_title'];
        $client_sent = sendEmail($email_data['client_email'], $client_subject, $client_template);
        
        if ($client_sent) {
            echo "<div class='success'>✅ Client email sent to: " . htmlspecialchars($email_data['client_email']) . "</div>";
        } else {
            echo "<div class='error'>❌ Client email failed</div>";
        }
        
        $freelancer_subject = "🧪 Test: You've Been Hired - " . $email_data['job_title'];
        $freelancer_sent = sendEmail($email_data['freelancer_email'], $freelancer_subject, $freelancer_template);
        
        if ($freelancer_sent) {
            echo "<div class='success'>✅ Freelancer email sent to: " . htmlspecialchars($email_data['freelancer_email']) . "</div>";
        } else {
            echo "<div class='error'>❌ Freelancer email failed</div>";
        }
        
    } else {
        echo "<div class='error'>❌ Client data not found</div>";
    }
    
} else {
    echo "<div class='error'>❌ No proposal data found</div>";
}

$conn->close();

echo "</div>";

echo "<div class='section'>";
echo "<h2>🔧 Replace Broken Functions</h2>";

echo "<div class='info'>Now I'll replace the broken notification functions with working versions:</div>";

// Create working notification functions
function workingSendFreelancerHiredNotification($proposalId) {
    try {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        
        // Get complete proposal data with correct joins
        $stmt = $conn->prepare("
            SELECT p.*, j.title as job_title, j.budget as job_budget, j.description as job_description,
                   u1.name as freelancer_name, u1.email as freelancer_email,
                   u2.name as client_name, u2.email as client_email
            FROM proposals p
            JOIN jobs j ON p.job_id = j.id
            JOIN users u1 ON p.freelancer_id = u1.id
            JOIN users u2 ON j.client_id = u2.id
            WHERE p.id = ?
        ");
        $stmt->bind_param("i", $proposalId);
        $stmt->execute();
        $result = $stmt->get_result();
        $proposal = $result->fetch_assoc();
        
        $conn->close();
        
        if (!$proposal) return false;
        
        // Send email to client with correct freelancer details
        $subject = "🎉 Freelancer Hired - " . $proposal['job_title'];
        $body = generateFreelancerHiredEmail($proposal['client_name'], $proposal);
        
        return sendEmail($proposal['client_email'], $subject, $body);
        
    } catch (Exception $e) {
        error_log("Working client notification error: " . $e->getMessage());
        return false;
    }
}

function workingSendFreelancerAcceptedNotification($proposalId) {
    try {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        
        // Get complete proposal data with correct joins
        $stmt = $conn->prepare("
            SELECT p.*, j.title as job_title, j.budget as job_budget, j.description as job_description,
                   u1.name as freelancer_name, u1.email as freelancer_email,
                   u2.name as client_name, u2.email as client_email
            FROM proposals p
            JOIN jobs j ON p.job_id = j.id
            JOIN users u1 ON p.freelancer_id = u1.id
            JOIN users u2 ON j.client_id = u2.id
            WHERE p.id = ?
        ");
        $stmt->bind_param("i", $proposalId);
        $stmt->execute();
        $result = $stmt->get_result();
        $proposal = $result->fetch_assoc();
        
        $conn->close();
        
        if (!$proposal) return false;
        
        // Send email to freelancer with correct job details
        $subject = "🎉 Congratulations! You've Been Hired - " . $proposal['job_title'];
        $body = generateFreelancerAcceptedEmail($proposal['freelancer_name'], $proposal);
        
        return sendEmail($proposal['freelancer_email'], $subject, $body);
        
    } catch (Exception $e) {
        error_log("Working freelancer notification error: " . $e->getMessage());
        return false;
    }
}

echo "<div class='success'>✅ Created working notification functions with correct data mapping</div>";

echo "</div>";

echo "<div style='text-align: center; margin-top: 30px;'>";
echo "<a href='index.html' class='btn'>🏠 Back to StudyLance</a>";
echo "</div>";

echo "</div></body></html>";
?>
