<?php
class Security {

    public static function sanitizeInput($input) {
        return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
    }

    public static function validateMatricNumber($matric) {
        // Format: CSC/2020/001
        return preg_match('/^[A-Z]{2,4}\/\d{4}\/\d{3}$/', $matric);
    }

    public static function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL);
    }

    public static function generateCSRFToken() {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function validateCSRFToken($token) {
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }

    public static function checkRateLimit($identifier, $max_attempts = 5, $time_window = 300) {
        // Simple rate limiting implementation
        if (!isset($_SESSION['rate_limit'][$identifier])) {
            $_SESSION['rate_limit'][$identifier] = [
                'attempts' => 0,
                'last_attempt' => time()
            ];
        }

        $rate_data = &$_SESSION['rate_limit'][$identifier];
        $current_time = time();

        // Reset if time window has passed
        if ($current_time - $rate_data['last_attempt'] > $time_window) {
            $rate_data['attempts'] = 0;
        }

        $rate_data['attempts']++;
        $rate_data['last_attempt'] = $current_time;

        return $rate_data['attempts'] <= $max_attempts;
    }

    public static function logSecurityEvent($event, $details = []) {
        $log_entry = [
            'timestamp' => date('Y-m-d H:i:s'),
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
            'event' => $event,
            'details' => $details,
            'session_id' => session_id()
        ];

        // In a production environment, you would log this to a file or database
        error_log('SECURITY EVENT: ' . json_encode($log_entry));
    }

    public static function preventSessionFixation() {
        session_regenerate_id(true);
    }

    public static function validatePassword($password) {
        // Minimum 8 characters, at least one letter and one number
        return strlen($password) >= 8 && preg_match('/[A-Za-z]/', $password) && preg_match('/\d/', $password);
    }
}
?>