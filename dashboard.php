<?php
session_start();
require_once 'config/database.php';
require_once 'classes/Auth.php';

// FIX: Allow both super_admin AND admin to access dashboard
Auth::requireLogin();

$activePage = 'dashboard';
$user       = Auth::currentUser();
$welcome    = Auth::getWelcomeMessage();
$pdo        = Database::getConnection();

// ── Admin dashboard statistics (role-aware) ────────────────────────
if (Auth::isSuperAdmin()) {
    // Super admin sees everything
    $stats = [
        'total_users'     => $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn(),
        'admin_count'     => $pdo->query("SELECT COUNT(*) FROM users WHERE role IN ('admin','staff')")->fetchColumn(),
        'total_applicants'=> $pdo->query("SELECT COUNT(*) FROM applicants")->fetchColumn(),
        'total_jobs'      => $pdo->query("SELECT COUNT(*) FROM job_vacancies WHERE status='open'")->fetchColumn(),
        'pending_employers'=> $pdo->query("SELECT COUNT(*) FROM employers WHERE verification_status='pending'")->fetchColumn(),
        'total_matches'   => $pdo->query("SELECT COUNT(*) FROM referrals_matching")->fetchColumn(),
        'high_matches'    => $pdo->query("SELECT COUNT(*) FROM referrals_matching WHERE match_score >= 70")->fetchColumn(),
        'total_employers' => $pdo->query("SELECT COUNT(*) FROM employers")->fetchColumn(),
        'hired'           => $pdo->query("SELECT COUNT(*) FROM referrals_matching WHERE status='hired'")->fetchColumn(),
    ];
} else {
    // Admin/Staff sees their own office statistics
    $stats = [
        'total_applicants'=> $pdo->query("SELECT COUNT(*) FROM applicants")->fetchColumn(),
        'total_jobs'      => $pdo->query("SELECT COUNT(*) FROM job_vacancies WHERE status='open'")->fetchColumn(),
        'pending_employers'=> $pdo->query("SELECT COUNT(*) FROM employers WHERE verification_status='pending'")->fetchColumn(),
        'total_matches'   => $pdo->query("SELECT COUNT(*) FROM referrals_matching")->fetchColumn(),
        'high_matches'    => $pdo->query("SELECT COUNT(*) FROM referrals_matching WHERE match_score >= 70")->fetchColumn(),
        'total_employers' => $pdo->query("SELECT COUNT(*) FROM employers")->fetchColumn(),
        'hired'           => $pdo->query("SELECT COUNT(*) FROM referrals_matching WHERE status='hired'")->fetchColumn(),
    ];
}

// ── Recent referral updates (last 6) ──────────────────────────────
$recentMatches = $pdo->query("
    SELECT rm.status, rm.id, a.full_name AS applicant_name, j.job_title, e.company_name, rm.match_score
    FROM referrals_matching rm
    LEFT JOIN applicants a ON a.id = rm.applicant_id
    LEFT JOIN job_vacancies j ON j.id = rm.job_id
    LEFT JOIN employers e ON e.id = j.employer_id
    ORDER BY rm.id DESC LIMIT 6
")->fetchAll();

// ── Top matches for overview ───────────────────────────────────────
$topMatches = $pdo->query("
    SELECT rm.match_score, rm.status, a.full_name AS applicant_name, j.job_title, e.company_name
    FROM referrals_matching rm
    JOIN applicants a ON a.id = rm.applicant_id
    JOIN job_vacancies j ON j.id = rm.job_id
    JOIN employers e ON e.id = j.employer_id
    ORDER BY rm.match_score DESC LIMIT 6
")->fetchAll();

// ── Staff dashboard metrics (only for admin/staff users) ──────────
if (!Auth::isSuperAdmin()) {
    // Get recent audit logs visible to standard admins
    $recentAudit = $pdo->query("
        SELECT al.action, al.module, al.created_at, al.ip_address, u.name AS user_name
        FROM audit_logs al
        LEFT JOIN users u ON u.id = al.user_id
        ORDER BY al.created_at DESC LIMIT 8
    ")->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title><?= Auth::isSuperAdmin() ? 'Super Admin' : 'Admin' ?> Dashboard — PESO Balayan IMIS</title>
<link rel="preconnect" href="https://fonts.googleapis.com"/>
<link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@400;600;700;800&family=Barlow:wght@300;400;500;600;700&display=swap" rel="stylesheet"/>
<link rel="stylesheet" href="assets/style.css"/>
<style>
/* ── Role-based dashboard overrides ── */
:root {
  --admin-accent: #1a3a8f;   /* Blue accent for standard admin tier */
  --admin-gold:   #e8b84b;
}

/* Admin banner */
.admin-banner {
  background: linear-gradient(135deg, #0d1b3e 0%, #122254 50%, #1a3a8f 100%);
  border-radius: 10px;
  padding: 1.4rem 1.8rem;
  margin-bottom: 1.6rem;
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 1rem;
  position: relative;
  overflow: hidden;
  z-index: 1;
}
.admin-banner::before {
  content: '';
  position: absolute;
  top: 0; left: 0; right: 0; bottom: 0;
  background-image: radial-gradient(rgba(255,255,255,0.04) 1px, transparent 1px);
  background-size: 20px 20px;
  pointer-events: none;
  z-index: -1;
}
.admin-banner-left { position: relative; z-index: 2; }
.admin-banner-left h2 {
  font-family: 'Barlow Condensed', sans-serif;
  font-size: 1.8rem; font-weight: 800;
  color: white; letter-spacing: 0.04em;
  margin-bottom: 0.2rem;
}
.admin-banner-left p {
  font-size: 0.82rem;
  color: rgba(255,255,255,0.5);
  margin: 0;
}
.admin-tier-badge {
  position: relative; z-index: 3;
  display: inline-flex; align-items: center; gap: 0.5rem;
  background: rgba(26,58,143,0.25);
  border: 1px solid rgba(26,58,143,0.5);
  color: #6b9eff;
  font-size: 0.72rem; font-weight: 700;
  letter-spacing: 0.18em; text-transform: uppercase;
  padding: 0.45rem 1rem; border-radius: 20px;
}
.admin-tier-badge .dot {
  width: 7px; height: 7px;
  background: #6b9eff; border-radius: 50%;
  animation: pulse 1.5s infinite;
}

/* ── CLICKABILITY FIXES ── */
button, .btn, a, input[type="submit"], form {
  position: relative;
  z-index: 2;
}
.card button, .card .btn, .card a, 
.emp-row button, .emp-row .btn, .emp-row form {
  z-index: 10;
}
.main-wrap {
  position: relative;
  z-index: 1;
}
.page-content {
  position: relative;
  z-index: 1;
}

/* Section headings */
.section-head {
  display: flex; align-items: center; justify-content: space-between;
  margin-bottom: 1rem; margin-top: 0.4rem;
}
.section-title {
  font-family: 'Barlow Condensed', sans-serif;
  font-size: 1.1rem; font-weight: 800;
  color: var(--navy); letter-spacing: 0.04em;
  display: flex; align-items: center; gap: 0.5rem;
}

/* Metrics grid */
.metrics-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
  gap: 1rem;
  margin-bottom: 1.8rem;
}
.metric-card {
  background: white;
  border: 1px solid var(--border-light);
  border-radius: 10px;
  padding: 1.2rem;
  display: flex; align-items: center; gap: 1rem;
  box-shadow: var(--shadow-card);
  transition: transform .2s, box-shadow .2s;
}
.metric-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 16px rgba(13,27,62,0.12);
}
.metric-icon {
  width: 48px; height: 48px;
  border-radius: 8px;
  display: flex; align-items: center; justify-content: center;
  font-size: 1.5rem;
  flex-shrink: 0;
}
.metric-icon.blue { background: rgba(26,58,143,0.1); }
.metric-icon.green { background: rgba(39,174,96,0.1); }
.metric-icon.gold { background: rgba(232,184,75,0.1); }
.metric-icon.red { background: rgba(192,57,43,0.1); }
.metric-icon.teal { background: rgba(41,128,185,0.1); }
.metric-icon.purple { background: rgba(155,89,182,0.1); }
.metric-val {
  font-size: 1.4rem; font-weight: 800;
  color: var(--navy);
}
.metric-lbl {
  font-size: 0.7rem; font-weight: 600;
  color: var(--text-muted);
  letter-spacing: 0.08em;
  text-transform: uppercase;
  margin-top: 0.3rem;
}

/* Two-column grid */
.grid-2 {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
  gap: 1.4rem;
  margin-bottom: 1.5rem;
}

/* Cards */
.card {
  background: white;
  border: 1px solid var(--border-light);
  border-radius: 10px;
  box-shadow: var(--shadow-card);
}
.card-header {
  display: flex; align-items: center; justify-content: space-between;
  padding: 1.2rem 1.4rem;
  border-bottom: 1px solid var(--border-light);
  flex-wrap: wrap;
  gap: 0.8rem;
}
.card-title {
  font-size: 0.95rem; font-weight: 700;
  color: var(--navy);
}
.card-body {
  padding: 1.4rem;
}

/* Match rows */
.match-row {
  display: flex; align-items: center; gap: 1rem;
  padding: 1rem 0;
  border-bottom: 1px solid var(--border-light);
}
.match-row:last-child { border-bottom: none; }
.match-info { flex: 1; }
.match-name { font-weight: 600; color: var(--navy); }
.match-position { font-size: 0.8rem; color: var(--text-muted); }
.score-wrap {
  display: flex; align-items: center; gap: 0.5rem;
}
.score-bar {
  flex-shrink: 0;
  width: 50px; height: 6px;
  background: var(--border-light);
  border-radius: 3px;
  overflow: hidden;
}
.score-fill {
  height: 100%; background: var(--success);
  border-radius: 3px;
}
.score-pct {
  font-weight: 700; color: var(--navy);
  font-size: 0.75rem;
}

/* Table styles */
.table-wrap {
  overflow-x: auto;
}
table {
  width: 100%;
  border-collapse: collapse;
}
thead th {
  padding: 0.8rem 1rem;
  background: var(--offwhite);
  border-bottom: 2px solid var(--border-light);
  text-align: left;
  font-size: 0.75rem; font-weight: 700;
  letter-spacing: 0.1em;
  text-transform: uppercase;
  color: var(--text-muted);
}
tbody td {
  padding: 0.9rem 1rem;
  border-bottom: 1px solid var(--border-light);
}
tbody tr:hover {
  background: rgba(26,58,143,0.02);
}

/* Badges */
.badge {
  display: inline-block;
  padding: 0.25rem 0.7rem;
  border-radius: 12px;
  font-size: 0.7rem; font-weight: 700;
  letter-spacing: 0.08em;
  text-transform: uppercase;
}
.badge-success { background: rgba(39,174,96,0.1); color: #27ae60; }
.badge-info { background: rgba(26,58,143,0.1); color: #1a3a8f; }
.badge-warning { background: rgba(230,126,34,0.1); color: #e67e22; }
.badge-danger { background: rgba(192,57,43,0.1); color: #c0392b; }
.badge-default { background: rgba(133,148,184,0.1); color: #8594b8; }

/* Activity row */
.audit-row {
  display: flex; gap: 0.8rem;
  padding: 0.8rem 0;
  border-bottom: 1px solid var(--border-light);
}
.audit-row:last-child { border-bottom: none; }
.audit-dot {
  width: 8px; height: 8px;
  border-radius: 50%;
  flex-shrink: 0;
  margin-top: 0.35rem;
  background: var(--text-muted);
}
.audit-dot.sa { background: #c0392b; }
.audit-dot.adm { background: #1a3a8f; }
.audit-action {
  font-size: 0.85rem; color: var(--navy);
  font-weight: 500;
}
.audit-mod {
  font-size: 0.75rem; color: var(--text-muted);
  margin-top: 0.2rem;
}

@keyframes fadeUp { from{opacity:0;transform:translateY(22px)} to{opacity:1;transform:translateY(0)} }
@keyframes pulse { 0%,100%{opacity:1} 50%{opacity:.4} }
@media(max-width:780px) {
  .admin-banner { padding: 1rem 1.2rem; }
  .admin-banner-left h2 { font-size: 1.3rem; }
  .metrics-grid { grid-template-columns: repeat(2, 1fr); }
  .grid-2 { grid-template-columns: 1fr; }
}
</style>
</head>
<body>
<?php include 'partials/sidebar.php'; ?>
<div class="wrapper">
  <div class="main-wrap">
    <header class="topbar">
      <div class="topbar-left">
        <h1><?= Auth::isSuperAdmin() ? 'Super Admin' : 'Admin' ?> Dashboard</h1>
        <div class="breadcrumb"><?= $welcome ?></div>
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

      <!-- Welcome Banner -->
      <div class="admin-banner">
        <div class="admin-banner-left">
          <h2><?= Auth::isSuperAdmin() ? 'SUPER ADMIN' : 'ADMIN DASHBOARD' ?></h2>
          <p><?= Auth::isSuperAdmin() ? 'Full system oversight and management access' : 'PESO Balayan staff portal for daily operations' ?></p>
        </div>
        <div class="admin-tier-badge">
          <span class="dot"></span>
          <?= Auth::isSuperAdmin() ? 'TIER: SUPER' : 'TIER: STANDARD' ?>
        </div>
      </div>

      <!-- Metrics Grid -->
      <div class="metrics-grid">
        <div class="metric-card">
          <div class="metric-icon blue">👤</div>
          <div><div class="metric-val"><?= $stats['total_applicants'] ?></div><div class="metric-lbl">Applicants</div></div>
        </div>
        <div class="metric-card">
          <div class="metric-icon green">💼</div>
          <div><div class="metric-val"><?= $stats['total_jobs'] ?></div><div class="metric-lbl">Open Jobs</div></div>
        </div>
        <div class="metric-card">
          <div class="metric-icon blue">🏢</div>
          <div><div class="metric-val"><?= $stats['total_employers'] ?></div><div class="metric-lbl">Employers</div></div>
        </div>
        <div class="metric-card">
          <div class="metric-icon gold">⏳</div>
          <div><div class="metric-val"><?= $stats['pending_employers'] ?></div><div class="metric-lbl">Pending Verif.</div></div>
        </div>
        <div class="metric-card">
          <div class="metric-icon teal">🔗</div>
          <div><div class="metric-val"><?= $stats['total_matches'] ?></div><div class="metric-lbl">Match Pairs</div></div>
        </div>
        <div class="metric-card">
          <div class="metric-icon green">⭐</div>
          <div><div class="metric-val"><?= $stats['high_matches'] ?></div><div class="metric-lbl">High Matches</div></div>
        </div>
        <div class="metric-card">
          <div class="metric-icon purple">🏆</div>
          <div><div class="metric-val"><?= $stats['hired'] ?></div><div class="metric-lbl">Hired</div></div>
        </div>
      </div>

      <!-- Two-Column: Top Matches + Recent Activity -->
      <div class="grid-2">

        <!-- TOP MATCHES PREVIEW -->
        <div class="card">
          <div class="card-header">
            <div class="card-title">Top Match Rankings</div>
            <a href="matching.php" class="btn btn-outline btn-sm">Full Table</a>
          </div>
          <div class="card-body">
            <div class="table-wrap">
              <?php if (empty($topMatches)): ?>
                <p style="padding:1.5rem;text-align:center;color:var(--text-muted);font-size:0.84rem;">No matches yet. Run the Matching Engine.</p>
              <?php else: ?>
              <table>
                <thead><tr><th>Applicant</th><th>Position</th><th>Score</th><th>Status</th></tr></thead>
                <tbody>
                  <?php foreach ($topMatches as $i => $m): ?>
                    <?php $s = (float)$m['match_score']; $cls = $s>=70?'high':($s>=40?'mid':'low'); ?>
                    <tr>
                      <td style="font-weight:600;font-size:0.84rem;"><?= htmlspecialchars($m['applicant_name']) ?></td>
                      <td style="font-size:0.82rem;color:var(--text-mid);"><?= htmlspecialchars($m['job_title']) ?></td>
                      <td>
                        <div class="score-wrap">
                          <div class="score-bar"><div class="score-fill <?= $cls ?>" style="width:<?= $s ?>%"></div></div>
                          <span class="score-pct" style="font-size:0.82rem;"><?= $s ?>%</span>
                        </div>
                      </td>
                      <td><span class="badge badge-<?= ['pending'=>'default','referred'=>'info','hired'=>'success','declined'=>'danger'][$m['status']]??'default' ?>"><?= ucfirst($m['status']) ?></span></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <!-- RECENT ACTIVITY LOG -->
        <div class="card">
          <div class="card-header">
            <div class="card-title">Recent Updates</div>
            <a href="matching.php" class="btn btn-outline btn-sm">Recent Referrals</a>
          </div>
          <div class="card-body" style="padding:0 1.4rem;">
            <?php if (empty($recentMatches)): ?>
              <p style="padding:1.5rem 0;text-align:center;color:var(--text-muted);font-size:0.84rem;">No recent updates.</p>
            <?php else: ?>
              <?php foreach ($recentMatches as $log): ?>
                <div class="audit-row">
                  <span class="audit-dot adm"></span>
                  <div style="flex:1;min-width:0;">
                    <div class="audit-action"><?= htmlspecialchars($log['applicant_name'] ?? 'Unknown') ?> → <?= htmlspecialchars($log['job_title'] ?? '—') ?></div>
                    <div class="audit-mod">
                      Status: <strong><?= htmlspecialchars(ucfirst($log['status'] ?? 'pending')) ?></strong> &nbsp;·&nbsp;
                      Score: <?= number_format((float)($log['match_score'] ?? 0), 1) ?>% &nbsp;·&nbsp;
                      ID: <?= $log['id'] ?>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>

      </div><!-- /grid-2 -->

    </main>
  </div>
</div>
</body>
</html>