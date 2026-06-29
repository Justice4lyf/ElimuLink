<?php
require_once __DIR__ . '/php/functions.php';
require_role('admin');
$__page = 'Admin Dashboard';

$user  = current_user();
$admin = fetch_one('SELECT * FROM admins WHERE id = ?', 'i', [$user['id']]);

/* ===================================================================
   POST handlers
   =================================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    /* ---- Add school ---- */
    if ($action === 'add_school') {
        $name   = trim($_POST['name'] ?? '');
        $region = trim($_POST['region'] ?? '');
        $email  = trim($_POST['email'] ?? '');
        $phone  = trim($_POST['phone'] ?? '');
        $pass   = $_POST['password'] ?: 'demo123';
        if ($name && $region && $email) {
            $exists = fetch_one('SELECT id FROM schools WHERE email=?', 's', [$email]);
            if ($exists) {
                flash('err', 'A school with that email already exists.');
            } else {
                prepare_exec('INSERT INTO schools (name,region,phone,email,password) VALUES (?,?,?,?,?)',
                    'sssss', [$name, $region, $phone, $email, hash_password($pass)]);
                log_activity('admin', $admin['name'], "Registered school: $name");
                flash('ok', "School '$name' added. Login: $email / $pass (simulated notice).");
            }
        } else flash('err', 'Name, region and email are required.');
        redirect('admin_dashboard.php#schools');
    }

    /* ---- Edit school ---- */
    if ($action === 'edit_school') {
        $id     = (int)($_POST['id'] ?? 0);
        $name   = trim($_POST['name'] ?? '');
        $region = trim($_POST['region'] ?? '');
        $phone  = trim($_POST['phone'] ?? '');
        if ($id && $name) {
            prepare_exec('UPDATE schools SET name=?,region=?,phone=? WHERE id=?',
                'sssi', [$name, $region, $phone, $id]);
            log_activity('admin', $admin['name'], "Edited school #$id");
            flash('ok', 'School updated.');
        }
        redirect('admin_dashboard.php#schools');
    }

    /* ---- Remove school ---- */
    if ($action === 'delete_school') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id) {
            prepare_exec('DELETE FROM schools WHERE id=?', 'i', [$id]);
            log_activity('admin', $admin['name'], "Removed school #$id");
            flash('ok', 'School removed.');
        }
        redirect('admin_dashboard.php#schools');
    }

    /* ---- System-wide news ---- */
    if ($action === 'add_news') {
        $title = trim($_POST['title'] ?? '');
        $body  = trim($_POST['body'] ?? '');
        if ($title && $body) {
            prepare_exec('INSERT INTO news (school_id,title,body,type) VALUES (NULL,?,?,"news")', 'ss', [$title, $body]);
            log_activity('admin', $admin['name'], "Posted system news: $title");
            flash('ok', 'System-wide news posted.');
        } else flash('err', 'Title and body required.');
        redirect('admin_dashboard.php#news');
    }

    /* ---- Profile photo ---- */
    if ($action === 'upload_photo') {
        $file = handle_profile_upload('profile_image', 'admin' . $user['id']);
        if ($file) {
            prepare_exec('UPDATE admins SET profile_image=? WHERE id=?', 'si', [$file, $user['id']]);
            $_SESSION['image'] = $file;
            flash('ok', 'Profile picture updated.');
        } else flash('err', 'Upload failed. Use JPG/PNG/GIF under 3MB.');
        redirect('admin_dashboard.php#profile');
    }
}

/* ===================================================================
   Data
   =================================================================== */
$editId = (int)($_GET['edit'] ?? 0);

$totSchools  = (int)(fetch_one('SELECT COUNT(*) c FROM schools')['c'] ?? 0);
$totStudents = (int)(fetch_one('SELECT COUNT(*) c FROM students')['c'] ?? 0);
$totParents  = (int)(fetch_one('SELECT COUNT(*) c FROM parents')['c'] ?? 0);
$totTeachers = 156; // demo figure

$schools = fetch_all('SELECT s.*, (SELECT COUNT(*) FROM students st WHERE st.school_id=s.id) students FROM schools s ORDER BY s.name');
$parents = fetch_all('SELECT * FROM parents ORDER BY name');
$studentsAll = fetch_all(
    'SELECT st.*, sc.name school FROM students st JOIN schools sc ON sc.id=st.school_id ORDER BY sc.name, st.name');
$logs = fetch_all('SELECT * FROM activity_logs ORDER BY created_at DESC, id DESC LIMIT 20');
$sysNews = fetch_all('SELECT * FROM news WHERE school_id IS NULL ORDER BY created_at DESC');

// Top schools by student count (chart)
$topRows = fetch_all(
    'SELECT s.name, COUNT(st.id) c FROM schools s LEFT JOIN students st ON st.school_id=s.id
     GROUP BY s.id ORDER BY c DESC LIMIT 6');
$topLabels = array_map(fn($r)=>$r['name'], $topRows);
$topValues = array_map(fn($r)=>(int)$r['c'], $topRows);
$topMax = $topValues ? max(max($topValues), 1) : 1;

$__layout = 'dash';
include __DIR__ . '/php/header.php';
?>
<div class="dash">
    <aside class="dash-sidebar">
        <a class="side-brand" href="index.php">
            <img src="assets/images/logo_dark.png" alt="ElimuLink">
            <span>Elimu<span class="brand-accent">Link</span></span>
        </a>
        <a href="#overview" data-tab="overview" class="active"><span class="side-icon">📊</span> Dashboard</a>
        <a href="#schools"  data-tab="schools"><span class="side-icon">🏫</span> Schools</a>
        <a href="#parents"  data-tab="parents"><span class="side-icon">👪</span> Parents</a>
        <a href="#students" data-tab="students"><span class="side-icon">👨‍🎓</span> Students</a>
        <a href="#news"     data-tab="news"><span class="side-icon">📣</span> System News</a>
        <a href="#logs"     data-tab="logs"><span class="side-icon">🧾</span> Activity Logs</a>
        <a href="#profile"  data-tab="profile"><span class="side-icon">👤</span> Profile</a>
        <a href="logout.php"><span class="side-icon">🚪</span> Logout</a>
    </aside>

    <div class="dash-main">
        <div class="dash-head">
            <div>
                <h1>Admin Dashboard</h1>
                <p class="muted">Overview of system activities.</p>
            </div>
            <div class="dash-tools">
                <?php include __DIR__ . '/php/dash_topbar.php'; ?>
            </div>
        </div>

        <?php if ($m = flash('ok')): ?><div class="alert alert-success"><?= e($m) ?></div><?php endif; ?>
        <?php if ($m = flash('err')): ?><div class="alert alert-error" data-auto><?= e($m) ?></div><?php endif; ?>

        <!-- ===================== TAB: Dashboard / Overview ===================== -->
        <section class="tab-panel active" data-tab="overview">
            <div class="grid grid-4">
                <div class="card stat-card"><div class="stat-num"><?= $totSchools ?></div><div class="stat-label">Schools</div></div>
                <div class="card stat-card"><div class="stat-num blue"><?= $totStudents ?></div><div class="stat-label">Students</div></div>
                <div class="card stat-card"><div class="stat-num green"><?= $totParents ?></div><div class="stat-label">Parents</div></div>
                <div class="card stat-card"><div class="stat-num amber"><?= $totTeachers ?></div><div class="stat-label">Teachers</div></div>
            </div>
            <div class="card mt-3">
                <h2>Top Schools by Students</h2>
                <?php if ($topValues): ?>
                    <?= render_bar_chart($topLabels, $topValues, $topMax) ?>
                <?php else: ?><p class="muted">No data.</p><?php endif; ?>
            </div>
        </section>

        <!-- ===================== TAB: Schools ===================== -->
        <section class="tab-panel" data-tab="schools">
            <div class="grid grid-2">
                <div class="card">
                    <h2>Add School</h2>
                    <form method="post">
                        <input type="hidden" name="action" value="add_school">
                        <div class="form-group"><label>School Name</label><input name="name" required></div>
                        <div class="form-row">
                            <div class="form-group"><label>Region</label><input name="region" required></div>
                            <div class="form-group"><label>Phone</label><input name="phone"></div>
                        </div>
                        <div class="form-row">
                            <div class="form-group"><label>Login Email</label><input name="email" type="email" required></div>
                            <div class="form-group"><label>Password</label><input name="password" placeholder="default: demo123"></div>
                        </div>
                        <button class="btn" type="submit">Add School</button>
                    </form>
                </div>

                <div class="card">
                    <h2>Schools (<?= $totSchools ?>)</h2>
                    <div class="table-wrap">
                        <table class="data">
                            <thead><tr><th>Name</th><th>Region</th><th>Students</th><th>Actions</th></tr></thead>
                            <tbody>
                            <?php foreach ($schools as $s): ?>
                                <?php if ($editId === (int)$s['id']): ?>
                                <tr><td colspan="4">
                                    <form method="post" style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:flex-end;">
                                        <input type="hidden" name="action" value="edit_school">
                                        <input type="hidden" name="id" value="<?= $s['id'] ?>">
                                        <div class="form-group" style="margin:0;"><label>Name</label><input name="name" value="<?= e($s['name']) ?>" required></div>
                                        <div class="form-group" style="margin:0;"><label>Region</label><input name="region" value="<?= e($s['region']) ?>"></div>
                                        <div class="form-group" style="margin:0;"><label>Phone</label><input name="phone" value="<?= e($s['phone']) ?>"></div>
                                        <button class="btn btn-sm" type="submit">Save</button>
                                        <a class="btn btn-sm btn-outline" href="admin_dashboard.php#schools">Cancel</a>
                                    </form>
                                </td></tr>
                                <?php else: ?>
                                <tr>
                                    <td><?= e($s['name']) ?></td>
                                    <td class="muted"><?= e($s['region']) ?></td>
                                    <td><span class="badge badge-purple"><?= (int)$s['students'] ?></span></td>
                                    <td style="white-space:nowrap;">
                                        <a class="btn btn-sm btn-outline" href="admin_dashboard.php?edit=<?= $s['id'] ?>#schools">Edit</a>
                                        <form method="post" style="display:inline;">
                                            <input type="hidden" name="action" value="delete_school">
                                            <input type="hidden" name="id" value="<?= $s['id'] ?>">
                                            <button class="btn btn-sm btn-danger" type="submit"
                                                data-confirm="Remove <?= e($s['name']) ?> and all its data?">Remove</button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endif; ?>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>

        <!-- ===================== TAB: Parents ===================== -->
        <section class="tab-panel" data-tab="parents">
            <div class="card">
                <h2>All Parents (<?= count($parents) ?>)</h2>
                <div class="table-wrap">
                    <table class="data">
                        <thead><tr><th>Name</th><th>Email</th><th>Phone</th></tr></thead>
                        <tbody>
                        <?php if (!$parents): ?><tr><td colspan="3" class="muted">No parents.</td></tr><?php endif; ?>
                        <?php foreach ($parents as $p): ?>
                            <tr><td><?= e($p['name']) ?></td><td class="muted"><?= e($p['email']) ?></td><td class="muted"><?= e($p['phone']) ?></td></tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- ===================== TAB: Students ===================== -->
        <section class="tab-panel" data-tab="students">
            <div class="card">
                <h2>All Students (<?= count($studentsAll) ?>)</h2>
                <div class="table-wrap">
                    <table class="data">
                        <thead><tr><th>Name</th><th>Class</th><th>School</th></tr></thead>
                        <tbody>
                        <?php if (!$studentsAll): ?><tr><td colspan="3" class="muted">No students.</td></tr><?php endif; ?>
                        <?php foreach ($studentsAll as $st): ?>
                            <tr><td><?= e($st['name']) ?></td><td><span class="badge badge-purple"><?= e($st['class']) ?></span></td><td class="muted"><?= e($st['school']) ?></td></tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- ===================== TAB: System News ===================== -->
        <section class="tab-panel" data-tab="news">
            <div class="grid grid-2">
                <div class="card">
                    <h2>Post System-wide News</h2>
                    <form method="post">
                        <input type="hidden" name="action" value="add_news">
                        <div class="form-group"><label>Title</label><input name="title" required></div>
                        <div class="form-group"><label>Body</label><textarea name="body" required></textarea></div>
                        <button class="btn" type="submit">Publish</button>
                    </form>
                </div>
                <div class="card">
                    <h2>Published System News</h2>
                    <?php if (!$sysNews): ?><p class="muted">No system news.</p><?php endif; ?>
                    <?php foreach ($sysNews as $n): ?>
                        <div class="news-item">
                            <h4 class="mb-0"><?= e($n['title']) ?></h4>
                            <p class="mb-0 muted"><?= e($n['body']) ?></p>
                            <span class="muted"><?= e(date('d M Y', strtotime($n['created_at']))) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- ===================== TAB: Activity Logs ===================== -->
        <section class="tab-panel" data-tab="logs">
            <div class="card">
                <h2>Recent Activity Logs</h2>
                <div class="table-wrap">
                    <table class="data">
                        <thead><tr><th>When</th><th>Actor</th><th>Action</th></tr></thead>
                        <tbody>
                        <?php if (!$logs): ?><tr><td colspan="3" class="muted">No activity yet.</td></tr><?php endif; ?>
                        <?php foreach ($logs as $l): ?>
                            <tr>
                                <td class="muted"><?= e(date('d M Y H:i', strtotime($l['created_at']))) ?></td>
                                <td><span class="badge badge-purple"><?= e($l['actor_type']) ?></span> <?= e($l['actor_name']) ?></td>
                                <td><?= e($l['action']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- ===================== TAB: Profile ===================== -->
        <section class="tab-panel" data-tab="profile">
            <div class="card">
                <h2>Admin Profile</h2>
                <div class="profile-flex mt-2">
                    <img class="profile-pic" src="<?= e(profile_image_url($admin['profile_image'])) ?>" alt="Profile"
                         onerror="this.src='assets/images/avatar-placeholder.png'">
                    <div>
                        <h3 class="mb-0"><?= e($admin['name']) ?></h3>
                        <p class="muted">✉️ <?= e($admin['email']) ?></p>
                        <form method="post" enctype="multipart/form-data" style="display:flex;gap:.6rem;align-items:center;flex-wrap:wrap;">
                            <input type="hidden" name="action" value="upload_photo">
                            <input type="file" name="profile_image" accept="image/*" required style="max-width:260px;">
                            <button class="btn btn-sm" type="submit">Upload Picture</button>
                        </form>
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>
<?php include __DIR__ . '/php/footer.php'; ?>
