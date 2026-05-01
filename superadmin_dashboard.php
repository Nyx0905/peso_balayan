<?php
session_start();
require_once 'config/database.php';
require_once 'classes/Auth.php';

Auth::requireRole('super_admin'); // Admins redirected to restricted.php

$activePage = 'sa_dashboard';
$user       = Auth::currentUser();
$welcome    = Auth::getWelcomeMessage();
$pdo        = Database::getConnection();

// ── System-wide statistics ────────────────────────────────────────
$stats = [
    'total_users'     => $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn(),
    'admin_count'     => $pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn(),
    'total_applicants'=> $pdo->query("SELECT COUNT(*) FROM applicants")->fetchColumn(),
    'total_jobs'      => $pdo->query("SELECT COUNT(*) FROM job_vacancies WHERE status='open'")->fetchColumn(),
    'pending_employers'=> $pdo->query("SELECT COUNT(*) FROM employers WHERE verification_status='pending'")->fetchColumn(),
    'total_matches'   => $pdo->query("SELECT COUNT(*) FROM referrals_matching")->fetchColumn(),
    'high_matches'    => $pdo->query("SELECT COUNT(*) FROM referrals_matching WHERE match_score >= 70")->fetchColumn(),
    'total_employers' => $pdo->query("SELECT COUNT(*) FROM employers")->fetchColumn(),
    'hired'           => $pdo->query("SELECT COUNT(*) FROM referrals_matching WHERE status='hired'")->fetchColumn(),
    'audit_today'     => $pdo->query("SELECT COUNT(*) FROM audit_logs WHERE DATE(created_at)=CURDATE()")->fetchColumn(),
    'announcements'   => $pdo->query("SELECT COUNT(*) FROM announcements WHERE is_published=1")->fetchColumn(),
];

// ── Recent audit logs (last 8) ────────────────────────────────────
$recentAudit = $pdo->query("
    SELECT al.action, al.module, al.created_at, al.ip_address, u.name AS user_name, u.role AS user_role
    FROM audit_logs al
    LEFT JOIN users u ON u.id = al.user_id
    ORDER BY al.created_at DESC LIMIT 8
")->fetchAll();

// ── Pending employer verifications ────────────────────────────────
$pendingEmployers = $pdo->query("
    SELECT * FROM employers WHERE verification_status = 'pending' ORDER BY created_at DESC LIMIT 5
")->fetchAll();

// ── All staff accounts ─────────────────────────────────────────────
$staffAccounts = $pdo->query("
    SELECT id, name, email, role, is_active, created_at FROM users ORDER BY role DESC, id ASC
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

// ── Quick action: Verify employer ─────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['emp_action'])) {
  $eid    = (int)$_POST['emp_id'];
  $action = $_POST['emp_action'];
  
  // FIXED: Use correct enum value
  $status = $action === 'approve' ? 'verified' : 'rejected';
  
  $stmt = $pdo->prepare("
      UPDATE employers 
      SET verification_status = :s, 
          verified_at = NOW(), 
          verified_by = :uid 
      WHERE id = :id
  ");
  $stmt->execute([':s' => $status, ':uid' => $user['id'], ':id' => $eid]);

  Auth::log($user['id'], "Quick-verified Employer ID {$eid} → {$status}", 'Super Admin Dashboard');
  
  header('Location: superadmin_dashboard.php?verified=1');
  exit;
}

// ── Quick action: Toggle staff active ─────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_uid'])) {
  $tid = (int)$_POST['toggle_uid'];
  if ($tid !== $user['id']) {
      $pdo->prepare("UPDATE users SET is_active = 1 - is_active WHERE id = :id")
          ->execute([':id' => $tid]);
      Auth::log($user['id'], "Toggled active status for user ID {$tid}", 'Super Admin Dashboard');
  }
  header('Location: superadmin_dashboard.php');
  exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Super Admin Dashboard — PESO Balayan IMIS</title>
<link rel="preconnect" href="https://fonts.googleapis.com"/>
<link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@400;600;700;800&family=Barlow:wght@300;400;500;600;700&display=swap" rel="stylesheet"/>
<link rel="stylesheet" href="assets/style.css"/>
<style>
/* ── Super Admin exclusive overrides ── */
:root {
  --sa-accent: #c0392b;   /* Red accent for super admin tier */
  --sa-gold:   #e8b84b;
}

/* Premium banner */
.sa-banner {
  background: linear-gradient(135deg, #0d1b3e 0%, #1a0a3e 50%, #3d0a1a 100%);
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
.sa-banner::before {
  content: '';
  position: absolute;
  top: 0; left: 0; right: 0; bottom: 0;
  background-image: radial-gradient(rgba(255,255,255,0.04) 1px, transparent 1px);
  background-size: 20px 20px;
  pointer-events: none;
  z-index: -1;
}
.sa-banner-left { position: relative; z-index: 2; }
.sa-banner-left h2 {
  font-family: 'Barlow Condensed', sans-serif;
  font-size: 1.8rem; font-weight: 800;
  color: white; letter-spacing: 0.04em;
  margin-bottom: 0.2rem;
}
.sa-banner-left p {
  font-size: 0.82rem;
  color: rgba(255,255,255,0.5);
  margin: 0;
}
.sa-tier-badge {
  position: relative; z-index: 3;
  display: inline-flex; align-items: center; gap: 0.5rem;
  background: rgba(192,57,43,0.25);
  border: 1px solid rgba(192,57,43,0.5);
  color: #ff8f85;
  font-size: 0.72rem; font-weight: 700;
  letter-spacing: 0.18em; text-transform: uppercase;
  padding: 0.45rem 1rem; border-radius: 20px;
}
.sa-tier-badge .dot {
  width: 7px; height: 7px;
  background: #ff6b6b; border-radius: 50%;
  animation: pulse 1.5s infinite;
}

/* ── CLICKABILITY FIXES ── */
/* Ensure all buttons, links, forms, and interactive elements are clickable */
button, .btn, a, input[type="submit"], form {
  position: relative;
  z-index: 2;
}

/* Extra protection for form elements */
.card button, .card .btn, .card a, 
.emp-row button, .emp-row .btn, .emp-row form,
.staff-row button, .staff-row .btn, .staff-row form {
  z-index: 10;
}

/* Main content area should be above everything except modals */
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
.section-title::before {
  content: '';
  display: inline-block;
  width: 4px; height: 18px;
  background: linear-gradient(180deg, var(--royal), var(--sa-accent));
  border-radius: 2px;
}

/* Two-column grid */
.grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 1.4rem; }
.grid-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 1rem; }

/* Mini metric card */
.metric-card {
  background: white;
  border-radius: 8px;
  padding: 1rem 1.2rem;
  border: 1px solid var(--border-light);
  box-shadow: var(--shadow-card);
  display: flex; align-items: center; gap: 0.8rem;
}
.metric-icon {
  width: 40px; height: 40px;
  border-radius: 8px;
  display: flex; align-items: center; justify-content: center;
  flex-shrink: 0; font-size: 1rem;
}
.metric-icon.red    { background: rgba(192,57,43,0.1);  color: var(--sa-accent); }
.metric-icon.blue   { background: rgba(26,58,143,0.1);  color: var(--royal); }
.metric-icon.green  { background: rgba(39,174,96,0.1);  color: var(--success); }
.metric-icon.gold   { background: rgba(232,184,75,0.15);color: #c49a1a; }
.metric-icon.purple { background: rgba(142,68,173,0.1); color: #8e44ad; }
.metric-icon.teal   { background: rgba(22,160,133,0.1); color: #16a085; }

.metric-val {
  font-family: 'Barlow Condensed', sans-serif;
  font-size: 1.8rem; font-weight: 800; color: var(--navy); line-height: 1;
}
.metric-lbl {
  font-size: 0.72rem; font-weight: 600;
  color: var(--text-muted); letter-spacing: 0.05em;
  text-transform: uppercase; margin-top: 0.1rem;
}

/* Quick actions panel */
.action-grid {
  display: grid; grid-template-columns: repeat(3, 1fr); gap: 0.8rem;
  margin-bottom: 1.5rem;
}
.action-btn {
  display: flex; flex-direction: column; align-items: center;
  justify-content: center; gap: 0.5rem;
  background: white; border: 1.5px solid var(--border);
  border-radius: 10px; padding: 1rem 0.8rem;
  text-align: center; text-decoration: none; color: var(--navy);
  font-size: 0.78rem; font-weight: 600;
  transition: all 0.2s; box-shadow: var(--shadow-card);
  cursor: pointer;
}
.action-btn:hover {
  border-color: var(--royal); color: var(--royal);
  transform: translateY(-2px);
  box-shadow: 0 4px 16px rgba(26,58,143,0.15);
}
.action-btn .aicon { font-size: 1.5rem; line-height: 1; }
.action-btn.danger:hover { border-color: var(--danger); color: var(--danger); }

/* Staff table compact */
.staff-row { display:flex; align-items:center; gap:0.8rem; padding:0.7rem 0; border-bottom:1px solid var(--border-light); }
.staff-row:last-child { border-bottom:none; }
.s-avatar {
  width:34px; height:34px; border-radius:50%; flex-shrink:0;
  display:flex; align-items:center; justify-content:center;
  font-family:'Barlow Condensed',sans-serif; font-weight:800; font-size:0.85rem; color:white;
}
.s-avatar.sa { background: linear-gradient(135deg, #922b21, #c0392b); }
.s-avatar.adm { background: linear-gradient(135deg, var(--royal), var(--royal-light)); }
.s-info { flex: 1; min-width: 0; }
.s-name { font-weight: 600; font-size: 0.88rem; color: var(--navy); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.s-email { font-size: 0.74rem; color: var(--text-muted); }

/* Employer pending row */
.emp-row { padding: 0.8rem 0; border-bottom: 1px solid var(--border-light); }
.emp-row:last-child { border-bottom: none; }
.emp-name { font-weight: 600; color: var(--navy); font-size: 0.9rem; }
.emp-meta { font-size: 0.76rem; color: var(--text-muted); margin-bottom: 0.5rem; }

/* Audit row */
.audit-row { display:flex; gap:0.8rem; padding:0.65rem 0; border-bottom:1px solid var(--border-light); align-items:flex-start; }
.audit-row:last-child { border-bottom:none; }
.audit-dot { width:8px; height:8px; border-radius:50%; margin-top:4px; flex-shrink:0; }
.audit-dot.sa { background: var(--sa-accent); }
.audit-dot.adm { background: var(--royal); }
.audit-time { font-size:0.72rem; color:var(--text-muted); white-space:nowrap; }
.audit-action { font-size:0.82rem; color:var(--text-dark); line-height:1.4; }
.audit-mod { font-size:0.7rem; color:var(--text-muted); margin-top:0.1rem; }

@media(max-width:900px){ .grid-2,.grid-3,.action-grid{ grid-template-columns:1fr; } }
</style>
</head>
<body>
<div class="layout">

  <!-- Sidebar (role-aware — Super Admin sees User Accounts + Audit Logs) -->
  <?php include 'partials/sidebar.php'; ?>

  <div class="main-wrap">
    <!-- TOP BAR -->
    <header class="topbar">
      <div class="topbar-left">
        <h1>Super Admin Dashboard</h1>
        <div class="breadcrumb">Full System Control — PESO Balayan IMIS</div>
      </div>
      <div class="topbar-right">
        <a href="dashboard.php" class="btn btn-outline btn-sm">Switch to Standard View</a>
        <div class="user-chip">
          <div class="user-avatar" style="background:linear-gradient(135deg,#922b21,#c0392b);">
            <?= strtoupper(substr($user['name'], 0, 1)) ?>
          </div>
          <div>
            <div class="user-name"><?= htmlspecialchars($user['name']) ?></div>
            <div class="user-role" style="color:#c0392b;">Super Administrator</div>
          </div>
        </div>
        <a href="logout.php" class="btn-logout">Sign Out</a>
      </div>
    </header>

    <main class="page-content">

      <?php if (isset($_GET['verified'])): ?>
        <div class="alert alert-success" style="margin-bottom:1.2rem;">Employer verification status updated successfully.</div>
      <?php endif; ?>

      <!-- SUPER ADMIN BANNER -->
      <div class="sa-banner">
        <div class="sa-banner-left">
          <h2><?= htmlspecialchars($welcome) ?></h2>
          <p><?= date('l, F j, Y') ?> &mdash; Full Administrative Access Active</p>
        </div>
        <div class="sa-tier-badge">
          <span class="dot"></span>
          Super Administrator — All Modules Unlocked
        </div>
      </div>

      <!-- QUICK ACTIONS -->
      <div class="section-head">
        <div class="section-title">Quick Actions</div>
      </div>
      <div class="action-grid" style="margin-bottom:1.6rem;">
        <a href="users.php" class="action-btn">
          <span class="aicon">👤</span>Create Staff Account
        </a>
        <a href="employers.php" class="action-btn">
          <span class="aicon">✅</span>Verify Employers
        </a>
        <a href="matching.php?run_match=1" class="action-btn">
          <span class="aicon">⚡</span>Run Matching Engine
        </a>
        <a href="audit.php" class="action-btn">
          <span class="aicon">📋</span>View Audit Logs
        </a>
        <a href="jobs.php" class="action-btn">
          <span class="aicon">💼</span>Manage Job Vacancies
        </a>
        <a href="reports.php" class="action-btn">
          <span class="aicon">📊</span>Generate Reports
        </a>
      </div>

      <!-- SYSTEM METRICS (Super Admin sees all) -->
      <div class="section-head">
        <div class="section-title">System Overview</div>
        <span style="font-size:0.78rem;color:var(--text-muted);">Live data — all modules</span>
      </div>
      <div class="grid-3" style="margin-bottom:1.6rem;">
        <div class="metric-card">
          <div class="metric-icon red">👥</div>
          <div><div class="metric-val"><?= $stats['total_users'] ?></div><div class="metric-lbl">Staff Accounts</div></div>
        </div>
        <div class="metric-card">
          <div class="metric-icon blue">🏢</div>
          <div><div class="metric-val"><?= $stats['total_employers'] ?></div><div class="metric-lbl">Registered Employers</div></div>
        </div>
        <div class="metric-card">
          <div class="metric-icon gold">⏳</div>
          <div><div class="metric-val"><?= $stats['pending_employers'] ?></div><div class="metric-lbl">Pending Verification</div></div>
        </div>
        <div class="metric-card">
          <div class="metric-icon blue">👤</div>
          <div><div class="metric-val"><?= $stats['total_applicants'] ?></div><div class="metric-lbl">Registered Applicants</div></div>
        </div>
        <div class="metric-card">
          <div class="metric-icon green">💼</div>
          <div><div class="metric-val"><?= $stats['total_jobs'] ?></div><div class="metric-lbl">Open Vacancies</div></div>
        </div>
        <div class="metric-card">
          <div class="metric-icon teal">🔗</div>
          <div><div class="metric-val"><?= $stats['total_matches'] ?></div><div class="metric-lbl">Total Match Pairs</div></div>
        </div>
        <div class="metric-card">
          <div class="metric-icon green">⭐</div>
          <div><div class="metric-val"><?= $stats['high_matches'] ?></div><div class="metric-lbl">High Matches (≥70%)</div></div>
        </div>
        <div class="metric-card">
          <div class="metric-icon purple">🏆</div>
          <div><div class="metric-val"><?= $stats['hired'] ?></div><div class="metric-lbl">Applicants Hired</div></div>
        </div>
        <div class="metric-card">
          <div class="metric-icon red">🔍</div>
          <div><div class="metric-val"><?= $stats['audit_today'] ?></div><div class="metric-lbl">Audit Events Today</div></div>
        </div>
      </div>

      <!-- TWO-COLUMN: Employer Verification + Staff Management -->
      <div class="grid-2" style="margin-bottom:1.5rem;">

        <!-- EMPLOYER VERIFICATION (Super Admin exclusive) -->
        <div class="card">
          <div class="card-header">
            <div class="card-title">
              Pending Employer Verification
              <?php if ($stats['pending_employers'] > 0): ?>
                <span class="nav-badge" style="margin-left:0.5rem;"><?= $stats['pending_employers'] ?></span>
              <?php endif; ?>
            </div>
            <a href="employers.php" class="btn btn-outline btn-sm">View All</a>
          </div>
          <div class="card-body" style="padding:0 1.4rem;">
            <?php if (empty($pendingEmployers)): ?>
              <p style="padding:1.5rem 0;text-align:center;color:var(--text-muted);font-size:0.85rem;">No pending verifications. All employers have been processed.</p>
            <?php else: ?>
              <?php foreach ($pendingEmployers as $emp): ?>
                <div class="emp-row">
                  <div class="emp-name"><?= htmlspecialchars($emp['company_name']) ?></div>
                  <div class="emp-meta">
                    <?= htmlspecialchars($emp['industry'] ?? 'General') ?> &nbsp;·&nbsp;
                    <?= htmlspecialchars($emp['contact_person'] ?? '—') ?> &nbsp;·&nbsp;
                    <?= date('M j, Y', strtotime($emp['created_at'])) ?>
                  </div>
                  <!-- Quick verify form -->
                  <form method="POST" style="display:inline-flex;gap:0.4rem;">
                    <input type="hidden" name="emp_id" value="<?= $emp['id'] ?>"/>
                    <button type="submit" name="emp_action" value="approve" class="btn btn-success btn-sm">✓ Approve</button>
                    <button type="submit" name="emp_action" value="reject"  class="btn btn-danger  btn-sm">✗ Reject</button>
                  </form>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>

        <!-- STAFF ACCOUNT MANAGEMENT (Super Admin exclusive) -->
        <div class="card">
          <div class="card-header">
            <div class="card-title">Staff Accounts</div>
            <a href="users.php" class="btn btn-outline btn-sm">Manage All</a>
          </div>
          <div class="card-body" style="padding:0 1.4rem;">
            <?php foreach ($staffAccounts as $s): ?>
              <div class="staff-row">
                <div class="s-avatar <?= $s['role'] === 'super_admin' ? 'sa' : 'adm' ?>">
                  <?= strtoupper(substr($s['name'], 0, 1)) ?>
                </div>
                <div class="s-info">
                  <div class="s-name"><?= htmlspecialchars($s['name']) ?></div>
                  <div class="s-email"><?= htmlspecialchars($s['email']) ?></div>
                </div>
                <span class="badge badge-<?= $s['role']==='super_admin'?'danger':'info' ?>" style="flex-shrink:0;">
                  <?= $s['role']==='super_admin'?'SA':'Admin' ?>
                </span>
                <span class="badge badge-<?= $s['is_active']?'success':'default' ?>" style="flex-shrink:0;">
                  <?= $s['is_active']?'Active':'Off' ?>
                </span>
                <?php if ($s['id'] !== $user['id']): ?>
                  <form method="POST" style="flex-shrink:0;">
                    <input type="hidden" name="toggle_uid" value="<?= $s['id'] ?>"/>
                    <button type="submit" class="btn btn-outline btn-sm" title="Toggle active status">
                      <?= $s['is_active'] ? '⏸' : '▶' ?>
                    </button>
                  </form>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <!-- TWO-COLUMN: Top Matches + Audit Log -->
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

        <!-- RECENT AUDIT LOG (Super Admin exclusive) -->
        <div class="card">
          <div class="card-header">
            <div class="card-title">Recent Activity Log</div>
            <a href="audit.php" class="btn btn-outline btn-sm">Full Log</a>
          </div>
          <div class="card-body" style="padding:0 1.4rem;">
            <?php if (empty($recentAudit)): ?>
              <p style="padding:1.5rem 0;text-align:center;color:var(--text-muted);font-size:0.84rem;">No audit events recorded yet.</p>
            <?php else: ?>
              <?php foreach ($recentAudit as $log): ?>
                <div class="audit-row">
                  <span class="audit-dot <?= ($log['user_role']??'') === 'super_admin' ? 'sa' : 'adm' ?>"></span>
                  <div style="flex:1;min-width:0;">
                    <div class="audit-action"><?= htmlspecialchars(substr($log['action'], 0, 60)) ?><?= strlen($log['action'])>60?'…':'' ?></div>
                    <div class="audit-mod">
                      <?= htmlspecialchars($log['user_name'] ?? 'System') ?> &nbsp;·&nbsp;
                      <?= htmlspecialchars($log['module'] ?? '—') ?> &nbsp;·&nbsp;
                      <?= date('M j H:i', strtotime($log['created_at'])) ?>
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