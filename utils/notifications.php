<?php
require_once 'mail.php';

class NotificationSystem {
    
    // Send voting started notification to all eligible students
    public static function notifyVotingStarted($electionType, $department = null) {
        try {
            $db = new Database();
            $conn = $db->getConnection();
            
            // Get eligible students
            if ($electionType === 'DEPARTMENT' && $department) {
                $stmt = $conn->prepare("SELECT id, name, email FROM users WHERE role = 'student' AND department = ?");
                $stmt->execute([$department]);
            } else {
                $stmt = $conn->query("SELECT id, name, email FROM users WHERE role = 'student'");
            }
            
            $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($students as $student) {
                $subject = "Voting Started - " . ($electionType === 'DEPARTMENT' ? $department . ' Departmental' : 'SRC') . " Election";
                $message = self::getVotingStartedTemplate($student['name'], $electionType, $department);
                
                sendNotificationEmail($student['email'], $subject, $message, 'voting');
            }
            
            return count($students);
        } catch (Exception $e) {
            error_log("Failed to send voting notifications: " . $e->getMessage());
            return false;
        }
    }
    
    // Send voting ending reminder (1 hour before)
    public static function notifyVotingEnding($electionType, $department = null) {
        try {
            $db = new Database();
            $conn = $db->getConnection();
            
            // Get students who haven't voted yet
            if ($electionType === 'DEPARTMENT' && $department) {
                $stmt = $conn->prepare("
                    SELECT u.id, u.name, u.email 
                    FROM users u 
                    LEFT JOIN votes v ON u.id = v.user_id 
                    WHERE u.role = 'student' AND u.department = ? AND v.id IS NULL
                ");
                $stmt->execute([$department]);
            } else {
                $stmt = $conn->query("
                    SELECT u.id, u.name, u.email 
                    FROM users u 
                    LEFT JOIN votes v ON u.id = v.user_id 
                    WHERE u.role = 'student' AND v.id IS NULL
                ");
            }
            
            $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($students as $student) {
                $subject = "Voting Ends Soon - " . ($electionType === 'DEPARTMENT' ? $department . ' Departmental' : 'SRC') . " Election";
                $message = self::getVotingEndingTemplate($student['name'], $electionType, $department);
                
                sendNotificationEmail($student['email'], $subject, $message, 'reminder');
            }
            
            return count($students);
        } catch (Exception $e) {
            error_log("Failed to send voting ending notifications: " . $e->getMessage());
            return false;
        }
    }
    
    // Send results published notification
    public static function notifyResultsPublished($electionType, $department = null) {
        try {
            $db = new Database();
            $conn = $db->getConnection();
            
            // Get all students
            if ($electionType === 'DEPARTMENT' && $department) {
                $stmt = $conn->prepare("SELECT id, name, email FROM users WHERE role = 'student' AND department = ?");
                $stmt->execute([$department]);
            } else {
                $stmt = $conn->query("SELECT id, name, email FROM users WHERE role = 'student'");
            }
            
            $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($students as $student) {
                // Modified: use 'Election Closed' subject and template when closing an election
                $subject = "Election Closed - " . ($electionType === 'DEPARTMENT' ? $department . ' Departmental' : 'SRC') . " Election";
                $message = self::getElectionClosedTemplate($student['name'], $electionType, $department);
                
                sendNotificationEmail($student['email'], $subject, $message, 'results');
            }
            
            return count($students);
        } catch (Exception $e) {
            error_log("Failed to send results notifications: " . $e->getMessage());
            return false;
        }
    }
    
    // Send notification when a new candidate is added
    // NOTE: This function is currently DISABLED - no emails sent when candidates are added
    public static function notifyCandidateAdded($electionType, $department = null, $candidateName = null) {
        try {
            $db = new Database();
            $conn = $db->getConnection();

            // Get recipients based on scope
            if ($electionType === 'DEPARTMENT' && $department) {
                $stmt = $conn->prepare("SELECT id, name, email FROM users WHERE role = 'student' AND department = ?");
                $stmt->execute([$department]);
            } else {
                $stmt = $conn->query("SELECT id, name, email FROM users WHERE role = 'student'");
            }

            $students = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($students as $student) {
                $subject = "New Candidate Added - " . ($electionType === 'DEPARTMENT' && $department ? $department . ' Departmental' : 'SRC') . " Election";
                $message = self::getCandidateAddedTemplate($student['name'], $candidateName, $electionType, $department);

                sendNotificationEmail($student['email'], $subject, $message, 'candidate_added');
            }

            return count($students);
        } catch (Exception $e) {
            error_log("Failed to send candidate added notifications: " . $e->getMessage());
            return false;
        }
    }

    // Email templates
    private static function getVotingStartedTemplate($name, $electionType, $department) {
        $electionName = $electionType === 'DEPARTMENT' ? $department . ' Departmental' : 'SRC';
        return "
        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
            <h2 style='color: #2c3e50;'>🗳️ Voting Started!</h2>
            <p>Dear <strong>$name</strong>,</p>
            <p>The <strong>$electionName Election</strong> has officially started!</p>
            <div style='background-color: #e8f5e8; padding: 15px; border-radius: 5px; margin: 20px 0;'>
                <h3 style='color: #27ae60; margin-top: 0;'>⏰ Voting is now open — please cast your vote as soon as possible!</h3>
                <p><strong>Important:</strong></p>
                <ul>
                    <li>Use your registered blockchain wallet</li>
                    <li>Complete biometric verification (fingerprint/face ID)</li>
                    <li>Vote for each position only once</li>
                </ul>
            </div>
            <p><a href='http://localhost/Project%20OPS%202/index.php' style='background-color: #3498db; color: white; padding: 12px 24px; text-decoration: none; border-radius: 5px; display: inline-block;'>Vote Now</a></p>
            <p style='color: #7f8c8d; font-size: 14px;'>This is an automated message. Please do not reply.</p>
        </div>";
    }
    
    private static function getVotingEndingTemplate($name, $electionType, $department) {
        $electionName = $electionType === 'DEPARTMENT' ? $department . ' Departmental' : 'SRC';
        return "
        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
            <h2 style='color: #e74c3c;'>⏰ Voting Ends Soon!</h2>
            <p>Dear <strong>$name</strong>,</p>
            <p>The <strong>$electionName Election</strong> will end in <strong>1 hour</strong>!</p>
            <div style='background-color: #fff3cd; padding: 15px; border-radius: 5px; margin: 20px 0; border-left: 4px solid #ffc107;'>
                <h3 style='color: #856404; margin-top: 0;'>⚠️ Don't miss your chance to vote!</h3>
                <p>If you haven't voted yet, please do so immediately.</p>
            </div>
            <p><a href='http://localhost/Project%20OPS%202/index.php' style='background-color: #e74c3c; color: white; padding: 12px 24px; text-decoration: none; border-radius: 5px; display: inline-block;'>Vote Now</a></p>
            <p style='color: #7f8c8d; font-size: 14px;'>This is an automated message. Please do not reply.</p>
        </div>";
    }
    
    private static function getElectionClosedTemplate($name, $electionType, $department) {
        $electionName = $electionType === 'DEPARTMENT' ? $department . ' Departmental' : 'SRC';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $basePath = '/OPS';
        $resultsUrl = "http://{$host}{$basePath}/pages/results.php";
        return "
        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
            <h2 style='color: #c0392b;'>🔒 Election Closed</h2>
            <p>Dear <strong>$name</strong>,</p>
            <p>The results for the <strong>$electionName Election</strong> have been published!</p>
            <div style='background-color: #d4edda; padding: 15px; border-radius: 5px; margin: 20px 0; border-left: 4px solid #28a745;'>
                <h3 style='color: #155724; margin-top: 0;'>🎉 Check out the winners!</h3>
                <p>Thank you for participating in the democratic process.</p>
            </div>
            <p><a href='$resultsUrl' style='background-color: #27ae60; color: white; padding: 12px 24px; text-decoration: none; border-radius: 5px; display: inline-block;'>View Results</a></p>
            <p style='color: #7f8c8d; font-size: 14px;'>This is an automated message. Please do not reply.</p>
        </div>";
    }

    private static function getCandidateAddedTemplate($recipientName, $candidateName, $electionType, $department) {
        $electionName = $electionType === 'DEPARTMENT' && $department ? $department . ' Departmental' : 'SRC';
        return "
        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
            <h2 style='color: #2c3e50;'>🆕 New Candidate Added</h2>
            <p>Dear <strong>$recipientName</strong>,</p>
            <p>A new candidate <strong>$candidateName</strong> has been added to the <strong>$electionName Election</strong>.</p>
            <div style='background-color: #f8f9fa; padding: 15px; border-radius: 5px; margin: 20px 0;'>
                <p>Please review the candidate list and vote when the election opens.</p>
            </div>
            <p><a href='http://localhost/Project%20OPS%202/index.php' style='background-color: #3498db; color: white; padding: 12px 24px; text-decoration: none; border-radius: 5px; display: inline-block;'>View Candidates</a></p>
            <p style='color: #7f8c8d; font-size: 14px;'>This is an automated message. Please do not reply.</p>
        </div>";
    }
}
