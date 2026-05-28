<?php
class Database {
    private $host = "localhost";
    private $db_name = "polling_system";
    private $username = "root";
    private $password = "";
    public $conn;

    public function getConnection() {
        $this->conn = null;

        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name,
                $this->username,
                $this->password,
                array(
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8"
                )
            );
        } catch(PDOException $e) {
            error_log("Database Connection Error: " . $e->getMessage());
            throw new Exception("Database connection failed");
        }

        return $this->conn;
    }
    
    // Audit trail logging
    public function logAudit($user_id, $action, $table_name = null, $record_id = null, $old_values = null, $new_values = null) {
        try {
            $conn = $this->getConnection();
            $stmt = $conn->prepare("
                INSERT INTO audit_trail (user_id, action, table_name, record_id, old_values, new_values, ip_address, user_agent) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $ip_address = $_SERVER['REMOTE_ADDR'] ?? null;
            $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? null;
            
            $stmt->execute([
                $user_id,
                $action,
                $table_name,
                $record_id,
                $old_values ? json_encode($old_values) : null,
                $new_values ? json_encode($new_values) : null,
                $ip_address,
                $user_agent
            ]);
            
            return true;
        } catch (Exception $e) {
            error_log("Audit logging failed: " . $e->getMessage());
            return false;
        }
    }
    
    // Get system setting
    public function getSetting($key, $default = null) {
        try {
            $conn = $this->getConnection();
            $stmt = $conn->prepare("SELECT setting_value, setting_type FROM system_settings WHERE setting_key = ?");
            $stmt->execute([$key]);
            $result = $stmt->fetch();
            
            if (!$result) {
                return $default;
            }
            
            $value = $result['setting_value'];
            $type = $result['setting_type'];
            
            switch ($type) {
                case 'integer':
                    return (int)$value;
                case 'boolean':
                    return filter_var($value, FILTER_VALIDATE_BOOLEAN);
                case 'json':
                    return json_decode($value, true);
                default:
                    return $value;
            }
        } catch (Exception $e) {
            error_log("Failed to get setting: " . $e->getMessage());
            return $default;
        }
    }
    
    // Set system setting
    public function setSetting($key, $value, $type = 'string') {
        try {
            $conn = $this->getConnection();
            
            if ($type === 'json') {
                $value = json_encode($value);
            } elseif ($type === 'boolean') {
                $value = $value ? 'true' : 'false';
            }
            
            $stmt = $conn->prepare("
                INSERT INTO system_settings (setting_key, setting_value, setting_type) 
                VALUES (?, ?, ?) 
                ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), setting_type = VALUES(setting_type)
            ");
            
            return $stmt->execute([$key, $value, $type]);
        } catch (Exception $e) {
            error_log("Failed to set setting: " . $e->getMessage());
            return false;
        }
    }
    
    // Create notification
    public function createNotification($user_id, $title, $message, $type = 'info', $is_global = false, $expires_at = null) {
        try {
            $conn = $this->getConnection();
            $stmt = $conn->prepare("
                INSERT INTO notifications (user_id, type, title, message, is_global, expires_at) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            
            return $stmt->execute([
                $is_global ? null : $user_id,
                $type,
                $title,
                $message,
                $is_global ? 1 : 0,
                $expires_at
            ]);
        } catch (Exception $e) {
            error_log("Failed to create notification: " . $e->getMessage());
            return false;
        }
    }
    
    // Get user notifications
    public function getUserNotifications($user_id, $limit = 10, $unread_only = false) {
        try {
            $conn = $this->getConnection();
            $where_clause = "WHERE (user_id = ? OR is_global = 1)";
            $params = [$user_id];
            
            if ($unread_only) {
                $where_clause .= " AND is_read = 0";
            }
            
            $where_clause .= " AND (expires_at IS NULL OR expires_at > NOW())";
            
            $stmt = $conn->prepare("
                SELECT * FROM notifications 
                $where_clause 
                ORDER BY created_at DESC 
                LIMIT ?
            ");
            
            $params[] = $limit;
            $stmt->execute($params);
            
            return $stmt->fetchAll();
        } catch (Exception $e) {
            error_log("Failed to get notifications: " . $e->getMessage());
            return [];
        }
    }
    
    // Mark notification as read
    public function markNotificationRead($notification_id, $user_id = null) {
        try {
            $conn = $this->getConnection();
            $where_clause = "id = ?";
            $params = [$notification_id];
            
            if ($user_id) {
                $where_clause .= " AND (user_id = ? OR is_global = 1)";
                $params[] = $user_id;
            }
            
            $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE $where_clause");
            return $stmt->execute($params);
        } catch (Exception $e) {
            error_log("Mark notification read error: " . $e->getMessage());
            return false;
        }
    }
    


    

}
?>