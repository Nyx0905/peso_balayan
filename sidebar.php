<?php
// sidebar.php (UPDATED)
$role     = $_SESSION['user_role'] ?? 'admin';
$userName = $_SESSION['user_name'] ?? 'User';
$isSA     = $role === 'super_admin';
$isStaff  = $role === 'staff' || $role === 'admin';

// Updated navItems – added 'staff' everywhere
$navItems = [
    ['SA Dashboard',      'shield',     'superadmin_dashboard.php', ['super_admin'], 'sa_dashboard'],
    ['Dashboard',         'grid',       'dashboard.php',            ['admin','super_admin','staff'], 'dashboard'],
    ['Employer Verification','briefcase','employers.php',           ['admin','super_admin','staff'], 'employers'],
    ['Job Vacancies',     'clipboard',  'jobs.php',                 ['admin','super_admin','staff'], 'jobs'],
    ['Referrals & Matching','link',     'matching.php',             ['admin','super_admin','staff'], 'matching'],
    ['Applicants Registry','users',     'applicants.php',           ['admin','super_admin','staff'], 'applicants'],
    ['Announcements',     'bell',       'announcements.php',        ['admin','super_admin','staff'], 'announcements'],
    ['Reports',           'bar-chart',  'reports.php',              ['admin','super_admin','staff'], 'reports'],
    ['User Accounts',     'user-check', 'users.php',                ['super_admin'],          'users'],
    ['Audit Logs',        'file-text',  'audit.php',                ['super_admin'],          'audit'],
];

$icons = [
  'shield'     => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>',
  'grid'       => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>',
  'briefcase'  => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2"/></svg>',
  'clipboard'  => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8" y="2" width="8" height="4" rx="1"/></svg>',
  'link'       => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>',
  'users'      => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
  'bell'       => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>',
  'bar-chart'  => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>',
  'user-check' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><polyline points="17 11 19 13 23 9"/></svg>',
  'file-text'  => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><line x1="10" y1="9" x2="8" y2="9"/></svg>',
];
?>
<aside class="sidebar">
  <!-- Brand -->
  <div class="sidebar-brand">
    <img src="assets/peso-logo.jpg" alt="PESO" class="sidebar-logo" />
    <div class="brand-text">
      <div class="brand-title">PESO</div>
      <div class="brand-sub">Balayan — Office</div>
    </div>
  </div>

  <!-- Navigation -->
  <nav class="sidebar-nav">

    <?php if ($isSA): ?>
      <!-- Super Admin exclusive section -->
      <div class="nav-section-label nav-section-sa">Super Admin</div>
      <a href="superadmin_dashboard.php"
         class="nav-item <?= ($activePage??'')==='sa_dashboard'?'active active-sa':'' ?>">
        <span class="nav-icon"><?= $icons['shield'] ?></span>
        SA Dashboard
        <?php if (($activePage??'') === 'sa_dashboard'): ?>
          <span class="nav-active-dot"></span>
        <?php endif; ?>
      </a>
    <?php endif; ?>

    <!-- Shared modules -->
    <div class="nav-section-label">Modules</div>

    <?php foreach ($navItems as $item):
        if ($item[4] === 'sa_dashboard') continue; // already rendered above
        if (!in_array($role, $item[3])) continue;
        $isActive = ($activePage ?? '') === $item[4];
    ?>
      <a href="<?= htmlspecialchars($item[2]) ?>"
         class="nav-item <?= $isActive ? 'active' : '' ?>">
        <span class="nav-icon"><?= $icons[$item[1]] ?></span>
        <?= htmlspecialchars($item[0]) ?>
      </a>
    <?php endforeach; ?>

  </nav>

  <!-- Role + user info at bottom -->
  <div class="sidebar-role">
    <div class="role-tag" data-role="<?= $isSA ? 'super_admin' : 'admin' ?>">
      <span class="dot"></span>
      <?= $isSA ? 'Super Admin' : 'Admin' ?>
    </div>
    <div class="user-name-display">
      <?= htmlspecialchars($userName) ?>
    </div>
  </div>
</aside>