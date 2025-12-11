<?php
require_once __DIR__ . '/../config.php';

class User {
    private $pdo;

    public function __construct() {
        $this->pdo = $GLOBALS['pdo'];
    }

    public function register($username, $email, $password, $role = 'user') {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $this->pdo->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)");
        return $stmt->execute([$username, $email, $hashedPassword, $role]);
    }

    public function login($email, $password) {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            return true;
        }
        return false;
    }

    // Admin-specific login that stores admin session separately
    public function loginAdmin($email, $password) {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user && $user['role'] === 'admin' && password_verify($password, $user['password'])) {
            $_SESSION['admin_user_id'] = $user['id'];
            $_SESSION['admin_username'] = $user['username'];
            $_SESSION['admin_role'] = $user['role'];
            return true;
        }
        return false;
    }

    public function logout() {
        // clear normal user session keys only
        unset($_SESSION['user_id'], $_SESSION['username'], $_SESSION['role']);
        // if no admin session present, destroy session entirely
        if (empty($_SESSION['admin_user_id'])) {
            session_destroy();
        }
    }

    // Logout admin only (preserve normal user session)
    public function logoutAdmin() {
        unset($_SESSION['admin_user_id'], $_SESSION['admin_username'], $_SESSION['admin_role']);
        // if no normal user session present, destroy session entirely
        if (empty($_SESSION['user_id'])) {
            session_destroy();
        }
    }

    public function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }

    public function isAdmin() {
        // consider admin logged in via either normal session or admin session
        if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') return true;
        if (isset($_SESSION['admin_role']) && $_SESSION['admin_role'] === 'admin') return true;
        return false;
    }

    public function isAdminLoggedIn() {
        return isset($_SESSION['admin_user_id']);
    }

    public function getUserById($id) {
        $stmt = $this->pdo->prepare("SELECT id, username, email, role, created_at FROM users WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
}
?>
