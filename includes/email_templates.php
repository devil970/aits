<?php
/**
 * AITS – Atharva IT Services
 * Responsive HTML Email Templates
 */

require_once __DIR__ . '/config.php';

/**
 * Wrap message content in the corporate Navy & Royal Blue AITS email layout.
 */
function aits_wrap_email_layout(string $heading, string $eyebrow, string $innerHtml, string $logoSrc = 'cid:aits-logo'): string
{
    global $aitsConfig;

    $brandDisplay = aits_esc($aitsConfig['brand']['display']);
    $tagline      = aits_esc($aitsConfig['brand']['tagline']);
    $website      = aits_esc($aitsConfig['contact']['website']);
    $websiteUrl   = aits_esc($aitsConfig['contact']['website_url']);
    $email        = aits_esc($aitsConfig['contact']['email']);
    $phone        = aits_esc($aitsConfig['contact']['phone']);
    $copyright    = aits_esc($aitsConfig['brand']['copyright']);

    return '<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>' . aits_esc($heading) . '</title>
</head>
<body style="margin:0; padding:0; background-color:#F4F7FB; font-family: Arial, Helvetica, sans-serif; color:#1E293B;">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#F4F7FB; padding:24px 12px;">
  <tr>
    <td align="center">
      <table role="presentation" width="620" cellspacing="0" cellpadding="0" border="0" style="max-width:620px; width:100%; background-color:#FFFFFF; border-radius:14px; overflow:hidden; border:1px solid #E2E8F0;">
        <!-- Header -->
        <tr>
          <td style="background:linear-gradient(135deg, #07162B 0%, #0B1F3A 55%, #1D5FD6 100%); background-color:#0B1F3A; padding:26px 28px;">
            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
              <tr>
                <td width="58" valign="middle">
                  <img src="' . aits_esc($logoSrc) . '" alt="AITS Logo" width="48" height="48" style="display:block; border-radius:50%; background:#FFFFFF; padding:2px;">
                </td>
                <td valign="middle" style="padding-left:12px;">
                  <div style="font-size:18px; font-weight:700; color:#FFFFFF; letter-spacing:0.3px;">' . $brandDisplay . '</div>
                  <div style="font-size:12px; color:#93C5FD; margin-top:3px;">' . $tagline . '</div>
                </td>
              </tr>
            </table>
          </td>
        </tr>

        <!-- Body -->
        <tr>
          <td style="padding:30px 28px 24px 28px;">
            <div style="display:inline-block; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:1px; color:#1D5FD6; background-color:#EFF5FF; padding:5px 12px; border-radius:999px; margin-bottom:12px;">
              ' . aits_esc($eyebrow) . '
            </div>
            <h1 style="margin:0 0 16px 0; font-size:22px; line-height:1.3; color:#0B1F3A; font-weight:700;">
              ' . aits_esc($heading) . '
            </h1>
            <div style="font-size:15px; line-height:1.65; color:#334155;">
              ' . $innerHtml . '
            </div>
          </td>
        </tr>

        <!-- Footer -->
        <tr>
          <td style="background-color:#07162B; padding:22px 28px; color:#CBD5E1; font-size:12px; line-height:1.6;">
            <div style="font-weight:700; color:#FFFFFF; margin-bottom:4px;">' . $brandDisplay . '</div>
            <div>Website: <a href="' . $websiteUrl . '" style="color:#93C5FD; text-decoration:none;">' . $website . '</a> &bull; Email: <a href="mailto:' . $email . '" style="color:#93C5FD; text-decoration:none;">' . $email . '</a></div>
            <div>Support Phone: ' . $phone . '</div>
            <div style="margin-top:10px; color:#94A3B8; font-size:11px;">' . $copyright . '</div>
          </td>
        </tr>
      </table>
    </td>
  </tr>
</table>
</body>
</html>';
}

/**
 * Render a key-value details card inside emails.
 */
function aits_email_details_box(array $rows): string
{
    $html = '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#F8FAFE; border:1px solid #DBEAFE; border-radius:10px; margin:18px 0;">';
    foreach ($rows as $label => $value) {
        if ($value === '' || $value === null) {
            continue;
        }
        $html .= '<tr>
            <td style="padding:10px 14px; border-bottom:1px solid #E2E8F0; font-size:13px; color:#475569; font-weight:700; width:38%;">' . aits_esc((string)$label) . '</td>
            <td style="padding:10px 14px; border-bottom:1px solid #E2E8F0; font-size:13px; color:#0B1F3A; font-weight:600;">' . aits_esc((string)$value) . '</td>
        </tr>';
    }
    $html .= '</table>';
    return $html;
}

/**
 * Render a primary CTA button inside emails.
 */
function aits_email_cta_button(string $label, string $url): string
{
    return '<p style="margin:22px 0;">
        <a href="' . aits_esc($url) . '" style="display:inline-block; background-color:#1D5FD6; color:#FFFFFF; text-decoration:none; padding:12px 26px; border-radius:999px; font-weight:700; font-size:14px;">
            ' . aits_esc($label) . '
        </a>
    </p>';
}

/**
 * Build subject, HTML, and plain-text body for any AITS notification category.
 */
function aits_render_email_template(string $type, array $data, ?array $prefOverride = null): array
{
    global $aitsConfig;

    $baseUrl      = rtrim((string)($data['base_url'] ?? $aitsConfig['brand']['url']), '/');
    $studentName  = (string)($data['student_name'] ?? 'Student');
    $studentId    = (string)($data['student_id'] ?? '');
    $programTitle = (string)($data['program_title'] ?? '');
    $customIntro  = !empty($prefOverride['custom_intro']) ? '<p>' . nl2br(aits_esc((string)$prefOverride['custom_intro'])) . '</p>' : '';
    $logoSrc      = (string)($data['logo_src'] ?? 'cid:aits-logo');

    $eyebrow  = 'Notification';
    $heading  = 'Update from AITS';
    $subject  = 'Notification from AITS – Atharva IT Services';
    $bodyHtml = '';
    $textBody = '';

    switch ($type) {
        case 'student_registration':
            $eyebrow = 'Registration Successful';
            $heading = 'Your AITS Student Account Is Ready';
            $subject = 'Registration Successful – Your AITS Student ID: ' . $studentId;
            $bodyHtml = '<p>Dear <strong>' . aits_esc($studentName) . '</strong>,</p>'
                . $customIntro
                . '<p>Thank you for registering with <strong>AITS – Atharva IT Services</strong>. Your student account has been created successfully.</p>'
                . aits_email_details_box([
                    'Student Name'  => $studentName,
                    'Student ID'    => $studentId,
                    'Email'         => $data['email'] ?? '',
                    'Course'        => $data['course'] ?? '',
                    'College'       => $data['college_name'] ?? '',
                ])
                . '<p>Please keep your unique <strong>Student ID (' . aits_esc($studentId) . ')</strong> safe for all future internship applications, offer letters, and certificates.</p>'
                . aits_email_cta_button('Login to Student Portal', $baseUrl . '/student-login.php');
            $textBody = "Dear {$studentName},\n\nYour AITS student registration is complete.\nStudent ID: {$studentId}\nLogin: {$baseUrl}/student-login.php";
            break;

        case 'welcome_confirmation':
            $eyebrow = 'Welcome to AITS';
            $heading = 'Welcome & Account Confirmation';
            $subject = 'Welcome to AITS – Learn. Develop. Achieve.';
            $bodyHtml = '<p>Hello <strong>' . aits_esc($studentName) . '</strong>,</p>'
                . $customIntro
                . '<p>Welcome to <strong>AITS – Atharva IT Services</strong>! Your student account (<strong>' . aits_esc($studentId) . '</strong>) is active and ready to use.</p>'
                . '<p>From your student dashboard, you can apply for internship programs, track application updates, access your offer letters, and view issued completion certificates.</p>'
                . aits_email_cta_button('Open Student Dashboard', $baseUrl . '/student-dashboard.php');
            $textBody = "Hello {$studentName},\n\nWelcome to AITS – Atharva IT Services! Your account ({$studentId}) is active.\nDashboard: {$baseUrl}/student-dashboard.php";
            break;

        case 'application_received':
            $eyebrow = 'Application Received';
            $heading = 'Internship Application Submitted';
            $subject = 'Application Received (' . ($data['application_code'] ?? '') . ') – ' . $programTitle;
            $bodyHtml = '<p>Dear <strong>' . aits_esc($studentName) . '</strong>,</p>'
                . $customIntro
                . '<p>We have received your internship application. Our coordinator team will review your submission and update your status shortly.</p>'
                . aits_email_details_box([
                    'Student ID'       => $studentId,
                    'Application Code' => $data['application_code'] ?? '',
                    'Program'          => $programTitle,
                    'Track'            => $data['program_track'] ?? '',
                    'Learning Mode'    => $data['learning_mode'] ?? '',
                    'Current Status'   => 'Pending Review',
                ])
                . aits_email_cta_button('Track Application Status', $baseUrl . '/student-dashboard.php?tab=applications');
            $textBody = "Dear {$studentName},\n\nWe received your application ({$data['application_code']}) for {$programTitle}.\nTrack status: {$baseUrl}/student-dashboard.php?tab=applications";
            break;

        case 'application_approved':
            $eyebrow = 'Application Approved';
            $heading = 'Congratulations! Your Application Is Approved';
            $subject = 'Internship Application Approved – ' . $programTitle;
            $bodyHtml = '<p>Dear <strong>' . aits_esc($studentName) . '</strong>,</p>'
                . $customIntro
                . '<p>We are pleased to inform you that your application for <strong>' . aits_esc($programTitle) . '</strong> has been approved.</p>'
                . aits_email_details_box([
                    'Student ID'       => $studentId,
                    'Application Code' => $data['application_code'] ?? '',
                    'Program'          => $programTitle,
                    'Track & Mode'     => trim(($data['program_track'] ?? '') . ' • ' . ($data['learning_mode'] ?? ''), ' •'),
                    'Status'           => 'Approved',
                ])
                . '<p>You can view your enrollment details anytime from your student dashboard.</p>'
                . aits_email_cta_button('View My Internships', $baseUrl . '/student-dashboard.php?tab=internships');
            $textBody = "Dear {$studentName},\n\nYour application for {$programTitle} has been approved!\nDashboard: {$baseUrl}/student-dashboard.php?tab=internships";
            break;

        case 'application_rejected':
            $eyebrow = 'Application Update';
            $heading = 'Update Regarding Your Internship Application';
            $subject = 'Application Update – ' . $programTitle;
            $reason = !empty($data['remarks']) ? '<p><strong>Coordinator Note:</strong> ' . aits_esc((string)$data['remarks']) . '</p>' : '';
            $bodyHtml = '<p>Dear <strong>' . aits_esc($studentName) . '</strong>,</p>'
                . $customIntro
                . '<p>Thank you for applying for <strong>' . aits_esc($programTitle) . '</strong> at AITS – Atharva IT Services.</p>'
                . '<p>After reviewing your application (<strong>' . aits_esc((string)($data['application_code'] ?? '')) . '</strong>), we are unable to approve it for the current batch.</p>'
                . $reason
                . '<p>You are welcome to explore other internship tracks or apply again in future openings via your student portal.</p>'
                . aits_email_cta_button('Explore Internship Programs', $baseUrl . '/internships.php');
            $textBody = "Dear {$studentName},\n\nThank you for applying for {$programTitle}. Unfortunately, your application ({$data['application_code']}) was not approved for this batch.";
            break;

        case 'offer_letter_generated':
            $eyebrow = 'Official Offer Letter';
            $heading = 'Your AITS Internship Offer Letter Is Ready';
            $subject = 'AITS Internship Offer Letter (' . ($data['offer_letter_code'] ?? '') . ') – ' . $programTitle;
            $downloadUrl = (string)($data['download_url'] ?? ($baseUrl . '/student-dashboard.php?tab=documents'));
            $bodyHtml = '<p>Dear <strong>' . aits_esc($studentName) . '</strong>,</p>'
                . $customIntro
                . '<p>Following approval of your application, your official <strong>AITS Internship Offer Letter</strong> has been generated.</p>'
                . aits_email_details_box([
                    'Student ID'      => $studentId,
                    'Offer Letter ID' => $data['offer_letter_code'] ?? '',
                    'Internship'      => $programTitle,
                    'Duration'        => $data['duration'] ?? 'As per program schedule',
                    'Track & Mode'    => trim(($data['program_track'] ?? '') . ' • ' . ($data['learning_mode'] ?? ''), ' •'),
                ])
                . '<p>The official PDF offer letter is attached to this email (where enabled) and is also available securely in your Student Dashboard.</p>'
                . aits_email_cta_button('Download Offer Letter PDF', $downloadUrl);
            $textBody = "Dear {$studentName},\n\nYour AITS Offer Letter ({$data['offer_letter_code']}) for {$programTitle} is ready.\nDownload: {$downloadUrl}";
            break;

        case 'training_enrollment':
            $eyebrow = 'Training Enrollment';
            $heading = 'Training Enrollment Confirmed';
            $subject = 'Training Enrollment Confirmation – ' . $programTitle;
            $bodyHtml = '<p>Dear <strong>' . aits_esc($studentName) . '</strong>,</p>'
                . $customIntro
                . '<p>Your enrollment in the <strong>' . aits_esc($programTitle) . '</strong> technical training module has been confirmed.</p>'
                . aits_email_details_box([
                    'Student ID'    => $studentId,
                    'Training Track'=> $programTitle,
                    'Mode'          => $data['learning_mode'] ?? 'Online / Guided',
                    'Duration'      => $data['duration'] ?? '',
                ])
                . aits_email_cta_button('Open Student Dashboard', $baseUrl . '/student-dashboard.php?tab=internships');
            $textBody = "Dear {$studentName},\n\nYour training enrollment for {$programTitle} is confirmed.";
            break;

        case 'project_assignment':
            $eyebrow = 'Project Assigned';
            $heading = 'New Project Assignment';
            $subject = 'Project Assigned: ' . ($data['project_title'] ?? $programTitle);
            $bodyHtml = '<p>Dear <strong>' . aits_esc($studentName) . '</strong>,</p>'
                . $customIntro
                . '<p>A new practical project has been assigned to your account.</p>'
                . aits_email_details_box([
                    'Student ID'    => $studentId,
                    'Project Title' => $data['project_title'] ?? $programTitle,
                    'Program'       => $programTitle,
                ])
                . (!empty($data['description']) ? '<p><strong>Instructions:</strong> ' . nl2br(aits_esc((string)$data['description'])) . '</p>' : '')
                . aits_email_cta_button('View in Dashboard', $baseUrl . '/student-dashboard.php?tab=internships');
            $textBody = "Dear {$studentName},\n\nNew project assigned: " . ($data['project_title'] ?? $programTitle);
            break;

        case 'project_completion':
            $eyebrow = 'Project Completed';
            $heading = 'Project Milestone Marked Complete';
            $subject = 'Project Completed – ' . ($data['project_title'] ?? $programTitle);
            $bodyHtml = '<p>Dear <strong>' . aits_esc($studentName) . '</strong>,</p>'
                . $customIntro
                . '<p>Congratulations! Your submitted project <strong>' . aits_esc((string)($data['project_title'] ?? $programTitle)) . '</strong> has been verified and marked as completed.</p>'
                . aits_email_details_box([
                    'Student ID'    => $studentId,
                    'Project Title' => $data['project_title'] ?? $programTitle,
                    'Status'        => 'Completed',
                ])
                . aits_email_cta_button('View Dashboard', $baseUrl . '/student-dashboard.php?tab=documents');
            $textBody = "Dear {$studentName},\n\nYour project " . ($data['project_title'] ?? $programTitle) . " is marked completed.";
            break;

        case 'internship_completion':
            $eyebrow = 'Internship Completed';
            $heading = 'Congratulations on Completing Your Internship';
            $subject = 'Internship Completed – ' . $programTitle;
            $bodyHtml = '<p>Dear <strong>' . aits_esc($studentName) . '</strong>,</p>'
                . $customIntro
                . '<p>Congratulations! You have successfully completed all required tasks and milestones for the <strong>' . aits_esc($programTitle) . '</strong> internship at AITS.</p>'
                . aits_email_details_box([
                    'Student ID' => $studentId,
                    'Internship' => $programTitle,
                    'Status'     => 'Completed',
                ])
                . aits_email_cta_button('View Documents Tab', $baseUrl . '/student-dashboard.php?tab=documents');
            $textBody = "Dear {$studentName},\n\nCongratulations on completing your {$programTitle} internship at AITS.";
            break;

        case 'training_certificate_issued':
        case 'project_certificate_issued':
        case 'internship_certificate_issued':
            $certKindLabel = 'Internship Completion Certificate';
            if ($type === 'training_certificate_issued') {
                $certKindLabel = 'Training Completion Certificate';
            } elseif ($type === 'project_certificate_issued') {
                $certKindLabel = 'Project Completion Certificate';
            }
            $certCode    = (string)($data['certificate_code'] ?? '');
            $downloadUrl = (string)($data['download_url'] ?? ($baseUrl . '/student-dashboard.php?tab=documents'));
            $verifyUrl   = (string)($data['verify_url'] ?? ($baseUrl . '/verify-certificate.php?code=' . urlencode($certCode)));

            $eyebrow = $certKindLabel;
            $heading = 'Your Official AITS Certificate Has Been Issued';
            $subject = $certKindLabel . ' Issued (' . $certCode . ') – AITS';
            $bodyHtml = '<p>Dear <strong>' . aits_esc($studentName) . '</strong>,</p>'
                . $customIntro
                . '<p>Congratulations on successfully completing your program requirements! Your <strong>' . aits_esc($certKindLabel) . '</strong> is now issued.</p>'
                . aits_email_details_box([
                    'Student ID'       => $studentId,
                    'Certificate ID'   => $certCode,
                    'Certificate Type' => $certKindLabel,
                    'Program / Title'  => $programTitle,
                    'Issued Date'      => $data['issued_date'] ?? date('d M Y'),
                    'Verification URL' => $verifyUrl,
                ])
                . '<p>Your PDF certificate with QR verification is attached (where supported) and can be downloaded anytime from your Student Dashboard.</p>'
                . aits_email_cta_button('Download Certificate PDF', $downloadUrl);
            $textBody = "Dear {$studentName},\n\nYour {$certKindLabel} ({$certCode}) for {$programTitle} has been issued.\nDownload: {$downloadUrl}\nVerify: {$verifyUrl}";
            break;

        case 'announcement':
            $eyebrow = 'Important Announcement';
            $heading = (string)($data['announcement_title'] ?? 'Announcement from AITS');
            $subject = (string)($data['announcement_title'] ?? 'Important Announcement – AITS');
            $msgHtml = nl2br(aits_esc((string)($data['announcement_body'] ?? '')));
            $bodyHtml = '<p>Dear <strong>' . aits_esc($studentName) . '</strong>,</p>'
                . $customIntro
                . '<p>' . $msgHtml . '</p>'
                . aits_email_cta_button('Visit Student Portal', $baseUrl . '/student-dashboard.php');
            $textBody = "Dear {$studentName},\n\n" . (string)($data['announcement_body'] ?? '');
            break;

        case 'password_reset':
            $roleLabel = (string)($data['account_role'] ?? 'Student');
            $eyebrow   = 'Account Security';
            $heading   = 'Password Reset Request';
            $subject   = "Password Reset Request – AITS {$roleLabel} Account";
            $resetUrl  = (string)($data['reset_url'] ?? '');
            $bodyHtml  = '<p>Hello <strong>' . aits_esc($studentName) . '</strong>,</p>'
                . '<p>We received a request to reset the password for your AITS – Atharva IT Services ' . aits_esc(strtolower($roleLabel)) . ' account.</p>'
                . aits_email_cta_button('Reset Your Password', $resetUrl)
                . '<p style="font-size:13px; color:#475569;">This link is valid for <strong>30 minutes</strong> and can only be used once. If the button does not work, copy and paste this URL into your browser:</p>'
                . '<p style="font-size:12px; word-break:break-all; color:#1D5FD6;">' . aits_esc($resetUrl) . '</p>'
                . '<p style="font-size:12px; color:#64748B;">If you did not request a password reset, you can safely ignore this email.</p>';
            $textBody = "Hello {$studentName},\n\nReset your AITS {$roleLabel} password using this link (valid for 30 minutes):\n{$resetUrl}";
            break;

        case 'smtp_test':
            $eyebrow = 'SMTP Diagnostic';
            $heading = 'Hostinger SMTP Test Email Successful';
            $subject = 'AITS Hostinger SMTP Test Email';
            $bodyHtml = '<p>Hello Administrator,</p>'
                . '<p>This is a confirmation email sent via <strong>PHPMailer</strong> using your configured <strong>Hostinger SMTP</strong> settings for AITS – Atharva IT Services.</p>'
                . aits_email_details_box([
                    'SMTP Host'  => $data['smtp_host'] ?? 'smtp.hostinger.com',
                    'Port / Mode'=> ($data['smtp_port'] ?? '465') . ' (' . strtoupper((string)($data['smtp_encryption'] ?? 'ssl')) . ')',
                    'Sent Time'  => date('d M Y, h:i:s A'),
                ]);
            $textBody = "AITS Hostinger SMTP test email succeeded at " . date('Y-m-d H:i:s');
            break;
    }

    if (!empty($prefOverride['custom_subject'])) {
        $subject = (string)$prefOverride['custom_subject'];
    }

    return [
        'subject' => $subject,
        'html'    => aits_wrap_email_layout($heading, $eyebrow, $bodyHtml, $logoSrc),
        'text'    => $textBody,
    ];
}
