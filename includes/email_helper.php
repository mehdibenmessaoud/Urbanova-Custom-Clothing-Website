<?php
require_once __DIR__ . '/../vendor/autoload.php';

class EmailHelper {
    private $mailer;
    
    public function __construct() {
        $this->mailer = new PHPMailer\PHPMailer\PHPMailer(true);
        $this->setupSMTP();
    }
    
    private function setupSMTP() {
        try {
            // Server settings
            $this->mailer->isSMTP();
            $this->mailer->Host = SMTP_HOST;
            $this->mailer->SMTPAuth = true;
            $this->mailer->Username = SMTP_USER;
            $this->mailer->Password = SMTP_PASS;
            $this->mailer->SMTPSecure = SMTP_SECURE;
            $this->mailer->Port = SMTP_PORT;
            
            // Set timeout
            $this->mailer->Timeout = 30;
            $this->mailer->SMTPKeepAlive = true;
            
            // Set from address
            $this->mailer->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
            
        } catch (Exception $e) {
            error_log("Email setup failed: " . $e->getMessage());
            throw $e;
        }
    }
    
    public function sendEmail($to, $subject, $body, $isHTML = true) {
        try {
            // Clear previous recipients
            $this->mailer->clearAddresses();
            
            // Add recipient
            if (is_array($to)) {
                foreach ($to as $email) {
                    $this->mailer->addAddress($email);
                }
            } else {
                $this->mailer->addAddress($to);
            }
            
            // Content
            $this->mailer->isHTML($isHTML);
            $this->mailer->Subject = $subject;
            $this->mailer->Body = $body;
            
            // Send email
            $result = $this->mailer->send();
            
            if ($result) {
                error_log("Email sent successfully to: " . (is_array($to) ? implode(', ', $to) : $to));
                return true;
            } else {
                error_log("Email sending failed for: " . (is_array($to) ? implode(', ', $to) : $to));
                return false;
            }
            
        } catch (Exception $e) {
            error_log("Email sending error: " . $e->getMessage());
            return false;
        }
    }
    
    public function sendDesignReportEmail($design, $reporter, $reason, $details, $report_id) {
        $subject = "Design Report: " . htmlspecialchars($design['name']);
        
        $body = "
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #6366f1; color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
                .content { background: #f8f9fa; padding: 20px; border-radius: 0 0 8px 8px; }
                .info-row { margin-bottom: 15px; }
                .label { font-weight: bold; color: #6366f1; }
                .value { margin-left: 10px; }
                .details { background: white; padding: 15px; border-radius: 5px; margin: 15px 0; }
                .actions { margin-top: 20px; text-align: center; }
                .btn { display: inline-block; padding: 10px 20px; background: #6366f1; color: white; text-decoration: none; border-radius: 5px; margin: 5px; }
                .footer { margin-top: 20px; padding-top: 20px; border-top: 1px solid #ddd; font-size: 12px; color: #666; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h2>🚨 Design Report Submitted</h2>
                </div>
                <div class='content'>
                    <div class='info-row'>
                        <span class='label'>Design:</span>
                        <span class='value'>" . htmlspecialchars($design['name']) . "</span>
                    </div>
                    <div class='info-row'>
                        <span class='label'>Designer:</span>
                        <span class='value'>" . htmlspecialchars($design['username']) . "</span>
                    </div>
                    <div class='info-row'>
                        <span class='label'>Reporter:</span>
                        <span class='value'>" . htmlspecialchars($reporter['username']) . " (" . htmlspecialchars($reporter['email']) . ")</span>
                    </div>
                    <div class='info-row'>
                        <span class='label'>Reason:</span>
                        <span class='value'>" . htmlspecialchars($reason) . "</span>
                    </div>
                    " . ($details ? "
                    <div class='details'>
                        <div class='label'>Additional Details:</div>
                        <div class='value'>" . nl2br(htmlspecialchars($details)) . "</div>
                    </div>
                    " : "") . "
                    <div class='info-row'>
                        <span class='label'>Report ID:</span>
                        <span class='value'>#" . $report_id . "</span>
                    </div>
                    <div class='info-row'>
                        <span class='label'>Submitted:</span>
                        <span class='value'>" . date('Y-m-d H:i:s') . "</span>
                    </div>
                    
                    <div class='actions'>
                        <a href='" . base_url('design-preview?id=' . $design['id']) . "' class='btn'>View Design</a>
                        <a href='" . SITE_URL . "/admin_clothes_design/pages/reports.php' class='btn'>View All Reports</a>
                    </div>
                    
                    <div class='footer'>
                        <p>This is an automated notification from " . SITE_NAME . ".</p>
                        <p>Please review this report and take appropriate action.</p>
                    </div>
                </div>
            </div>
        </body>
        </html>
        ";
        
        return $this->sendEmail($this->getAdminEmails(), $subject, $body, true);
    }
    
    private function getAdminEmails() {
        global $pdo;
        
        $emails = [];
        $stmt = $pdo->prepare("SELECT email FROM users WHERE role = 'admin'");
        $stmt->execute();
        $admins = $stmt->fetchAll();
        
        foreach ($admins as $admin) {
            $emails[] = $admin['email'];
        }
        
        return $emails;
    }
}
?> 
