<?php
require_once __DIR__ . '/php/functions.php';
$__page = 'Home';

$user = current_user();
$greeting = 'Welcome to ElimuLink';
if ($user) {
    $roleLabel = ucfirst($user['role']);
    $greeting = "Welcome back, {$user['name']}! ({$roleLabel})";
}

// Public data
$schools = fetch_all('SELECT * FROM schools ORDER BY name LIMIT 4');
$totalSchools  = (int)(fetch_one('SELECT COUNT(*) c FROM schools')['c'] ?? 0);
$totalStudents = (int)(fetch_one('SELECT COUNT(*) c FROM students')['c'] ?? 0);
$totalParents  = (int)(fetch_one('SELECT COUNT(*) c FROM parents')['c'] ?? 0);

include __DIR__ . '/php/header.php';
?>

<!-- ============================== HERO ============================== -->
<section class="hero">
    <div class="hero-inner">
        <div class="hero-text">
            <span class="greeting-badge">👋 <?= e($greeting) ?></span>
            <h1>Track your<br>child's progress.<br><span class="accent">Even from far away.</span></h1>
            <p class="lead">
                ElimuLink helps parents in Tanzania monitor exam results, attendance,
                and behavior of their children — anytime, anywhere.
            </p>
            <div class="hero-actions">
                <a class="btn" href="login.php?role=parent">Parent Login</a>
                <a class="btn btn-ghost" href="login.php?role=school">School Login</a>
            </div>
        </div>
    </div>
</section>

<!-- ============================ FEATURES =========================== -->
<section class="container">
    <div class="grid grid-4">
        <div class="card feature-tile">
            <div class="feature-icon">🏆</div>
            <h3>Exam Results</h3>
            <p class="muted">View your child's exam performance instantly.</p>
        </div>
        <div class="card feature-tile">
            <div class="feature-icon">📅</div>
            <h3>Attendance</h3>
            <p class="muted">Track daily attendance and punctuality records.</p>
        </div>
        <div class="card feature-tile">
            <div class="feature-icon">🙂</div>
            <h3>Behavior</h3>
            <p class="muted">Monitor behavior and discipline reports regularly.</p>
        </div>
        <div class="card feature-tile">
            <div class="feature-icon">📣</div>
            <h3>News &amp; Events</h3>
            <p class="muted">Stay updated with school news and upcoming events.</p>
        </div>
    </div>
</section>

<!-- =========================== STATS =============================== -->
<section class="container">
    <div class="grid grid-3">
        <div class="card stat-card"><div class="stat-num"><?= $totalSchools ?></div><div class="stat-label">Registered Schools</div></div>
        <div class="card stat-card"><div class="stat-num green"><?= $totalStudents ?></div><div class="stat-label">Students Tracked</div></div>
        <div class="card stat-card"><div class="stat-num blue"><?= $totalParents ?></div><div class="stat-label">Connected Parents</div></div>
    </div>
</section>

<!-- ===================== ORGANIZATIONS + SCHOOLS =================== -->
<section class="container">
    <div class="grid grid-2">
        <div class="card">
            <h3>Organizations Involved</h3>
            <p class="muted">Our work is supported by partners committed to education in Tanzania.</p>
            <div class="org-grid mt-2">
                <div class="org"><div class="org-logo">🏛️</div><strong>Ministry of Education</strong></div>
                <div class="org"><div class="org-logo">📚</div><strong>Tanzania Institute of Education</strong></div>
                <div class="org"><div class="org-logo">🤝</div><strong>Local Education NGOs</strong></div>
                <div class="org"><div class="org-logo">🎓</div><strong>School Boards Association</strong></div>
            </div>
        </div>
        <div class="card">
            <div class="flex-between">
                <h3 class="mb-0">Schools Available</h3>
                <a class="btn btn-sm btn-outline" href="schools.php">View All Schools</a>
            </div>
            <div class="mt-2">
                <?php foreach ($schools as $s): $simg = school_image_url($s['name']); ?>
                    <div class="school-row">
                        <div class="school-logo">
                            <?php if ($simg): ?>
                                <img src="<?= e($simg) ?>" alt="<?= e($s['name']) ?>">
                            <?php else: ?>🏫<?php endif; ?>
                        </div>
                        <div class="school-meta">
                            <h4 class="mb-0"><?= e($s['name']) ?></h4>
                            <span class="muted"><?= e($s['region']) ?> · <?= e($s['phone']) ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<!-- =========================== USSD NOTE =========================== -->
<section class="container">
    <div class="card text-center">
        <span class="tag-soon">COMING SOON</span>
        <h3 class="mt-2">USSD Service for Basic Phones</h3>
        <p class="muted">Parents with basic phones will soon dial a USSD code (e.g. *123#) to check results,
            attendance, and behavior as simple text. <strong>For now, please use the web.</strong></p>
    </div>
</section>

<?php include __DIR__ . '/php/footer.php'; ?>
