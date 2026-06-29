<?php
/**
 * ElimuLink - Database configuration & connection (XAMPP defaults)
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');           // XAMPP default: empty password
define('DB_NAME', 'elimulink');

define('APP_NAME', 'ElimuLink');
define('UPLOAD_DIR', __DIR__ . '/../assets/uploads/profile_pictures/');
define('UPLOAD_URL', 'assets/uploads/profile_pictures/');

mysqli_report(MYSQLI_REPORT_OFF);
$conn = @mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if (!$conn) {
    die(
        '<div style="font-family:sans-serif;max-width:640px;margin:60px auto;padding:24px;'
        . 'border:1px solid #e11d48;border-radius:12px;background:#fff1f2;color:#9f1239">'
        . '<h2>Database connection failed</h2>'
        . '<p>Could not connect to MySQL database <strong>' . DB_NAME . '</strong>.</p>'
        . '<p>Make sure Apache &amp; MySQL are running in XAMPP and that you have imported '
        . '<code>database/elimulink.sql</code> via phpMyAdmin.</p>'
        . '<p style="color:#64748b;font-size:13px">' . htmlspecialchars(mysqli_connect_error()) . '</p>'
        . '</div>'
    );
}
mysqli_set_charset($conn, 'utf8mb4');
