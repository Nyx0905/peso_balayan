<?php

session_start();
require_once 'config/database.php';
require_once 'config/MailerConfig.php';
require_once 'classes/Auth.php';
require_once 'classes/PESOMailer.php';

Auth::requireLogin();
$activePage = 'matching';
$user = Auth::currentUser();
$pdo = Database::getConnection();

$msg = '';
$msgType = 'success';

// ────────────────────────────────────────────────────────────────────
// RUN MATCHING ENGINE (Button click)
// ────────────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'run_matching') {
    // Fetch all high matches (≥70%) from database
    $highMatches = $pdo->query("
        SELECT 
            rm.id,
            a.full_name AS applicant_name,
            a.email AS applicant_email,
            a.education_level,
            a.experience_yrs,
            j.job_title,
            j.location AS job_location,
            e.company_name,
            rm.match_score,
            rm.matched_skills
        FROM referrals_matching rm
        JOIN applicants a ON a.id = rm.applicant_id
        JOIN job_vacancies j ON j.id = rm.job_id
        JOIN employers e ON e.id = j.employer_id
        WHERE rm.match_score >= 70 AND rm.status = 'pending'
        ORDER BY rm.match_score DESC, a.id DESC
    ")->fetchAll(PDO::FETCH_ASSOC);

    // Dispatch emails using PESOMailer (pulls applicant emails dynamically from database)
    $batchMailer  = new PESOMailer();
    $emailResults = $batchMailer->dispatchHighMatchBatch($highMatches);
    $successCount = $emailResults['sent'] ?? 0;

    Auth::log($user['id'], "Matching engine run — " . count($highMatches) . " high matches found, " . $successCount . " emails sent", 'Matching');

    $msg = "Matching engine processed <strong>" . count($highMatches) . "</strong> high-match opportunities. Emails sent to <strong>$successCount</strong> applicants.";
}

// ────────────────────────────────────────────────────────────────────
// UPDATE REFERRAL STATUS (with dynamic email notifications)
// ────────────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ref_id'], $_POST['status'])) {
    $refId = (int)$_POST['ref_id'];
    $allowedStatuses = ['pending', 'referred', 'hired', 'declined'];
    $status = in_array($_POST['status'], $allowedStatuses) ? $_POST['status'] : 'pending';

    // Update database
    $stmt = $pdo->prepare("UPDATE referrals_matching SET status = :s WHERE id = :id");
    $stmt->execute([':s' => $status, ':id' => $refId]);

    // Fetch applicant and job details for email (dynamically from database, no hardcoding)
    $stmt = $pdo->prepare("
        SELECT
            a.full_name AS applicant_name,
            a.email AS applicant_email,
            j.job_title,
            j.location AS job_location,
            e.company_name,
            e.email AS employer_email,
            rm.match_score,
            rm.matched_skills
        FROM referrals_matching rm
        JOIN applicants a ON a.id = rm.applicant_id
        JOIN job_vacancies j ON j.id = rm.job_id
        JOIN employers e ON e.id = j.employer_id
        WHERE rm.id = :id
        LIMIT 1
    ");
    $stmt->execute([':id' => $refId]);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);

    // Attempt to fetch feedback token from applicants_feedback if the table exists.
    // Fails silently so the page works before the migration is run.
    $data['feedback_token'] = '';
    if ($data) {
        try {
            $ftStmt = $pdo->prepare(
                "SELECT token FROM applicants_feedback WHERE referral_id = :id LIMIT 1"
            );
            $ftStmt->execute([':id' => $refId]);
            $data['feedback_token'] = $ftStmt->fetchColumn() ?: '';
        } catch (PDOException $e) {
            // Table not yet created — token stays empty; EmailTemplates uses its Base64 fallback.
            error_log('matching.php: applicants_feedback table missing — feedback token skipped. Run migration to enable. Error: ' . $e->getMessage());
        }
    }

    // Send appropriate email based on new status
    if ($data && !empty($data['applicant_email'])) {
        try {
            $mailer = new PESOMailer();
            $emailSent = false;
            $emailMessage = '';

            if ($status === 'hired') {
                // Email 1: Hired notification
                $hireData = [
                    'id'             => $refId,
                    'applicant_name'  => $data['applicant_name'],
                    'applicant_email' => $data['applicant_email'],
                    'job_title'       => $data['job_title'],
                    'company_name'    => $data['company_name'],
                    'job_location'    => $data['job_location'],
                    'start_date'      => $_POST['start_date'] ?? 'To be confirmed',
                    'employer_email'  => $data['employer_email'],
                    'feedback_token'  => $data['feedback_token'],
                ];
                $result = $mailer->sendHiredEmail($hireData);
                $emailSent = $result['success'];
                $emailMessage = $result['message'];

                if ($emailSent) {
                    Auth::log($user['id'], "Hired email sent to {$data['applicant_email']}", 'Matching');
                    $msg = "✅ Status updated to Hired and congratulations email sent!";
                } else {
                    $msg = "✅ Status updated to Hired, but email delivery had an issue: " . htmlspecialchars($emailMessage);
                }

            } elseif ($status === 'referred') {
                // Email 2: Referred notification (application sent to employer)
                $referData = [
                    'id'              => $refId,
                    'applicant_name'  => $data['applicant_name'],
                    'applicant_email' => $data['applicant_email'],
                    'job_title'       => $data['job_title'],
                    'company_name'    => $data['company_name'],
                    'job_location'    => $data['job_location'],
                    'match_score'     => $data['match_score'],
                    'matched_skills'  => $data['matched_skills'],
                    'feedback_token'  => $data['feedback_token'],
                ];
                $result = $mailer->sendReferralNotification($referData);
                $emailSent = $result['success'];
                $emailMessage = $result['message'];

                if ($emailSent) {
                    Auth::log($user['id'], "Referred notification sent to {$data['applicant_email']}", 'Matching');
                    $msg = "✅ Status updated to Referred and notification email sent to applicant!";
                } else {
                    $msg = "✅ Status updated to Referred, but email delivery had an issue: " . htmlspecialchars($emailMessage);
                }

            } elseif ($status === 'declined') {
                // Email 3: Declined notification
                $declineData = [
                    'id'              => $refId,
                    'applicant_name'  => $data['applicant_name'],
                    'applicant_email' => $data['applicant_email'],
                    'job_title'       => $data['job_title'],
                    'company_name'    => $data['company_name'],
                    'job_location'    => $data['job_location'],
                    'match_score'     => $data['match_score'],
                    'decline_reason'  => $_POST['decline_reason'] ?? '',
                    'feedback_token'  => $data['feedback_token'],
                ];
                $result = $mailer->sendReferralDeclinedNotification($declineData);
                $emailSent = $result['success'];
                $emailMessage = $result['message'];

                if ($emailSent) {
                    Auth::log($user['id'], "Decline notification sent to {$data['applicant_email']}", 'Matching');
                    $msg = "✅ Status updated to Declined and notification email sent to applicant!";
                } else {
                    $msg = "✅ Status updated to Declined, but email delivery had an issue: " . htmlspecialchars($emailMessage);
                }

            } else {
                $msg = "✅ Status updated to " . ucfirst($status) . ".";
            }

        } catch (Exception $e) {
            error_log("Email error during status update: " . $e->getMessage());
            $msg = "✅ Status updated, but email could not be sent: " . htmlspecialchars($e->getMessage());
            $msgType = 'warning';
        }
    } else {
        $msg = "✅ Status updated (email recipient not available).";
        $msgType = 'warning';
    }

    // Log the status update
    Auth::log($user['id'], "Referral ID {$refId} status updated to $status", 'Matching');
}

// ────────────────────────────────────────────────────────────────────
// FETCH REFERRALS FOR DISPLAY
// ────────────────────────────────────────────────────────────────────
$search = trim($_GET['q'] ?? '');
$status_filter = $_GET['status'] ?? '';
$job_id_filter = !empty($_GET['job_id']) ? (int)$_GET['job_id'] : null;

$where = 'WHERE 1=1';
$params = [];

if ($search) {
    $where .= ' AND (a.full_name LIKE :q OR j.job_title LIKE :q2 OR e.company_name LIKE :q3)';
    $params[':q'] = $params[':q2'] = $params[':q3'] = "%$search%";
}

if ($status_filter) {
    $where .= ' AND rm.status = :status';
    $params[':status'] = $status_filter;
}

if ($job_id_filter) {
    $where .= ' AND rm.job_id = :job_id';
    $params[':job_id'] = $job_id_filter;
}

$stmt = $pdo->prepare("
    SELECT 
        rm.id,
        a.full_name AS applicant_name,
        a.email,
        j.job_title,
        e.company_name,
        rm.match_score,
        rm.matched_skills,
        rm.status,
        rm.matched_at
    FROM referrals_matching rm
    JOIN applicants a ON a.id = rm.applicant_id
    JOIN job_vacancies j ON j.id = rm.job_id
    JOIN employers e ON e.id = j.employer_id
    $where
    ORDER BY rm.match_score DESC, rm.matched_at DESC
");
$stmt->execute($params);
$referrals = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stats = [
    'total'     => $pdo->query("SELECT COUNT(*) FROM referrals_matching")->fetchColumn(),
    'pending'   => $pdo->query("SELECT COUNT(*) FROM referrals_matching WHERE status = 'pending'")->fetchColumn(),
    'referred'  => $pdo->query("SELECT COUNT(*) FROM referrals_matching WHERE status = 'referred'")->fetchColumn(),
    'hired'     => $pdo->query("SELECT COUNT(*) FROM referrals_matching WHERE status = 'hired'")->fetchColumn(),
    'declined'  => $pdo->query("SELECT COUNT(*) FROM referrals_matching WHERE status = 'declined'")->fetchColumn(),
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<?php include 'partials/sidebar.php'; ?>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Referral Management — PESO Balayan</title>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@700;800&family=Barlow:wght@400;500;600&display=swap" rel="stylesheet"/>
    <link rel="stylesheet" href="assets/style.css"/>
    <style>
        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.1em;
        }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-referred { background: #d1ecf1; color: #0c5460; }
        .status-hired { background: #d4edda; color: #155724; }
        .status-declined { background: #f8d7da; color: #721c24; }
        /* Logo container — prevents pop-out/layout-shift regardless of image dimensions */
        .logo-container {
            display: inline-flex;
            align-items: center;
            max-height: 48px;
            overflow: hidden;
        }
        .logo-container img {
            max-height: 48px;
            max-width: 180px;
            width: auto;
            height: auto;
            object-fit: contain;
            display: block;
        }

        .action-buttons form {
            display: inline;
            margin-right: 4px;
        }
    </style>
</head>
<body>
<div class="layout">
    <div class="main-wrap">
        <header class="topbar">
            <div class="topbar-left">
                <h1>Referral Management</h1>
                <div class="breadcrumb">Manage applicant-to-job referrals with automated email notifications</div>
            </div>
            <div class="topbar-right">
                <div class="user-chip">
                    <div class="user-avatar"><?= strtoupper(substr($user['name'], 0, 1)) ?></div>
                    <div>
                        <div class="user-name"><?= htmlspecialchars($user['name']) ?></div>
                        <div class="user-role"><?= Auth::isSuperAdmin() ? 'Super Admin' : 'Admin' ?></div>
                    </div>
                </div>
                <a href="logout.php" class="btn-logout">Sign Out</a>
            </div>
        </header>

        <main class="page-content">
            <?php if ($msg): ?>
                <div class="alert alert-<?= $msgType ?>"><?= $msg ?></div>
            <?php endif; ?>

            <!-- Stats -->
            <div style="display: grid; grid-template-columns: repeat(5, 1fr); gap: 1rem; margin-bottom: 1.5rem;">
                <div style="padding: 1rem; background: white; border-radius: 8px; border-left: 4px solid #1a3a8f;">
                    <div style="font-size: 24px; font-weight: 800; color: #1a3a8f;"><?= $stats['total'] ?></div>
                    <div style="font-size: 12px; color: #8594b8; margin-top: 4px;">Total Referrals</div>
                </div>
                <div style="padding: 1rem; background: white; border-radius: 8px; border-left: 4px solid #e67e22;">
                    <div style="font-size: 24px; font-weight: 800; color: #e67e22;"><?= $stats['pending'] ?></div>
                    <div style="font-size: 12px; color: #8594b8; margin-top: 4px;">Pending</div>
                </div>
                <div style="padding: 1rem; background: white; border-radius: 8px; border-left: 4px solid #0c5460;">
                    <div style="font-size: 24px; font-weight: 800; color: #0c5460;"><?= $stats['referred'] ?></div>
                    <div style="font-size: 12px; color: #8594b8; margin-top: 4px;">Referred</div>
                </div>
                <div style="padding: 1rem; background: white; border-radius: 8px; border-left: 4px solid #27ae60;">
                    <div style="font-size: 24px; font-weight: 800; color: #27ae60;"><?= $stats['hired'] ?></div>
                    <div style="font-size: 12px; color: #8594b8; margin-top: 4px;">Hired</div>
                </div>
                <div style="padding: 1rem; background: white; border-radius: 8px; border-left: 4px solid #c0392b;">
                    <div style="font-size: 24px; font-weight: 800; color: #c0392b;"><?= $stats['declined'] ?></div>
                    <div style="font-size: 12px; color: #8594b8; margin-top: 4px;">Declined</div>
                </div>
            </div>

            <!-- Run Matching Engine Button -->
            <div style="margin-bottom: 1.5rem;">
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="action" value="run_matching"/>
                    <button type="submit" class="btn btn-primary">🔄 Re-run Matching Engine</button>
                </form>
            </div>

            <!-- Search & Filter -->
            <form method="GET" style="display: flex; gap: 0.8rem; margin-bottom: 1.5rem; flex-wrap: wrap;">
                <input type="text" name="q" placeholder="Search applicant, job, or employer..." value="<?= htmlspecialchars($search) ?>" style="flex: 1; min-width: 250px; padding: 0.6rem; border: 1px solid #d1d9ee; border-radius: 6px;"/>
                <select name="status" style="padding: 0.6rem; border: 1px solid #d1d9ee; border-radius: 6px;">
                    <option value="">All Statuses</option>
                    <option value="pending" <?= $status_filter === 'pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="referred" <?= $status_filter === 'referred' ? 'selected' : '' ?>>Referred</option>
                    <option value="hired" <?= $status_filter === 'hired' ? 'selected' : '' ?>>Hired</option>
                    <option value="declined" <?= $status_filter === 'declined' ? 'selected' : '' ?>>Declined</option>
                </select>
                <button type="submit" class="btn btn-outline">Search</button>
                <a href="matching.php" class="btn btn-outline">Reset</a>
            </form>

            <!-- Referrals Table -->
            <div class="card">
                <div class="card-header">
                    <div class="card-title">Active Referrals</div>
                    <span class="badge badge-info"><?= count($referrals) ?> record(s)</span>
                </div>
                <div class="card-body">
                    <div class="table-wrap">
                        <?php if (empty($referrals)): ?>
                            <p style="padding: 2rem; text-align: center; color: #8594b8;">No referrals found.</p>
                        <?php else: ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>Applicant</th>
                                    <th>Job Title</th>
                                    <th>Employer</th>
                                    <th>Match Score</th>
                                    <th>Status</th>
                                    <th>Matched At</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($referrals as $ref): ?>
                                <tr>
                                    <td style="font-weight: 600;"><?= htmlspecialchars($ref['applicant_name']) ?></td>
                                    <td><?= htmlspecialchars($ref['job_title']) ?></td>
                                    <td><?= htmlspecialchars($ref['company_name']) ?></td>
                                    <td style="text-align: center;"><?= round($ref['match_score'], 1) ?>%</td>
                                    <td><span class="status-badge status-<?= $ref['status'] ?>"><?= ucfirst($ref['status']) ?></span></td>
                                    <td style="font-size: 0.85rem; color: #8594b8;"><?= date('M j, Y', strtotime($ref['matched_at'])) ?></td>
                                    <td>
                                        <div class="action-buttons" style="display: flex; gap: 4px;">
                                            <?php if ($ref['status'] === 'pending'): ?>
                                                <form method="POST">
                                                    <input type="hidden" name="ref_id" value="<?= $ref['id'] ?>"/>
                                                    <input type="hidden" name="status" value="referred"/>
                                                    <button type="submit" class="btn btn-sm btn-outline" title="Mark as Referred">→ Refer</button>
                                                </form>
                                                <form method="POST">
                                                    <input type="hidden" name="ref_id" value="<?= $ref['id'] ?>"/>
                                                    <input type="hidden" name="status" value="hired"/>
                                                    <input type="hidden" name="start_date" value="<?= date('Y-m-d') ?>"/>
                                                    <button type="submit" class="btn btn-sm btn-success" title="Mark as Hired">✓ Hire</button>
                                                </form>
                                                <form method="POST">
                                                    <input type="hidden" name="ref_id" value="<?= $ref['id'] ?>"/>
                                                    <input type="hidden" name="status" value="declined"/>
                                                    <input type="hidden" name="decline_reason" value="Better candidates identified"/>
                                                    <button type="submit" class="btn btn-sm btn-danger" title="Mark as Declined">✗ Decline</button>
                                                </form>
                                            <?php else: ?>
                                                <span style="font-size: 0.8rem; color: #8594b8;">Status: <?= ucfirst($ref['status']) ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

        </main>
    </div>
</div>
</body>
</html>