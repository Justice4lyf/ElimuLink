<?php
/** Reusable dashboard top-bar controls: notifications, theme toggle, user. */
$__u = current_user();
?>
<div class="dash-userbar">
    <span class="bell" title="Notifications">🔔</span>
    <button class="theme-toggle" id="themeToggle" type="button" title="Toggle light/dark mode" aria-label="Toggle theme">
        <span class="toggle-icon">🌙</span>
    </button>
    <span class="dash-user">
        <img src="<?= e(profile_image_url($__u['image'] ?? null)) ?>" class="nav-avatar" alt=""
             onerror="this.src='assets/images/avatar-placeholder.png'">
        <span class="dash-user-name"><?= e($__u['name'] ?? '') ?></span>
    </span>
    <a class="btn btn-sm btn-ghost" href="logout.php">Logout</a>
</div>
