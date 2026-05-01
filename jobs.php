<?php
session_start();
require_once 'config/database.php';
require_once 'classes/Auth.php';

Auth::requireLogin();
$activePage = 'jobs';
$user       = Auth::currentUser();
$pdo        = Database::getConnection();

$msg = ''; $msgType = 'success';

$eduLevels = ['Elementary','High School','Vocational/Tech','College Level','Bachelor Degree','Master Degree','Doctorate'];

/* ── CREATE ────────────────────────────────────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create') {
    $fields = [
        ':employer_id'    => (int)($_POST['employer_id']    ?? 0),
        ':job_title'      => trim($_POST['job_title']        ?? ''),
        ':positions_open' => (int)($_POST['positions_open']  ?? 1),
        ':salary_min'     => $_POST['salary_min'] !== '' ? (float)$_POST['salary_min'] : null,
        ':salary_max'     => $_POST['salary_max'] !== '' ? (float)$_POST['salary_max'] : null,
        ':location'       => trim($_POST['location']         ?? ''),
        ':education_req'  => trim($_POST['education_req']    ?? ''),
        ':skills_required'=> trim($_POST['skills_required']  ?? ''),
        ':experience_yrs' => (int)($_POST['experience_yrs']  ?? 0),
        ':status'         => 'open',
    ];

    if ($fields[':employer_id'] && $fields[':job_title']) {
        $pdo->prepare(
            "INSERT INTO job_vacancies
                (employer_id, job_title, positions_open, salary_min, salary_max, location,
                 education_req, skills_required, experience_yrs, status)
             VALUES
                (:employer_id, :job_title, :positions_open, :salary_min, :salary_max, :location,
                 :education_req, :skills_required, :experience_yrs, :status)"
        )->execute($fields);
        Auth::log($user['id'], "Created job vacancy: {$fields[':job_title']}", 'Job Vacancies');
        $msg = "Job vacancy \"{$fields[':job_title']}\" posted successfully.";
    } else {
        $msg = 'Employer and Job Title are required.'; $msgType = 'danger';
    }
}

/* ── EDIT ──────────────────────────────────────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'edit') {
    $jid = (int)($_POST['job_id'] ?? 0);

    $fields = [
        ':employer_id'    => (int)($_POST['employer_id']    ?? 0),
        ':job_title'      => trim($_POST['job_title']        ?? ''),
        ':positions_open' => (int)($_POST['positions_open']  ?? 1),
        ':salary_min'     => $_POST['salary_min'] !== '' ? (float)$_POST['salary_min'] : null,
        ':salary_max'     => $_POST['salary_max'] !== '' ? (float)$_POST['salary_max'] : null,
        ':location'       => trim($_POST['location']         ?? ''),
        ':education_req'  => trim($_POST['education_req']    ?? ''),
        ':skills_required'=> trim($_POST['skills_required']  ?? ''),
        ':experience_yrs' => (int)($_POST['experience_yrs']  ?? 0),
        ':status'         => in_array($_POST['status'] ?? '', ['open','closed']) ? $_POST['status'] : 'open',
        ':id'             => $jid,
    ];

    if ($jid && $fields[':employer_id'] && $fields[':job_title']) {
        $pdo->prepare(
            "UPDATE job_vacancies SET
                employer_id    = :employer_id,
                job_title      = :job_title,
                positions_open = :positions_open,
                salary_min     = :salary_min,
                salary_max     = :salary_max,
                location       = :location,
                education_req  = :education_req,
                skills_required = :skills_required,
                experience_yrs = :experience_yrs,
                status         = :status
             WHERE id = :id"
        )->execute($fields);
        Auth::log($user['id'], "Updated job vacancy ID {$jid}: {$fields[':job_title']}", 'Job Vacancies');
        $msg = "Job vacancy \"{$fields[':job_title']}\" updated successfully.";
    } else {
        $msg = 'Invalid data. Employer and Job Title are required.'; $msgType = 'danger';
    }
}

/* ── TOGGLE STATUS ─────────────────────────────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle') {
    $jid = (int)$_POST['job_id'];
    $pdo->prepare("UPDATE job_vacancies SET status = IF(status='open','closed','open') WHERE id=:id")
        ->execute([':id' => $jid]);
    Auth::log($user['id'], "Toggled status for job ID {$jid}", 'Job Vacancies');
    $msg = 'Job vacancy status updated.';
}

/* ── DELETE ─────────────────────────────────────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $jid = (int)$_POST['job_id'];
    $pdo->prepare("DELETE FROM job_vacancies WHERE id=:id")->execute([':id' => $jid]);
    Auth::log($user['id'], "Deleted job vacancy ID {$jid}", 'Job Vacancies');
    $msg = 'Job vacancy removed.';
}

/* ── FETCH DATA ─────────────────────────────────────────────────────── */
$filterStatus = $_GET['status'] ?? 'all';
$search       = trim($_GET['q'] ?? '');

$where  = 'WHERE 1=1';
$params = [];
if ($filterStatus !== 'all') { $where .= ' AND j.status = :st'; $params[':st'] = $filterStatus; }
if ($search) {
    $where .= ' AND (j.job_title LIKE :q OR e.company_name LIKE :q2)';
    $params[':q'] = $params[':q2'] = "%{$search}%";
}

$stmt = $pdo->prepare("
    SELECT j.*, e.company_name,
           (SELECT COUNT(*) FROM referrals_matching rm WHERE rm.job_id = j.id) AS match_count
    FROM job_vacancies j
    JOIN employers e ON e.id = j.employer_id
    {$where}
    ORDER BY j.posted_at DESC
");
$stmt->execute($params);
$jobs = $stmt->fetchAll();

$employers = $pdo->query(
    "SELECT id, company_name FROM employers WHERE verification_status='approved' ORDER BY company_name"
)->fetchAll();

$stats = [
    'open'   => $pdo->query("SELECT COUNT(*) FROM job_vacancies WHERE status='open'")->fetchColumn(),
    'closed' => $pdo->query("SELECT COUNT(*) FROM job_vacancies WHERE status='closed'")->fetchColumn(),
    'total'  => $pdo->query("SELECT COUNT(*) FROM job_vacancies")->fetchColumn(),
    'slots'  => $pdo->query("SELECT COALESCE(SUM(positions_open),0) FROM job_vacancies WHERE status='open'")->fetchColumn(),
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width,initial-scale=1.0"/>
<title>Job Vacancies — PESO Balayan</title>
<link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@700;800&family=Barlow:wght@400;500;600&display=swap" rel="stylesheet"/>
<link rel="stylesheet" href="assets/style.css"/>
<style>
.modal-overlay{display:none;position:fixed;inset:0;background:rgba(13,27,62,.55);z-index:999;align-items:center;justify-content:center;}
.modal-overlay.open{display:flex;}
.modal{background:#fff;border-radius:12px;width:100%;max-width:560px;max-height:90vh;overflow-y:auto;box-shadow:0 20px 60px rgba(13,27,62,.25);animation:fadeUp .25s ease;}
.modal-head{padding:1.2rem 1.5rem;border-bottom:1px solid var(--border-light);display:flex;align-items:center;justify-content:space-between;}
.modal-title{font-family:'Barlow Condensed',sans-serif;font-size:1.2rem;font-weight:800;color:var(--navy);}
.modal-close{background:none;border:none;font-size:1.3rem;color:var(--text-muted);cursor:pointer;line-height:1;padding:.2rem;}
.modal-body{padding:1.4rem 1.5rem;}
.job-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(340px,1fr));gap:1.2rem;}
.job-card{background:#fff;border:1px solid var(--border-light);border-radius:10px;padding:1.2rem 1.4rem;box-shadow:var(--shadow-card);transition:box-shadow .2s,transform .2s;animation:fadeUp .3s ease both;}
.job-card:hover{box-shadow:0 4px 20px rgba(13,27,62,.13);transform:translateY(-2px);}
@keyframes fadeUp{from{opacity:0;transform:translateY(12px)}to{opacity:1;transform:translateY(0)}}
</style>
</head>
<body>
<div class="layout">
<?php include 'partials/sidebar.php'; ?>
<div class="main-wrap">

  <header class="topbar">
    <div class="topbar-left">
      <h1>Job Vacancies</h1>
      <div class="breadcrumb">Manage Open &amp; Closed Positions</div>
    </div>
    <div class="topbar-right">
      <button class="btn btn-primary"
              onclick="document.getElementById('addModal').classList.add('open')">
        + Post New Vacancy
      </button>
      <div class="user-chip">
        <div class="user-avatar"><?= strtoupper(substr($user['name'],0,1)) ?></div>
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
      <div class="alert alert-<?= $msgType ?>"><?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>

    <!-- Stats -->
    <div class="stats-grid" style="grid-template-columns:repeat(4,1fr);margin-bottom:1.4rem;">
      <div class="stat-card">
        <div class="stat-icon green">
          <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
          </svg>
        </div>
        <div><div class="stat-value"><?= $stats['open'] ?></div><div class="stat-label">Open Positions</div></div>
      </div>
      <div class="stat-card">
        <div class="stat-icon red">
          <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="10"/>
            <line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/>
          </svg>
        </div>
        <div><div class="stat-value"><?= $stats['closed'] ?></div><div class="stat-label">Closed</div></div>
      </div>
      <div class="stat-card">
        <div class="stat-icon blue">
          <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/>
            <rect x="8" y="2" width="8" height="4" rx="1"/>
          </svg>
        </div>
        <div><div class="stat-value"><?= $stats['total'] ?></div><div class="stat-label">Total Vacancies</div></div>
      </div>
      <div class="stat-card">
        <div class="stat-icon gold">
          <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
            <circle cx="9" cy="7" r="4"/>
          </svg>
        </div>
        <div><div class="stat-value"><?= $stats['slots'] ?></div><div class="stat-label">Total Slots Open</div></div>
      </div>
    </div>

    <!-- Filter bar -->
    <form method="GET" style="display:flex;gap:.8rem;flex-wrap:wrap;margin-bottom:1.4rem;
                               background:#fff;padding:.9rem 1.2rem;border-radius:10px;
                               border:1px solid var(--border-light);box-shadow:var(--shadow-card);">
      <div style="flex:1;min-width:200px;">
        <input type="text" name="q" class="form-control"
               placeholder="Search position or employer…"
               value="<?= htmlspecialchars($search) ?>" style="padding:.55rem 1rem;"/>
      </div>
      <select name="status" class="form-control" style="width:140px;padding:.55rem .9rem;">
        <option value="all"    <?= $filterStatus==='all'    ? 'selected' : '' ?>>All Statuses</option>
        <option value="open"   <?= $filterStatus==='open'   ? 'selected' : '' ?>>Open</option>
        <option value="closed" <?= $filterStatus==='closed' ? 'selected' : '' ?>>Closed</option>
      </select>
      <button type="submit" class="btn btn-primary">Search</button>
      <a href="jobs.php" class="btn btn-outline">Reset</a>
    </form>

    <!-- Job Cards -->
    <?php if (empty($jobs)): ?>
      <div style="text-align:center;padding:3rem;color:var(--text-muted);">
        No job vacancies found. Post one to get started.
      </div>
    <?php else: ?>
    <div class="job-grid">
      <?php foreach ($jobs as $j): ?>
      <div class="job-card">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:.8rem;">
          <div style="flex:1;">
            <div style="font-weight:700;font-size:1.1rem;line-height:1.3;">
              <?= htmlspecialchars($j['job_title']) ?>
            </div>
            <div style="color:#444;font-size:.9rem;margin-top:3px;">
              <?= htmlspecialchars($j['company_name']) ?>
            </div>
          </div>
          <span class="badge badge-<?= $j['status']==='open' ? 'success' : 'secondary' ?>"
                style="font-size:.78rem;padding:5px 11px;white-space:nowrap;margin-left:.6rem;">
            <?= strtoupper($j['status']) ?>
          </span>
        </div>

        <div style="display:flex;flex-wrap:wrap;gap:8px;font-size:.85rem;color:#555;margin-bottom:.9rem;">
          <span>📍 <?= htmlspecialchars($j['location'] ?: 'Not specified') ?></span>
          <span>👥 <?= $j['positions_open'] ?> slot<?= $j['positions_open'] > 1 ? 's' : '' ?></span>
          <?php if ($j['experience_yrs'] > 0): ?>
            <span>🕒 <?= $j['experience_yrs'] ?>yr exp.</span>
          <?php endif; ?>
          <?php if ($j['match_count'] > 0): ?>
            <span>🔗 <?= $j['match_count'] ?> match<?= $j['match_count'] > 1 ? 'es' : '' ?></span>
          <?php endif; ?>
        </div>

        <?php if (!empty($j['skills_required'])): ?>
        <div style="font-size:.84rem;color:#444;margin-bottom:1rem;line-height:1.4;">
          🛠 <strong>Skills:</strong> <?= htmlspecialchars($j['skills_required']) ?>
        </div>
        <?php endif; ?>

        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:auto;">
          <a href="matching.php?job_id=<?= $j['id'] ?>" class="btn btn-primary btn-sm">
            View Matches
          </a>

          <!-- Edit button — triggers pre-filled modal -->
          <button type="button" class="btn btn-outline btn-sm"
                  onclick="openEditModal(<?= htmlspecialchars(json_encode($j), ENT_QUOTES) ?>)">
            Edit
          </button>

          <form method="POST" style="display:inline;"
                onsubmit="return confirm('Toggle status for this vacancy?')">
            <input type="hidden" name="action" value="toggle"/>
            <input type="hidden" name="job_id" value="<?= $j['id'] ?>"/>
            <button type="submit" class="btn btn-outline btn-sm">
              <?= $j['status']==='open' ? 'Close' : 'Reopen' ?>
            </button>
          </form>

          <form method="POST" style="display:inline;"
                onsubmit="return confirm('Permanently delete this job vacancy?')">
            <input type="hidden" name="action" value="delete"/>
            <input type="hidden" name="job_id" value="<?= $j['id'] ?>"/>
            <button type="submit" class="btn btn-danger btn-sm">Delete</button>
          </form>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </main>
</div>
</div>

<!-- ── ADD JOB MODAL ── -->
<div class="modal-overlay" id="addModal"
     onclick="if(event.target===this)this.classList.remove('open')">
  <div class="modal">
    <div class="modal-head">
      <div class="modal-title">Post New Job Vacancy</div>
      <button class="modal-close"
              onclick="document.getElementById('addModal').classList.remove('open')">✕</button>
    </div>
    <div class="modal-body">
      <form method="POST">
        <input type="hidden" name="action" value="create"/>
        <?= renderJobFormFields($employers, $eduLevels) ?>
        <button type="submit" class="btn btn-primary"
                style="width:100%;padding:.85rem;font-size:.95rem;margin-top:.4rem;">
          Post Vacancy
        </button>
      </form>
    </div>
  </div>
</div>

<!-- ── EDIT JOB MODAL ── -->
<div class="modal-overlay" id="editModal"
     onclick="if(event.target===this)this.classList.remove('open')">
  <div class="modal">
    <div class="modal-head">
      <div class="modal-title">Edit Job Vacancy</div>
      <button class="modal-close"
              onclick="document.getElementById('editModal').classList.remove('open')">✕</button>
    </div>
    <div class="modal-body">
      <form method="POST" id="editJobForm">
        <input type="hidden" name="action" value="edit"/>
        <input type="hidden" name="job_id" id="edit_job_id"/>

        <div class="form-group">
          <label class="form-label">Employer <span style="color:var(--accent-red)">*</span></label>
          <select name="employer_id" id="edit_employer_id" class="form-control" required>
            <option value="">— Select Accredited Employer —</option>
            <?php foreach ($employers as $e): ?>
              <option value="<?= $e['id'] ?>"><?= htmlspecialchars($e['company_name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label class="form-label">Job Title <span style="color:var(--accent-red)">*</span></label>
          <input type="text" name="job_title" id="edit_job_title" class="form-control"
                 placeholder="e.g. Administrative Officer" required/>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Positions Open</label>
            <input type="number" name="positions_open" id="edit_positions_open"
                   class="form-control" min="1"/>
          </div>
          <div class="form-group">
            <label class="form-label">Experience Required (yrs)</label>
            <input type="number" name="experience_yrs" id="edit_experience_yrs"
                   class="form-control" min="0"/>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Salary Min (₱)</label>
            <input type="number" name="salary_min" id="edit_salary_min"
                   class="form-control" placeholder="e.g. 15000"/>
          </div>
          <div class="form-group">
            <label class="form-label">Salary Max (₱)</label>
            <input type="number" name="salary_max" id="edit_salary_max"
                   class="form-control" placeholder="e.g. 25000"/>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">Location</label>
          <input type="text" name="location" id="edit_location" class="form-control"
                 placeholder="e.g. Balayan, Batangas"/>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Education Requirement</label>
            <select name="education_req" id="edit_education_req" class="form-control">
              <option value="">No specific requirement</option>
              <?php foreach ($eduLevels as $lvl): ?>
                <option value="<?= $lvl ?>"><?= $lvl ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Status</label>
            <select name="status" id="edit_status" class="form-control">
              <option value="open">Open</option>
              <option value="closed">Closed</option>
            </select>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">
            Skills Required
            <small style="color:var(--text-muted);font-weight:400;">(comma-separated)</small>
          </label>
          <textarea name="skills_required" id="edit_skills_required"
                    class="form-control" rows="2"
                    placeholder="e.g. MS Office, Communication, Filing"></textarea>
        </div>

        <div style="display:flex;gap:.6rem;margin-top:.4rem;">
          <button type="submit" class="btn btn-primary" style="flex:1;padding:.85rem;font-size:.95rem;">
            Save Changes
          </button>
          <button type="button" class="btn btn-outline" style="padding:.85rem 1.4rem;"
                  onclick="document.getElementById('editModal').classList.remove('open')">
            Cancel
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
/**
 * Pre-fill the Edit modal with the selected job's data.
 * @param {Object} job — PHP job row passed via json_encode
 */
function openEditModal(job) {
    document.getElementById('edit_job_id').value         = job.id         ?? '';
    document.getElementById('edit_job_title').value      = job.job_title  ?? '';
    document.getElementById('edit_positions_open').value = job.positions_open ?? 1;
    document.getElementById('edit_experience_yrs').value = job.experience_yrs ?? 0;
    document.getElementById('edit_salary_min').value     = job.salary_min ?? '';
    document.getElementById('edit_salary_max').value     = job.salary_max ?? '';
    document.getElementById('edit_location').value       = job.location   ?? '';
    document.getElementById('edit_skills_required').value= job.skills_required ?? '';

    // Employer dropdown
    const empSel = document.getElementById('edit_employer_id');
    empSel.value = job.employer_id ?? '';

    // Education dropdown
    const eduSel = document.getElementById('edit_education_req');
    eduSel.value = job.education_req ?? '';

    // Status dropdown
    const stSel = document.getElementById('edit_status');
    stSel.value = job.status ?? 'open';

    document.getElementById('editModal').classList.add('open');
}
</script>

<?php
/* ── Inline shared form fields helper (avoids a separate partial file) ──
   Used only by the Add modal above. The Edit modal has its own inline fields
   so its IDs can be prefixed and JS-populated without conflict.           */
function renderJobFormFields(array $employers, array $eduLevels): string {
    $o = '';
    $o .= '<div class="form-group">';
    $o .= '<label class="form-label">Employer <span style="color:var(--accent-red)">*</span></label>';
    $o .= '<select name="employer_id" class="form-control" required>';
    $o .= '<option value="">— Select Accredited Employer —</option>';
    foreach ($employers as $e) {
        $o .= '<option value="' . (int)$e['id'] . '">' . htmlspecialchars($e['company_name']) . '</option>';
    }
    $o .= '</select></div>';

    $o .= '<div class="form-group">';
    $o .= '<label class="form-label">Job Title <span style="color:var(--accent-red)">*</span></label>';
    $o .= '<input type="text" name="job_title" class="form-control" placeholder="e.g. Administrative Officer" required/>';
    $o .= '</div>';

    $o .= '<div class="form-row">';
    $o .= '<div class="form-group"><label class="form-label">Positions Open</label>';
    $o .= '<input type="number" name="positions_open" class="form-control" value="1" min="1"/></div>';
    $o .= '<div class="form-group"><label class="form-label">Experience Required (yrs)</label>';
    $o .= '<input type="number" name="experience_yrs" class="form-control" value="0" min="0"/></div>';
    $o .= '</div>';

    $o .= '<div class="form-row">';
    $o .= '<div class="form-group"><label class="form-label">Salary Min (₱)</label>';
    $o .= '<input type="number" name="salary_min" class="form-control" placeholder="e.g. 15000"/></div>';
    $o .= '<div class="form-group"><label class="form-label">Salary Max (₱)</label>';
    $o .= '<input type="number" name="salary_max" class="form-control" placeholder="e.g. 25000"/></div>';
    $o .= '</div>';

    $o .= '<div class="form-group"><label class="form-label">Location</label>';
    $o .= '<input type="text" name="location" class="form-control" placeholder="e.g. Balayan, Batangas"/></div>';

    $o .= '<div class="form-group"><label class="form-label">Education Requirement</label>';
    $o .= '<select name="education_req" class="form-control">';
    $o .= '<option value="">No specific requirement</option>';
    foreach ($eduLevels as $lvl) {
        $o .= '<option>' . htmlspecialchars($lvl) . '</option>';
    }
    $o .= '</select></div>';

    $o .= '<div class="form-group"><label class="form-label">Skills Required ';
    $o .= '<small style="color:var(--text-muted);font-weight:400;">(comma-separated)</small></label>';
    $o .= '<textarea name="skills_required" class="form-control" rows="2" placeholder="e.g. MS Office, Communication, Filing"></textarea>';
    $o .= '</div>';

    return $o;
}
?>
</body>
</html>