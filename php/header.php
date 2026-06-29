<?php
require_once __DIR__ . '/functions.php';
$__user = current_user();
$__page = $__page ?? APP_NAME;
// Layout: 'public' (default) renders the top navbar; 'dash' hides it (sidebar carries the brand)
$__layout = $__layout ?? 'public';
// Theme from cookie so the correct stylesheet loads before paint
$__theme = ($_COOKIE['theme'] ?? 'light') === 'dark' ? 'dark' : 'light';
?>
<!DOCTYPE html>
<html lang="en" class="<?= $__theme === 'dark' ? 'dark-mode' : '' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($__page) ?> &middot; <?= APP_NAME ?></title>
    <link rel="icon" href="assets/images/logo_dark.png">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/darkmode.css" id="darkmode-css">
    <script>
        // Apply saved theme as early as possible to avoid flash
        (function () {
            var t = localStorage.getItem('elimulink-theme');
            if (t === 'dark') document.documentElement.classList.add('dark-mode');
            if (t === 'light') document.documentElement.classList.remove('dark-mode');
        })();
    </script>
</head>
<body class="<?= $__layout === 'dash' ? 'dash-layout' : '' ?>">
<?php if ($__layout === 'public'): ?>
<header class="site-header">
    <div class="header-inner">
        <a class="brand" href="index.php">
            <img src="assets/images/logo_dark.png" alt="ElimuLink" class="brand-logo">
            <span class="brand-text">Elimu<span class="brand-accent">Link</span></span>
        </a>

        <nav class="main-nav" id="mainNav">
            <a href="index.php">Home</a>
            <a href="about.php">About</a>
            <a href="schools.php">Schools</a>
            <a href="contact.php">Contact</a>

            <?php if ($__user): ?>
                <a class="nav-dash" href="<?= e($__user['role']) ?>_dashboard.php">Dashboard</a>
                <a class="nav-logout" href="logout.php">Logout</a>
                <span class="nav-user">
                    <img src="<?= e(profile_image_url($__user['image'])) ?>"
                         class="nav-avatar" alt="" onerror="this.style.display='none'">
                    <?= e($__user['name']) ?>
                </span>
            <?php else: ?>
                <a href="login.php?role=parent">Login</a>
                <a class="btn-signup" href="login.php?role=parent#signup">Sign Up</a>
            <?php endif; ?>

            <button class="theme-toggle" id="themeToggle" type="button" title="Toggle light/dark mode" aria-label="Toggle theme">
                <span class="toggle-icon">🌙</span>
            </button>
        </nav>

        <button class="nav-burger" id="navBurger" type="button" aria-label="Menu">&#9776;</button>
    </div>
</header>
<?php endif; ?>
<main class="site-main">
