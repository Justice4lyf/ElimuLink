<?php
require_once __DIR__ . '/php/functions.php';
require_role('parent');
$__page = 'Parent Dashboard';

$user   = current_user();
$parent = fetch_one('SELECT * FROM parents WHERE id = ?', 'i', [$user['id']]);

/* ---- Profile picture upload ---- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'upload_photo') {
    $file = handle_profile_upload('profile_image', 'parent' . $user['id']);
    if ($file) {
        prepare_exec('UPDATE parents SET profile_image=? WHERE id=?', 'si', [$file, $user['id']]);
        $_SESSION['image'] = $file;
        flash('ok', 'Profile picture updated.');
    } else {
        flash('err', 'Upload failed. Use JPG/PNG/GIF under 3MB.');
    }
    redirect('parent_dashboard.php#profile');
}

$children = children_of_parent($user['id']);

/* ---- Selected child ---- */
$childId = (int)($_GET['child'] ?? ($children[0]['id'] ?? 0));
$child = null;
foreach ($children as $c) { if ($c['id'] == $childId) $child = $c; }
if (!$child && $children) { $child = $children[0]; $childId = $child['id']; }

$grades = $attendance = $behavior = [];
$attPct = 0; $beh = ['good_pct'=>0,'avg'=>0,'label'=>'No data','total'=>0];
$chartLabels = []; $chartValues = [];

if ($child) {
    $grades = fetch_all('SELECT * FROM grades WHERE student_id=? ORDER BY id', 'i', [$childId]);
    $attendance = fetch_all('SELECT * FROM attendance WHERE student_id=? ORDER BY date DESC', 'i', [$childId]);
    $behavior = fetch_all('SELECT * FROM behavior WHERE student_id=? ORDER BY date DESC', 'i', [$childId]);
    $attPct = attendance_percentage($childId);
    $beh = behavior_summary($childId);
    foreach ($grades as $g) {
        $chartLabels[] = $g['subject'];
        $chartValues[] = $g['max_marks'] > 0 ? round($g['score'] / $g['max_marks'] * 100) : 0;
    }
    // News for the child's school + system-wide
    $news = fetch_all(
        'SELECT * FROM news WHERE (school_id=? OR school_id IS NULL) AND type="news" ORDER BY created_at DESC LIMIT 6',
        'i', [$child['school_id']]
    );
    $events = fetch_all(
        'SELECT * FROM news WHERE school_id=? AND type="event" ORDER BY event_date ASC LIMIT 6',
        'i', [$child['school_id']]
    );
    $avgScore = $chartValues ? round(array_sum($chartValues) / count($chartValues)) : 0;
} else {
    $news = $events = [];
    $avgScore = 0;
}

$__layout = 'dash';
include __DIR__ . '/php/header.php';
?>
<?php
$noChildMsg = '<div class="card text-center"><h3>No children linked yet</h3>'
            . '<p class="muted">When your child\'s school registers them under your name, they\'ll appear here.</p></div>';
?>
<div class="dash">
    <!-- Sidebar -->
    <aside class="dash-sidebar">
        <a class="side-brand" href="index.php">
            <img src="assets/images/logo_dark.png" alt="ElimuLink">
            <span>Elimu<span class="brand-accent">Link</span></span>
        </a>
        <a href="#overview"   data-tab="overview"   class="active"><span class="side-icon">📊</span> Dashboard</a>
        <a href="#results"    data-tab="results"><span class="side-icon">🏆</span> Exam Results</a>
        <a href="#attendance" data-tab="attendance"><span class="side-icon">📅</span> Attendance</a>
        <a href="#behavior"   data-tab="behavior"><span class="side-icon">🙂</span> Behavior</a>
        <a href="#news"       data-tab="news"><span class="side-icon">📣</span> News &amp; Events</a>
        <a href="#profile"    data-tab="profile"><span class="side-icon">👤</span> Profile</a>
        <a href="logout.php"><span class="side-icon">🚪</span> Logout</a>
    </aside>

    <!-- Main -->
    <div class="dash-main">
        <div class="dash-head">
            <div>
                <h1>Welcome back, <?= e($parent['name']) ?>! 👋</h1>
                <p class="muted">Here's an overview of your child's progress.</p>
            </div>
            <div class="dash-tools">
                <?php if (count($children) > 0): ?>
                <form method="get" style="min-width:200px;display:flex;gap:.5rem;align-items:flex-end;">
                    <div style="flex:1;">
                        <label for="child">Select Child</label>
                        <select id="child" name="child" data-keep-tab>
                            <?php foreach ($children as $c): ?>
                                <option value="<?= $c['id'] ?>" <?= $c['id']==$childId?'selected':'' ?>>
                                    <?= e($c['name']) ?> — <?= e($c['class']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button class="btn btn-sm" type="submit">View</button>
                </form>
                <?php endif; ?>
                <?php include __DIR__ . '/php/dash_topbar.php'; ?>
            </div>
        </div>

        <?php if ($m = flash('ok')): ?><div class="alert alert-success" data-auto><?= e($m) ?></div><?php endif; ?>
        <?php if ($m = flash('err')): ?><div class="alert alert-error" data-auto><?= e($m) ?></div><?php endif; ?>

        <!-- ===================== TAB: Dashboard / Overview ===================== -->
        <section class="tab-panel active" data-tab="overview">
            <?php if (!$child): echo $noChildMsg; else: ?>
            <div class="grid grid-4">
                <div class="card stat-card"><div class="stat-num green"><?= $attPct ?>%</div><div class="stat-label">Attendance Rate</div></div>
                <div class="card stat-card"><div class="stat-num blue"><?= e($beh['label']) ?></div><div class="stat-label">Behavior Status</div></div>
                <div class="card stat-card"><div class="stat-num amber"><?= count($events) ?></div><div class="stat-label">Upcoming Events</div></div>
                <div class="card stat-card"><div class="stat-num"><?= $avgScore ?>%</div><div class="stat-label">Average Score</div></div>
            </div>
            <div class="card mt-3">
                <h2>Performance Overview</h2>
                <p class="muted">Exam scores by subject (%) — <?= e($child['name']) ?></p>
                <?php if ($chartValues): ?>
                    <?= render_bar_chart($chartLabels, $chartValues, 100) ?>
                <?php else: ?>
                    <p class="muted">No data to chart yet.</p>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </section>

        <!-- ===================== TAB: Exam Results ===================== -->
        <section class="tab-panel" data-tab="results">
            <?php if (!$child): echo $noChildMsg; else: ?>
            <div class="card">
                <h2>Recent Exam Results</h2>
                <p class="muted"><?= e($child['name']) ?> · <?= e($child['class']) ?> · <?= e($child['school_name']) ?></p>
                <div class="table-wrap mt-2">
                    <table class="data">
                        <thead><tr><th>Subject</th><th>Exam</th><th>Score</th><th>Max</th><th>Grade</th></tr></thead>
                        <tbody>
                        <?php if (!$grades): ?>
                            <tr><td colspan="5" class="muted">No grades recorded yet.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($grades as $g): ?>
                            <tr>
                                <td><?= e($g['subject']) ?></td>
                                <td><?= e($g['exam_name']) ?></td>
                                <td><?= e($g['score']) ?></td>
                                <td><?= e($g['max_marks']) ?></td>
                                <td><span class="badge badge-purple"><?= e(letter_grade($g['score'], $g['max_marks'])) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>
        </section>

        <!-- ===================== TAB: Attendance ===================== -->
        <section class="tab-panel" data-tab="attendance">
            <?php if (!$child): echo $noChildMsg; else: ?>
            <div class="card">
                <h2>Attendance Record</h2>
                <div class="flex-between mt-1">
                    <span class="muted">Overall attendance</span>
                    <strong><?= $attPct ?>%</strong>
                </div>
                <div class="progress mt-1"><span style="width:<?= $attPct ?>%"></span></div>
                <div class="table-wrap mt-2">
                    <table class="data">
                        <thead><tr><th>Date</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php if (!$attendance): ?><tr><td colspan="2" class="muted">No records.</td></tr><?php endif; ?>
                        <?php foreach ($attendance as $a): ?>
                            <tr>
                                <td><?= e(date('D, d M Y', strtotime($a['date']))) ?></td>
                                <td><span class="badge <?= $a['status']==='present'?'badge-green':'badge-red' ?>"><?= ucfirst($a['status']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>
        </section>

        <!-- ===================== TAB: Behavior ===================== -->
        <section class="tab-panel" data-tab="behavior">
            <?php if (!$child): echo $noChildMsg; else: ?>
            <div class="card">
                <h2>Behavior</h2>
                <div class="grid grid-2 mt-1">
                    <div class="stat-card"><div class="stat-num green"><?= $beh['good_pct'] ?>%</div><div class="stat-label">Good (rating ≥ 4)</div></div>
                    <div class="stat-card"><div class="stat-num"><?= $beh['avg'] ?>/5</div><div class="stat-label">Average rating</div></div>
                </div>
                <div class="mt-2">
                    <?php if (!$behavior): ?><p class="muted">No behavior notes yet.</p><?php endif; ?>
                    <?php foreach ($behavior as $b): ?>
                        <div class="news-item">
                            <div class="flex-between">
                                <strong><?= str_repeat('⭐', (int)$b['rating']) ?></strong>
                                <span class="muted"><?= e(date('d M Y', strtotime($b['date']))) ?></span>
                            </div>
                            <p class="mb-0 muted"><?= e($b['comment']) ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </section>

        <!-- ===================== TAB: News & Events ===================== -->
        <section class="tab-panel" data-tab="news">
            <?php if (!$child): echo $noChildMsg; else: ?>
            <div class="grid grid-2">
                <div class="card">
                    <h2>News From School</h2>
                    <?php if (!$news): ?><p class="muted">No news yet.</p><?php endif; ?>
                    <?php foreach ($news as $n): ?>
                        <div class="news-item">
                            <h4><?= e($n['title']) ?></h4>
                            <p class="mb-0 muted"><?= e($n['body']) ?></p>
                            <span class="muted"><?= e(date('d M Y', strtotime($n['created_at']))) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="card">
                    <h2>Upcoming Events</h2>
                    <?php if (!$events): ?><p class="muted">No upcoming events.</p><?php endif; ?>
                    <?php foreach ($events as $ev): ?>
                        <div class="news-item">
                            <div class="flex-between">
                                <h4 class="mb-0"><?= e($ev['title']) ?></h4>
                                <span class="badge badge-amber"><?= e(date('d M Y', strtotime($ev['event_date']))) ?></span>
                            </div>
                            <p class="mb-0 muted"><?= e($ev['body']) ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </section>

        <!-- ===================== TAB: Profile ===================== -->
        <section class="tab-panel" data-tab="profile">
            <div class="card">
                <h2>My Profile</h2>
                <div class="profile-flex mt-2">
                    <img class="profile-pic" src="<?= e(profile_image_url($parent['profile_image'])) ?>"
                         alt="Profile" onerror="this.src='assets/images/avatar-placeholder.png'">
                    <div>
                        <h3 class="mb-0"><?= e($parent['name']) ?></h3>
                        <p class="muted mb-0">✉️ <?= e($parent['email']) ?></p>
                        <p class="muted">📞 <?= e($parent['phone']) ?></p>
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
