<?php
session_start();
require_once 'config/database.php';
require_once 'classes/Auth.php';

Auth::requireLogin();
$activePage = 'employers';
$user       = Auth::currentUser();
$pdo        = Database::getConnection();
$isSA       = Auth::isSuperAdmin();

$msg = ''; $msgType = 'success';

// ── ADD NEW EMPLOYER (Super Admin & Admin) ──────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_employer') {
    $company = trim($_POST['company_name']   ?? '');
    $contact = trim($_POST['contact_person'] ?? '');
    $email   = trim($_POST['email']          ?? '');
    $phone   = trim($_POST['phone']          ?? '');
    $address = trim($_POST['address']        ?? '');
    $industry = trim($_POST['industry']      ?? '');

    if ($company) {
        $stmt = $pdo->prepare(
            "INSERT INTO employers
                (company_name, contact_person, email, phone, address, industry, verification_status, created_at)
             VALUES
                (:company, :contact, :email, :phone, :address, :industry, 'pending', NOW())"
        );
        $stmt->execute([
            ':company'  => $company,
            ':contact'  => $contact,
            ':email'    => $email,
            ':phone'    => $phone,
            ':address'  => $address,
            ':industry' => $industry,
        ]);
        Auth::log($user['id'], "Added new employer: {$company}", 'Employer Verification');
        $msg = "Employer \"{$company}\" added successfully. Status is pending verification.";
    } else {
        $msg     = 'Company name is required.';
        $msgType = 'danger';
    }
}

// ── APPROVE / REJECT (Super Admin only) ────────────────────────────
if ($isSA && $_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['action'] ?? '', ['approve', 'reject'])) {
    $empId  = (int)($_POST['employer_id'] ?? 0);
    $action = $_POST['action'];

    if ($empId > 0) {
        $status = $action === 'approve' ? 'approved' : 'rejected';
        $stmt = $pdo->prepare(
            "UPDATE employers
             SET verification_status = :s, verified_at = NOW(), verified_by = :uid
             WHERE id = :id"
        );
        $stmt->execute([':s' => $status, ':uid' => $user['id'], ':id' => $empId]);
        Auth::log($user['id'], "Employer ID {$empId} — status set to {$status}", 'Employer Verification');
        $msg = 'Employer verification status updated to ' . strtoupper($status) . '.';
    }
}

// ── FETCH EMPLOYERS ─────────────────────────────────────────────────
$filterStatus = $_GET['status'] ?? '';
$search       = trim($_GET['q'] ?? '');

$where  = 'WHERE 1=1';
$params = [];

if ($filterStatus) {
    $where .= ' AND e.verification_status = :st';
    $params[':st'] = $filterStatus;
}
if ($search) {
    $where .= ' AND (e.company_name LIKE :q OR e.industry LIKE :q2 OR e.contact_person LIKE :q3)';
    $params[':q'] = $params[':q2'] = $params[':q3'] = "%{$search}%";
}

$employers = $pdo->prepare(
    "SELECT e.*, u.name AS verified_name
     FROM employers e
     LEFT JOIN users u ON u.id = e.verified_by
     {$where}
     ORDER BY FIELD(e.verification_status,'pending','approved','rejected'), e.created_at DESC"
);
$employers->execute($params);
$employers = $employers->fetchAll();

$counts = [
    'all'      => $pdo->query("SELECT COUNT(*) FROM employers")->fetchColumn(),
    'pending'  => $pdo->query("SELECT COUNT(*) FROM employers WHERE verification_status='pending'")->fetchColumn(),
    'approved' => $pdo->query("SELECT COUNT(*) FROM employers WHERE verification_status='approved'")->fetchColumn(),
    'rejected' => $pdo->query("SELECT COUNT(*) FROM employers WHERE verification_status='rejected'")->fetchColumn(),
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width,initial-scale=1.0"/>
<title>Employer Verification — PESO Balayan</title>
<link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@700;800&family=Barlow:wght@400;500;600&display=swap" rel="stylesheet"/>
<link rel="stylesheet" href="assets/style.css"/>
<style>
.modal-overlay{display:none;position:fixed;inset:0;background:rgba(13,27,62,.55);z-index:999;align-items:center;justify-content:center;}
.modal-overlay.open{display:flex;}
.modal{background:#fff;border-radius:12px;width:100%;max-width:520px;max-height:90vh;overflow-y:auto;box-shadow:0 20px 60px rgba(13,27,62,.25);animation:fadeUp .25s ease;}
.modal-head{padding:1.1rem 1.4rem;border-bottom:1px solid var(--border-light);display:flex;align-items:center;justify-content:space-between;}
.modal-title{font-family:'Barlow Condensed',sans-serif;font-size:1.15rem;font-weight:800;color:var(--navy);}
.modal-close{background:none;border:none;font-size:1.3rem;color:var(--text-muted);cursor:pointer;}
.modal-body{padding:1.3rem 1.4rem;}
.filter-pill{display:inline-flex;align-items:center;gap:.4rem;padding:.35rem .9rem;border-radius:20px;font-size:.8rem;font-weight:600;border:1px solid var(--border-light);background:#fff;color:var(--text-mid);text-decoration:none;transition:all .15s;}
.filter-pill:hover,.filter-pill.active{background:var(--royal);color:#fff;border-color:var(--royal);}
.filter-pill .count{background:rgba(255,255,255,.25);border-radius:10px;padding:.05rem .45rem;font-size:.72rem;}
.action-btn{display:inline-flex;align-items:center;gap:.3rem;padding:.38rem .9rem;border-radius:6px;font-size:.78rem;font-weight:700;border:none;cursor:pointer;transition:all .15s;text-decoration:none;}
.action-btn:disabled{opacity:.4;cursor:not-allowed;}
.action-btn.approve{background:#dcfce7;color:#15803d;}
.action-btn.approve:hover:not(:disabled){background:#16a34a;color:#fff;}
.action-btn.reject{background:#fee2e2;color:#dc2626;}
.action-btn.reject:hover:not(:disabled){background:#dc2626;color:#fff;}
@keyframes fadeUp{from{opacity:0;transform:translateY(12px)}to{opacity:1;transform:translateY(0)}}
</style>
</head>
<body>
<div class="layout">
  <?php include 'partials/sidebar.php'; ?>
  <div class="main-wrap">
    <header class="topbar">
      <div class="topbar-left">
        <h1>Employer Verification</h1>
        <div class="breadcrumb">Manage Employer Accreditation &amp; Registry</div>
      </div>
      <div class="topbar-right">
        <button class="btn btn-primary"
                onclick="document.getElementById('addEmployerModal').classList.add('open')">
          + Add Employer
        </button>
        <div class="user-chip">
          <div class="user-avatar"><?= strtoupper(substr($user['name'], 0, 1)) ?></div>
          <div>
            <div class="user-name"><?= htmlspecialchars($user['name']) ?></div>
            <div class="user-role"><?= $isSA ? 'Super Admin' : 'Admin' ?></div>
          </div>
        </div>
        <a href="logout.php" class="btn-logout">Sign Out</a>
      </div>
    </header>

    <main class="page-content">
      <?php if ($msg): ?>
        <div class="alert alert-<?= $msgType ?>"><?= htmlspecialchars($msg) ?></div>
      <?php endif; ?>

      <?php if (!$isSA): ?>
        <div class="alert alert-warning" style="margin-bottom:1.2rem;">
          <strong>View &amp; Add Access:</strong> You can add new employers. Approval and rejection of 
          verification status is reserved for Super Admin.
        </div>
      <?php endif; ?>

      <!-- Stats pills -->
      <div style="display:flex;gap:.6rem;flex-wrap:wrap;margin-bottom:1.4rem;align-items:center;">
        <a href="employers.php" class="filter-pill <?= !$filterStatus ? 'active' : '' ?>">
          All <span class="count"><?= $counts['all'] ?></span>
        </a>
        <a href="employers.php?status=pending<?= $search ? '&q='.urlencode($search) : '' ?>"
           class="filter-pill <?= $filterStatus==='pending' ? 'active' : '' ?>">
          Pending <span class="count"><?= $counts['pending'] ?></span>
        </a>
        <a href="employers.php?status=approved<?= $search ? '&q='.urlencode($search) : '' ?>"
           class="filter-pill <?= $filterStatus==='approved' ? 'active' : '' ?>">
          Approved <span class="count"><?= $counts['approved'] ?></span>
        </a>
        <a href="employers.php?status=rejected<?= $search ? '&q='.urlencode($search) : '' ?>"
           class="filter-pill <?= $filterStatus==='rejected' ? 'active' : '' ?>">
          Rejected <span class="count"><?= $counts['rejected'] ?></span>
        </a>

        <!-- Search -->
        <form method="GET" style="margin-left:auto;display:flex;gap:.5rem;">
          <?php if ($filterStatus): ?>
            <input type="hidden" name="status" value="<?= htmlspecialchars($filterStatus) ?>"/>
          <?php endif; ?>
          <input type="text" name="q" class="form-control" placeholder="Search employer…"
                 value="<?= htmlspecialchars($search) ?>" style="padding:.45rem .9rem;width:210px;"/>
          <button type="submit" class="btn btn-outline" style="padding:.45rem 1rem;">Search</button>
          <?php if ($search): ?>
            <a href="employers.php<?= $filterStatus ? '?status='.$filterStatus : '' ?>"
               class="btn btn-outline" style="padding:.45rem 1rem;">Clear</a>
          <?php endif; ?>
        </form>
      </div>

      <!-- Table -->
      <div class="card">
        <div class="card-header">
          <div class="card-title">Employer Registry</div>
          <span class="badge badge-warning"><?= $counts['pending'] ?> Pending</span>
        </div>
        <div class="card-body">
          <div class="table-wrap">
            <?php if (empty($employers)): ?>
              <div style="padding:2rem;text-align:center;color:var(--text-muted);">No employers found.</div>
            <?php else: ?>
            <table>
              <thead>
                <tr>
                  <th>Company</th>
                  <th>Contact</th>
                  <th>Industry</th>
                  <th>Location</th>
                  <th>Status</th>
                  <th>Verified</th>
                  <?php if ($isSA): ?><th style="text-align:center;">Actions</th><?php endif; ?>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($employers as $e): ?>
                  <?php
                    $statusMap = [
                        'pending'  => 'warning',
                        'approved' => 'success',
                        'rejected' => 'danger',
                    ];
                    $badgeType = $statusMap[$e['verification_status']] ?? 'default';
                  ?>
                  <tr>
                    <td>
                      <div style="font-weight:600;"><?= htmlspecialchars($e['company_name']) ?></div>
                      <?php if ($e['email']): ?>
                        <div style="font-size:.75rem;color:var(--text-muted);">
                          <?= htmlspecialchars($e['email']) ?>
                        </div>
                      <?php endif; ?>
                    </td>
                    <td>
                      <?= htmlspecialchars($e['contact_person'] ?? '—') ?>
                      <?php if (!empty($e['phone'])): ?>
                        <div style="font-size:.76rem;color:var(--text-muted);">
                          <?= htmlspecialchars($e['phone']) ?>
                        </div>
                      <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($e['industry'] ?? '—') ?></td>
                    <td style="font-size:.84rem;color:var(--text-mid);">
                      <?= htmlspecialchars($e['address'] ?? '—') ?>
                    </td>
                    <td>
                      <span class="badge badge-<?= $badgeType ?>">
                        <?= ucfirst($e['verification_status']) ?>
                      </span>
                    </td>
                    <td style="font-size:.78rem;color:var(--text-muted);">
                      <?= $e['verified_at'] ? date('M j, Y', strtotime($e['verified_at'])) : '—' ?>
                      <?php if ($e['verified_name']): ?>
                        <br/><span style="color:var(--text-light);">
                          <?= htmlspecialchars($e['verified_name']) ?>
                        </span>
                      <?php endif; ?>
                    </td>
                    <?php if ($isSA): ?>
                    <td style="text-align:center;">
                      <div style="display:flex;gap:.4rem;justify-content:center;">
                        <form method="POST" style="display:inline;">
                          <input type="hidden" name="action" value="approve"/>
                          <input type="hidden" name="employer_id" value="<?= $e['id'] ?>"/>
                          <button type="submit" class="action-btn approve"
                            <?= $e['verification_status'] === 'approved' ? 'disabled' : '' ?>
                            <?= $e['verification_status'] !== 'approved' ? 'onclick="return confirm(\'Approve this employer?\')"' : '' ?>>
                            ✓ Approve
                          </button>
                        </form>
                        <form method="POST" style="display:inline;">
                          <input type="hidden" name="action" value="reject"/>
                          <input type="hidden" name="employer_id" value="<?= $e['id'] ?>"/>
                          <button type="submit" class="action-btn reject"
                            <?= $e['verification_status'] === 'rejected' ? 'disabled' : '' ?>
                            <?= $e['verification_status'] !== 'rejected' ? 'onclick="return confirm(\'Reject this employer?\')"' : '' ?>>
                            ✕ Reject
                          </button>
                        </form>
                      </div>
                    </td>
                    <?php endif; ?>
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

<!-- ── ADD EMPLOYER MODAL ── -->
<div class="modal-overlay" id="addEmployerModal"
     onclick="if(event.target===this)this.classList.remove('open')">
  <div class="modal">
    <div class="modal-head">
      <div class="modal-title">Add New Employer</div>
      <button class="modal-close"
              onclick="document.getElementById('addEmployerModal').classList.remove('open')">✕</button>
    </div>
    <div class="modal-body">
      <form method="POST">
        <input type="hidden" name="action" value="add_employer"/>

        <div class="form-group">
          <label class="form-label">Company Name <span style="color:var(--accent-red)">*</span></label>
          <input type="text" name="company_name" class="form-control"
                 placeholder="e.g. ABC Corporation" required/>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Contact Person</label>
            <input type="text" name="contact_person" class="form-control"
                   placeholder="e.g. Juan dela Cruz"/>
          </div>
          <div class="form-group">
            <label class="form-label">Phone Number</label>
            <input type="tel" name="phone" class="form-control" placeholder="09XXXXXXXXX"/>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">Email Address</label>
          <input type="email" name="email" class="form-control"
                 placeholder="employer@company.com"/>
        </div>

        <div class="form-group">
          <label class="form-label">Industry / Sector</label>
          <select name="industry" class="form-control">
            <option value="">— Select Industry —</option>
            <option>Agriculture</option>
            <option>Construction</option>
            <option>Education</option>
            <option>Finance &amp; Banking</option>
            <option>Food &amp; Beverage</option>
            <option>Government / Public Sector</option>
            <option>Healthcare</option>
            <option>Hospitality &amp; Tourism</option>
            <option>Information Technology</option>
            <option>Manufacturing</option>
            <option>Retail / Trade</option>
            <option>Transportation &amp; Logistics</option>
            <option>Other</option>
          </select>
        </div>

        <div class="form-group">
          <label class="form-label">Business Address</label>
          <input type="text" name="address" class="form-control"
                 placeholder="e.g. Brgy. Poblacion, Balayan, Batangas"/>
        </div>

        <div style="display:flex;gap:.6rem;margin-top:.4rem;">
          <button type="submit" class="btn btn-primary" style="flex:1;padding:.82rem;">
            Add Employer
          </button>
          <button type="button" class="btn btn-outline" style="padding:.82rem 1.4rem;"
                  onclick="document.getElementById('addEmployerModal').classList.remove('open')">
            Cancel
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

</body>
</html>