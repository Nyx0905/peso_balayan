<?php
session_start();
require_once 'config/database.php';
require_once 'classes/Auth.php';

Auth::requireLogin();
$activePage = 'announcements';
$user       = Auth::currentUser();
$pdo        = Database::getConnection();

$msg = ''; $msgType = 'success';

/* ── CREATE ── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create') {
    $title   = trim($_POST['title']   ?? '');
    $content = trim($_POST['content'] ?? '');
    $pub     = isset($_POST['is_published']) ? 1 : 0;
    if ($title && $content) {
        $pdo->prepare("INSERT INTO announcements (title,content,author_id,is_published) VALUES (:t,:c,:a,:p)")
            ->execute([':t'=>$title,':c'=>$content,':a'=>$user['id'],':p'=>$pub]);
        Auth::log($user['id'], "Created announcement: {$title}", 'Announcements');
        $msg = "Announcement \"{$title}\" posted.";
    } else { $msg='Title and content are required.'; $msgType='error'; }
}

/* ── TOGGLE PUBLISH ── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle') {
    $aid = (int)$_POST['ann_id'];
    $pdo->prepare("UPDATE announcements SET is_published = 1 - is_published WHERE id=:id")->execute([':id'=>$aid]);
    Auth::log($user['id'], "Toggled publish status for announcement ID {$aid}", 'Announcements');
    $msg = 'Announcement status updated.';
}

/* ── DELETE ── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $aid = (int)$_POST['ann_id'];
    $pdo->prepare("DELETE FROM announcements WHERE id=:id")->execute([':id'=>$aid]);
    Auth::log($user['id'], "Deleted announcement ID {$aid}", 'Announcements');
    $msg = 'Announcement removed.';
}

$announcements = $pdo->query("
    SELECT a.*, u.name AS author_name
    FROM announcements a
    LEFT JOIN users u ON u.id = a.author_id
    ORDER BY a.created_at DESC
")->fetchAll();

$stats = [
    'total'     => count($announcements),
    'published' => count(array_filter($announcements, fn($a) => $a['is_published'])),
    'draft'     => count(array_filter($announcements, fn($a) => !$a['is_published'])),
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width,initial-scale=1.0"/>
<title>Announcements — PESO Balayan</title>
<link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@700;800&family=Barlow:wght@400;500;600&display=swap" rel="stylesheet"/>
<link rel="stylesheet" href="assets/style.css"/>
<style>
.ann-card{background:#fff;border:1px solid var(--border-light);border-radius:10px;padding:1.3rem 1.5rem;box-shadow:var(--shadow-card);animation:fadeUp .3s ease both;border-left:4px solid transparent;}
.ann-card.published{border-left-color:var(--success);}
.ann-card.draft{border-left-color:var(--warning);}
.ann-title{font-family:'Barlow Condensed',sans-serif;font-size:1.15rem;font-weight:800;color:var(--navy);margin-bottom:.4rem;}
.ann-body{font-size:.88rem;color:var(--text-mid);line-height:1.65;margin-bottom:.9rem;white-space:pre-line;}
.ann-meta{font-size:.74rem;color:var(--text-muted);}
.ann-actions{display:flex;gap:.5rem;align-items:center;flex-wrap:wrap;margin-top:.8rem;padding-top:.8rem;border-top:1px solid var(--border-light);}
.modal-overlay{display:none;position:fixed;inset:0;background:rgba(13,27,62,.5);z-index:999;align-items:center;justify-content:center;}
.modal-overlay.open{display:flex;}
.modal{background:#fff;border-radius:12px;width:100%;max-width:540px;max-height:90vh;overflow-y:auto;box-shadow:0 20px 60px rgba(13,27,62,.25);animation:fadeUp .25s ease;}
.modal-head{padding:1.1rem 1.4rem;border-bottom:1px solid var(--border-light);display:flex;align-items:center;justify-content:space-between;}
.modal-title{font-family:'Barlow Condensed',sans-serif;font-size:1.15rem;font-weight:800;color:var(--navy);}
.modal-close{background:none;border:none;font-size:1.3rem;color:var(--text-muted);cursor:pointer;}
.modal-body{padding:1.3rem 1.4rem;}
@keyframes fadeUp{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:translateY(0)}}
</style>
</head>
<body>
<div class="layout">
<?php include 'partials/sidebar.php'; ?>
<div class="main-wrap">

  <header class="topbar">
    <div class="topbar-left">
      <h1>Announcements</h1>
      <div class="breadcrumb">Post and Manage Public Notices</div>
    </div>
    <div class="topbar-right">
      <button class="btn btn-primary" onclick="document.getElementById('addModal').classList.add('open')">+ New Announcement</button>
      <div class="user-chip">
        <div class="user-avatar"><?= strtoupper(substr($user['name'],0,1)) ?></div>
        <div><div class="user-name"><?= htmlspecialchars($user['name']) ?></div>
        <div class="user-role"><?= Auth::isSuperAdmin()?'Super Admin':'Admin' ?></div></div>
      </div>
      <a href="logout.php" class="btn-logout">Sign Out</a>
    </div>
  </header>

  <main class="page-content">
    <?php if ($msg): ?><div class="alert alert-<?= $msgType ?>"><?= htmlspecialchars($msg) ?></div><?php endif; ?>

    <!-- Stats -->
    <div class="stats-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:1.5rem;">
      <div class="stat-card"><div class="stat-icon blue"><svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg></div><div><div class="stat-value"><?= $stats['total'] ?></div><div class="stat-label">Total</div></div></div>
      <div class="stat-card"><div class="stat-icon green"><svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg></div><div><div class="stat-value"><?= $stats['published'] ?></div><div class="stat-label">Published</div></div></div>
      <div class="stat-card"><div class="stat-icon gold"><svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg></div><div><div class="stat-value"><?= $stats['draft'] ?></div><div class="stat-label">Drafts</div></div></div>
    </div>

    <?php if (empty($announcements)): ?>
      <div style="text-align:center;padding:3rem;background:#fff;border-radius:10px;border:1px solid var(--border-light);color:var(--text-muted);">No announcements yet. Click <strong>New Announcement</strong> to post one.</div>
    <?php else: ?>
    <div style="display:flex;flex-direction:column;gap:1rem;">
      <?php foreach ($announcements as $i => $a): ?>
      <div class="ann-card <?= $a['is_published']?'published':'draft' ?>" style="animation-delay:<?= $i*.04 ?>s;">
        <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:1rem;flex-wrap:wrap;">
          <div style="flex:1;">
            <div class="ann-title"><?= htmlspecialchars($a['title']) ?></div>
            <div class="ann-body"><?= htmlspecialchars(strlen($a['content'])>280 ? substr($a['content'],0,280).'…' : $a['content']) ?></div>
          </div>
          <span class="badge badge-<?= $a['is_published']?'success':'warning' ?>" style="flex-shrink:0;">
            <?= $a['is_published']?'Published':'Draft' ?>
          </span>
        </div>
        <div class="ann-actions">
          <div class="ann-meta" style="flex:1;">
            📝 <?= htmlspecialchars($a['author_name'] ?? 'System') ?> &nbsp;·&nbsp;
            📅 <?= date('F j, Y g:i A', strtotime($a['created_at'])) ?>
          </div>
          <form method="POST" style="display:inline;">
            <input type="hidden" name="action" value="toggle"/>
            <input type="hidden" name="ann_id" value="<?= $a['id'] ?>"/>
            <button type="submit" class="btn btn-outline btn-sm">
              <?= $a['is_published']?'Unpublish':'Publish' ?>
            </button>
          </form>
          <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this announcement?');">
            <input type="hidden" name="action" value="delete"/>
            <input type="hidden" name="ann_id" value="<?= $a['id'] ?>"/>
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

<!-- ADD MODAL -->
<div class="modal-overlay" id="addModal" onclick="if(event.target===this)this.classList.remove('open')">
  <div class="modal">
    <div class="modal-head">
      <div class="modal-title">New Announcement</div>
      <button class="modal-close" onclick="document.getElementById('addModal').classList.remove('open')">✕</button>
    </div>
    <div class="modal-body">
      <form method="POST">
        <input type="hidden" name="action" value="create"/>
        <div class="form-group">
          <label class="form-label">Title *</label>
          <input type="text" name="title" class="form-control" placeholder="e.g. Job Fair 2025 — Balayan" required/>
        </div>
        <div class="form-group">
          <label class="form-label">Content *</label>
          <textarea name="content" class="form-control" rows="6" placeholder="Write the announcement content here…" required style="resize:vertical;"></textarea>
        </div>
        <div class="form-group" style="display:flex;align-items:center;gap:.6rem;">
          <input type="checkbox" name="is_published" id="pub_cb" value="1" checked style="width:16px;height:16px;cursor:pointer;"/>
          <label for="pub_cb" style="font-size:.85rem;font-weight:500;color:var(--text-mid);cursor:pointer;">Publish immediately</label>
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%;padding:.82rem;font-size:.95rem;margin-top:.4rem;">Post Announcement</button>
      </form>
    </div>
  </div>
</div>
</body>
</html>
