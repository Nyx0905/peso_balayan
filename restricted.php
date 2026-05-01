<?php
session_start();
require_once 'config/database.php';
require_once 'classes/Auth.php';

Auth::requireLogin();
$user = Auth::currentUser();

// Log unauthorized access attempt
Auth::log($user['id'], "Unauthorized access attempt to restricted module from " . ($_SERVER['HTTP_REFERER'] ?? 'direct'), 'Security');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Restricted Access — PESO Balayan</title>
<link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@700;800&family=Barlow:wght@400;500;600&display=swap" rel="stylesheet"/>
<link rel="stylesheet" href="assets/style.css"/>
<style>
  .restricted-wrap {
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    background: var(--off-white);
    font-family: 'Barlow', sans-serif;
  }
  .restricted-card {
    background: white;
    border-radius: 12px;
    box-shadow: 0 8px 40px rgba(13,27,62,0.15);
    padding: 3rem 2.5rem;
    text-align: center;
    max-width: 440px;
    width: 92%;
    border-top: 6px solid var(--danger);
    animation: fadeUp 0.5s ease both;
  }
  .shield-icon {
    width: 72px; height: 72px;
    background: rgba(231,76,60,0.1);
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    margin: 0 auto 1.5rem;
  }
  h1 {
    font-family: 'Barlow Condensed', sans-serif;
    font-size: 2rem; font-weight: 800;
    color: var(--navy); letter-spacing: 0.04em;
    margin-bottom: 0.6rem;
  }
  .sub { color: var(--text-muted); font-size: 0.9rem; margin-bottom: 0.5rem; }
  .detail {
    background: var(--off-white);
    border-radius: 8px;
    padding: 0.9rem 1.2rem;
    font-size: 0.83rem;
    color: var(--text-mid);
    margin: 1.2rem 0 1.8rem;
    border-left: 4px solid var(--danger);
    text-align: left;
    line-height: 1.6;
  }
  .btn-back {
    display: inline-block;
    background: var(--royal);
    color: white;
    padding: 0.75rem 2rem;
    border-radius: 8px;
    font-family: 'Barlow Condensed', sans-serif;
    font-size: 1rem; font-weight: 700;
    letter-spacing: 0.1em; text-transform: uppercase;
    text-decoration: none;
    transition: background 0.2s;
    margin-right: 0.5rem;
  }
  .btn-back:hover { background: var(--royal-light); }
  .user-info {
    font-size: 0.75rem;
    color: var(--text-light);
    margin-top: 1.5rem;
  }
  @keyframes fadeUp { from{opacity:0;transform:translateY(20px)} to{opacity:1;transform:translateY(0)} }
</style>
</head>
<body>
<div class="restricted-wrap">
  <div class="restricted-card">

    <div class="shield-icon">
      <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#e74c3c" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
        <line x1="12" y1="8" x2="12" y2="12"/>
        <line x1="12" y1="16" x2="12.01" y2="16"/>
      </svg>
    </div>

    <h1>Restricted Access</h1>
    <p class="sub">You do not have permission to view this module.</p>

    <div class="detail">
      <strong>Access Denied:</strong> This section is reserved for Super Administrator accounts only.
      Your current role (<strong><?= htmlspecialchars($user['role'] === 'super_admin' ? 'Super Admin' : 'Admin') ?></strong>) does not include access to this module.
      <br/><br/>
      To request elevated access, please contact the Super Administrator directly.
    </div>

    <a href="dashboard.php" class="btn-back">← Return to Dashboard</a>
    <a href="logout.php" style="font-size:0.82rem;color:var(--text-muted);text-decoration:none;">Sign Out</a>

    <div class="user-info">
      Session: <?= htmlspecialchars($user['name']) ?> &mdash; This access attempt has been logged.
    </div>
  </div>
</div>
</body>
</html>
