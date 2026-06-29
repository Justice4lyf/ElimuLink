<?php
require_once __DIR__ . '/php/functions.php';
$__page = 'Login';

if (is_logged_in()) {
    redirect(current_user()['role'] . '_dashboard.php');
}

$role = in_array($_GET['role'] ?? '', ['parent', 'school', 'admin'], true) ? $_GET['role'] : 'parent';
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role     = in_array($_POST['role'] ?? '', ['parent', 'school', 'admin'], true) ? $_POST['role'] : 'parent';
    $identity = trim($_POST['identity'] ?? '');
    $password = $_POST['password'] ?? '';

    $table = ['parent' => 'parents', 'school' => 'schools', 'admin' => 'admins'][$role];
    // Parents/schools may log in by email or phone
    $sql = "SELECT * FROM $table WHERE email = ?";
    if ($role !== 'admin') $sql .= " OR phone = ?";
    $types = $role !== 'admin' ? 'ss' : 's';
    $params = $role !== 'admin' ? [$identity, $identity] : [$identity];

    $row = fetch_one($sql, $types, $params);

    if ($row && verify_password($password, $row['password'])) {
        login_user($role, $row['id'], $row['name'], $row['profile_image'] ?? null);
        log_activity($role, $row['name'], 'Logged in');
        redirect($role . '_dashboard.php');
    } else {
        $error = 'Invalid credentials. Try the demo accounts shown on the left.';
    }
}

$__layout = 'bare';
include __DIR__ . '/php/header.php';
?>
<div class="auth-wrap">
    <div class="auth-panel">
        <div class="auth-card">
            <a class="brand auth-brand" href="index.php">
                <img src="assets/images/logo_dark.png" alt="ElimuLink" class="brand-logo">
                <span class="brand-text">Elimu<span class="brand-accent">Link</span></span>
            </a>
            <h2>Login to your account</h2>
            <p class="muted">Choose your role</p>

            <div class="role-tabs">
                <a href="login.php?role=parent" class="<?= $role === 'parent' ? 'active' : '' ?>">Parent</a>
                <a href="login.php?role=school" class="<?= $role === 'school' ? 'active' : '' ?>">School</a>
                <a href="login.php?role=admin"  class="<?= $role === 'admin'  ? 'active' : '' ?>">Admin</a>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-error"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="post">
                <input type="hidden" name="role" value="<?= e($role) ?>">
                <div class="form-group">
                    <label for="identity"><?= $role === 'admin' ? 'Email' : 'Email or Phone' ?></label>
                    <input id="identity" name="identity" required
                           placeholder="<?= $role === 'admin' ? 'admin@elimulink.co.tz' : 'Enter your email or phone' ?>"
                           value="<?= e($_POST['identity'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="pw-wrap">
                        <input id="password" name="password" type="password" required placeholder="Enter your password">
                        <button type="button" class="pw-toggle" data-pw-toggle aria-label="Show password">👁</button>
                    </div>
                </div>
                <div class="flex-between" style="margin-bottom:1rem;">
                    <label class="remember"><input type="checkbox" name="remember"> Remember me</label>
                    <a href="#" class="muted">Forgot Password?</a>
                </div>
                <button class="btn" style="width:100%;" type="submit">Login</button>
            </form>

            <p class="muted mt-2 text-center" id="signup">
                Don't have an account?
                <?php if ($role === 'parent'): ?>
                    Your school registers you.
                <?php elseif ($role === 'school'): ?>
                    Contact the administrator.
                <?php else: ?>
                    Provisioned by the system.
                <?php endif; ?>
            </p>

            <div class="demo-box">
                🔑 <strong>Demo accounts</strong> (password <code>demo123</code>):
                parent <code>grace@elimulink.co.tz</code> ·
                school <code>kibaha@elimulink.co.tz</code> ·
                admin <code>admin@elimulink.co.tz</code>
            </div>
        </div>
    </div>

    <aside class="auth-aside" aria-hidden="true"></aside>
</div>
<?php include __DIR__ . '/php/footer.php'; ?>
