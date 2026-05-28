<?php
/**
 * Background script for sending result notification emails
 * This script is called asynchronously by publish_results.php
 */

// Set maximum execution time to 10 minutes (adjust as needed)
set_time_limit(600);

// Include required files
require_once __DIR__ . '/../database/db_connect.php';
require_once __DIR__ . '/../utils/mailer.php';

// Get the data file path from command line argument
if (empty($argv[1]) || !file_exists($argv[1])) {
    error_log("No valid data file provided for email notifications");
    exit(1);
}

// Load email data
$data = json_decode(file_get_contents($argv[1]), true);
if (json_last_error() !== JSON_ERROR_NONE) {
    error_log("Invalid JSON data in email notification file: " . json_last_error_msg());
    exit(1);
}

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Initialize mailer
    $mailer = new Mailer();
    $sentCount = 0;
    $errorCount = 0;
    
    // Process each voter
    foreach ($data['voters'] as $voter) {
        try {
            $to = $voter['email'];
            $subject = "Election Results Published: {$data['election_name']}";
            
            $message = "
            <html>
            <head>
                <title>Election Results Published</title>
                <style>
                    body { font-family: Arial, sans-serif; line-height: 1.6; }
                    .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                    .header { background-color: #4e73df; color: white; padding: 20px; text-align: center; }
                    .content { padding: 20px; background-color: #f8f9fc; }
                    .button {
                        display: inline-block; 
                        padding: 10px 20px; 
                        background-color: #4e73df; 
                        color: white; 
                        text-decoration: none; 
                        border-radius: 4px;
                        margin: 15px 0;
                    }
                    .footer { 
                        margin-top: 20px; 
                        font-size: 12px; 
                        color: #6c757d; 
                        text-align: center; 
                    }
                </style>
            </head>
            <body>
                <div class='container'>
                    <div class='header'>
                        <h2>Election Results Published</h2>
                    </div>
                    <div class='content'>
                        <p>Hello {$voter['firstname']} {$voter['lastname']},</p>
                        <p>The results for <strong>{$data['election_name']}</strong> have been published.</p>
                        <p>You can view the results by clicking the button below:</p>
                        <p style='text-align: center;'>
                            <a href='{$data['results_url']}' class='button'>View Election Results</a>
                        </p>
                        <p>If the button doesn't work, copy and paste this link into your browser:</p>
                        <p><small>{$data['results_url']}</small></p>
                        <p>Thank you for participating in the election!</p>
                    </div>
                    <div class='footer'>
                        <p>This is an automated message. Please do not reply to this email.</p>
                        <p>© " . date('Y') . " Tamale Technical University. All rights reserved.</p>
                    </div>
                </div>
            </body>
            </html>";
            
            // Send email
            if ($mailer->sendEmail($to, $subject, $message)) {
                $sentCount++;
            } else {
                $errorCount++;
                error_log("Failed to send email to: " . $voter['email']);
            }
            
            // Small delay to prevent overwhelming the mail server
            usleep(100000); // 0.1 second
            
        } catch (Exception $e) {
            $errorCount++;
            error_log("Error sending email to {$voter['email']}: " . $e->getMessage());
            continue;
        }
    }
    
    // Log the result
    error_log(sprintf(
        'Result notification emails sent: %d, Failed: %d, Token: %s',
        $sentCount,
        $errorCount,
        $data['publication_token']
    ));
    
    // Clean up the temporary file
    @unlink($argv[1]);
    
} catch (Exception $e) {
    error_log("Error in send_result_notifications.php: " . $e->getMessage());
    exit(1);
}

// Exit successfully
exit(0);
?>
