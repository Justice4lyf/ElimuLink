<?php
require_once __DIR__ . '/php/functions.php';
require_role('school');
$__page = 'School Dashboard';

$user   = current_user();
$school = fetch_one('SELECT * FROM schools WHERE id = ?', 'i', [$user['id']]);
$sid    = (int)$user['id'];

/* ===================================================================
   POST handlers
   =================================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    /* ---- Register student + up to 2 guardians ---- */
    if ($action === 'register_student') {
        $name  = trim($_POST['student_name'] ?? '');
        $class = trim($_POST['class'] ?? '');
        if ($name && $class) {
            prepare_exec('INSERT INTO students (school_id,name,class) VALUES (?,?,?)', 'iss', [$sid, $name, $class]);
            $studentId = mysqli_insert_id(db());

            $simNotes = [];
            for ($i = 1; $i <= 2; $i++) {
                $gName  = trim($_POST["g{$i}_name"] ?? '');
                $gEmail = trim($_POST["g{$i}_email"] ?? '');
                $gPhone = trim($_POST["g{$i}_phone"] ?? '');
                if ($gName === '' || ($gEmail === '' && $gPhone === '')) continue;

                // Find existing parent by email/phone, else create with simulated credentials
                $parent = null;
                if ($gEmail) $parent = fetch_one('SELECT * FROM parents WHERE email=?', 's', [$gEmail]);
                if (!$parent && $gPhone) $parent = fetch_one('SELECT * FROM parents WHERE phone=?', 's', [$gPhone]);

                if (!$parent) {
                    $tempPass = 'pass' . mt_rand(1000, 9999);
                    $email = $gEmail ?: ('guardian' . time() . $i . '@elimulink.co.tz');
                    prepare_exec(
                        'INSERT INTO parents (name,email,phone,password) VALUES (?,?,?,?)',
                        'ssss', [$gName, $email, $gPhone, hash_password($tempPass)]
                    );
                    $pid = mysqli_insert_id(db());
                    $simNotes[] = "Guardian {$gName}: login = {$email}, password = {$tempPass}";
                } else {
                    $pid = $parent['id'];
                    $simNotes[] = "Guardian {$gName}: existing account linked ({$parent['email']})";
                }
                @prepare_exec('INSERT IGNORE INTO student_guardians (student_id,parent_id) VALUES (?,?)', 'ii', [$studentId, $pid]);
            }
            log_activity('school', $school['name'], "Registered student $name ($class)");
            flash('ok', "Student registered. Simulated credentials (no real SMS/email sent): " . ($simNotes ? implode(' | ', $simNotes) : 'no guardians added'));
        } else {
            flash('err', 'Student name and class are required.');
        }
        redirect('school_dashboard.php#students');
    }

    /* ---- Post grade ---- */
    if ($action === 'add_grade') {
        $student = (int)($_POST['student_id'] ?? 0);
        $subject = trim($_POST['subject'] ?? '');
        $exam    = trim($_POST['exam_name'] ?? '');
        $score   = (float)($_POST['score'] ?? 0);
        $max     = (float)($_POST['max_marks'] ?? 100);
        if ($student && $subject && $exam) {
            prepare_exec('INSERT INTO grades (student_id,subject,exam_name,score,max_marks) VALUES (?,?,?,?,?)',
                'issdd', [$student, $subject, $exam, $score, $max]);
            log_activity('school', $school['name'], "Added grade: $subject for student #$student");
            flash('ok', 'Grade posted.');
        } else flash('err', 'Please fill all grade fields.');
        redirect('school_dashboard.php#grades');
    }

    /* ---- Record attendance ---- */
    if ($action === 'add_attendance') {
        $student = (int)($_POST['student_id'] ?? 0);
        $date    = $_POST['date'] ?? date('Y-m-d');
        $status  = ($_POST['status'] ?? 'present') === 'absent' ? 'absent' : 'present';
        if ($student) {
            prepare_exec(
                'INSERT INTO attendance (student_id,date,status) VALUES (?,?,?)
                 ON DUPLICATE KEY UPDATE status=VALUES(status)',
                'iss', [$student, $date, $status]);
            log_activity('school', $school['name'], "Marked attendance ($status) for student #$student");
            flash('ok', 'Attendance recorded.');
        } else flash('err', 'Select a student.');
        redirect('school_dashboard.php#attendance');
    }

    /* ---- Record behavior ---- */
    if ($action === 'add_behavior') {
        $student = (int)($_POST['student_id'] ?? 0);
        $date    = $_POST['date'] ?? date('Y-m-d');
        $rating  = max(1, min(5, (int)($_POST['rating'] ?? 3)));
        $comment = trim($_POST['comment'] ?? '');
        if ($student) {
            prepare_exec('INSERT INTO behavior (student_id,date,rating,comment) VALUES (?,?,?,?)',
                'isis', [$student, $date, $rating, $comment]);
            log_activity('school', $school['name'], "Recorded behavior (rating $rating) for student #$student");
            flash('ok', 'Behavior recorded.');
        } else flash('err', 'Select a student.');
        redirect('school_dashboard.php#behavior');
    }

    /* ---- Post news / event ---- */
    if ($action === 'add_news') {
        $title = trim($_POST['title'] ?? '');
        $body  = trim($_POST['body'] ?? '');
        $type  = ($_POST['type'] ?? 'news') === 'event' ? 'event' : 'news';
        $eventDate = $type === 'event' ? ($_POST['event_date'] ?: null) : null;
        if ($title && $body) {
            prepare_exec('INSERT INTO news (school_id,title,body,type,event_date) VALUES (?,?,?,?,?)',
                'issss', [$sid, $title, $body, $type, $eventDate]);
            log_activity('school', $school['name'], "Posted $type: $title");
            flash('ok', ucfirst($type) . ' posted.');
        } else flash('err', 'Title and body are required.');
        redirect('school_dashboard.php#news');
    }

    /* ---- Profile photo ---- */
    if ($action === 'upload_photo') {
        $file = handle_profile_upload('profile_image', 'school' . $sid);
        if ($file) {
            prepare_exec('UPDATE schools SET profile_image=? WHERE id=?', 'si', [$file, $sid]);
            $_SESSION['image'] = $file;
            flash('ok', 'Profile picture updated.');
        } else flash('err', 'Upload failed. Use JPG/PNG/GIF under 3MB.');
        redirect('school_dashboard.php#profile');
    }
}

/* ===================================================================
   Data for display
   =================================================================== */
$students = fetch_all('SELECT * FROM students WHERE school_id=? ORDER BY class, name', 'i', [$sid]);
$studentCount = count($students);
$teacherCount = 24;  // demo figure
$classCount   = count(array_unique(array_column($students, 'class')));

// Today's attendance percentage
$todayRow = fetch_one(
    'SELECT SUM(a.status="present") p, COUNT(*) t
       FROM attendance a JOIN students s ON s.id=a.student_id
      WHERE s.school_id=? AND a.date=CURDATE()', 'i', [$sid]);
$todayPct = ($todayRow && $todayRow['t']) ? round($todayRow['p'] / $todayRow['t'] * 100) : 0;

// Class comparison chart: average score per student (latest grades)
$compRows = fetch_all(
    'SELECT s.name, AVG(g.score/g.max_marks*100) avg_pct
       FROM students s JOIN grades g ON g.student_id=s.id
      WHERE s.school_id=?
      GROUP BY s.id ORDER BY avg_pct DESC LIMIT 8', 'i', [$sid]);
$compLabels = array_map(fn($r) => $r['name'], $compRows);
$compValues = array_map(fn($r) => round($r['avg_pct']), $compRows);

$newsList = fetch_all('SELECT * FROM news WHERE school_id=? ORDER BY created_at DESC LIMIT 8', 'i', [$sid]);
$recentGrades = fetch_all(
    'SELECT g.*, s.name student FROM grades g JOIN students s ON s.id=g.student_id
      WHERE s.school_id=? ORDER BY g.id DESC LIMIT 8', 'i', [$sid]);

$__layout = 'dash';
include __DIR__ . '/php/header.php';
?>
<div class="dash">
    <aside class="dash-sidebar">
        <a class="side-brand" href="index.php">
            <img src="assets/images/logo_dark.png" alt="ElimuLink">
            <span>Elimu<span class="brand-accent">Link</span></span>
        </a>
        <a href="#overview"   data-tab="overview"   class="active"><span class="side-icon">📊</span> Dashboard</a>
        <a href="#students"   data-tab="students"><span class="side-icon">👨‍🎓</span> Students</a>
        <a href="#grades"     data-tab="grades"><span class="side-icon">📝</span> Grades</a>
        <a href="#attendance" data-tab="attendance"><span class="side-icon">📅</span> Attendance</a>
        <a href="#behavior"   data-tab="behavior"><span class="side-icon">🙂</span> Behavior</a>
        <a href="#news"       data-tab="news"><span class="side-icon">📣</span> News &amp; Events</a>
        <a href="#profile"    data-tab="profile"><span class="side-icon">👤</span> Profile</a>
        <a href="logout.php"><span class="side-icon">🚪</span> Logout</a>
    </aside>

    <div class="dash-main">
        <div class="dash-head">
            <div>
                <h1>Welcome, <?= e($school['name']) ?>! 👋</h1>
                <p class="muted">Here's what's happening at your school.</p>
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
                <div class="card stat-card"><div class="stat-num"><?= $studentCount ?></div><div class="stat-label">Total Students</div></div>
                <div class="card stat-card"><div class="stat-num blue"><?= $teacherCount ?></div><div class="stat-label">Teachers</div></div>
                <div class="card stat-card"><div class="stat-num amber"><?= $classCount ?></div><div class="stat-label">Classes</div></div>
                <div class="card stat-card"><div class="stat-num green"><?= $todayPct ?>%</div><div class="stat-label">Attendance Today</div></div>
            </div>
            <div class="card mt-3">
                <h2>Student Performance Comparison</h2>
                <p class="muted">Average score (%) per student — auto-generated from grades.</p>
                <?php if ($compValues): ?>
                    <?= render_bar_chart($compLabels, $compValues, 100) ?>
                <?php else: ?>
                    <p class="muted">Add grades to see the comparison chart.</p>
                <?php endif; ?>
            </div>
        </section>

        <!-- ===================== TAB: Students ===================== -->
        <section class="tab-panel" data-tab="students">
            <div class="grid grid-2">
                <div class="card">
                    <h2>Register Student</h2>
                    <p class="muted">Link up to 2 guardians. Login credentials are <strong>simulated</strong> (stored, not sent).</p>
                    <form method="post">
                        <input type="hidden" name="action" value="register_student">
                        <div class="form-row">
                            <div class="form-group"><label>Student Name</label><input name="student_name" required></div>
                            <div class="form-group"><label>Class</label><input name="class" placeholder="e.g. Form 2A" required></div>
                        </div>
                        <h4>Guardian 1</h4>
                        <div class="form-group"><label>Name</label><input name="g1_name"></div>
                        <div class="form-row">
                            <div class="form-group"><label>Email</label><input name="g1_email" type="email"></div>
                            <div class="form-group"><label>Phone</label><input name="g1_phone"></div>
                        </div>
                        <h4>Guardian 2 (optional)</h4>
                        <div class="form-group"><label>Name</label><input name="g2_name"></div>
                        <div class="form-row">
                            <div class="form-group"><label>Email</label><input name="g2_email" type="email"></div>
                            <div class="form-group"><label>Phone</label><input name="g2_phone"></div>
                        </div>
                        <button class="btn" type="submit">Register Student</button>
                        <button class="btn btn-outline" type="button"
                                data-simulate="Guardian login credentials would be sent here via SMS/email.">
                            Simulate Send Credentials
                        </button>
                    </form>
                </div>

                <div class="card">
                    <h2>Students (<?= $studentCount ?>)</h2>
                    <div class="table-wrap">
                        <table class="data">
                            <thead><tr><th>Name</th><th>Class</th><th>Guardians</th></tr></thead>
                            <tbody>
                            <?php if (!$students): ?><tr><td colspan="3" class="muted">No students yet.</td></tr><?php endif; ?>
                            <?php foreach ($students as $st):
                                $guardians = fetch_all(
                                    'SELECT p.name FROM parents p JOIN student_guardians g ON g.parent_id=p.id WHERE g.student_id=?',
                                    'i', [$st['id']]);
                                $gnames = implode(', ', array_column($guardians, 'name')) ?: '—';
                            ?>
                                <tr>
                                    <td><?= e($st['name']) ?></td>
                                    <td><span class="badge badge-purple"><?= e($st['class']) ?></span></td>
                                    <td class="muted"><?= e($gnames) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>

        <!-- ===================== TAB: Grades ===================== -->
        <section class="tab-panel" data-tab="grades">
            <div class="grid grid-2">
                <div class="card">
                    <h2>Post Grade</h2>
                    <form method="post">
                        <input type="hidden" name="action" value="add_grade">
                        <div class="form-group"><label>Student</label>
                            <select name="student_id" required>
                                <option value="">Select student...</option>
                                <?php foreach ($students as $st): ?>
                                    <option value="<?= $st['id'] ?>"><?= e($st['name']) ?> (<?= e($st['class']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-row">
                            <div class="form-group"><label>Subject</label><input name="subject" required></div>
                            <div class="form-group"><label>Exam Name</label><input name="exam_name" placeholder="Mid Term" required></div>
                        </div>
                        <div class="form-row">
                            <div class="form-group"><label>Score</label><input name="score" type="number" step="0.5" min="0" required></div>
                            <div class="form-group"><label>Max Marks</label><input name="max_marks" type="number" step="0.5" value="100" required></div>
                        </div>
                        <button class="btn" type="submit">Post Grade</button>
                    </form>
                </div>
                <div class="card">
                    <h2>Recent Grades</h2>
                    <div class="table-wrap">
                        <table class="data">
                            <thead><tr><th>Student</th><th>Subject</th><th>Score</th><th>Grade</th></tr></thead>
                            <tbody>
                            <?php if (!$recentGrades): ?><tr><td colspan="4" class="muted">No grades yet.</td></tr><?php endif; ?>
                            <?php foreach ($recentGrades as $g): ?>
                                <tr>
                                    <td><?= e($g['student']) ?></td>
                                    <td><?= e($g['subject']) ?></td>
                                    <td><?= e($g['score']) ?>/<?= e($g['max_marks']) ?></td>
                                    <td><span class="badge badge-purple"><?= e(letter_grade($g['score'],$g['max_marks'])) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>

        <!-- ===================== TAB: Attendance ===================== -->
        <section class="tab-panel" data-tab="attendance">
            <div class="grid grid-2">
                <div class="card">
                    <h2>Record Attendance</h2>
                    <form method="post">
                        <input type="hidden" name="action" value="add_attendance">
                        <div class="form-group"><label>Student</label>
                            <select name="student_id" required>
                                <option value="">Select student...</option>
                                <?php foreach ($students as $st): ?>
                                    <option value="<?= $st['id'] ?>"><?= e($st['name']) ?> (<?= e($st['class']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-row">
                            <div class="form-group"><label>Date</label><input name="date" type="date" value="<?= date('Y-m-d') ?>"></div>
                            <div class="form-group"><label>Status</label>
                                <select name="status"><option value="present">Present</option><option value="absent">Absent</option></select>
                            </div>
                        </div>
                        <button class="btn" type="submit">Save Attendance</button>
                    </form>
                </div>
                <div class="card">
                    <h2>Recent Attendance</h2>
                    <div class="table-wrap">
                        <table class="data">
                            <thead><tr><th>Student</th><th>Date</th><th>Status</th></tr></thead>
                            <tbody>
                            <?php
                            $recentAtt = fetch_all(
                                'SELECT a.*, s.name student FROM attendance a JOIN students s ON s.id=a.student_id
                                  WHERE s.school_id=? ORDER BY a.date DESC, a.id DESC LIMIT 10', 'i', [$sid]);
                            if (!$recentAtt): ?><tr><td colspan="3" class="muted">No records yet.</td></tr><?php endif; ?>
                            <?php foreach ($recentAtt as $a): ?>
                                <tr>
                                    <td><?= e($a['student']) ?></td>
                                    <td class="muted"><?= e(date('d M Y', strtotime($a['date']))) ?></td>
                                    <td><span class="badge <?= $a['status']==='present'?'badge-green':'badge-red' ?>"><?= ucfirst($a['status']) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>

        <!-- ===================== TAB: Behavior ===================== -->
        <section class="tab-panel" data-tab="behavior">
            <div class="grid grid-2">
                <div class="card">
                    <h2>Record Behavior</h2>
                    <form method="post">
                        <input type="hidden" name="action" value="add_behavior">
                        <div class="form-group"><label>Student</label>
                            <select name="student_id" required>
                                <option value="">Select student...</option>
                                <?php foreach ($students as $st): ?>
                                    <option value="<?= $st['id'] ?>"><?= e($st['name']) ?> (<?= e($st['class']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-row">
                            <div class="form-group"><label>Date</label><input name="date" type="date" value="<?= date('Y-m-d') ?>"></div>
                            <div class="form-group"><label>Rating (1–5)</label>
                                <select name="rating">
                                    <option value="5">5 – Excellent</option><option value="4">4 – Good</option>
                                    <option value="3" selected>3 – Fair</option><option value="2">2 – Poor</option>
                                    <option value="1">1 – Very poor</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-group"><label>Comment</label><textarea name="comment" placeholder="Optional note..."></textarea></div>
                        <button class="btn" type="submit">Save Behavior</button>
                    </form>
                </div>
                <div class="card">
                    <h2>Recent Behavior Notes</h2>
                    <?php
                    $recentBeh = fetch_all(
                        'SELECT b.*, s.name student FROM behavior b JOIN students s ON s.id=b.student_id
                          WHERE s.school_id=? ORDER BY b.date DESC, b.id DESC LIMIT 8', 'i', [$sid]);
                    if (!$recentBeh): ?><p class="muted">No behavior notes yet.</p><?php endif; ?>
                    <?php foreach ($recentBeh as $b): ?>
                        <div class="news-item">
                            <div class="flex-between">
                                <strong><?= e($b['student']) ?> · <?= str_repeat('⭐', (int)$b['rating']) ?></strong>
                                <span class="muted"><?= e(date('d M Y', strtotime($b['date']))) ?></span>
                            </div>
                            <p class="mb-0 muted"><?= e($b['comment']) ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- ===================== TAB: News & Events ===================== -->
        <section class="tab-panel" data-tab="news">
            <div class="grid grid-2">
                <div class="card">
                    <h2>Post News / Event</h2>
                    <form method="post">
                        <input type="hidden" name="action" value="add_news">
                        <div class="form-row">
                            <div class="form-group"><label>Type</label>
                                <select name="type" id="newsType" onchange="document.getElementById('evDate').style.display=this.value==='event'?'block':'none'">
                                    <option value="news">News</option><option value="event">Event</option>
                                </select>
                            </div>
                            <div class="form-group" id="evDate" style="display:none;"><label>Event Date</label><input name="event_date" type="date"></div>
                        </div>
                        <div class="form-group"><label>Title</label><input name="title" required></div>
                        <div class="form-group"><label>Body</label><textarea name="body" required></textarea></div>
                        <button class="btn" type="submit">Publish</button>
                    </form>
                </div>
                <div class="card">
                    <h2>Published</h2>
                    <?php if (!$newsList): ?><p class="muted">Nothing published yet.</p><?php endif; ?>
                    <?php foreach ($newsList as $n): ?>
                        <div class="news-item">
                            <div class="flex-between">
                                <h4 class="mb-0"><?= e($n['title']) ?></h4>
                                <span class="badge <?= $n['type']==='event'?'badge-amber':'badge-purple' ?>"><?= ucfirst($n['type']) ?></span>
                            </div>
                            <p class="mb-0 muted"><?= e($n['body']) ?></p>
                            <span class="muted"><?= $n['event_date'] ? 'On '.e(date('d M Y',strtotime($n['event_date']))) : e(date('d M Y',strtotime($n['created_at']))) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- ===================== TAB: Profile ===================== -->
        <section class="tab-panel" data-tab="profile">
            <div class="card">
                <h2>School Profile</h2>
                <div class="profile-flex mt-2">
                    <img class="profile-pic" src="<?= e(profile_image_url($school['profile_image'])) ?>" alt="Profile"
                         onerror="this.src='assets/images/avatar-placeholder.png'">
                    <div>
                        <h3 class="mb-0"><?= e($school['name']) ?></h3>
                        <p class="muted mb-0"><?= e($school['region']) ?> · 📞 <?= e($school['phone']) ?></p>
                        <p class="muted">✉️ <?= e($school['email']) ?></p>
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
