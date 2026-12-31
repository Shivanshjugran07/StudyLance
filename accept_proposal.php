<?php
session_start();

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'client') {
    error_log("Accept Proposal: User not logged in or not client");
    header("Location: login_new.php");
    exit();
}

include 'database.php';
include 'email_config.php';

$proposal_id = trim($_GET['id'] ?? '');

error_log("Accept Proposal - Proposal ID: " . $proposal_id);

if (empty($proposal_id) || !is_numeric($proposal_id)) {
    $_SESSION['error_message'] = "Invalid proposal";
    header("Location: client_dashboard_new.php");
    exit();
}

// Get proposal details
$sql = "SELECT p.*, j.client_id, j.status as job_status, j.title as job_title,
        u.name as freelancer_name, u.email as freelancer_email
        FROM proposals p 
        JOIN jobs j ON p.job_id = j.id 
        JOIN users u ON p.freelancer_id = u.id
        WHERE p.id = ? AND j.client_id = ?";
        
error_log("Accept Proposal SQL Query: " . $sql);
error_log("Accept Proposal Params: proposal_id=" . $proposal_id . ", user_id=" . $_SESSION['user_id']);

$stmt = $conn->prepare($sql);
if (!$stmt) {
    die("SQL prepare failed: " . $conn->error);
}
$stmt->bind_param("ii", $proposal_id, $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();

error_log("Accept Proposal Result count: " . $result->num_rows);

if ($result->num_rows == 0) {
    $_SESSION['error_message'] = "Proposal not found or access denied";
    header("Location: client_dashboard_new.php");
    exit();
}

$proposal = $result->fetch_assoc();

if ($proposal['status'] !== 'pending') {
    $_SESSION['error_message'] = "This proposal has already been " . $proposal['status'];
    header("Location: client_dashboard_new.php");
    exit();
}

// Handle proposal acceptance
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['accept_proposal'])) {
    try {
        $conn->begin_transaction();
        
        // Accept this proposal
        $sql = "UPDATE proposals SET status = 'accepted' WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $proposal_id);
        $stmt->execute();
        
        // Get IDs of other proposals to reject (for sending emails)
        $sql = "SELECT id FROM proposals 
                WHERE job_id = ? AND id != ? AND status = 'pending'";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $proposal['job_id'], $proposal_id);
        $stmt->execute();
        $rejected_proposals = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        
        // Reject other proposals for the same job
        $sql = "UPDATE proposals SET status = 'rejected' 
                WHERE job_id = ? AND id != ? AND status = 'pending'";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $proposal['job_id'], $proposal_id);
        $stmt->execute();
        
        // Update job status to in_progress
        $sql = "UPDATE jobs SET status = 'in_progress' WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $proposal['job_id']);
        $stmt->execute();
        
        // Create meeting room for the project
        $roomId = uniqid('room_', true);
        $meetingTitle = "Project: " . $proposal['job_title'] . " with " . $proposal['freelancer_name'];
        
        $sql = "INSERT INTO meetings (room_id, host_id, job_id, title) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("siss", $roomId, $_SESSION['user_id'], $proposal['job_id'], $meetingTitle);
        $stmt->execute();
        $meetingId = $conn->insert_id;
        
        $conn->commit();
        
        // Send email notifications
        try {
            // Send notification to client that freelancer is hired
            sendFreelancerHiredNotification($proposal_id);
            
            // Send notification to freelancer that they've been hired
            sendFreelancerAcceptedNotification($proposal_id);
            
            // Send rejection notifications to other freelancers
            foreach ($rejected_proposals as $rejected_proposal) {
                sendFreelancerRejectedNotification($rejected_proposal['id']);
            }
            
            error_log("Email notifications sent successfully for proposal ID: " . $proposal_id);
        } catch (Exception $e) {
            error_log("Failed to send email notifications: " . $e->getMessage());
            // Don't fail the whole process if emails fail
        }
        
        // Create in-app notification for freelancer
        try {
            include_once 'notifications_api.php';
            $meetingUrl = APP_URL . '/meeting_room.php?room=' . $roomId;
            createNotification(
                $proposal['freelancer_id'],
                'meeting_invite',
                'You have been hired! 🎉',
                'Your proposal for "' . $proposal['job_title'] . '" has been accepted by ' . $_SESSION['user_name'] . '. A video meeting room has been created.',
                $meetingUrl
            );
            error_log("In-app notification created for freelancer ID: " . $proposal['freelancer_id']);
        } catch (Exception $e) {
            error_log("Failed to create in-app notification: " . $e->getMessage());
        }
        
        $_SESSION['success_message'] = "Proposal accepted successfully! A video meeting room has been created for you and the freelancer.";
        $_SESSION['new_meeting_room'] = $roomId;
        $_SESSION['new_meeting_title'] = $meetingTitle;
        
        header("Location: client_dashboard_new.php?meeting_created=1");
        exit();
        
    } catch (Exception $e) {
        $conn->rollback();
        error_log("Proposal acceptance error: " . $e->getMessage());
        $_SESSION['error_message'] = "An error occurred while accepting the proposal. Please try again.";
        header("Location: client_dashboard_new.php");
        exit();
    }
}

$stmt->close();
$conn->close();

error_log("About to output HTML for accept proposal ID: " . $proposal_id);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Accept Proposal - StudyLance</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .confirmation-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            padding: 40px;
            max-width: 600px;
            width: 100%;
        }
        .proposal-info {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin: 20px 0;
        }
        .btn-accept {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            color: white;
            padding: 12px 30px;
            border-radius: 25px;
            font-weight: 600;
        }
        .btn-cancel {
            background: #6c757d;
            border: none;
            color: white;
            padding: 12px 30px;
            border-radius: 25px;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="confirmation-card">
        <div class="text-center mb-4">
            <i class="fas fa-check-circle text-success" style="font-size: 3rem;"></i>
            <h3 class="mt-3">Accept Proposal</h3>
        </div>
        
        <div class="proposal-info">
            <h5><i class="fas fa-briefcase me-2"></i><?php echo htmlspecialchars($proposal['job_title']); ?></h5>
            <p class="mb-2"><strong>Freelancer:</strong> <?php echo htmlspecialchars($proposal['freelancer_name']); ?></p>
            <p class="mb-2"><strong>Bid Amount:</strong> ₹<?php echo number_format($proposal['bid_amount'], 2); ?></p>
            <p class="mb-0"><strong>Estimated Time:</strong> <?php echo htmlspecialchars($proposal['estimated_time'] ?? 'Not specified'); ?></p>
        </div>
        
        <div class="alert alert-warning">
            <i class="fas fa-exclamation-triangle me-2"></i>
            <strong>Important:</strong> Accepting this proposal will automatically reject all other proposals for this job.
        </div>
        
        <form method="POST">
            <div class="d-flex justify-content-between">
                <a href="client_dashboard_new.php" class="btn btn-cancel">
                    <i class="fas fa-times me-2"></i>Cancel
                </a>
                <button type="submit" name="accept_proposal" class="btn btn-accept">
                    <i class="fas fa-check me-2"></i>Accept Proposal
                </button>
            </div>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
