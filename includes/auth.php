<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/mailer.php';

class Auth {
    
    private $pdo;
    private $last_error = '';

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function register($username, $email, $password) {
        // Check if username or email already exists
        $stmt = $this->pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        if ($stmt->fetch()) {
            throw new Exception('Username or email already exists');
        }

        // Create user account
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $this->pdo->prepare("
            INSERT INTO users (username, email, password, created_at) 
            VALUES (?, ?, ?, NOW())
        ");
        
        if ($stmt->execute([$username, $email, $hashed_password])) {
            $user_id = $this->pdo->lastInsertId();
            
            // Send verification email
            if ($this->send_verification_email($user_id, $email)) {
                return true;
            } else {
                // If email sending fails, delete the user account
                $stmt = $this->pdo->prepare("DELETE FROM users WHERE id = ?");
                $stmt->execute([$user_id]);
                throw new Exception('Failed to send verification email');
            }
        }
        
        return false;
    }

   public function login($username, $password) {
    try {
        $stmt = $this->pdo->prepare("
            SELECT id, username, password, role, email_verified, banned
            FROM users
            WHERE username = ?
        ");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            if (!empty($user['banned'])) {
                // User is banned
                return 'banned';
            }
            if (!$user['email_verified']) {
                // Resend code here
                $_SESSION['pending_user_email'] = $user['email'];
                $this->send_verification_email($user['id'], $user['email']);
                header("Location: verify.php");
                exit;
            }

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            return true;
        }

        return false;

    } catch (Exception $e) {
        throw new Exception("Login failed: " . $e->getMessage());
    }
}


    public function logout() {
        // Store cart data temporarily
        $cart_data = $_SESSION['cart'] ?? [];
        
        // Clear all session data
        $_SESSION = [];
        
        // Restore cart data
        $_SESSION['cart'] = $cart_data;
        
        // Regenerate session ID for security
        session_regenerate_id(true);
    }

    public function is_logged_in() {
        return isset($_SESSION['user_id']);
    }

    public function is_admin() {
        return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
    }

    /**
     * Last error message from the Auth instance (useful after a send_* call fails)
     */
    public function get_last_error() {
        return $this->last_error;
    }

    public function get_user($user_id = null) {
        try {
            if ($user_id === null && isset($_SESSION['user_id'])) {
                $user_id = $_SESSION['user_id'];
            }

            if (!$user_id) return null;

            $stmt = $this->pdo->prepare("
                SELECT id, username, email, role, first_name, last_name, created_at, banned
                FROM users
                WHERE id = ?
            ");

            $stmt->execute([$user_id]);
            $user = $stmt->fetch();
            if ($user && !empty($user['banned'])) {
                $this->logout();
                header('Location: login.php?banned=1');
                exit;
            }
            return $user;

        } catch (Exception $e) {
            throw new Exception("Failed to get user: " . $e->getMessage());
        }
    }

    public function update_user($user_id, $data) {
        try {
            $allowed_fields = ['username', 'email'];
            $updates = [];
            $params = [];

            foreach ($data as $field => $value) {
                if (in_array($field, $allowed_fields)) {
                    $updates[] = "$field = ?";
                    $params[] = $value;
                }
            }

            if (empty($updates)) {
                return false;
            }

            $params[] = $user_id;

            $stmt = $this->pdo->prepare("
                UPDATE users
                SET " . implode(", ", $updates) . "
                WHERE id = ?
            ");

            return $stmt->execute($params);

        } catch (Exception $e) {
            throw new Exception("Failed to update user: " . $e->getMessage());
        }
    }

    public function change_password($user_id, $current_password, $new_password) {
        try {
            $stmt = $this->pdo->prepare("SELECT password FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch();

            if (!$user || !password_verify($current_password, $user['password'])) {
                throw new Exception("Current password is incorrect");
            }

            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $this->pdo->prepare("UPDATE users SET password = ? WHERE id = ?");

            return $stmt->execute([$hashed_password, $user_id]);

        } catch (Exception $e) {
            throw new Exception("Failed to change password: " . $e->getMessage());
        }
    }

    public function reset_password_request($email) {
        try {
            $stmt = $this->pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);

            if ($stmt->rowCount() === 0) {
                throw new Exception("Email not found.");
            }

            $token = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

            $stmt = $this->pdo->prepare("
                UPDATE users
                SET reset_token = ?, reset_token_expires = ?
                WHERE email = ?
            ");

            $stmt->execute([$token, $expires, $email]);

            return $token;

        } catch (Exception $e) {
            throw new Exception("Password reset request failed: " . $e->getMessage());
        }
    }

    public function verify_password($user_id, $password) {
        try {
            $stmt = $this->pdo->prepare("SELECT password FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password'])) {
                return true;
            }
            return false;
        } catch (Exception $e) {
            throw new Exception('Error verifying password: ' . $e->getMessage());
        }
    }

    public function send_password_reset($email) {
        $stmt = $this->pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {
            // rate limit: max 5 password reset emails per user per day
            $limit = 5;
            $cntStmt = $this->pdo->prepare("SELECT COUNT(*) as c FROM password_resets WHERE user_id = ? AND DATE(created_at) = CURDATE()");
            $cntStmt->execute([$user['id']]);
            $countRow = $cntStmt->fetch();
            if ($countRow && $countRow['c'] >= $limit) {
                $this->last_error = 'You have reached the daily limit for password reset emails. Please try again tomorrow.';
                return false;
            }

            $token = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

            $stmt = $this->pdo->prepare("INSERT INTO password_resets (user_id, token, expires_at) VALUES (?, ?, ?)");
            $stmt->execute([$user['id'], $token, $expires]);

            $reset_link = SITE_URL . "/reset-password.php?token=" . $token;
            $subject = "Password Reset Request";
            $html = "<p>Hello,</p>"
                . "<p>You have requested to reset your password. Click the link below to reset your password:</p>"
                . "<p><a href='$reset_link'>$reset_link</a></p>"
                . "<p>This link will expire in 1 hour.</p>"
                . "<p>If you did not request this reset, please ignore this email.</p>"
                . "<p>Best regards,<br>" . SITE_NAME . "</p>";
            $plain = "Hello,\n\nYou have requested to reset your password. Click the link below to reset your password:\n\n$reset_link\n\nThis link will expire in 1 hour.\n\nIf you did not request this reset, please ignore this email.\n\nBest regards,\n" . SITE_NAME;
            
            return send_email($email, $subject, $html, $plain);
        }
        
        return false;
    }

    public function verify_reset_token($token) {
        $stmt = $this->pdo->prepare("
            SELECT pr.*, u.email 
            FROM password_resets pr 
            JOIN users u ON pr.user_id = u.id 
            WHERE pr.token = ? AND pr.expires_at > NOW() AND pr.used = 0
        ");
        $stmt->execute([$token]);
        return $stmt->fetch() !== false;
    }

    public function reset_password($token, $new_password) {
        $stmt = $this->pdo->prepare("
            SELECT pr.*, u.email 
            FROM password_resets pr 
            JOIN users u ON pr.user_id = u.id 
            WHERE pr.token = ? AND pr.expires_at > NOW() AND pr.used = 0
        ");
        $stmt->execute([$token]);
        $reset = $stmt->fetch();

        if ($reset) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            $this->pdo->beginTransaction();
            try {
                // Update password
                $stmt = $this->pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->execute([$hashed_password, $reset['user_id']]);
                
                // Mark reset token as used
                $stmt = $this->pdo->prepare("UPDATE password_resets SET used = 1 WHERE token = ?");
                $stmt->execute([$token]);
                
                $this->pdo->commit();
                
                // Send confirmation email
                $subject = "Password Reset Confirmation";
                $html = "<p>Hello,</p>"
                    . "<p>Your password has been successfully reset.</p>"
                    . "<p>If you did not make this change, please contact us immediately.</p>"
                    . "<p>Best regards,<br>" . SITE_NAME . "</p>";
                $plain = "Hello,\n\nYour password has been successfully reset.\n\nIf you did not make this change, please contact us immediately.\n\nBest regards,\n" . SITE_NAME;
                send_email($reset['email'], $subject, $html, $plain);
                
                return true;
            } catch (Exception $e) {
                $this->pdo->rollBack();
                throw $e;
            }
        }
        
        return false;
    }

    public function send_verification_email($user_id, $email) {
    // Ensure a valid timezone is set for date calculations. Prefer Tunisia zone if available.
    $preferred_tz = 'Africa/Tunis';
    if (in_array($preferred_tz, timezone_identifiers_list())) {
        date_default_timezone_set($preferred_tz);
    } else {
        // fallback to UTC (config.php already defaults to UTC)
        date_default_timezone_set('UTC');
    }

    // (1) Generate verification code
    $verification_code = sprintf("%06d", mt_rand(0, 999999));

    // (2) Compute timestamps: created now, expires in 1 hour
    $created_at = date('Y-m-d H:i:s');
    $expires_at = date('Y-m-d H:i:s', strtotime('+1 hour'));

    // (3) Rate limit: max 5 verification codes per user per day
    $limit = 5;
    $cntStmt = $this->pdo->prepare("SELECT COUNT(*) as c FROM email_verifications WHERE user_id = ? AND DATE(created_at) = CURDATE()");
    $cntStmt->execute([$user_id]);
    $countRow = $cntStmt->fetch();
    if ($countRow && $countRow['c'] >= $limit) {
        $this->last_error = 'You have reached the daily limit for verification codes. Please try again tomorrow.';
        return false;
    }

    // (4) Archive old codes
    $this->pdo
         ->prepare("UPDATE email_verifications SET used = 1 WHERE user_id = ? AND used = 0")
         ->execute([$user_id]);

    // (5) Insert the fresh code
    $stmt = $this->pdo->prepare("INSERT INTO email_verifications (user_id, code, created_at, expires_at) VALUES (?, ?, ?, ?)");
    $stmt->execute([$user_id, $verification_code, $created_at, $expires_at]);

    // (5) Send the email
    $subject = "Verify Your Email Address";
    $html    = "<p>Your code:</p><h2>{$verification_code}</h2><p>Expires in 1 hour.</p>";
    $plain   = "Code: {$verification_code}\nExpires in 1 hour.";

    return send_email($email, $subject, $html, $plain);
}



    public function verify_email_code($user_id, $code) {
    $code = trim($code); // Ensure no spaces

    $stmt = $this->pdo->prepare("
        SELECT * FROM email_verifications 
        WHERE user_id = ? AND code = ? AND expires_at > NOW() AND used = 0
    ");
    $stmt->execute([$user_id, $code]);
    $verification = $stmt->fetch();

    if ($verification) {
        $this->pdo->beginTransaction();
        try {
            // Mark user as verified (make sure the column name matches your DB)
            $stmt = $this->pdo->prepare("UPDATE users SET email_verified = 1 WHERE id = ?");
            $stmt->execute([$user_id]);

            // Mark verification code as used
            $stmt = $this->pdo->prepare("UPDATE email_verifications SET used = 1 WHERE id = ?");
            $stmt->execute([$verification['id']]);

            $this->pdo->commit();
            return true;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    return false;
}

    /**
     * Get the current logged-in user's username
     */
    public function get_username() {
        if (isset($_SESSION['username'])) {
            return $_SESSION['username'];
        }
        if (isset($_SESSION['user_id'])) {
            $user = $this->get_user($_SESSION['user_id']);
            if ($user && isset($user['username'])) {
                return $user['username'];
            }
        }
        return 'Account';
    }

}

/**
 * Require user to be logged in, or redirect to login page.
 */
function require_login() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
}

/**
 * Require admin to be logged in, or redirect to admin login page.
 */
function require_admin() {
    if (!isset($_SESSION['admin_id'])) {
        header('Location: ../admin_login.php');
        exit;
    }
}
