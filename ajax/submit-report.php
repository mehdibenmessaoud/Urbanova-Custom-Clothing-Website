<?php
require_once '../includes/auth.php';
require_once '../config/config.php';
require_once '../config/db.php';
require_once '../includes/auth.php';

// Set JSON content type
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'You must be logged in to submit a report'
    ]);
    exit;
}

// Check if request method is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method'
    ]);
    exit;
}

try {
    // Get and validate input
    $design_id = (int)($_POST['design_id'] ?? 0);
    $reason = trim($_POST['reason'] ?? '');
    $details = trim($_POST['details'] ?? '');
    
    if (!$design_id) {
        throw new Exception('Design ID is required');
    }
    
    if (empty($reason)) {
        throw new Exception('Please select a reason for the report');
    }
    
    // Check if design exists and is public
    $stmt = $pdo->prepare("SELECT d.*, u.username FROM designs d JOIN users u ON d.user_id = u.id WHERE d.id = ? AND d.is_public = 1");
    $stmt->execute([$design_id]);
    $design = $stmt->fetch();
    
    if (!$design) {
        throw new Exception('Design not found or not public');
    }
    
    // Check if user is reporting their own design
    if ($design['user_id'] == $_SESSION['user_id']) {
        throw new Exception('You cannot report your own design');
    }
    
    // Check if user has already reported this design
    $stmt = $pdo->prepare("SELECT id FROM design_reports WHERE design_id = ? AND reporter_id = ? AND status = 'pending'");
    $stmt->execute([$design_id, $_SESSION['user_id']]);
    if ($stmt->fetch()) {
        throw new Exception('You have already reported this design');
    }
    
    // Insert report into database
    $stmt = $pdo->prepare("
        INSERT INTO design_reports (design_id, reporter_id, reason, details, status)
        VALUES (?, ?, ?, ?, 'pending')
    ");
    $stmt->execute([$design_id, $_SESSION['user_id'], $reason, $details]);
    $report_id = $pdo->lastInsertId();
    
    // Send email notification to admins
    try {
        require_once '../includes/email_helper.php';
        
        // Get reporter info
        $stmt = $pdo->prepare("SELECT username, email FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $reporter = $stmt->fetch();
        
        // Send email using EmailHelper
        $emailHelper = new EmailHelper();
        $emailSent = $emailHelper->sendDesignReportEmail($design, $reporter, $reason, $details, $report_id);
        
        if ($emailSent) {
            error_log("Design report email sent successfully for report #" . $report_id);
        } else {
            error_log("Failed to send design report email for report #" . $report_id);
        }
        
    } catch (Exception $e) {
        // Log email error but don't fail the report submission
        error_log("Email sending failed for report #" . $report_id . ": " . $e->getMessage());
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Report submitted successfully. Thank you for helping us maintain quality content.'
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?> 
