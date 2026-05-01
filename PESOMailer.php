<?php
/**
 * PESOMailer.php — PESO Balayan IMIS
 */

try {
    require_once __DIR__ . '/../vendor/autoload.php';
} catch (Throwable $e) {
    error_log('PESOMailer: Composer autoload failed: ' . $e->getMessage());
    throw $e;
}

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Load dependencies from same directory
foreach (['EmailTemplates.php', 'MailerConfig.php'] as $file) {
    $path = __DIR__ . DIRECTORY_SEPARATOR . $file;
    if (file_exists($path)) {
        require_once $path;
    } else {
        error_log("PESOMailer: Missing dependency — {$file}");
    }
}

class PESOMailer {

    private ?PHPMailer $mailer = null;
    private bool $smtpReady    = false;
    private string $senderName = 'PESO Balayan';

    public function __construct() {
        if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) {
            error_log('PESOMailer: PHPMailer class not found. Run composer install.');
            return;
        }
        $this->mailer = new PHPMailer(true);
        $this->configureSMTP();
    }

    private function configureSMTP(): void {
        try {
            if (!class_exists('MailerConfig') || !MailerConfig::isConfigured()) {
                error_log('PESOMailer: SMTP not configured. Set SMTP credentials in .env.');
                return;
            }

            $this->mailer->isSMTP();
            $this->mailer->Host     = MailerConfig::getHost();
            $this->mailer->SMTPAuth = true;
            $this->mailer->Username = MailerConfig::getUsername();
            $this->mailer->Password = MailerConfig::getPassword();

            $secure = strtolower(MailerConfig::getSecure() ?? 'tls');
            $this->mailer->SMTPSecure = ($secure === 'ssl')
                ? PHPMailer::ENCRYPTION_SMTPS
                : PHPMailer::ENCRYPTION_STARTTLS;

            $this->mailer->Port    = (int) MailerConfig::getPort();
            $this->mailer->CharSet = PHPMailer::CHARSET_UTF8;

            $fromEmail = MailerConfig::getFromEmail();
            $fromName  = MailerConfig::getFromName() ?: $this->senderName;

            if (!filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
                throw new Exception("Invalid FROM email address: {$fromEmail}");
            }

            $this->mailer->setFrom($fromEmail, $fromName);
            $this->smtpReady = true;

        } catch (Exception $e) {
            $this->smtpReady = false;
            error_log('PESOMailer SMTP config error: ' . $e->getMessage());
        }
    }

    // ── Core send ────────────────────────────────────────────────────
    private function send(array $data, string $subject, array $emailContent): array {
        $toEmail = $data['applicant_email'] ?? $data['to_email'] ?? $data['email'] ?? '';
        $toName  = $data['applicant_name']  ?? $data['full_name'] ?? $data['name'] ?? 'Applicant';

        if (empty($toEmail) || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Invalid or missing recipient email address.'];
        }

        if (!$this->smtpReady || !$this->mailer) {
            error_log("PESOMailer: Email to {$toEmail} skipped — SMTP not ready.");
            return ['success' => false, 'message' => 'Email service is not configured. Check your .env SMTP settings.'];
        }

        try {
            $this->mailer->clearAddresses();
            $this->mailer->addAddress($toEmail, $toName);

            [$html, $plain] = $emailContent;

            $this->mailer->Subject = $subject;
            $this->mailer->isHTML(true);
            $this->mailer->Body    = $html;
            $this->mailer->AltBody = $plain ?: strip_tags($html);

            $this->mailer->send();
            return ['success' => true, 'message' => "Email sent to {$toEmail}"];

        } catch (Exception $e) {
            error_log("PESOMailer send error to {$toEmail}: " . $e->getMessage());
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    // ── Template resolver — handles both old and new EmailTemplates ──
    private function resolveTemplate(string $method, array $data): array {
        if (!class_exists('EmailTemplates')) {
            // EmailTemplates not loaded — return plain-text fallback
            $name = $data['applicant_name'] ?? 'Applicant';
            $plain = "Dear {$name},\n\nThis is a notification from PESO Balayan.\n\nSincerely,\nPESO Balayan";
            return [$plain, $plain];
        }

        if (method_exists('EmailTemplates', $method)) {
            return EmailTemplates::$method($data);
        }

        // Method missing in old EmailTemplates — log and use plain-text fallback
        error_log("PESOMailer: EmailTemplates::{$method}() not found. Replace EmailTemplates.php with the updated version.");
        $name = $data['applicant_name'] ?? 'Applicant';
        $plain = "Dear {$name},\n\nThis is a notification from PESO Balayan.\n\nSincerely,\nPESO Balayan";
        return [$plain, $plain];
    }

    // ── Public send methods ──────────────────────────────────────────

    public function sendHiredEmail(array $data): array {
        return $this->send(
            $data,
            "Congratulations! You've Been Hired",
            $this->resolveTemplate('hiredNotification', $data)
        );
    }

    public function sendJobMatchEmail(array $data): array {
        return $this->sendMatchEmail($data);
    }

    public function sendMatchEmail(array $data): array {
        return $this->send(
            $data,
            'Great News! A Job Match Found for You',
            $this->resolveTemplate('jobMatchNotification', $data)
        );
    }

    public function sendReferralNotification(array $data): array {
        return $this->send(
            $data,
            "You've Been Referred for a Position!",
            $this->resolveTemplate('referralNotification', $data)
        );
    }

    public function sendReferralDeclinedNotification(array $data): array {
        return $this->send(
            $data,
            'Application Status Update',
            $this->resolveTemplate('referralDeclinedNotification', $data)
        );
    }

    public function sendFeedbackEmail(array $data): array {
        return $this->send(
            $data,
            'Feedback on Your Application',
            $this->resolveTemplate('feedbackNotification', $data)
        );
    }

    public function sendProfileIndexedEmail(array $data): array {
        return $this->send(
            $data,
            'Your Profile is Now Active',
            $this->resolveTemplate('profileIndexedNotification', $data)
        );
    }

    public function sendFeedbackConfirmation(array $data): array {
        return $this->send(
            $data,
            'We Received Your Feedback — PESO Balayan',
            $this->resolveTemplate('feedbackConfirmation', $data)
        );
    }

    public function dispatchHighMatchBatch(array $matches): array {
        $sent   = 0;
        $failed = 0;
        $log    = [];

        foreach ($matches as $data) {
            $result = $this->send(
                $data,
                'Great News! A Job Match Found for You',
                $this->resolveTemplate('jobMatchNotification', $data)
            );

            if ($result['success']) {
                $sent++;
            } else {
                $failed++;
            }

            $log[] = $result;
        }

        return [
            'sent'   => $sent,
            'failed' => $failed,
            'log'    => $log,
        ];
    }
}