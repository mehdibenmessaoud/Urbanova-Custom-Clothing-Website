<?php
// Admin Clothes Design - Authentication
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/config.php';

class AdminAuth {
    private $db;
    public function __construct() {
        $this->db = (new Database())->getPdo();
        session_name($GLOBALS['session_name']);
        session_start();
    }
    public function login($username, $password) {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE username = ? AND role = "admin" LIMIT 1');
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password'])) {
            if (!empty($user['banned'])) {
                // Admin is banned
                return 'banned';
            }
            session_regenerate_id(true);
            $_SESSION['admin_id'] = $user['id'];
            $_SESSION['admin_username'] = $user['username'];
            $_SESSION['admin_role'] = $user['role'];
            return true;
        }
        return false;
    }
    public function isLoggedIn() {
        return isset($_SESSION['admin_id']) && $_SESSION['admin_role'] === 'admin';
    }
    public function logout() {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params['path'], $params['domain'],
                $params['secure'], $params['httponly']
            );
        }
        session_destroy();
    }
    public function requireAdmin() {
        if (!$this->isLoggedIn()) {
            header('Location: login.php');
            exit;
        }
    }
    public function getAdmin() {
        if ($this->isLoggedIn()) {
            $stmt = $this->db->prepare('SELECT * FROM users WHERE id = ?');
            $stmt->execute([$_SESSION['admin_id']]);
            return $stmt->fetch();
        }
        return null;
    }
} 
