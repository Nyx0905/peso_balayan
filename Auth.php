<?php
/**
 * Auth.php — Production Ready
 * PESO-Balayan IMIS
 * 
 * Fixed authentication with proper password verification
 * and comprehensive logging
 */
require_once __DIR__ . '/../config/database.php';

class Auth {

    // ================================================================
    // LOGIN
    // ================================================================
    public static function login(string $email, string $password): array {
        $pdo = Database::getConnection();
        
        // Trim email and validate input
        $email = trim($email);
        if (empty($email) || empty($password)) {
            return ['success' => false, 'message' => 'Email and password are required.'];
        }

        try {
            // Fetch user by email (case-insensitive to handle collation issues)
            $stmt = $pdo->prepare(
                "SELECT id, name, email, password, role, is_active FROM users WHERE LOWER(email) = LOWER(:email) LIMIT 1"
            );
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            // User not found
            if (!$user) {
                error_log("Login attempt with non-existent email: " . htmlspecialchars($email));
                return ['success' => false, 'message' => 'Invalid email or password.'];
            }

            // Account inactive
            if (!$user['is_active']) {
                error_log("Login attempt on inactive account: " . htmlspecialchars($email));
                return ['success' => false, 'message' => 'This account has been deactivated. Contact the Super Administrator.'];
            }

            // Verify password using bcrypt
            // IMPORTANT: This will fail if passwords in DB are NOT hashed with PASSWORD_BCRYPT
            if (!password_verify($password, $user['password'])) {
                error_log("Failed login attempt for user: " . htmlspecialchars($email));
                return ['success' => false, 'message' => 'Invalid email or password.'];
            }

            // Password is correct — set session
            session_regenerate_id(true);
            $_SESSION['user_id']    = (int)$user['id'];
            $_SESSION['user_name']  = $user['name'];
            $_SESSION['user_role']  = $user['role'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['logged_in']  = true;
            $_SESSION['login_time'] = time();

            // Log successful login
            self::log($user['id'], 'User logged in successfully', 'Auth');

            return [
                'success' => true,
                'role'    => $user['role'],
                'name'    => $user['name'],
            ];

        } catch (PDOException $e) {
            error_log("Database error during login: " . $e->getMessage());
            return ['success' => false, 'message' => 'An error occurred during login. Please try again.'];
        } catch (Exception $e) {
            error_log("Unexpected error during login: " . $e->getMessage());
            return ['success' => false, 'message' => 'An error occurred during login. Please try again.'];
        }
    }

    // ================================================================
    // LOGOUT
    // ================================================================
    public static function logout(): void {
        if (isset($_SESSION['user_id'])) {
            self::log($_SESSION['user_id'], 'User logged out', 'Auth');
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    // ================================================================
    // GUARDS
    // ================================================================
    public static function requireLogin(): void {
        if (empty($_SESSION['logged_in'])) {
            header('Location: login.php');
            exit;
        }
    }

    public static function requireRole(string $requiredRole): void {
        self::requireLogin();
        if ($_SESSION['user_role'] !== $requiredRole) {
            header('Location: restricted.php');
            exit;
        }
    }

    // ================================================================
    // WELCOME MESSAGE
    // ================================================================
    public static function getWelcomeMessage(): string {
        if (empty($_SESSION['logged_in'])) {
            return '';
        }
        
        $role = $_SESSION['user_role'] ?? '';
        $name = htmlspecialchars($_SESSION['user_name'] ?? '');
        $firstName = explode(' ', $name)[0];

        return match($role) {
            'super_admin' => "Greetings, Super Administrator!",
            'admin'       => "Hello, Admin {$firstName}!",
            'staff'       => "Welcome, {$firstName}!",
            default       => "Welcome, {$name}!",
        };
    }

    // ================================================================
    // ROLE-BASED REDIRECT
    // ================================================================
    public static function redirectToDashboard(): void {
        $role = $_SESSION['user_role'] ?? 'admin';
        if ($role === 'super_admin') {
            header('Location: superadmin_dashboard.php');
        } else {
            header('Location: dashboard.php');
        }
        exit;
    }

    // ================================================================
    // HELPERS
    // ================================================================
    public static function isLoggedIn(): bool {
        return !empty($_SESSION['logged_in']);
    }

    public static function isSuperAdmin(): bool {
        return ($_SESSION['user_role'] ?? '') === 'super_admin';
    }

    public static function isAdmin(): bool {
        $role = $_SESSION['user_role'] ?? '';
        return in_array($role, ['admin', 'staff']);
    }

    public static function currentUser(): array {
        return [
            'id'    => $_SESSION['user_id']   ?? null,
            'name'  => $_SESSION['user_name'] ?? '',
            'role'  => $_SESSION['user_role'] ?? '',
            'email' => $_SESSION['user_email'] ?? '',
        ];
    }

    // ================================================================
    // PASSWORD RESET HELPER (For Admin Password Recovery)
    // ================================================================
    public static function hashPassword(string $password): string {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    }

    public static function verifyPassword(string $password, string $hash): bool {
        return password_verify($password, $hash);
    }

    // ================================================================
    // AUDIT LOGGER
    // ================================================================
    public static function log(int $userId, string $action, string $module = ''): void {
        try {
            $pdo = Database::getConnection();
            $stmt = $pdo->prepare(
                "INSERT INTO audit_logs (user_id, action, module, ip_address, created_at)
                 VALUES (:uid, :action, :module, :ip, NOW())"
            );
            $stmt->execute([
                ':uid'    => $userId,
                ':action' => $action,
                ':module' => $module,
                ':ip'     => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            ]);
        } catch (PDOException $e) {
            error_log("Audit log error: " . $e->getMessage());
        }
    }
}