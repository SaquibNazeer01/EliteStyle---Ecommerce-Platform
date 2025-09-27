<?php
require_once __DIR__ . '/config.php';

class AdminAuth {
    private $conn;
    
    public function __construct($conn) {
        $this->conn = $conn;
        if (session_status() === PHP_SESSION_NONE) {
            session_start([
                'name' => 'ADMIN_SESS',
                'cookie_secure' => isset($_SERVER['HTTPS']),
                'cookie_httponly' => true
            ]);
        }
    }
    
    public function login($username, $password) {
        // Simple direct comparison (since hashing isn't working)
        $stmt = $this->conn->prepare("SELECT admin_id, username FROM admin_users WHERE username = ? AND password = ?");
        $stmt->bind_param("ss", $username, $password);
        $stmt->execute();
        $admin = $stmt->get_result()->fetch_assoc();
        
        if ($admin) {
            $_SESSION['admin_id'] = $admin['admin_id'];
            $_SESSION['admin_username'] = $admin['username'];
            return true;
        }
        return false;
    }
    
    public function isLoggedIn() {
        return !empty($_SESSION['admin_id']);
    }
    
    public function logout() {
        $_SESSION = [];
        session_destroy();
    }
    
    public function requireAuth() {
        if (!$this->isLoggedIn()) {
            header("Location: login.php");
            exit();
        }
    }
}

$adminAuth = new AdminAuth($conn);