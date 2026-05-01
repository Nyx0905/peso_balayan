<?php
session_start();
require_once 'config/database.php';
require_once 'classes/Auth.php';

Auth::requireLogin();
$activePage = 'applicants';
$user       = Auth::currentUser();
$pdo        = Database::getConnection();

$msg = ''; $msgType = 'success';
$eduLevels = ['Elementary','High School','Vocational/Tech','College Level','Bachelor Degree','Master Degree','Doctorate'];

// ─────────────────────────────────────────────────────────────────
// CV UPLOAD HELPER
// Returns ['path' => 'uploads/resumes/...'] on success
// Returns ['error' => '...'] on failure
// Returns ['path' => null] when no file was submitted
// ─────────────────────────────────────────────────────────────────
function handleCvUpload(array $fileInput): array {
    // No file submitted — field left blank, perfectly fine
    if (!isset($fileInput['tmp_name']) || $fileInput['error'] === UPLOAD_ERR_NO_FILE) {
        return ['path' => null];
    }

    if ($fileInput['error'] !== UPLOAD_ERR_OK) {
        $errMap = [
            UPLOAD_ERR_INI_SIZE   => 'File exceeds server upload limit (upload_max_filesize).',
            UPLOAD_ERR_FORM_SIZE  => 'File exceeds the form size limit.',
            UPLOAD_ERR_PARTIAL    => 'File was only partially uploaded.',
            UPLOAD_ERR_NO_TMP_DIR => 'Server temporary folder is missing.',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk.',
            UPLOAD_ERR_EXTENSION  => 'A PHP extension blocked the upload.',
        ];
        return ['error' => $errMap[$fileInput['error']] ?? 'Unknown upload error.'];
    }

    // ── Validate MIME type — never trust the browser extension alone ──
    $allowedMimes = ['application/pdf', 'application/msword',
                     'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
    $finfo    = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($fileInput['tmp_name']);

    if (!in_array($mimeType, $allowedMimes, true)) {
        return ['error' => 'Invalid file type. Only PDF and DOCX files are accepted.'];
    }

    // ── Enforce 5 MB size cap ──────────────────────────────────────
    if ($fileInput['size'] > 5 * 1024 * 1024) {
        return ['error' => 'CV file must be 5 MB or smaller.'];
    }

    // ── Build a safe, unique filename ─────────────────────────────
    $ext        = $mimeType === 'application/pdf' ? 'pdf' : 'docx';
    $safeName   = preg_replace('/[^a-z0-9_-]/', '_', strtolower(pathinfo($fileInput['name'], PATHINFO_FILENAME)));
    $safeName   = substr($safeName, 0, 60); // cap to prevent filesystem issues
    $uniqueName = $safeName . '_' . bin2hex(random_bytes(6)) . '.' . $ext;

    // ── Ensure upload directory exists ────────────────────────────
    $uploadDir = __DIR__ . '/uploads/resumes/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $destination = $uploadDir . $uniqueName;

    if (!move_uploaded_file($fileInput['tmp_name'], $destination)) {
        return ['error' => 'Could not save the file. Check folder permissions on uploads/resumes/.'];
    }

    // Store relative path in DB (no absolute server path exposed)
    return ['path' => 'uploads/resumes/' . $uniqueName];
}

/* ── CREATE ────────────────────────────────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create') {
    $msgType = 'success';

    // Handle CV before anything else — bail early on upload errors
    $cvResult = handleCvUpload($_FILES['cv_file'] ?? []);
    if (isset($cvResult['error'])) {
        $msg     = $cvResult['error'];
        $msgType = 'danger';
    } else {
        $cvPath = $cvResult['path']; // null if not uploaded, string if uploaded

        $params = [
            ':full_name'       => trim($_POST['full_name']       ?? ''),
            ':email'           => trim($_POST['email']           ?? ''),
            ':phone'           => trim($_POST['phone']           ?? ''),
            ':address'         => trim($_POST['address']         ?? ''),
            ':municipality'    => trim($_POST['municipality']    ?? ''),
            ':education_level' => trim($_POST['education_level'] ?? ''),
            ':course'          => trim($_POST['course']          ?? ''),
            ':skills'          => trim($_POST['skills']          ?? ''),
            ':experience_yrs'  => (int)($_POST['experience_yrs'] ?? 0),
            ':is_employed'     => isset($_POST['is_employed']) ? 1 : 0,
            ':cv_path'         => $cvPath,
        ];

        if ($params[':full_name'] && $params[':education_level']) {
            try {
                $sql = "INSERT INTO applicants
                            (full_name, email, phone, address, municipality,
                             education_level, course, skills, experience_yrs,
                             is_employed, cv_path, registered_at)
                        VALUES
                            (:full_name, :email, :phone, :address, :municipality,
                             :education_level, :course, :skills, :experience_yrs,
                             :is_employed, :cv_path, NOW())";

                $stmt = $pdo->prepare($sql);

                if ($stmt->execute($params)) {
                    $newId = (int)$pdo->lastInsertId();

                    if (isset($user['id'])) {
                        Auth::log($user['id'], "Added applicant: " . $params[':full_name'] . ($cvPath ? ' (CV attached)' : ''), 'Applicants');
                    }

                    require_once __DIR__ . '/classes/MatchingEngine.php';
                    $matchCount = MatchingEngine::runMatchForApplicant($newId);

                    $msg = "Applicant registered successfully" . ($cvPath ? " with CV." : ".");
                    if ($matchCount > 0) {
                        $msg .= " Found {$matchCount} job match(es) — notification emails dispatched.";
                    } else {
                        $msg .= " No high-score matches found at the moment.";
                    }
                }
            } catch (Exception $e) {
                // If DB insert fails after a successful upload, remove the orphaned file
                if ($cvPath && file_exists(__DIR__ . '/' . $cvPath)) {
                    unlink(__DIR__ . '/' . $cvPath);
                }
                $msg     = "Error adding applicant: " . $e->getMessage();
                $msgType = 'danger';
            }
        } else {
            $msg     = "Please fill in the required fields (Name and Education Level).";
            $msgType = 'danger';
        }
    }
}

/* ── UPDATE EMPLOYED STATUS ─────────────────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle_employed') {
    $aid = (int)$_POST['applicant_id'];
    $pdo->prepare("UPDATE applicants SET is_employed = 1 - is_employed WHERE id=:id")->execute([':id' => $aid]);
    Auth::log($user['id'], "Toggled employment status for applicant ID {$aid}", 'Applicants Registry');
    $msg = 'Employment status updated.';
}

/* ── DELETE ─────────────────────────────────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $aid = (int)$_POST['applicant_id'];

    // Delete the CV file from disk before removing the DB row
    $row = $pdo->prepare("SELECT cv_path FROM applicants WHERE id=:id");
    $row->execute([':id' => $aid]);
    $existing = $row->fetchColumn();
    if ($existing && file_exists(__DIR__ . '/' . $existing)) {
        unlink(__DIR__ . '/' . $existing);
    }

    $pdo->prepare("DELETE FROM applicants WHERE id=:id")->execute([':id' => $aid]);
    Auth::log($user['id'], "Deleted applicant ID {$aid}", 'Applicants Registry');
    $msg = 'Applicant record removed.';
}

/* ── FETCH ──────────────────────────────────────────────────────── */
$search = trim($_GET['q']       ?? '');
$eduF   = trim($_GET['edu']     ?? '');
$empF   =      $_GET['employed'] ?? '';

$where  = 'WHERE 1=1';
$params = [];
if ($search) {
    $where .= ' AND (full_name LIKE :q OR email LIKE :q2 OR skills LIKE :q3)';
    $params[':q'] = $params[':q2'] = $params[':q3'] = "%{$search}%";
}
if ($eduF)       { $where .= ' AND education_level = :edu'; $params[':edu'] = $eduF; }
if ($empF !== '') { $where .= ' AND is_employed = :emp';    $params[':emp'] = (int)$empF; }

$stmt = $pdo->prepare("SELECT * FROM applicants {$where} ORDER BY registered_at DESC");
$stmt->execute($params);
$applicants = $stmt->fetchAll();

$stats = [
    'total'    => $pdo->query("SELECT COUNT(*) FROM applicants")->fetchColumn(),
    'employed' => $pdo->query("SELECT COUNT(*) FROM applicants WHERE is_employed=1")->fetchColumn(),
    'seeking'  => $pdo->query("SELECT COUNT(*) FROM applicants WHERE is_employed=0")->fetchColumn(),
    'matched'  => $pdo->query("SELECT COUNT(DISTINCT applicant_id) FROM referrals_matching")->fetchColumn(),
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width,initial-scale=1.0"/>
<title>Applicants Registry — PESO Balayan</title>
<link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@700;800&family=Barlow:wght@400;500;600&display=swap" rel="stylesheet"/>
<link rel="stylesheet" href="assets/style.css"/>
<style>
.modal-overlay{display:none;position:fixed;inset:0;background:rgba(13,27,62,.55);z-index:999;align-items:center;justify-content:center;}
.modal-overlay.open{display:flex;}
.modal{background:#fff;border-radius:12px;width:100%;max-width:580px;max-height:92vh;overflow-y:auto;box-shadow:0 20px 60px rgba(13,27,62,.25);animation:fadeUp .25s ease;}
.modal-head{padding:1.1rem 1.4rem;border-bottom:1px solid var(--border-light);display:flex;align-items:center;justify-content:space-between;}
.modal-title{font-family:'Barlow Condensed',sans-serif;font-size:1.15rem;font-weight:800;color:var(--navy);}
.modal-close{background:none;border:none;font-size:1.3rem;color:var(--text-muted);cursor:pointer;}
.modal-body{padding:1.3rem 1.4rem;}
.skill-pill{display:inline-block;background:rgba(26,58,143,.08);color:var(--royal);font-size:.7rem;font-weight:600;padding:.15rem .5rem;border-radius:10px;margin:.1rem;}

/* CV upload drop zone */
.cv-upload-zone {
    border: 2px dashed var(--border);
    border-radius: var(--radius-sm);
    padding: 1.2rem;
    text-align: center;
    cursor: pointer;
    transition: border-color .2s, background .2s;
    background: var(--off-white);
}
.cv-upload-zone:hover, .cv-upload-zone.dragover {
    border-color: var(--royal-light);
    background: rgba(35,80,192,.04);
}
.cv-upload-zone input[type="file"] { display: none; }
.cv-upload-label {
    font-size: .82rem;
    color: var(--text-muted);
    cursor: pointer;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: .4rem;
}
.cv-upload-label strong { color: var(--royal); font-size: .88rem; }
.cv-filename {
    margin-top: .5rem;
    font-size: .8rem;
    font-weight: 600;
    color: var(--success);
    display: none;
}
.cv-link {
    display: inline-flex;
    align-items: center;
    gap: .3rem;
    font-size: .75rem;
    color: var(--royal);
    font-weight: 600;
    text-decoration: underline;
}
@keyframes fadeUp{from{opacity:0;transform:translateY(12px)}to{opacity:1;transform:translateY(0)}}
</style>
</head>
<body>
<div class="layout">
<?php include 'partials/sidebar.php'; ?>
<div class="main-wrap">

  <header class="topbar">
    <div class="topbar-left">
      <h1>Applicants Registry</h1>
      <div class="breadcrumb">National Skills Registry Program (NSRP) — Balayan</div>
    </div>
    <div class="topbar-right">
      <button class="btn btn-primary" onclick="document.getElementById('addModal').classList.add('open')">+ Register Applicant</button>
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
        <div class="stat-icon blue">
          <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
        </div>
        <div><div class="stat-value"><?= $stats['total'] ?></div><div class="stat-label">Total Registered</div></div>
      </div>
      <div class="stat-card">
        <div class="stat-icon green">
          <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2"/></svg>
        </div>
        <div><div class="stat-value"><?= $stats['employed'] ?></div><div class="stat-label">Employed</div></div>
      </div>
      <div class="stat-card">
        <div class="stat-icon gold">
          <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        </div>
        <div><div class="stat-value"><?= $stats['seeking'] ?></div><div class="stat-label">Seeking Jobs</div></div>
      </div>
      <div class="stat-card">
        <div class="stat-icon blue">
          <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
        </div>
        <div><div class="stat-value"><?= $stats['matched'] ?></div><div class="stat-label">With Matches</div></div>
      </div>
    </div>

    <!-- Search/Filter Bar -->
    <form method="GET" style="display:flex;gap:.6rem;flex-wrap:wrap;margin-bottom:1.2rem;align-items:center;">
      <input type="text" name="q" class="form-control" placeholder="Search name, email, or skills…" value="<?= htmlspecialchars($search) ?>" style="flex:1;min-width:200px;padding:.55rem 1rem;"/>
      <select name="edu" class="form-control" style="width:180px;padding:.55rem .9rem;">
        <option value="">All Education Levels</option>
        <?php foreach ($eduLevels as $e): ?>
          <option value="<?= $e ?>" <?= $eduF===$e ? 'selected' : '' ?>><?= $e ?></option>
        <?php endforeach; ?>
      </select>
      <select name="employed" class="form-control" style="width:150px;padding:.55rem .9rem;">
        <option value="">All Status</option>
        <option value="0" <?= $empF==='0' ? 'selected' : '' ?>>Seeking Employment</option>
        <option value="1" <?= $empF==='1' ? 'selected' : '' ?>>Currently Employed</option>
      </select>
      <button type="submit" class="btn btn-primary">Search</button>
      <a href="applicants.php" class="btn btn-outline">Reset</a>
    </form>

    <!-- Table -->
    <div class="card">
      <div class="card-header">
        <div class="card-title">Registered Applicants — NSRP</div>
        <span style="font-size:.82rem;color:var(--text-muted);"><?= count($applicants) ?> record(s)</span>
      </div>
      <div class="card-body">
        <div class="table-wrap">
          <?php if (empty($applicants)): ?>
            <div style="padding:2rem;text-align:center;color:var(--text-muted);">No applicants found matching your filters.</div>
          <?php else: ?>
          <table>
            <thead>
              <tr>
                <th>Applicant</th>
                <th>Contact</th>
                <th>Location</th>
                <th>Education</th>
                <th>Skills</th>
                <th>Exp.</th>
                <th>CV</th>
                <th>Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($applicants as $a): ?>
              <tr>
                <td>
                  <div style="font-weight:600;"><?= htmlspecialchars($a['full_name']) ?></div>
                  <div style="font-size:.74rem;color:var(--text-muted);"><?= $a['course'] ? htmlspecialchars($a['course']) : '—' ?></div>
                </td>
                <td style="font-size:.82rem;">
                  <?= $a['email'] ? htmlspecialchars($a['email']) : '' ?>
                  <?php if ($a['phone']): ?>
                    <br/><span style="color:var(--text-muted);"><?= htmlspecialchars($a['phone']) ?></span>
                  <?php endif; ?>
                </td>
                <td style="font-size:.82rem;color:var(--text-mid);"><?= htmlspecialchars($a['municipality'] ?: $a['address'] ?: '—') ?></td>
                <td><span class="badge badge-info"><?= htmlspecialchars($a['education_level']) ?></span></td>
                <td style="max-width:160px;">
                  <?php foreach (array_slice(array_map('trim', explode(',', $a['skills'] ?? '')), 0, 3) as $sk): ?>
                    <?php if ($sk): ?><span class="skill-pill"><?= htmlspecialchars($sk) ?></span><?php endif; ?>
                  <?php endforeach; ?>
                  <?php $skillCount = count(array_filter(array_map('trim', explode(',', $a['skills'] ?? '')))); ?>
                  <?php if ($skillCount > 3): ?>
                    <span class="skill-pill" style="background:rgba(133,148,184,.15);color:var(--text-muted);">+<?= $skillCount-3 ?></span>
                  <?php endif; ?>
                </td>
                <td style="text-align:center;font-weight:700;"><?= $a['experience_yrs'] ?>yr</td>

                <!-- CV Column -->
                <td style="text-align:center;">
                  <?php if (!empty($a['cv_path'])): ?>
                    <a href="<?= htmlspecialchars($a['cv_path']) ?>" target="_blank" class="cv-link" title="View CV">
                      <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
                      View CV
                    </a>
                  <?php else: ?>
                    <span style="font-size:.74rem;color:var(--text-light);">—</span>
                  <?php endif; ?>
                </td>

                <td>
                  <span class="badge badge-<?= $a['is_employed'] ? 'success' : 'warning' ?>">
                    <?= $a['is_employed'] ? 'Employed' : 'Seeking' ?>
                  </span>
                </td>
                <td>
                  <div style="display:flex;gap:.3rem;flex-wrap:wrap;">
                    <a href="matching.php?applicant_id=<?= $a['id'] ?>" class="btn btn-primary btn-sm">Matches</a>
                    <form method="POST" style="display:inline;">
                      <input type="hidden" name="action" value="toggle_employed"/>
                      <input type="hidden" name="applicant_id" value="<?= $a['id'] ?>"/>
                      <button type="submit" class="btn btn-outline btn-sm">
                        <?= $a['is_employed'] ? 'Set Seeking' : 'Set Employed' ?>
                      </button>
                    </form>
                    <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this applicant record? Their CV file will also be removed.');">
                      <input type="hidden" name="action" value="delete"/>
                      <input type="hidden" name="applicant_id" value="<?= $a['id'] ?>"/>
                      <button type="submit" class="btn btn-danger btn-sm">✕</button>
                    </form>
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

<!-- ── ADD APPLICANT MODAL ── -->
<div class="modal-overlay" id="addModal" onclick="if(event.target===this)this.classList.remove('open')">
  <div class="modal">
    <div class="modal-head">
      <div class="modal-title">Register New Applicant — NSRP</div>
      <button class="modal-close" onclick="document.getElementById('addModal').classList.remove('open')">✕</button>
    </div>
    <div class="modal-body">
      <!--
        IMPORTANT: enctype="multipart/form-data" is required for file uploads.
        Without it, $_FILES will always be empty.
      -->
      <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="action" value="create"/>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Full Name *</label>
            <input type="text" name="full_name" class="form-control" placeholder="Juan dela Cruz" required/>
          </div>
          <div class="form-group">
            <label class="form-label">Email Address</label>
            <input type="email" name="email" class="form-control" placeholder="juan@email.com"/>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Phone Number</label>
            <input type="tel" name="phone" class="form-control" placeholder="09XXXXXXXXX"/>
          </div>
          <div class="form-group">
            <label class="form-label">Municipality</label>
            <input type="text" name="municipality" class="form-control" placeholder="Balayan, Batangas"/>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">Full Address</label>
          <input type="text" name="address" class="form-control" placeholder="Brgy., Municipality, Province"/>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Education Level *</label>
            <select name="education_level" class="form-control" required>
              <option value="">— Select —</option>
              <?php foreach ($eduLevels as $e): ?>
                <option value="<?= $e ?>"><?= $e ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Course / Program</label>
            <input type="text" name="course" class="form-control" placeholder="e.g. BS Nursing"/>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">Skills <small style="color:var(--text-muted);font-weight:400;">(comma-separated)</small></label>
          <textarea name="skills" class="form-control" rows="2" placeholder="e.g. Nursing, First Aid, Patient Care"></textarea>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Years of Experience</label>
            <input type="number" name="experience_yrs" class="form-control" value="0" min="0"/>
          </div>
          <div class="form-group" style="display:flex;align-items:flex-end;padding-bottom:.3rem;">
            <label style="display:flex;align-items:center;gap:.5rem;cursor:pointer;font-size:.84rem;font-weight:500;color:var(--text-mid);">
              <input type="checkbox" name="is_employed" style="width:16px;height:16px;cursor:pointer;"/>
              Currently Employed
            </label>
          </div>
        </div>

        <!-- CV Upload Field -->
        <div class="form-group">
          <label class="form-label">
            CV / Resume
            <small style="color:var(--text-muted);font-weight:400;text-transform:none;letter-spacing:0;">
              — PDF or DOCX, max 5 MB (optional)
            </small>
          </label>
          <div class="cv-upload-zone" id="cvDropZone" onclick="document.getElementById('cv_file').click()">
            <input type="file" id="cv_file" name="cv_file" accept=".pdf,.doc,.docx"/>
            <label class="cv-upload-label" for="cv_file">
              <svg width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" style="color:var(--text-muted);">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                <polyline points="17 8 12 3 7 8"/>
                <line x1="12" y1="3" x2="12" y2="15"/>
              </svg>
              <strong>Click to upload CV</strong>
              <span>or drag and drop here</span>
              <span style="font-size:.73rem;">PDF or DOCX only · 5 MB max</span>
            </label>
            <div class="cv-filename" id="cvFilename"></div>
          </div>
        </div>

        <button type="submit" class="btn btn-primary" style="width:100%;padding:.82rem;font-size:.95rem;margin-top:.5rem;">
          Register Applicant
        </button>
      </form>
    </div>
  </div>
</div>

<script>
// ── Show selected filename in the drop zone ────────────────────────
document.getElementById('cv_file').addEventListener('change', function () {
    const label = document.getElementById('cvFilename');
    if (this.files.length > 0) {
        label.textContent = '✓ Selected: ' + this.files[0].name;
        label.style.display = 'block';
        document.getElementById('cvDropZone').style.borderColor = 'var(--success)';
    } else {
        label.style.display = 'none';
        document.getElementById('cvDropZone').style.borderColor = '';
    }
});

// ── Drag-and-drop visual feedback ─────────────────────────────────
const zone = document.getElementById('cvDropZone');
zone.addEventListener('dragover', e => { e.preventDefault(); zone.classList.add('dragover'); });
zone.addEventListener('dragleave', () => zone.classList.remove('dragover'));
zone.addEventListener('drop', e => {
    e.preventDefault();
    zone.classList.remove('dragover');
    const input = document.getElementById('cv_file');
    // Manually assign files from the drop event to the input
    if (e.dataTransfer.files.length > 0) {
        // DataTransfer trick to assign dropped files to the input
        const dt = new DataTransfer();
        dt.items.add(e.dataTransfer.files[0]);
        input.files = dt.files;
        input.dispatchEvent(new Event('change'));
    }
});
</script>
</body>
</html>