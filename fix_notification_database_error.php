<?php
/**
 * Fix Database Error in Notification Functions
 * Identify and fix the specific database error
 */

require_once 'config.php';
require_once 'email_config.php';

echo "<!DOCTYPE html>
<html>
<head>
    <title>Fix Notification Database Error</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 900px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; }
        .header { background: linear-gradient(135deg,#6a5cff,#a855f7); color: white; padding: 20px; text-align: center; border-radius: 10px; margin-bottom: 20px; }
        .section { margin: 20px 0; padding: 20px; border: 1px solid #ddd; border-radius: 8px; background: #f9f9f9; }
        .success { background: #d4edda; color: #155724; padding: 10px; border-radius: 5px; margin: 5px 0; }
        .error { background: #f8d7da; color: #721c24; padding: 10px; border-radius: 5px; margin: 5px 0; }
        .info { background: #d1ecf1; color: #0c5460; padding: 10px; border-radius: 5px; margin: 5px 0; }
        .code { background: #f1f3f4; padding: 10px; border-radius: 5px; font-family: monospace; }
        .btn { background: #6a5cff; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; text-decoration: none; display: inline-block; margin: 5px; }
    </style>
</head>
<body>
    <div class='container'>
        <div class='header'>
            <h1>🔧 Fix Notification Database Error</h1>
            <p>Identify and fix the specific database error in notification functions</p>
        </div>";

// Get a proposal for testing
echo "<div class='section'>";
echo "<h2>📋 Get Test Proposal</h2>";

try {
    $db = Database::getInstance();
    $result = $db->query("SELECT * FROM proposals LIMIT 1");
    $proposal = $result->fetch();
    
    if ($proposal) {
        echo "<div class='success'>✅ Found proposal for testing: ID " . $proposal['id'] . "</div>";
        echo "<div class='code'>";
        echo "Proposal ID: " . $proposal['id'] . "<br>";
        echo "Job ID: " . $proposal['job_id'] . "<br>";
        echo "Freelancer ID: " . $proposal['freelancer_id'] . "<br>";
        echo "</div>";
    } else {
        echo "<div class='error'>❌ No proposals found</div>";
        echo "</div></body></html>";
        exit;
    }
    
} catch (Exception $e) {
    echo "<div class='error'>❌ Database error: " . $e->getMessage() . "</div>";
    echo "</div></body></html>";
    exit;
}

echo "</div>";

// Test the exact query step by step
echo "<div class='section'>";
echo "<h2>🔍 Test Query Step by Step</h2>";

$proposalId = $proposal['id'];

try {
    // Test 1: Basic proposal query
    echo "<h3>Test 1: Basic Proposal Query</h3>";
    $result = $db->query("SELECT * FROM proposals WHERE id = ?", [$proposalId]);
    $basic_proposal = $result->fetch();
    
    if ($basic_proposal) {
        echo "<div class='success'>✅ Basic proposal query works</div>";
    } else {
        echo "<div class='error'>❌ Basic proposal query failed</div>";
    }
    
    // Test 2: Job query
    echo "<h3>Test 2: Job Query</h3>";
    $result = $db->query("SELECT * FROM jobs WHERE id = ?", [$basic_proposal['job_id']]);
    $job = $result->fetch();
    
    if ($job) {
        echo "<div class='success'>✅ Job query works</div>";
    } else {
        echo "<div class='error'>❌ Job query failed</div>";
    }
    
    // Test 3: Freelancer query
    echo "<h3>Test 3: Freelancer Query</h3>";
    $result = $db->query("SELECT * FROM users WHERE id = ?", [$basic_proposal['freelancer_id']]);
    $freelancer = $result->fetch();
    
    if ($freelancer) {
        echo "<div class='success'>✅ Freelancer query works</div>";
    } else {
        echo "<div class='error'>❌ Freelancer query failed</div>";
    }
    
    // Test 4: Client query
    echo "<h3>Test 4: Client Query</h3>";
    $result = $db->query("SELECT * FROM users WHERE id = ?", [$job['client_id']]);
    $client = $result->fetch();
    
    if ($client) {
        echo "<div class='success'>✅ Client query works</div>";
    } else {
        echo "<div class='error'>❌ Client query failed</div>";
    }
    
    // Test 5: Full JOIN query
    echo "<h3>Test 5: Full JOIN Query</h3>";
    $result = $db->query("
        SELECT p.*, j.title as job_title, j.budget as job_budget, j.description as job_description,
               u1.name as freelancer_name, u1.email as freelancer_email,
               u2.name as client_name, u2.email as client_email
        FROM proposals p
        JOIN jobs j ON p.job_id = j.id
        JOIN users u1 ON p.freelancer_id = u1.id
        JOIN users u2 ON j.client_id = u2.id
        WHERE p.id = ?
    ", [$proposalId]);
    
    $full_result = $result->fetch();
    
    if ($full_result) {
        echo "<div class='success'>✅ Full JOIN query works</div>";
        echo "<div class='code'>";
        echo "Job Title: " . htmlspecialchars($full_result['job_title']) . "<br>";
        echo "Client Name: " . htmlspecialchars($full_result['client_name']) . "<br>";
        echo "Client Email: " . htmlspecialchars($full_result['client_email']) . "<br>";
        echo "Freelancer Name: " . htmlspecialchars($full_result['freelancer_name']) . "<br>";
        echo "Freelancer Email: " . htmlspecialchars($full_result['freelancer_email']) . "<br>";
        echo "</div>";
    } else {
        echo "<div class='error'>❌ Full JOIN query failed</div>";
    }
    
} catch (Exception $e) {
    echo "<div class='error'>❌ Query test error: " . $e->getMessage() . "</div>";
}

echo "</div>";

// Test notification functions with error handling
echo "<div class='section'>";
echo "<h2>📧 Test Notification Functions with Error Handling</h2>";

try {
    echo "<h3>Test sendFreelancerHiredNotification()</h3>";
    
    // Enable error reporting
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    
    $result = sendFreelancerHiredNotification($proposalId);
    
    if ($result) {
        echo "<div class='success'>✅ sendFreelancerHiredNotification() returned true</div>";
    } else {
        echo "<div class='error'>❌ sendFreelancerHiredNotification() returned false</div>";
    }
    
    echo "<h3>Test sendFreelancerAcceptedNotification()</h3>";
    
    $result = sendFreelancerAcceptedNotification($proposalId);
    
    if ($result) {
        echo "<div class='success'>✅ sendFreelancerAcceptedNotification() returned true</div>";
    } else {
        echo "<div class='error'>❌ sendFreelancerAcceptedNotification() returned false</div>";
    }
    
} catch (Exception $e) {
    echo "<div class='error'>❌ Notification function error: " . $e->getMessage() . "</div>";
    echo "<div class='info'>Error details: " . $e->getTraceAsString() . "</div>";
}

echo "</div>";

// Create a simplified version if needed
echo "<div class='section'>";
echo "<h2>🔧 Create Simplified Notification Functions</h2>";

echo "<div class='info'>Creating simplified notification functions that use separate queries...</div>";

// Create simplified client notification function
function simpleClientNotification($proposalId) {
    try {
        $db = Database::getInstance();
        
        // Get proposal
        $result = $db->query("SELECT * FROM proposals WHERE id = ?", [$proposalId]);
        $proposal = $result->fetch();
        
        if (!$proposal) return false;
        
        // Get job
        $result = $db->query("SELECT * FROM jobs WHERE id = ?", [$proposal['job_id']]);
        $job = $result->fetch();
        
        if (!$job) return false;
        
        // Get client
        $result = $db->query("SELECT * FROM users WHERE id = ?", [$job['client_id']]);
        $client = $result->fetch();
        
        if (!$client) return false;
        
        // Get freelancer
        $result = $db->query("SELECT * FROM users WHERE id = ?", [$proposal['freelancer_id']]);
        $freelancer = $result->fetch();
        
        if (!$freelancer) return false;
        
        // Combine data with proper field mapping
        $data = array_merge($proposal, [
            'job_title' => $job['title'],
            'job_budget' => $job['budget'],
            'job_description' => $job['description'],
            'freelancer_name' => $freelancer['name'],
            'freelancer_email' => $freelancer['email'],
            'client_name' => $client['name'],
            'client_email' => $client['email']
        ]);
        
        // Send email
        $subject = "🎉 Freelancer Hired - " . $data['job_title'];
        $body = generateFreelancerHiredEmail($data['client_name'], $data);
        
        return sendEmail($data['client_email'], $subject, $body);
        
    } catch (Exception $e) {
        error_log("Simple client notification error: " . $e->getMessage());
        return false;
    }
}

// Test simplified function
try {
    echo "<h3>Test Simplified Client Notification</h3>";
    $result = simpleClientNotification($proposalId);
    
    if ($result) {
        echo "<div class='success'>✅ Simplified client notification works</div>";
    } else {
        echo "<div class='error'>❌ Simplified client notification failed</div>";
    }
    
} catch (Exception $e) {
    echo "<div class='error'>❌ Simplified function error: " . $e->getMessage() . "</div>";
}

echo "</div>";

echo "<div style='text-align: center; margin-top: 30px;'>";
echo "<a href='final_email_system_review.php' class='btn'>🔍 Back to Final Review</a>";
echo "<a href='index.html' class='btn'>🏠 Back to StudyLance</a>";
echo "</div>";

echo "</div></body></html>";
?>
