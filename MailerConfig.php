<?php
/**
 * MailerConfig.php — Production Ready
 * PESO-Balayan IMIS
 * 
 * Secure email configuration using environment variables
 * Supports Gmail, Office 365, Mailtrap, SendGrid, and custom SMTP
 */

class MailerConfig {

    /**
     * Load SMTP configuration from environment variables
     * Requires .env file in project root with these variables:
     * 
     * SMTP_HOST=smtp.gmail.com
     * SMTP_PORT=587
     * SMTP_SECURE=tls
     * SMTP_USERNAME=your-email@gmail.com
     * SMTP_PASSWORD=your-app-password
     * MAIL_FROM_EMAIL=noreply@peso-balayan.gov.ph
     * MAIL_FROM_NAME=PESO Balayan IMIS
     */
    
    private static ?array $config = null;

    /**
     * Initialize configuration from .env file
     */
    private static function loadConfig(): void {
        if (self::$config !== null) {
            return; // Already loaded
        }

        // Try to load .env file
        $envFile = __DIR__ . '/../.env';
        if (!file_exists($envFile)) {
            $envFile = dirname(__DIR__) . '/.env';
        }

        if (file_exists($envFile)) {
            $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                if (strpos($line, '=') !== false && strpos($line, '#') !== 0) {
                    [$key, $value] = explode('=', $line, 2);
                    $key = trim($key);
                    $value = trim($value);
                    // Remove quotes if present
                    $value = trim($value, '\'"');
                    if (!empty($key)) {
                        $_ENV[$key] = $value;
                    }
                }
            }
        }

        // Build config from environment variables
        self::$config = [
            'host'      => $_ENV['SMTP_HOST'] ?? $_SERVER['SMTP_HOST'] ?? 'smtp.gmail.com',
            'port'      => (int)($_ENV['SMTP_PORT'] ?? $_SERVER['SMTP_PORT'] ?? 587),
            'secure'    => $_ENV['SMTP_SECURE'] ?? $_SERVER['SMTP_SECURE'] ?? 'tls',
            'username'  => $_ENV['SMTP_USERNAME'] ?? $_SERVER['SMTP_USERNAME'] ?? '',
            'password'  => $_ENV['SMTP_PASSWORD'] ?? $_SERVER['SMTP_PASSWORD'] ?? '',
            'from_email'=> $_ENV['MAIL_FROM_EMAIL'] ?? $_SERVER['MAIL_FROM_EMAIL'] ?? 'noreply@peso-balayan.gov.ph',
            'from_name' => $_ENV['MAIL_FROM_NAME'] ?? $_SERVER['MAIL_FROM_NAME'] ?? 'PESO Balayan IMIS',
        ];

        // Validate critical settings
        if (empty(self::$config['username']) || empty(self::$config['password'])) {
            error_log('WARNING: SMTP credentials not configured. Email functionality will not work.');
        }
    }

    /**
     * Get SMTP host
     */
    public static function getHost(): string {
        self::loadConfig();
        return self::$config['host'];
    }

    /**
     * Get SMTP port
     */
    public static function getPort(): int {
        self::loadConfig();
        return self::$config['port'];
    }

    /**
     * Get SMTP security (tls, ssl, or empty for no encryption)
     */
    public static function getSecure(): string {
        self::loadConfig();
        return self::$config['secure'];
    }

    /**
     * Get SMTP username/email
     */
    public static function getUsername(): string {
        self::loadConfig();
        return self::$config['username'];
    }

    /**
     * Get SMTP password/app password
     */
    public static function getPassword(): string {
        self::loadConfig();
        return self::$config['password'];
    }

    /**
     * Get sender email address
     */
    public static function getFromEmail(): string {
        self::loadConfig();
        return self::$config['from_email'];
    }

    /**
     * Get sender name for display
     */
    public static function getFromName(): string {
        self::loadConfig();
        return self::$config['from_name'];
    }

    /**
     * Check if SMTP is properly configured
     */
    public static function isConfigured(): bool {
        self::loadConfig();
        return !empty(self::$config['username']) && !empty(self::$config['password']);
    }

    /**
     * Get configuration summary for debugging (masks password)
     */
    public static function getConfigSummary(): array {
        self::loadConfig();
        return [
            'host'       => self::$config['host'],
            'port'       => self::$config['port'],
            'secure'     => self::$config['secure'],
            'username'   => self::$config['username'],
            'password'   => '[MASKED]',
            'from_email' => self::$config['from_email'],
            'from_name'  => self::$config['from_name'],
            'is_configured' => self::isConfigured(),
        ];
    }
}