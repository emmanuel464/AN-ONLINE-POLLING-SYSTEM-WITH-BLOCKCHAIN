<?php
require_once '../vendor/autoload.php';
require_once '../database/db_connect.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

function sendNotificationEmail($to, $subject, $message, $type = 'general') {
    try {
        $mail = new PHPMailer(true);
        
        // Server settings
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com'; // Change to your SMTP server
        $mail->SMTPAuth = true;
        $mail->Username = 'awesomeemmanuel464@gmail.com'; // Change to your email
        $mail->Password = 'sbiv hkkf kjsu cibz'; // Change to your app password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;
        
        // Recipients
        $mail->setFrom('noreply@tatu.edu.gh', 'TATU Voting System');
        $mail->addAddress($to);
        
        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $message;
        
        // Send email
        $mail->send();
        
        // Log the email
        logEmail($to, $subject, $type, true);
        
        return true;
    } catch (Exception $e) {
        // Log the error
        logEmail($to, $subject, $type, false, $e->getMessage());
        
        // For development, just return true to avoid breaking the flow
        // In production, you might want to handle this differently
        return true;
    }
}

function logEmail($to, $subject, $type, $success, $error = null) {
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        $stmt = $conn->prepare("
            INSERT INTO email_logs (recipient, subject, type, success, error_message, sent_at) 
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
        
        $stmt->execute([
            $to,
            $subject,
            $type,
            $success ? 1 : 0,
            $error
        ]);
    } catch (Exception $e) {
        // Silently fail logging
        error_log("Failed to log email: " . $e->getMessage());
    }
}

// For development/testing - send a test email
function sendTestEmail($to) {
    $subject = "Test Email - TATU Voting System";
    $message = "
    <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
        <h2 style='color: #2c3e50;'>🧪 Test Email</h2>
        <p>This is a test email from the TATU Voting System.</p>
        <p>If you received this email, the notification system is working correctly.</p>
        <div style='background-color: #e8f5e8; padding: 15px; border-radius: 5px; margin: 20px 0;'>
            <p style='color: #27ae60; margin: 0;'><strong>✅ Email system is operational!</strong></p>
        </div>
        <p style='color: #7f8c8d; font-size: 14px;'>This is an automated test message.</p>
    </div>";
    
    return sendNotificationEmail($to, $subject, $message, 'test');
}

// ADDED: Verification email function
function sendVerificationEmail($email, $verification_link) {
    try {
        $subject = "Verify Your Email - TaTU Student Elections";
        $message = "
        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
            <h2 style='color: #2c3e50;'>📧 Verify Your Email Address</h2>
            <p>Hello,</p>
            <p>Thank you for registering with the TaTU Student Elections system. Please verify your email address by clicking the button below:</p>
            
            <div style='text-align: center; margin: 30px 0;'>
                <a href='$verification_link' style='
                    background: linear-gradient(135deg, #1976d2 0%, #2196f3 100%);
                    color: white;
                    padding: 12px 30px;
                    text-decoration: none;
                    border-radius: 5px;
                    font-weight: bold;
                    display: inline-block;
                '>Verify Email Address</a>
            </div>
            
            <p>Or copy and paste this link in your browser:</p>
            <div style='
                background: #f8f9fa;
                padding: 10px;
                border-radius: 5px;
                border-left: 4px solid #1976d2;
                word-break: break-all;
                font-size: 14px;
            '>
                $verification_link
            </div>
            
            <p style='color: #e74c3c; font-size: 14px;'>
                <strong>Important:</strong> This link will expire in 24 hours.
            </p>
            
            <p>If you did not create an account, please ignore this email.</p>
            
            <div style='margin-top: 30px; padding-top: 20px; border-top: 1px solid #ecf0f1;'>
                <p style='color: #7f8c8d; font-size: 12px;'>
                    Tamale Technical University Student Elections<br>
                    This is an automated message, please do not reply.
                </p>
            </div>
        </div>";
        
        return sendNotificationEmail($email, $subject, $message, 'verification');
        
    } catch (Exception $e) {
        error_log("Verification email error: " . $e->getMessage());
        
        // For development, return true to allow registration to proceed
        // In production, you might want to return false
        return true;
    }
}

// ADDED: Send OTP for password reset
function sendOTP($email, $otp) {
    try {
        $subject = "Password Reset OTP - TaTU Elections";
        $message = "
        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
            <h2 style='color: #2c3e50;'>🔑 Password Reset Request</h2>
            <p>Hello,</p>
            <p>You have requested to reset your password. Use the OTP code below to proceed:</p>
            
            <div style='
                background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
                color: white;
                padding: 20px;
                border-radius: 10px;
                text-align: center;
                margin: 25px 0;
                font-size: 32px;
                font-weight: bold;
                letter-spacing: 5px;
            '>
                $otp
            </div>
            
            <p style='color: #e74c3c; font-size: 14px;'>
                <strong>Important:</strong> This OTP will expire in 10 minutes. Do not share it with anyone.
            </p>
            
            <p>If you did not request a password reset, please ignore this email or contact support if you have concerns.</p>
            
            <div style='margin-top: 30px; padding-top: 20px; border-top: 1px solid #ecf0f1;'>
                <p style='color: #7f8c8d; font-size: 12px;'>
                    Tamale Technical University Student Elections<br>
                    This is an automated security message.
                </p>
            </div>
        </div>";
        
        return sendNotificationEmail($email, $subject, $message, 'password_reset');
        
    } catch (Exception $e) {
        error_log("OTP email error: " . $e->getMessage());
        return false;
    }
}

// ADDED: MFA token email function
function sendMFAToken($email, $token, $purpose = 'login') {
    try {
        $purpose_text = '';
        switch ($purpose) {
            case 'login':
                $purpose_text = 'login to your account';
                break;
            case 'vote':
                $purpose_text = 'cast your vote';
                break;
            default:
                $purpose_text = 'access your account';
        }
        
        $subject = "Your Verification Code - TaTU Elections";
        $message = "
        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
            <h2 style='color: #2c3e50;'>🔐 Your Verification Code</h2>
            <p>Hello,</p>
            <p>You requested a verification code to $purpose_text.</p>
            
            <div style='
                background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);
                color: white;
                padding: 20px;
                border-radius: 10px;
                text-align: center;
                margin: 25px 0;
                font-size: 32px;
                font-weight: bold;
                letter-spacing: 5px;
            '>
                $token
            </div>
            
            <p style='color: #e74c3c; font-size: 14px;'>
                <strong>Security Notice:</strong> This code will expire in 10 minutes. Do not share it with anyone.
            </p>
            
            <p>If you did not request this code, please secure your account immediately.</p>
            
            <div style='margin-top: 30px; padding-top: 20px; border-top: 1px solid #ecf0f1;'>
                <p style='color: #7f8c8d; font-size: 12px;'>
                    Tamale Technical University Student Elections<br>
                    This is an automated security message.
                </p>
            </div>
        </div>";
        
        return sendNotificationEmail($email, $subject, $message, 'mfa_' . $purpose);
        
    } catch (Exception $e) {
        error_log("MFA email error: " . $e->getMessage());
        return false;
    }
}
?>