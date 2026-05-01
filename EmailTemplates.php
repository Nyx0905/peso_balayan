<?php
/**
 * EmailTemplates.php — PESO Balayan IMIS
 * Redesigned to match official PESO Balayan dark email style.
 * All configuration pulled from environment variables — no hardcoded values.
 *
 * .env keys used:
 *   MAIL_FROM_NAME   — sender display name
 *   MAIL_LOGO_URL    — hosted logo image URL (optional; SVG badge used if absent)
 *   MAIL_REPLY_TO    — address applicants can reply to (e.g. inquiries@peso-balayan.gov.ph)
 *   APP_URL          — base URL for feedback links   (e.g. https://peso-balayan.gov.ph)
 */

class EmailTemplates {

    // ─────────────────────────────────────────────────────────────────
    // Environment helpers
    // ─────────────────────────────────────────────────────────────────

    private static function env(string $key, string $fallback = ''): string {
        return $_ENV[$key] ?? $_SERVER[$key] ?? $fallback;
    }

    private static function orgName(): string {
        return htmlspecialchars(self::env('MAIL_FROM_NAME', 'PESO-Balayan Office'));
    }

    /** Reply-to address — set MAIL_REPLY_TO in .env to enable applicant replies. */
    private static function replyTo(): string {
        return self::env('MAIL_REPLY_TO', '');
    }

    /** App base URL used to build feedback page links (APP_URL in .env). */
    private static function appUrl(): string {
        return rtrim(self::env('APP_URL', ''), '/');
    }

    // ─────────────────────────────────────────────────────────────────
    // Logo / branding
    // ─────────────────────────────────────────────────────────────────

    private static function logoTag(): string {
        $logoUrl = self::env('MAIL_LOGO_URL');

        // Shared CSS for both img and SVG fallback — controls scaling without layout shift
        $containerStyle = 'display:block;margin-bottom:8px;max-height:48px;max-width:200px;'
                        . 'width:auto;height:auto;object-fit:contain;';

        if (!empty($logoUrl)) {
            return '<img src="' . htmlspecialchars($logoUrl) . '" alt="PESO-Balayan"'
                 . ' style="' . $containerStyle . '" />';
        }
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 160 44"'
             . ' style="' . $containerStyle . '">'
             . '<rect width="160" height="44" rx="6" fill="rgba(255,255,255,0.12)"/>'
             . '<text x="10" y="19" font-family="Arial,sans-serif" font-size="14" font-weight="800"'
             . '      fill="#ffffff" letter-spacing="1.5">PESO</text>'
             . '<text x="10" y="34" font-family="Arial,sans-serif" font-size="8.5" fill="#c8d8f8"'
             . '      letter-spacing=".8"> BALAYAN</text>'
             . '</svg>';
    }

    // ─────────────────────────────────────────────────────────────────
    // Master layout wrapper
    // ─────────────────────────────────────────────────────────────────

    /**
     * @param string $title       Browser <title> value
     * @param string $bodyHtml    Content rendered between header and footer
     * @param string $accentColor Header gradient start colour
     * @param string $replyUrl    Optional URL for the "Reply / Give Feedback" button;
     *                            falls back to mailto:MAIL_REPLY_TO when empty
     */
    private static function wrap(
        string $title,
        string $bodyHtml,
        string $accentColor = '#1a3a8f',
        string $replyUrl    = ''
    ): string {
        $logo    = self::logoTag();
        $org     = self::orgName();
        $year    = date('Y');
        $replyTo = self::replyTo();

        // Build reply/feedback button only when a destination is configured
        $btnHref = '';
        if (!empty($replyUrl)) {
            $btnHref = htmlspecialchars($replyUrl);
        } elseif (!empty($replyTo)) {
            $btnHref = 'mailto:' . htmlspecialchars($replyTo);
        }

        $replyButton = $btnHref
            ? '<tr>
                 <td style="background:#1e2535;padding:0 36px 28px;text-align:center;">
                   <a href="' . $btnHref . '"
                      style="display:inline-block;padding:12px 32px;background:' . $accentColor . ';
                             color:#ffffff;font-size:14px;font-weight:700;text-decoration:none;
                             border-radius:6px;letter-spacing:.4px;">
                     Reply / Give Feedback
                   </a>
                 </td>
               </tr>'
            : '';

        $replyFooterNote = (!empty($replyTo))
            ? 'To send feedback, email <a href="mailto:' . htmlspecialchars($replyTo) . '"
                 style="color:#5a8ad8;">' . htmlspecialchars($replyTo) . '</a>.<br>'
            : '';

        return '<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<title>' . htmlspecialchars($title) . '</title>
</head>
<body style="margin:0;padding:0;background:#1a1f2e;font-family:Arial,Helvetica,sans-serif;color:#e2e8f0;">
<table width="100%" cellpadding="0" cellspacing="0" role="presentation"
       style="background:#1a1f2e;padding:32px 16px;">
  <tr><td align="center">
    <table width="600" cellpadding="0" cellspacing="0" role="presentation"
           style="max-width:600px;width:100%;border-radius:12px;overflow:hidden;
                  box-shadow:0 8px 32px rgba(0,0,0,0.5);">

      <!-- HEADER -->
      <tr>
        <td style="background:linear-gradient(135deg,' . $accentColor . ' 0%,#0d1f6b 100%);
                   padding:28px 36px 22px;">
          ' . $logo . '
          <p style="margin:0;font-size:11px;color:#8aa4d8;letter-spacing:1.2px;
                    text-transform:uppercase;">
            Public Employment Service Office &mdash; Balayan, Batangas
          </p>
          <span style="display:inline-block;margin-top:10px;padding:3px 12px;
                       background:#2ecc71;color:#fff;font-size:10px;font-weight:700;
                       border-radius:20px;letter-spacing:.8px;text-transform:uppercase;">
            Official Notice
          </span>
        </td>
      </tr>

      <!-- BODY -->
      <tr>
        <td style="background:#1e2535;padding:32px 36px 24px;">
          ' . $bodyHtml . '
        </td>
      </tr>

      <!-- REPLY / FEEDBACK BUTTON -->
      ' . $replyButton . '

      <!-- DIVIDER -->
      <tr>
        <td style="background:#1e2535;padding:0 36px;">
          <hr style="border:none;border-top:1px solid #2d3a52;margin:0;">
        </td>
      </tr>

      <!-- FOOTER -->
      <tr>
        <td style="background:#161b28;padding:18px 36px 24px;
                   font-size:11px;color:#5a6a8a;text-align:center;line-height:1.9;">
          This is an automated notification from ' . $org . '. Do not reply to this email.<br>
          ' . $replyFooterNote . '
          &copy; ' . $year . ' ' . $org . ' &mdash; Local Government Unit of Balayan, Batangas
        </td>
      </tr>

    </table>
  </td></tr>
</table>
</body>
</html>';
    }

    // ─────────────────────────────────────────────────────────────────
    // Reusable components
    // ─────────────────────────────────────────────────────────────────

    /** Coloured info card with left accent bar */
    private static function infoCard(string $content, string $type = 'info'): string {
        $colors = [
            'info'    => ['bg' => '#1e3a5f', 'border' => '#3b82f6'],
            'success' => ['bg' => '#1a3a2a', 'border' => '#22c55e'],
            'warning' => ['bg' => '#3a2a10', 'border' => '#f59e0b'],
            'danger'  => ['bg' => '#3a1a1a', 'border' => '#ef4444'],
        ];
        $c = $colors[$type] ?? $colors['info'];
        return '<div style="background:' . $c['bg'] . ';border-left:4px solid ' . $c['border'] . ';
                            padding:16px 20px;border-radius:0 6px 6px 0;margin-bottom:20px;
                            font-size:14px;line-height:1.8;color:#c8d8f0;">'
               . $content . '</div>';
    }

    /** Prominent match-score card with large coloured percentage */
    private static function scoreCard(int $score): string {
        if ($score <= 0) return '';

        if ($score >= 80) {
            $color = '#22c55e';
            $bg    = '#1a3a2a';
            $label = 'High Compatibility — You are a strong candidate for this role.';
        } elseif ($score >= 60) {
            $color = '#3b82f6';
            $bg    = '#1e3a5f';
            $label = 'Good Compatibility — Your profile aligns well with this position.';
        } else {
            $color = '#f59e0b';
            $bg    = '#3a2a10';
            $label = 'Your profile is under consideration. Here\'s what you can improve.';
        }

        return '<div style="background:' . $bg . ';border-left:4px solid ' . $color . ';
                            padding:16px 20px;border-radius:0 6px 6px 0;margin-bottom:20px;">
          <div style="font-size:11px;color:#8aa4d8;letter-spacing:1px;
                      text-transform:uppercase;margin-bottom:4px;">Match Score</div>
          <div style="font-size:38px;font-weight:800;color:' . $color . ';line-height:1;">'
               . $score . '.0%</div>
          <div style="font-size:12px;color:#8aa4d8;margin-top:6px;">' . $label . '</div>
        </div>';
    }

    /** Two-column info table (LABEL | value rows) */
    private static function infoTable(array $rows): string {
        $html = '<table width="100%" cellpadding="0" cellspacing="0" role="presentation"
                        style="border-collapse:collapse;margin-bottom:20px;">';
        foreach ($rows as [$label, $value]) {
            if ((string) $value === '') continue;
            $html .= '<tr>
              <td style="padding:10px 14px;border:1px solid #2d3a52;background:#252f45;
                         font-size:11px;font-weight:700;color:#6a82aa;letter-spacing:.8px;
                         text-transform:uppercase;width:140px;vertical-align:top;">'
                   . htmlspecialchars($label) . '</td>
              <td style="padding:10px 14px;border:1px solid #2d3a52;background:#1e2535;
                         font-size:14px;color:#c8d8f0;vertical-align:top;">'
                   . $value . '</td>
            </tr>';
        }
        $html .= '</table>';
        return $html;
    }

    /** Standard paragraph */
    private static function p(string $text): string {
        return '<p style="margin:0 0 16px;font-size:15px;line-height:1.8;color:#b0c0dc;">'
               . $text . '</p>';
    }

    /** Section heading */
    private static function h2(string $text): string {
        return '<h2 style="margin:0 0 18px;font-size:20px;font-weight:700;color:#e2e8f0;">'
               . $text . '</h2>';
    }

    /** Sign-off block */
    private static function signOff(): string {
        $name = self::orgName();
        return '<p style="margin:24px 0 0;font-size:14px;color:#8aa4d8;line-height:1.8;">
                  Sincerely,<br>
                  <strong style="color:#c8d8f0;">' . $name . '</strong><br>
                  <span style="font-size:12px;">Balayan Government Center</span>
                </p>';
    }

    /**
     * Build a feedback page URL from APP_URL + a unique token.
     * Token is pulled from $data['feedback_token'] (preferred) or falls back
     * to a URL-safe combination of id + email so links still work without a
     * pre-generated token.  Returns empty string when APP_URL is not set.
     */
    private static function feedbackUrl(array $data, string $type): string {
        $base = self::appUrl();
        if (empty($base)) return '';

        $token = $data['feedback_token'] ?? '';
        if (empty($token)) {
            // Deterministic fallback — not cryptographically random, but avoids
            // broken links when no token row exists yet.
            $token = base64_encode(($data['id'] ?? '0') . ':' . ($data['applicant_email'] ?? ''));
        }

        $params = http_build_query([
            'type'  => $type,
            'token' => $token,
        ]);
        return $base . '/feedback.php?' . $params;
    }

    /**
     * Inline feedback/response call-to-action block.
     *
     * @param string $url        Full URL to the feedback page (may be empty)
     * @param string $label      Button label text
     * @param string $accentColor Hex colour for button background
     * @param string $promptText  Short sentence shown above the button
     */
    private static function feedbackSection(
        string $url,
        string $label       = 'Give Feedback',
        string $accentColor = '#3b82f6',
        string $promptText  = 'Your feedback helps us serve you better.'
    ): string {
        if (empty($url)) return '';

        return '<div style="background:#252f45;border:1px solid #2d3a52;border-radius:8px;
                            padding:20px 24px;margin:24px 0 8px;text-align:center;">
          <p style="margin:0 0 14px;font-size:13px;color:#8aa4d8;">'
               . htmlspecialchars($promptText) . '</p>
          <a href="' . htmlspecialchars($url) . '"
             style="display:inline-block;padding:11px 28px;background:' . $accentColor . ';
                    color:#ffffff;font-size:13px;font-weight:700;text-decoration:none;
                    border-radius:6px;letter-spacing:.4px;">'
               . htmlspecialchars($label) . '</a>
        </div>';
    }

    // ─────────────────────────────────────────────────────────────────
    // 1. HIRED NOTIFICATION
    // ─────────────────────────────────────────────────────────────────

    public static function hiredNotification(array $data): array {
        $name      = htmlspecialchars($data['applicant_name'] ?? 'Applicant');
        $job       = htmlspecialchars($data['job_title']      ?? 'the position');
        $company   = htmlspecialchars($data['company_name']   ?? ($data['employer_name'] ?? 'the employer'));
        $location  = htmlspecialchars($data['job_location']   ?? '');
        $startDate = htmlspecialchars($data['start_date']     ?? 'To be confirmed');
        $empEmail  = $data['employer_email'] ?? '';

        $empEmailCell = !empty($empEmail) && filter_var($empEmail, FILTER_VALIDATE_EMAIL)
            ? '<a href="mailto:' . htmlspecialchars($empEmail) . '" style="color:#3b82f6;">'
              . htmlspecialchars($empEmail) . '</a>'
            : '';

        $rows = [
            ['Position',       $job],
            ['Employer',       $company],
            ['Location',       $location],
            ['Start Date',     $startDate],
            ['Employer Email', $empEmailCell],
        ];

        $body =
            self::h2('🎉 Congratulations! You\'ve Been Hired') .
            self::p("Dear <strong style=\"color:#e2e8f0;\">{$name}</strong>,") .
            self::p('We are thrilled to inform you that you have been selected for the following position:') .
            self::infoTable($rows) .
            self::p('Please coordinate with the employer regarding your onboarding requirements. '
                  . 'You may also visit our office for any assistance.') .
            self::p('Congratulations and best of luck in your new role!') .
            self::signOff();

        $html  = self::wrap("Congratulations! You've Been Hired", $body, '#16a34a',
                            self::feedbackUrl($data, 'hired'));
        $plain = "Dear {$name},\n\nCongratulations! You have been hired for {$job} at {$company}.\n"
               . "Start Date: {$startDate}\n\n"
               . "Please coordinate with the employer for onboarding.\n\n"
               . "Sincerely,\n" . self::env('MAIL_FROM_NAME', 'PESO-Balayan');

        return [$html, $plain];
    }

    // ─────────────────────────────────────────────────────────────────
    // 2. JOB MATCH NOTIFICATION
    // ─────────────────────────────────────────────────────────────────

    public static function jobMatchNotification(array $data): array {
        $name     = htmlspecialchars($data['applicant_name'] ?? 'Applicant');
        $job      = htmlspecialchars($data['job_title']      ?? 'a position');
        $company  = htmlspecialchars($data['company_name']   ?? 'an employer');
        $location = htmlspecialchars($data['job_location']   ?? '');
        $skills   = htmlspecialchars($data['matched_skills'] ?? '');
        $score    = isset($data['match_score']) ? (int) $data['match_score'] : 0;

        $rows = [
            ['Position',        $job],
            ['Employer',        $company],
            ['Location',        $location],
            ['Matching Skills', $skills],
        ];

        $body =
            self::h2('✨ Job Match Notification') .
            self::p("Dear <strong style=\"color:#e2e8f0;\">{$name}</strong>,") .
            self::p('Great news! Our automated job-matching system has found a '
                  . '<strong style="color:#e2e8f0;">high-compatibility position</strong> '
                  . 'that aligns well with your registered qualifications.') .
            self::scoreCard($score) .
            self::infoTable($rows) .
            self::p('A PESO Balayan staff member will contact you shortly to discuss the next steps. '
                  . 'Please keep your phone and email accessible.') .
            self::p('You may also visit the PESO-Balayan office at the Balayan Municipal Hall '
                  . 'to follow up on your application status.') .
            self::signOff();

        $html  = self::wrap('Job Match Notification — PESO-Balayan', $body, '#1a3a8f',
                            self::feedbackUrl($data, 'match'));
        $plain = "Dear {$name},\n\nA job match has been found for you!\n\n"
               . "Position: {$job}\nEmployer: {$company}\n"
               . ($location ? "Location: {$location}\n" : '')
               . ($score    ? "Match Score: {$score}%\n" : '')
               . ($skills   ? "Matching Skills: {$skills}\n" : '')
               . "\nA PESO-Balayan staff member will contact you shortly.\n\n"
               . "Sincerely,\n" . self::env('MAIL_FROM_NAME', 'PESO-Balayan');

        return [$html, $plain];
    }

    // ─────────────────────────────────────────────────────────────────
    // 3. REFERRAL NOTIFICATION
    // ─────────────────────────────────────────────────────────────────

    public static function referralNotification(array $data): array {
        $name     = htmlspecialchars($data['applicant_name']       ?? 'Applicant');
        $job      = htmlspecialchars($data['job_title']            ?? 'a position');
        $company  = htmlspecialchars($data['company_name']         ?? 'an employer');
        $location = htmlspecialchars($data['job_location']         ?? '');
        $score    = isset($data['match_score']) ? (int) $data['match_score'] : 0;
        $reqs     = htmlspecialchars($data['missing_requirements'] ?? ($data['requirements_to_prepare'] ?? ''));

        $rows = [
            ['Position', $job],
            ['Employer', $company],
            ['Location', $location],
        ];

        $confirmUrl = self::feedbackUrl($data, 'referred');

        $body =
            self::h2('📋 You\'ve Been Referred for a Position') .
            self::p("Dear <strong style=\"color:#e2e8f0;\">{$name}</strong>,") .
            self::p('You have been referred by PESO-Balayan for the following job opportunity:') .
            ($score > 0 ? self::scoreCard($score) : '') .
            self::infoTable($rows) .
            ($reqs ? self::infoCard('<strong>What to prepare:</strong><br>' . nl2br($reqs), 'warning') : '') .
            self::p('Please prepare the necessary documents and requirements. '
                  . 'You may visit our office for further assistance throughout the process.') .
            self::feedbackSection(
                $confirmUrl,
                'Confirm Interest',
                '#22c55e',
                'Please confirm your interest in this position so PESO-Balayan can proceed with your referral.'
            ) .
            self::signOff();

        $html  = self::wrap("You've Been Referred for a Position", $body, '#1a3a8f',
                            $confirmUrl);
        $plain = "Dear {$name},\n\nYou have been referred for {$job} at {$company}.\n"
               . ($reqs ? "\nWhat to prepare:\n{$reqs}\n" : '')
               . "\nPrepare your documents and await further instructions.\n\n"
               . "Sincerely,\n" . self::env('MAIL_FROM_NAME', 'PESO-Balayan');

        return [$html, $plain];
    }

    // ─────────────────────────────────────────────────────────────────
    // 4. DECLINED NOTIFICATION
    // ─────────────────────────────────────────────────────────────────

    public static function referralDeclinedNotification(array $data): array {
        $name    = htmlspecialchars($data['applicant_name'] ?? 'Applicant');
        $job     = htmlspecialchars($data['job_title']      ?? 'the position');
        $company = htmlspecialchars($data['company_name']   ?? 'the employer');
        $reason  = htmlspecialchars($data['reason']         ?? ($data['decline_reason'] ?? ''));

        $rows = [
            ['Position', $job],
            ['Employer', $company],
        ];

        $feedbackUrl = self::feedbackUrl($data, 'declined');

        $body =
            self::h2('Application Status Update') .
            self::p("Dear <strong style=\"color:#e2e8f0;\">{$name}</strong>,") .
            self::p('We regret to inform you that your referral for the following position was not successful at this time:') .
            self::infoTable($rows) .
            ($reason ? self::infoCard('<strong>Reason:</strong><br>' . nl2br($reason), 'danger') : '') .
            self::p('Do not be discouraged. PESO-Balayan continues to actively look for opportunities '
                  . 'that match your skills and profile. Please keep your information up to date '
                  . 'so we can notify you of new matches.') .
            self::feedbackSection(
                $feedbackUrl,
                'Provide Feedback / View Reason',
                '#3b82f6',
                'We value your experience. Share your feedback or view the full details of this decision.'
            ) .
            self::signOff();

        $html  = self::wrap('Application Status Update', $body, '#7f1d1d',
                            $feedbackUrl);
        $plain = "Dear {$name},\n\nWe regret to inform you that your application for {$job} at {$company} was not successful."
               . ($reason ? "\n\nReason: {$reason}" : '')
               . "\n\nDo not be discouraged. PESO-Balayan will continue looking for suitable opportunities.\n\n"
               . "Sincerely,\n" . self::env('MAIL_FROM_NAME', 'PESO-Balayan');

        return [$html, $plain];
    }

    // ─────────────────────────────────────────────────────────────────
    // 5. FEEDBACK NOTIFICATION
    // ─────────────────────────────────────────────────────────────────

    public static function feedbackNotification(array $data): array {
        $name     = htmlspecialchars($data['applicant_name'] ?? 'Applicant');
        $job      = htmlspecialchars($data['job_title']      ?? 'your application');
        $company  = htmlspecialchars($data['company_name']   ?? '');
        $score    = isset($data['match_score']) ? (int) $data['match_score'] : 0;
        $skills   = htmlspecialchars($data['matched_skills'] ?? ($data['skills_to_develop'] ?? ''));
        $feedback = htmlspecialchars($data['feedback']       ?? '');

        $rows = [
            ['Position', $job],
            ['Employer', $company],
        ];

        $body =
            self::h2('Feedback on Your Job Match') .
            self::p("Dear <strong style=\"color:#e2e8f0;\">{$name}</strong>,") .
            self::p('Thank you for registering your profile with PESO-Balayan. We have reviewed your '
                  . 'qualifications for the position of <strong style="color:#e2e8f0;">' . $job . '</strong>'
                  . ($company ? ' at <strong style="color:#e2e8f0;">' . $company . '</strong>' : '') . '.') .
            ($score > 0 ? self::scoreCard($score) : '') .
            self::infoTable($rows) .
            ($feedback ? self::infoCard(nl2br($feedback), 'info') : '') .
            ($skills   ? self::p('<strong style="color:#e2e8f0;">Skills to develop:</strong> ' . $skills) : '') .
            self::p('We encourage you to enhance your skills and experience, and we will continue to match '
                  . 'your profile with suitable opportunities as they become available.') .
            self::p('<span style="color:#8aa4d8;">Visit the PESO-Balayan office if you need career '
                  . 'counseling or training recommendations.</span>') .
            self::signOff();

        $html  = self::wrap('Feedback on Your Job Match — PESO-Balayan', $body, '#92400e',
                            self::feedbackUrl($data, 'feedback'));
        $plain = "Dear {$name},\n\nFeedback for your application: {$job}"
               . ($company ? " at {$company}" : '') . "\n\n"
               . ($score   ? "Match Score: {$score}%\n"          : '')
               . ($skills  ? "Skills to develop: {$skills}\n"    : '')
               . ($feedback ? "\n{$feedback}\n"                   : '')
               . "\nVisit the PESO-Balayan office for career counseling or training recommendations.\n\n"
               . "Sincerely,\n" . self::env('MAIL_FROM_NAME', 'PESO-Balayan');

        return [$html, $plain];
    }

    // ─────────────────────────────────────────────────────────────────
    // 6. PROFILE INDEXED NOTIFICATION
    // ─────────────────────────────────────────────────────────────────

    public static function profileIndexedNotification(array $data): array {
        $name = htmlspecialchars($data['applicant_name'] ?? 'Applicant');

        $body =
            self::h2('✅ Your Profile is Now Active') .
            self::p("Dear <strong style=\"color:#e2e8f0;\">{$name}</strong>,") .
            self::p('Your applicant profile has been successfully registered and indexed in the PESO-Balayan system.') .
            self::infoCard(
                'Your profile is now visible to our matching engine. You will be automatically notified '
                . 'whenever a suitable job opportunity is found that matches your skills, education, and experience.',
                'success'
            ) .
            self::p('To maximize your chances of being matched, please make sure your profile — '
                  . 'especially your skills, education level, and contact details — is always complete and up to date.') .
            self::signOff();

        $html  = self::wrap('Your Profile is Now Active — PESO-Balayan', $body, '#16a34a',
                            self::feedbackUrl($data, 'profile'));
        $plain = "Dear {$name},\n\nYour profile has been successfully registered in the PESO-Balayan system.\n\n"
               . "You will be notified automatically when a matching job is found.\n\n"
               . "Keep your profile updated to improve your chances.\n\n"
               . "Sincerely,\n" . self::env('MAIL_FROM_NAME', 'PESO-Balayan');

        return [$html, $plain];
    }
}