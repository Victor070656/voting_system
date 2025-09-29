<?php
session_start();
require_once 'config/database.php';
require_once 'security.php';

class Auth {
    private $conn;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function login($matric_number, $password) {
        // Rate limiting
        if (!Security::checkRateLimit('login_' . $_SERVER['REMOTE_ADDR'], 5, 300)) {
            Security::logSecurityEvent('rate_limit_exceeded', ['type' => 'login', 'matric' => $matric_number]);
            return false;
        }

        // Input validation
        $matric_number = Security::sanitizeInput($matric_number);
        if (!Security::validateMatricNumber($matric_number)) {
            Security::logSecurityEvent('invalid_matric_format', ['matric' => $matric_number]);
            return false;
        }

        try {
            $query = "SELECT id, matric_number, full_name, email, department, level, has_voted_sug, has_voted_departmental FROM users WHERE matric_number = :matric_number";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':matric_number', $matric_number);
            $stmt->execute();

            if ($stmt->rowCount() > 0) {
                $user = $stmt->fetch(PDO::FETCH_ASSOC);

                // For demo purposes, password is 'password' for all users
                if (password_verify($password, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi')) {
                    Security::preventSessionFixation();
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['matric_number'] = $user['matric_number'];
                    $_SESSION['full_name'] = $user['full_name'];
                    $_SESSION['department'] = $user['department'];
                    $_SESSION['level'] = $user['level'];
                    $_SESSION['has_voted_sug'] = $user['has_voted_sug'];
                    $_SESSION['has_voted_departmental'] = $user['has_voted_departmental'];

                    Security::logSecurityEvent('successful_login', ['matric' => $matric_number]);
                    return true;
                }
            }

            Security::logSecurityEvent('failed_login', ['matric' => $matric_number]);
            return false;
        } catch(PDOException $e) {
            Security::logSecurityEvent('database_error', ['error' => $e->getMessage()]);
            return false;
        }
    }

    public function adminLogin($username, $password) {
        try {
            $query = "SELECT id, username, full_name FROM admins WHERE username = :username";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':username', $username);
            $stmt->execute();

            if ($stmt->rowCount() > 0) {
                $admin = $stmt->fetch(PDO::FETCH_ASSOC);

                if (password_verify($password, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi')) {
                    $_SESSION['admin_id'] = $admin['id'];
                    $_SESSION['admin_username'] = $admin['username'];
                    $_SESSION['admin_name'] = $admin['full_name'];
                    return true;
                }
            }
            return false;
        } catch(PDOException $e) {
            return false;
        }
    }

    public function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }

    public function isAdminLoggedIn() {
        return isset($_SESSION['admin_id']);
    }

    public function logout() {
        session_destroy();
    }

    public function hasVoted($election_type = null) {
        if ($election_type === 'sug') {
            return isset($_SESSION['has_voted_sug']) && $_SESSION['has_voted_sug'];
        } elseif ($election_type === 'departmental') {
            return isset($_SESSION['has_voted_departmental']) && $_SESSION['has_voted_departmental'];
        }
        // Return true if voted in both elections
        return $this->hasVoted('sug') && $this->hasVoted('departmental');
    }

    public function canVoteIn($election_type) {
        if ($election_type === 'sug') {
            return !$this->hasVoted('sug');
        } elseif ($election_type === 'departmental') {
            return !$this->hasVoted('departmental');
        }
        return false;
    }
}
?>