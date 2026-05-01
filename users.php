<?php
session_start();
require_once 'config/database.php';
require_once 'classes/Auth.php';

Auth::requireRole('super_admin');
$activePage = 'users';
$user       = Auth::currentUser();
$pdo        = Database::getConnection();

$msg = ''; $msgType = 'success';

// ── CREATE ───────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create') {
    $name     = trim($_POST['name']     ?? '');
    $email    = trim($_POST['email']    ?? '');
    $rawPass  = $_POST['password']      ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';
    $roleInput = strtolower(trim($_POST['role'] ?? ''));

    $validRoles = ['admin', 'super_admin'];
    $role = in_array($roleInput, $validRoles) ? $roleInput : '';

    $errors = [];
    if (!$name)                              $errors[] = 'Full name is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email address is required.';
    if (!$role)                              $errors[] = 'Please select a role.';
    if (strlen($rawPass) < 8)               $errors[] = 'Password must be at least 8 characters.';
    if ($rawPass !== $confirm)              $errors[] = 'Passwords do not match.';

    if (!$errors) {
        try {
            $check = $pdo->prepare("SELECT id FROM users WHERE email = :e LIMIT 1");
            $check->execute([':e' => $email]);
            if ($check->fetch()) {
                $errors[] = "An account with that email already exists.";
            } else {
                $hash = password_hash($rawPass, PASSWORD_BCRYPT, ['cost' => 12]);
                $stmt = $pdo->prepare(
                    "INSERT INTO users (name, email, password, role, is_active, created_at)
                     VALUES (:n, :e, :p, :r, 1, NOW())"
                );
                $stmt->execute([':n' => $name, ':e' => $email, ':p' => $hash, ':r' => $role]);
                $newId = (int)$pdo->lastInsertId();
                $roleLabel = $role === 'super_admin' ? 'Super Admin' : 'Admin';
                Auth::log($user['id'], "Created {$roleLabel} account: {$email} (ID: {$newId})", 'User Management');
                $msg = "Account for <strong>" . htmlspecialchars($name) . "</strong> ({$roleLabel}) created successfully.";
            }
        } catch (PDOException $e) {
            $errors[] = 'Database error. Please try again.';
            error_log('User create error: ' . $e->getMessage());
        }
    }

    if ($errors) {
        $msg     = implode('<br>', array_map('htmlspecialchars', $errors));
        $msgType = 'danger';
    }
}

// ── RESET PASSWORD ───────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'reset_password') {
    $tid     = (int)($_POST['target_id']       ?? 0);
    $newPass = $_POST['new_password']           ?? '';
    $confirm = $_POST['confirm_new_password']   ?? '';

    if ($tid < 1) {
        $msg = 'Invalid account.'; $msgType = 'danger';
    } elseif (strlen($newPass) < 8) {
        $msg = 'New password must be at least 8 characters.'; $msgType = 'danger';
    } elseif ($newPass !== $confirm) {
        $msg = 'Passwords do not match.'; $msgType = 'danger';
    } else {
        $hash = password_hash($newPass, PASSWORD_BCRYPT, ['cost' => 12]);
        $pdo->prepare("UPDATE users SET password = :p WHERE id = :id")
            ->execute([':p' => $hash, ':id' => $tid]);
        Auth::log($user['id'], "Reset password for user ID {$tid}", 'User Management');
        $msg = 'Password reset successfully.';
    }
}

// ── TOGGLE ACTIVE ────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle') {
    $tid = (int)($_POST['target_id'] ?? 0);
    if ($tid && $tid !== (int)$user['id']) {
        $pdo->prepare("UPDATE users SET is_active = 1 - is_active WHERE id = :id")
            ->execute([':id' => $tid]);
        Auth::log($user['id'], "Toggled active status for user ID {$tid}", 'User Management');
        $msg = 'Account status updated.';
    } else {
        $msg = 'You cannot modify your own account.'; $msgType = 'warning';
    }
}

// ── DELETE ───────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $did = (int)($_POST['target_id'] ?? 0);
    if ($did && $did !== (int)$user['id']) {
        $pdo->prepare("DELETE FROM users WHERE id = :id")->execute([':id' => $did]);
        Auth::log($user['id'], "Deleted user account ID {$did}", 'User Management');
        $msg = 'Account removed from the system.';
    } else {
        $msg = 'You cannot remove your own account.'; $msgType = 'warning';
    }
}

$users = $pdo->query("SELECT * FROM users ORDER BY role DESC, created_at ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width,initial-scale=1.0"/>
<title>User Account Management — PESO Balayan</title>
<link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@700;800&family=Barlow:wght@400;500;600&display=swap" rel="stylesheet"/>
<link rel="stylesheet" href="assets/style.css"/>
<style>
.modal-overlay{display:none;position:fixed;inset:0;background:rgba(13,27,62,.55);z-index:999;align-items:center;justify-content:center;}
.modal-overlay.open{display:flex;}
.modal{background:#fff;border-radius:12px;width:100%;max-width:420px;max-height:90vh;overflow-y:auto;box-shadow:0 20px 60px rgba(13,27,62,.25);animation:fadeUp .22s ease;}
.modal-head{padding:1rem 1.3rem;border-bottom:1px solid var(--border-light);display:flex;align-items:center;justify-content:space-between;}
.modal-title{font-family:'Barlow Condensed',sans-serif;font-size:1.1rem;font-weight:800;color:var(--navy);}
.modal-close{background:none;border:none;font-size:1.2rem;color:var(--text-muted);cursor:pointer;}
.modal-body{padding:1.2rem 1.3rem;}
.pw-wrap{position:relative;}
.pw-wrap input{padding-right:2.8rem;}
.pw-eye{position:absolute;right:.7rem;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--text-muted);font-size:.85rem;padding:.2rem;line-height:1;}
@keyframes fadeUp{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:translateY(0)}}
</style>
</head>
<body>
<div class="layout">
  <?php include 'partials/sidebar.php'; ?>
  <div class="main-wrap">

    <header class="topbar">
      <div class="topbar-left">
        <h1>User Account Management</h1>
        <div class="breadcrumb">Staff Account Creation &amp; Administration — Super Admin</div>
      </div>
      <div class="topbar-right">
        <button class="btn btn-primary"
                onclick="document.getElementById('createModal').classList.add('open')">
          + Create Account
        </button>
        <div class="user-chip">
          <div class="user-avatar"><?= strtoupper(substr($user['name'], 0, 1)) ?></div>
          <div>
            <div class="user-name"><?= htmlspecialchars($user['name']) ?></div>
            <div class="user-role">Super Admin</div>
          </div>
        </div>
        <a href="logout.php" class="btn-logout">Sign Out</a>
      </div>
    </header>

    <main class="page-content">
      <?php if ($msg): ?>
        <div class="alert alert-<?= $msgType ?>"><?= $msg ?></div>
      <?php endif; ?>

      <div class="card">
        <div class="card-header">
          <div class="card-title">Registered Staff Accounts</div>
          <span class="badge badge-info"><?= count($users) ?> account(s)</span>
        </div>
        <div class="card-body">
          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Name</th>
                  <th>Email</th>
                  <th>Role</th>
                  <th>Status</th>
                  <th>Registered</th>
                  <th style="text-align:center;">Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($users as $u): ?>
                <tr <?= !$u['is_active'] ? 'style="opacity:.55"' : '' ?>>
                  <td style="font-weight:600;"><?= htmlspecialchars($u['name']) ?></td>
                  <td style="font-size:.84rem;color:var(--text-mid);"><?= htmlspecialchars($u['email']) ?></td>
                  <td>
                    <span class="badge badge-<?= $u['role']==='super_admin' ? 'danger' : 'info' ?>">
                      <?= $u['role']==='super_admin' ? 'Super Admin' : 'Admin' ?>
                    </span>
                  </td>
                  <td>
                    <span class="badge badge-<?= $u['is_active'] ? 'success' : 'default' ?>">
                      <?= $u['is_active'] ? 'Active' : 'Inactive' ?>
                    </span>
                  </td>
                  <td style="font-size:.78rem;color:var(--text-muted);">
                    <?= date('M j, Y', strtotime($u['created_at'])) ?>
                  </td>
                  <td>
                    <?php if ((int)$u['id'] !== (int)$user['id']): ?>
                      <div style="display:flex;gap:.35rem;justify-content:center;flex-wrap:wrap;">

                        <!-- Reset Password -->
                        <button type="button" class="btn btn-outline btn-sm"
                                onclick="openReset(<?= $u['id'] ?>,'<?= htmlspecialchars($u['name'], ENT_QUOTES) ?>')">
                          Reset PW
                        </button>

                        <!-- Toggle Active -->
                        <form method="POST" style="display:inline;"
                              onsubmit="return confirm('Toggle status for <?= htmlspecialchars($u['name'], ENT_QUOTES) ?>?')">
                          <input type="hidden" name="action" value="toggle"/>
                          <input type="hidden" name="target_id" value="<?= $u['id'] ?>"/>
                          <button type="submit" class="btn btn-outline btn-sm">
                            <?= $u['is_active'] ? 'Deactivate' : 'Activate' ?>
                          </button>
                        </form>

                        <!-- Delete -->
                        <form method="POST" style="display:inline;"
                              onsubmit="return confirm('Permanently delete the account of <?= htmlspecialchars($u['name'], ENT_QUOTES) ?>?')">
                          <input type="hidden" name="action" value="delete"/>
                          <input type="hidden" name="target_id" value="<?= $u['id'] ?>"/>
                          <button type="submit" class="btn btn-danger btn-sm">✕ Delete</button>
                        </form>

                      </div>
                    <?php else: ?>
                      <span style="font-size:.75rem;color:var(--text-muted);font-style:italic;">
                        Current session
                      </span>
                    <?php endif; ?>
                  </td>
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

<!-- ── CREATE ACCOUNT MODAL ── -->
<div class="modal-overlay" id="createModal"
     onclick="if(event.target===this)this.classList.remove('open')">
  <div class="modal">
    <div class="modal-head">
      <div class="modal-title">Create Staff Account</div>
      <button class="modal-close"
              onclick="document.getElementById('createModal').classList.remove('open')">✕</button>
    </div>
    <div class="modal-body">
      <form method="POST">
        <input type="hidden" name="action" value="create"/>

        <div class="form-group">
          <label class="form-label">Full Name *</label>
          <input type="text" name="name" class="form-control"
                 placeholder="e.g. Juan dela Cruz" required/>
        </div>

        <div class="form-group">
          <label class="form-label">Email Address *</label>
          <input type="email" name="email" class="form-control"
                 placeholder="staff@peso-balayan.gov.ph" required/>
        </div>

        <div class="form-group">
          <label class="form-label">Role *</label>
          <select name="role" class="form-control" required>
            <option value="">— Select Role —</option>
            <option value="admin">Admin</option>
            <option value="super_admin">Super Admin</option>
          </select>
        </div>

        <div class="form-group">
          <label class="form-label">Password * <small style="color:var(--text-muted);font-weight:400;">(min. 8 characters)</small></label>
          <div class="pw-wrap">
            <input type="password" name="password" id="c_pw" class="form-control"
                   placeholder="Set a strong password" required minlength="8"/>
            <button type="button" class="pw-eye" onclick="toggleEye('c_pw','c_pw_eye')">
              <span id="c_pw_eye">👁</span>
            </button>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">Confirm Password *</label>
          <div class="pw-wrap">
            <input type="password" name="confirm_password" id="c_pw2" class="form-control"
                   placeholder="Re-enter password" required minlength="8"/>
            <button type="button" class="pw-eye" onclick="toggleEye('c_pw2','c_pw2_eye')">
              <span id="c_pw2_eye">👁</span>
            </button>
          </div>
        </div>

        <button type="submit" class="btn btn-primary"
                style="width:100%;padding:.85rem;margin-top:.3rem;">
          Create Account
        </button>
      </form>
    </div>
  </div>
</div>

<!-- ── RESET PASSWORD MODAL ── -->
<div class="modal-overlay" id="resetModal"
     onclick="if(event.target===this)this.classList.remove('open')">
  <div class="modal">
    <div class="modal-head">
      <div class="modal-title">Reset Password</div>
      <button class="modal-close"
              onclick="document.getElementById('resetModal').classList.remove('open')">✕</button>
    </div>
    <div class="modal-body">
      <p style="margin:0 0 1rem;font-size:.88rem;color:var(--text-mid);">
        Setting new password for: <strong id="reset_name"></strong>
      </p>
      <form method="POST">
        <input type="hidden" name="action" value="reset_password"/>
        <input type="hidden" name="target_id" id="reset_target_id"/>

        <div class="form-group">
          <label class="form-label">New Password * <small style="color:var(--text-muted);font-weight:400;">(min. 8 characters)</small></label>
          <div class="pw-wrap">
            <input type="password" name="new_password" id="r_pw" class="form-control"
                   placeholder="Enter new password" required minlength="8"/>
            <button type="button" class="pw-eye" onclick="toggleEye('r_pw','r_pw_eye')">
              <span id="r_pw_eye">👁</span>
            </button>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">Confirm New Password *</label>
          <div class="pw-wrap">
            <input type="password" name="confirm_new_password" id="r_pw2" class="form-control"
                   placeholder="Re-enter new password" required minlength="8"/>
            <button type="button" class="pw-eye" onclick="toggleEye('r_pw2','r_pw2_eye')">
              <span id="r_pw2_eye">👁</span>
            </button>
          </div>
        </div>

        <div style="display:flex;gap:.6rem;margin-top:.3rem;">
          <button type="submit" class="btn btn-primary" style="flex:1;padding:.82rem;">
            Save Password
          </button>
          <button type="button" class="btn btn-outline" style="padding:.82rem 1.2rem;"
                  onclick="document.getElementById('resetModal').classList.remove('open')">
            Cancel
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function openReset(id, name) {
    document.getElementById('reset_target_id').value = id;
    document.getElementById('reset_name').textContent = name;
    document.getElementById('resetModal').classList.add('open');
}

function toggleEye(inputId, iconId) {
    const inp = document.getElementById(inputId);
    const ico = document.getElementById(iconId);
    if (inp.type === 'password') {
        inp.type = 'text';
        ico.textContent = '🙈';
    } else {
        inp.type = 'password';
        ico.textContent = '👁';
    }
}
</script>
</body>
</html>