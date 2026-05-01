<?php
/**
 * BatchMailer.php — PESO Balayan IMIS
 * Handles batch email notifications for different application statuses
 */

require_once __DIR__ . '/PESOMailer.php';

class BatchMailer {

    private PESOMailer $mailer;

    public function __construct() {
        $this->mailer = new PESOMailer();
    }

    /**
     * Send batch notifications based on type
     *
     * @param array  $applicants        Array of applicant data
     * @param string $notificationType  'declined', 'hired', 'referred', 'feedback', 'match'
     * @return array
     */
    public function sendNotifications(array $applicants, string $notificationType = 'declined'): array
    {
        $methodMap = [
            'declined'  => 'sendReferralDeclinedNotification',
            'hired'     => 'sendHiredEmail',
            'referred'  => 'sendReferralNotification',
            'feedback'  => 'sendFeedbackEmail',
            'match'     => 'sendMatchEmail',
            'profile_indexed' => 'sendProfileIndexedEmail'
        ];

        $method = $methodMap[strtolower($notificationType)] ?? null;

        if (!$method) {
            return [
                'sent'    => 0,
                'failed'  => count($applicants),
                'errors'  => ["Invalid notification type: {$notificationType}"],
                'total'   => count($applicants),
                'success' => false,
                'message' => "Invalid notification type."
            ];
        }

        $results = [
            'sent'    => 0,
            'failed'  => 0,
            'errors'  => [],
            'total'   => count($applicants),
            'type'    => $notificationType,
            'success' => false
        ];

        foreach ($applicants as $data) {
            if (empty($data['applicant_email'])) {
                $results['failed']++;
                $results['errors'][] = "Missing email address for applicant: " . 
                                       ($data['applicant_name'] ?? $data['name'] ?? 'Unknown');
                continue;
            }

            // Ensure required fields have fallback values
            $data['applicant_name'] = $data['applicant_name'] ?? $data['name'] ?? 'Applicant';

            $result = $this->mailer->$method($data);

            if ($result['success']) {
                $results['sent']++;
            } else {
                $results['failed']++;
                $results['errors'][] = "Failed for {$data['applicant_email']}: " . 
                                       ($result['message'] ?? 'Unknown error');
            }
        }

        $results['success'] = ($results['sent'] > 0);

        return $results;
    }

    /**
     * Get clean user message for display
     */
    public function getUserMessage(array $result): string
    {
        $type = ucfirst($result['type'] ?? 'notification');

        if ($result['sent'] === $result['total'] && $result['total'] > 0) {
            return "✓ {$type} notifications successfully sent to all {$result['total']} applicants.";
        }

        if ($result['sent'] > 0) {
            return "✓ Status updated. {$type} emails sent to {$result['sent']} out of {$result['total']} applicants.";
        }

        return "Status updated, but {$type} email delivery had an issue.";
    }

    // Convenience methods for common use cases
    public function sendDeclinedNotifications(array $applicants): array {
        return $this->sendNotifications($applicants, 'declined');
    }

    public function sendHiredNotifications(array $applicants): array {
        return $this->sendNotifications($applicants, 'hired');
    }

    public function sendReferralNotifications(array $applicants): array {
        return $this->sendNotifications($applicants, 'referred');
    }

    public function sendFeedbackNotifications(array $applicants): array {
        return $this->sendNotifications($applicants, 'feedback');
    }
}