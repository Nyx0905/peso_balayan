<?php
session_start();
require_once 'config/database.php';
require_once 'classes/Auth.php';

Auth::requireRole('super_admin');
$activePage = 'audit';
$user       = Auth::currentUser();
$pdo        = Database::getConnection();

$logs = $pdo->query("
    SELECT al.*, u.name AS user_name, u.role AS user_role
    FROM audit_logs al
    LEFT JOIN users u ON u.id = al.user_id
    ORDER BY al.created_at DESC
    LIMIT 200
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<title>Audit Logs — PESO Balayan</title>
<link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@700;800&family=Barlow:wght@400;500;600&display=swap" rel="stylesheet"/>
<link rel="stylesheet" href="assets/style.css"/>
</head>
<body>
<div class="layout">
  <?php include 'partials/sidebar.php'; ?>
  <div class="main-wrap">
    <header class="topbar">
      <div class="topbar-left">
        <h1>System Audit Logs</h1>
        <div class="breadcrumb">Chronological Activity Record — Super Admin View</div>
      </div>
      <div class="topbar-right">
        <div class="user-chip">
          <div class="user-avatar"><?= strtoupper(substr($user['name'], 0, 1)) ?></div>
          <div><div class="user-name"><?= htmlspecialchars($user['name']) ?></div><div class="user-role">Super Admin</div></div>
        </div>
        <a href="logout.php" class="btn-logout">Sign Out</a>
      </div>
    </header>
    <main class="page-content">
      <div class="card">
        <div class="card-header">
          <div class="card-title">Activity Log — Most Recent First</div>
          <span class="badge badge-default"><?= count($logs) ?> entries</span>
        </div>
        <div class="card-body">
          <div class="table-wrap">
            <table>
              <thead>
                <tr><th>Timestamp</th><th>Staff Member</th><th>Role</th><th>Module</th><th>Action</th><th>IP Address</th></tr>
              </thead>
              <tbody>
                <?php foreach ($logs as $l): ?>
                  <tr>
                    <td style="font-size:0.78rem;white-space:nowrap;color:var(--text-muted);"><?= date('M j, Y H:i:s', strtotime($l['created_at'])) ?></td>
                    <td style="font-weight:600;"><?= htmlspecialchars($l['user_name'] ?? 'System') ?></td>
                    <td><span class="badge badge-<?= ($l['user_role']??'') === 'super_admin' ? 'danger' : 'info' ?>"><?= $l['user_role'] === 'super_admin' ? 'Super Admin' : 'Admin' ?></span></td>
                    <td><span class="badge badge-default"><?= htmlspecialchars($l['module'] ?? '—') ?></span></td>
                    <td style="max-width:380px;font-size:0.84rem;"><?= htmlspecialchars($l['action']) ?></td>
                    <td style="font-size:0.78rem;color:var(--text-muted);"><?= htmlspecialchars($l['ip_address'] ?? '—') ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </main>
  </div>
</div>
</body>
</html>