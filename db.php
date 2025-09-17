<?php
// Database connection configuration
class Database {
    private $host = 'localhost';
    private $db_name = 'dba4qgrgh2zlpj';
    private $username = 'uei4bkjtcem6s';
    private $password = 'wmhalmspfjgz';
    private $conn;
    
    // Get database connection
    public function getConnection() {
        $this->conn = null;
        
        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name,
                $this->username,
                $this->password
            );
            
            // Set PDO attributes
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $this->conn->exec("set names utf8");
            
        } catch(PDOException $exception) {
            echo "Connection error: " . $exception->getMessage();
            die();
        }
        
        return $this->conn;
    }
    
    // Close connection
    public function closeConnection() {
        $this->conn = null;
    }
    
    // Execute query with parameters
    public function executeQuery($query, $params = []) {
        try {
            $stmt = $this->conn->prepare($query);
            $stmt->execute($params);
            return $stmt;
        } catch(PDOException $e) {
            echo "Query error: " . $e->getMessage();
            return false;
        }
    }
    
    // Get single record
    public function getSingle($query, $params = []) {
        $stmt = $this->executeQuery($query, $params);
        if ($stmt) {
            return $stmt->fetch();
        }
        return false;
    }
    
    // Get multiple records
    public function getMultiple($query, $params = []) {
        $stmt = $this->executeQuery($query, $params);
        if ($stmt) {
            return $stmt->fetchAll();
        }
        return false;
    }
    
    // Insert record and return last insert ID
    public function insert($query, $params = []) {
        $stmt = $this->executeQuery($query, $params);
        if ($stmt) {
            return $this->conn->lastInsertId();
        }
        return false;
    }
    
    // Update/Delete record and return affected rows
    public function update($query, $params = []) {
        $stmt = $this->executeQuery($query, $params);
        if ($stmt) {
            return $stmt->rowCount();
        }
        return false;
    }
    
    // Check if table exists
    public function tableExists($tableName) {
        try {
            $query = "SELECT 1 FROM " . $tableName . " LIMIT 1";
            $this->conn->query($query);
            return true;
        } catch(PDOException $e) {
            return false;
        }
    }
    
    // Sanitize input
    public function sanitize($data) {
        return htmlspecialchars(strip_tags(trim($data)));
    }
    
    // Generate secure hash
    public function hashPassword($password) {
        return password_hash($password, PASSWORD_DEFAULT);
    }
    
    // Verify password
    public function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }
    
    // Generate unique order number
    public function generateOrderNumber() {
        return 'FV' . date('Ymd') . rand(1000, 9999);
    }
    
    // Upload file helper
    public function uploadFile($file, $uploadDir = 'uploads/') {
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        
        $fileName = time() . '_' . basename($file['name']);
        $targetPath = $uploadDir . $fileName;
        
        if (move_uploaded_file($file['tmp_name'], $targetPath)) {
            return $fileName;
        }
        return false;
    }
}

// Global database instance
$database = new Database();
$db = $database->getConnection();

// Session management
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Helper functions
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function getCurrentUser() {
    global $database;
    if (isLoggedIn()) {
        $query = "SELECT * FROM users WHERE id = ?";
        return $database->getSingle($query, [$_SESSION['user_id']]);
    }
    return false;
}

function redirectTo($page) {
    echo "<script>window.location.href = '$page';</script>";
    exit();
}

function showAlert($message, $type = 'info') {
    $_SESSION['alert'] = [
        'message' => $message,
        'type' => $type
    ];
}

function displayAlert() {
    if (isset($_SESSION['alert'])) {
        $alert = $_SESSION['alert'];
        echo "<div class='alert alert-{$alert['type']}'>{$alert['message']}</div>";
        unset($_SESSION['alert']);
    }
}

// Security functions
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Format functions
function formatPrice($price) {
    return '$' . number_format($price, 2);
}

function timeAgo($datetime) {
    $time = time() - strtotime($datetime);
    
    if ($time < 60) return 'just now';
    if ($time < 3600) return floor($time/60) . ' minutes ago';
    if ($time < 86400) return floor($time/3600) . ' hours ago';
    if ($time < 2592000) return floor($time/86400) . ' days ago';
    if ($time < 31536000) return floor($time/2592000) . ' months ago';
    return floor($time/31536000) . ' years ago';
}
?>
