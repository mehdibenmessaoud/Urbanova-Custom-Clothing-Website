<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../../vendor/phpmailer/phpmailer/src/PHPMailer.php';
require_once __DIR__ . '/../../vendor/phpmailer/phpmailer/src/Exception.php';
require_once __DIR__ . '/../../vendor/phpmailer/phpmailer/src/SMTP.php';

function send_admin_reset_email($to, $reset_link) {
    $mail = new PHPMailer(true);
    try {
        //Server settings
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com'; // SMTP server
        $mail->SMTPAuth   = true;
        $mail->Username   = 'your_gmail@gmail.com'; // SMTP username
        $mail->Password   = 'your_app_password';    // SMTP password or app password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        //Recipients
        $mail->setFrom('no-reply@bladicrew.com', 'BladiCrew Admin');
        $mail->addAddress($to);

        //Content
        $mail->isHTML(false);
        $mail->Subject = 'Admin Password Reset';
        $mail->Body    = "Click the link to reset your admin password: $reset_link\nIf you did not request this, ignore this email.";

        $mail->send();
        return true;
    } catch (Exception $e) {
        // Optionally log $mail->ErrorInfo
        return false;
    }
} 
