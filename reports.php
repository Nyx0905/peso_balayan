<?php
session_start();
require_once 'config/database.php';
require_once 'classes/Auth.php';

Auth::requireLogin();
$activePage = 'reports';
$user       = Auth::currentUser();
$pdo        = Database::getConnection();

/* ── Aggregate data ── */
// Monthly applicant registrations (last 6 months)
$monthly = $pdo->query("
    SELECT DATE_FORMAT(registered_at,'%b %Y') AS month_label,
           DATE_FORMAT(registered_at,'%Y-%m') AS month_key,
           COUNT(*) AS count
    FROM applicants
    WHERE registered_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY month_key, month_label
    ORDER BY month_key ASC
")->fetchAll();

// Education distribution
$eduDist = $pdo->query("
    SELECT education_level, COUNT(*) AS cnt
    FROM applicants GROUP BY education_level ORDER BY cnt DESC
")->fetchAll();

// Match score distribution
$scoreDist = [
    'high'   => $pdo->query("SELECT COUNT(*) FROM referrals_matching WHERE match_score >= 70")->fetchColumn(),
    'mid'    => $pdo->query("SELECT COUNT(*) FROM referrals_matching WHERE match_score >= 40 AND match_score < 70")->fetchColumn(),
    'low'    => $pdo->query("SELECT COUNT(*) FROM referrals_matching WHERE match_score < 40")->fetchColumn(),
];

// Top 5 in-demand jobs
$topJobs = $pdo->query("
    SELECT j.job_title, e.company_name, COUNT(rm.id) AS match_count
    FROM job_vacancies j
    JOIN employers e ON e.id = j.employer_id
    LEFT JOIN referrals_matching rm ON rm.job_id = j.id
    GROUP BY j.id ORDER BY match_count DESC LIMIT 5
")->fetchAll();

// Referral status breakdown
$refStatus = $pdo->query("
    SELECT status, COUNT(*) AS cnt FROM referrals_matching GROUP BY status
")->fetchAll();

// Overall KPIs
$kpi = [
    'total_applicants'  => $pdo->query("SELECT COUNT(*) FROM applicants")->fetchColumn(),
    'employed'          => $pdo->query("SELECT COUNT(*) FROM applicants WHERE is_employed=1")->fetchColumn(),
    'total_jobs'        => $pdo->query("SELECT COUNT(*) FROM job_vacancies")->fetchColumn(),
    'open_jobs'         => $pdo->query("SELECT COUNT(*) FROM job_vacancies WHERE status='open'")->fetchColumn(),
    'total_matches'     => $pdo->query("SELECT COUNT(*) FROM referrals_matching")->fetchColumn(),
    'hired'             => $pdo->query("SELECT COUNT(*) FROM referrals_matching WHERE status='hired'")->fetchColumn(),
    'total_employers'   => $pdo->query("SELECT COUNT(*) FROM employers")->fetchColumn(),
    'approved_employers'=> $pdo->query("SELECT COUNT(*) FROM employers WHERE verification_status='approved'")->fetchColumn(),
];
$placementRate = $kpi['total_applicants'] > 0
    ? round(($kpi['employed'] / $kpi['total_applicants']) * 100, 1) : 0;

// Encode chart data for JS
$monthLabels = json_encode(array_column($monthly, 'month_label'));
$monthCounts = json_encode(array_column($monthly, 'count'));
$eduLabels   = json_encode(array_column($eduDist, 'education_level'));
$eduCounts   = json_encode(array_column($eduDist, 'cnt'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width,initial-scale=1.0"/>
<title>Reports — PESO Balayan</title>
<link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@700;800&family=Barlow:wght@400;500;600&display=swap" rel="stylesheet"/>
<link rel="stylesheet" href="assets/style.css"/>
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<style>
.kpi-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:1rem;margin-bottom:1.6rem;}
.kpi-card{background:#fff;border-radius:10px;padding:1.1rem 1.3rem;border:1px solid var(--border-light);box-shadow:var(--shadow-card);text-align:center;animation:fadeUp .35s ease both;}
.kpi-val{font-family:'Barlow Condensed',sans-serif;font-size:2.2rem;font-weight:800;color:var(--navy);line-height:1;}
.kpi-sub{font-size:.7rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--text-muted);margin-top:.25rem;}
.kpi-trend{font-size:.8rem;font-weight:600;margin-top:.3rem;}
.kpi-trend.up{color:var(--success);}
.kpi-trend.neutral{color:var(--text-muted);}
.chart-grid{display:grid;grid-template-columns:1fr 1fr;gap:1.2rem;margin-bottom:1.4rem;}
.chart-card{background:#fff;border-radius:10px;border:1px solid var(--border-light);box-shadow:var(--shadow-card);padding:1.2rem 1.4rem;}
.chart-title{font-family:'Barlow Condensed',sans-serif;font-size:1rem;font-weight:800;color:var(--navy);letter-spacing:.04em;margin-bottom:1rem;}
.chart-wrap{position:relative;height:220px;}
.bar-row{display:flex;align-items:center;gap:.8rem;margin-bottom:.8rem;}
.bar-label{font-size:.78rem;font-weight:600;color:var(--text-mid);width:130px;flex-shrink:0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.bar-track{flex:1;height:10px;background:var(--border-light);border-radius:5px;overflow:hidden;}
.bar-fill{height:100%;border-radius:5px;transition:width .6s ease;}
.bar-count{font-size:.78rem;font-weight:700;color:var(--navy);min-width:30px;text-align:right;}
.placement-ring{width:120px;height:120px;border-radius:50%;background:conic-gradient(var(--success) <?= $placementRate ?>%,var(--border-light) 0);display:flex;align-items:center;justify-content:center;margin:0 auto 1rem;position:relative;}
.placement-inner{width:90px;height:90px;background:#fff;border-radius:50%;display:flex;align-items:center;justify-content:center;flex-direction:column;}
@keyframes fadeUp{from{opacity:0;transform:translateY(12px)}to{opacity:1;transform:translateY(0)}}
@media(max-width:820px){.chart-grid{grid-template-columns:1fr;}}
</style>
</head>
<body>
<div class="layout">
<?php include 'partials/sidebar.php'; ?>
<div class="main-wrap">

  <header class="topbar">
    <div class="topbar-left">
      <h1>Reports &amp; Analytics</h1>
      <div class="breadcrumb">Decision Support Analytics — PESO Balayan IMIS</div>
    </div>
    <div class="topbar-right">
      <button class="btn btn-outline btn-sm" onclick="window.print()">🖨 Print Report</button>
      <div class="user-chip">
        <div class="user-avatar"><?= strtoupper(substr($user['name'],0,1)) ?></div>
        <div><div class="user-name"><?= htmlspecialchars($user['name']) ?></div>
        <div class="user-role"><?= Auth::isSuperAdmin()?'Super Admin':'Admin' ?></div></div>
      </div>
      <a href="logout.php" class="btn-logout">Sign Out</a>
    </div>
  </header>

  <main class="page-content">

    <!-- KPI Row -->
    <div class="kpi-grid">
      <div class="kpi-card" style="animation-delay:.05s;">
        <div class="kpi-val"><?= $kpi['total_applicants'] ?></div>
        <div class="kpi-sub">Total Applicants</div>
      </div>
      <div class="kpi-card" style="animation-delay:.10s;">
        <div class="kpi-val" style="color:var(--success);"><?= $kpi['employed'] ?></div>
        <div class="kpi-sub">Currently Employed</div>
        <div class="kpi-trend up">↑ <?= $placementRate ?>% rate</div>
      </div>
      <div class="kpi-card" style="animation-delay:.15s;">
        <div class="kpi-val"><?= $kpi['open_jobs'] ?></div>
        <div class="kpi-sub">Open Job Slots</div>
        <div class="kpi-trend neutral"><?= $kpi['total_jobs'] ?> total</div>
      </div>
      <div class="kpi-card" style="animation-delay:.20s;">
        <div class="kpi-val"><?= $kpi['total_matches'] ?></div>
        <div class="kpi-sub">Match Pairs Generated</div>
        <div class="kpi-trend up" style="color:var(--royal);">↑ Automated</div>
      </div>
      <div class="kpi-card" style="animation-delay:.25s;">
        <div class="kpi-val" style="color:#8e44ad;"><?= $kpi['hired'] ?></div>
        <div class="kpi-sub">Confirmed Hired</div>
      </div>
      <div class="kpi-card" style="animation-delay:.30s;">
        <div class="kpi-val"><?= $kpi['approved_employers'] ?></div>
        <div class="kpi-sub">Accredited Employers</div>
        <div class="kpi-trend neutral"><?= $kpi['total_employers'] ?> total</div>
      </div>
    </div>

    <!-- Charts Row -->
    <div class="chart-grid">

      <!-- Monthly Registrations Line Chart -->
      <div class="chart-card">
        <div class="chart-title">Monthly Applicant Registrations — Last 6 Months</div>
        <div class="chart-wrap">
          <canvas id="monthlyChart"></canvas>
        </div>
      </div>

      <!-- Education Distribution Doughnut -->
      <div class="chart-card">
        <div class="chart-title">Education Level Distribution</div>
        <div class="chart-wrap">
          <canvas id="eduChart"></canvas>
        </div>
      </div>

      <!-- Match Score Distribution -->
      <div class="chart-card">
        <div class="chart-title">Match Score Distribution</div>
        <div style="display:flex;align-items:center;gap:1.5rem;flex-wrap:wrap;">
          <div class="chart-wrap" style="height:180px;width:180px;flex-shrink:0;">
            <canvas id="scoreChart"></canvas>
          </div>
          <div style="flex:1;">
            <?php $totalMatches = array_sum($scoreDist); ?>
            <?php foreach ([['High Match (≥70%)',$scoreDist['high'],'#27ae60'],['Moderate (40–69%)',$scoreDist['mid'],'#f39c12'],['Low (<40%)',$scoreDist['low'],'#e74c3c']] as [$lbl,$cnt,$clr]): ?>
            <div style="display:flex;align-items:center;gap:.6rem;margin-bottom:.7rem;">
              <span style="width:12px;height:12px;background:<?= $clr ?>;border-radius:2px;flex-shrink:0;"></span>
              <span style="font-size:.82rem;flex:1;color:var(--text-mid);"><?= $lbl ?></span>
              <strong style="font-family:'Barlow Condensed',sans-serif;font-size:1.1rem;color:var(--navy);"><?= $cnt ?></strong>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <!-- Placement Rate Ring -->
      <div class="chart-card" style="text-align:center;">
        <div class="chart-title">Overall Placement Rate</div>
        <div class="placement-ring" style="background:conic-gradient(#27ae60 <?= $placementRate * 3.6 ?>deg, #e8ecf5 0deg);">
          <div class="placement-inner">
            <span style="font-family:'Barlow Condensed',sans-serif;font-size:1.8rem;font-weight:800;color:var(--navy);line-height:1;"><?= $placementRate ?>%</span>
            <span style="font-size:.65rem;color:var(--text-muted);font-weight:600;text-transform:uppercase;">Placed</span>
          </div>
        </div>
        <p style="font-size:.82rem;color:var(--text-muted);line-height:1.5;"><?= $kpi['employed'] ?> out of <?= $kpi['total_applicants'] ?> registered applicants are currently employed.</p>
      </div>

    </div>

    <!-- Two columns: Top Jobs + Referral Status -->
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.2rem;">

      <!-- Top Jobs -->
      <div class="card">
        <div class="card-header"><div class="card-title">Top Positions — Most Matched</div></div>
        <div class="card-body" style="padding:1rem 1.4rem;">
          <?php $maxMatches = max(1, max(array_column($topJobs,'match_count'))); ?>
          <?php foreach ($topJobs as $j): ?>
          <div class="bar-row">
            <div class="bar-label" title="<?= htmlspecialchars($j['job_title']) ?>"><?= htmlspecialchars($j['job_title']) ?></div>
            <div class="bar-track">
              <div class="bar-fill" style="width:<?= round(($j['match_count']/$maxMatches)*100) ?>%;background:var(--royal);"></div>
            </div>
            <div class="bar-count"><?= $j['match_count'] ?></div>
          </div>
          <?php endforeach; ?>
          <?php if (empty($topJobs)): ?><p style="color:var(--text-muted);font-size:.84rem;text-align:center;padding:1rem 0;">No match data yet.</p><?php endif; ?>
        </div>
      </div>

      <!-- Referral Status Breakdown -->
      <div class="card">
        <div class="card-header"><div class="card-title">Referral Status Breakdown</div></div>
        <div class="card-body" style="padding:1rem 1.4rem;">
          <?php
          $statusColors = ['pending'=>'#8594b8','referred'=>'#2980b9','hired'=>'#27ae60','declined'=>'#e74c3c'];
          $totalRef = array_sum(array_column($refStatus,'cnt')) ?: 1;
          ?>
          <?php foreach ($refStatus as $rs): ?>
          <div class="bar-row">
            <div class="bar-label"><?= ucfirst($rs['status']) ?></div>
            <div class="bar-track">
              <div class="bar-fill" style="width:<?= round(($rs['cnt']/$totalRef)*100) ?>%;background:<?= $statusColors[$rs['status']] ?? '#8594b8' ?>;"></div>
            </div>
            <div class="bar-count"><?= $rs['cnt'] ?></div>
          </div>
          <?php endforeach; ?>
          <?php if (empty($refStatus)): ?><p style="color:var(--text-muted);font-size:.84rem;text-align:center;padding:1rem 0;">No referral data yet.</p><?php endif; ?>
          <div style="margin-top:1rem;padding-top:.8rem;border-top:1px solid var(--border-light);font-size:.78rem;color:var(--text-muted);text-align:center;">
            Placement rate from referrals: <strong style="color:var(--navy);">
              <?= $totalRef > 1 ? round((($pdo->query("SELECT COUNT(*) FROM referrals_matching WHERE status='hired'")->fetchColumn()) / ($totalRef)) * 100, 1) : 0 ?>%
            </strong>
          </div>
        </div>
      </div>
    </div>

  </main>
</div>
</div>

<script>
const navy  = '#0d1b3e';
const royal = '#1a3a8f';
const gold  = '#e8b84b';
Chart.defaults.font.family = "'Barlow', sans-serif";
Chart.defaults.color       = '#8594b8';

// Monthly Line Chart
new Chart(document.getElementById('monthlyChart'), {
  type: 'line',
  data: {
    labels: <?= $monthLabels ?>,
    datasets: [{
      label: 'Registrations',
      data: <?= $monthCounts ?>,
      borderColor: royal,
      backgroundColor: 'rgba(26,58,143,0.08)',
      borderWidth: 2.5,
      pointBackgroundColor: royal,
      pointRadius: 4,
      fill: true,
      tension: 0.4,
    }]
  },
  options: {
    responsive: true, maintainAspectRatio: false,
    plugins: { legend: { display: false } },
    scales: {
      y: { beginAtZero: true, ticks: { stepSize: 1 }, grid: { color: 'rgba(209,217,238,0.4)' } },
      x: { grid: { display: false } }
    }
  }
});

// Education Doughnut
new Chart(document.getElementById('eduChart'), {
  type: 'doughnut',
  data: {
    labels: <?= $eduLabels ?>,
    datasets: [{
      data: <?= $eduCounts ?>,
      backgroundColor: ['#1a3a8f','#2350c0','#e8b84b','#27ae60','#f39c12','#8e44ad','#e74c3c'],
      borderWidth: 2, borderColor: '#fff',
    }]
  },
  options: {
    responsive: true, maintainAspectRatio: false,
    plugins: { legend: { position: 'right', labels: { boxWidth: 12, font: { size: 11 } } } },
    cutout: '60%',
  }
});

// Score Distribution Doughnut
new Chart(document.getElementById('scoreChart'), {
  type: 'doughnut',
  data: {
    labels: ['High ≥70%', 'Moderate 40–69%', 'Low <40%'],
    datasets: [{
      data: [<?= $scoreDist['high'] ?>, <?= $scoreDist['mid'] ?>, <?= $scoreDist['low'] ?>],
      backgroundColor: ['#27ae60','#f39c12','#e74c3c'],
      borderWidth: 2, borderColor: '#fff',
    }]
  },
  options: {
    responsive: true, maintainAspectRatio: false,
    plugins: { legend: { display: false } },
    cutout: '65%',
  }
});
</script>
</body>
</html>
