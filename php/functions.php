<?php
/**
 * ElimuLink - Shared helper functions (auth, queries, utilities)
 */
require_once __DIR__ . '/config.php';

/* -------------------------------------------------------------------- */
/*  Output / security helpers                                           */
/* -------------------------------------------------------------------- */
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function redirect($path) {
    header('Location: ' . $path);
    exit;
}

/* -------------------------------------------------------------------- */
/*  Passwords  (supports bcrypt for new accounts + plaintext demo seed) */
/* -------------------------------------------------------------------- */
function hash_password($plain) {
    return password_hash($plain, PASSWORD_DEFAULT);
}

function verify_password($input, $stored) {
    $info = password_get_info($stored);
    if (!empty($info['algo'])) {
        return password_verify($input, $stored);
    }
    // Demo seed stored as plaintext
    return hash_equals($stored, (string)$input);
}

/* -------------------------------------------------------------------- */
/*  Authentication / session                                            */
/* -------------------------------------------------------------------- */
function login_user($role, $id, $name, $image = null) {
    $_SESSION['role']    = $role;     // parent | school | admin
    $_SESSION['user_id'] = (int)$id;
    $_SESSION['name']    = $name;
    $_SESSION['image']   = $image;
}

function current_user() {
    if (empty($_SESSION['role'])) return null;
    return [
        'role'  => $_SESSION['role'],
        'id'    => $_SESSION['user_id'],
        'name'  => $_SESSION['name'],
        'image' => $_SESSION['image'] ?? null,
    ];
}

function is_logged_in() {
    return !empty($_SESSION['role']);
}

function require_role($role) {
    if (empty($_SESSION['role']) || $_SESSION['role'] !== $role) {
        redirect('login.php?role=' . urlencode($role));
    }
}

function logout() {
    $_SESSION = [];
    session_destroy();
}

/* -------------------------------------------------------------------- */
/*  Generic DB helpers                                                  */
/* -------------------------------------------------------------------- */
function db() {
    global $conn;
    return $conn;
}

function q($sql) {
    return mysqli_query(db(), $sql);
}

/** Prepared statement helper -> returns mysqli_stmt or false */
function prepare_exec($sql, $types = '', $params = []) {
    $stmt = mysqli_prepare(db(), $sql);
    if (!$stmt) return false;
    if ($types !== '') {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    return $stmt;
}

function fetch_all($sql, $types = '', $params = []) {
    $stmt = prepare_exec($sql, $types, $params);
    if (!$stmt) return [];
    $res  = mysqli_stmt_get_result($stmt);
    $rows = $res ? mysqli_fetch_all($res, MYSQLI_ASSOC) : [];
    mysqli_stmt_close($stmt);
    return $rows;
}

function fetch_one($sql, $types = '', $params = []) {
    $rows = fetch_all($sql, $types, $params);
    return $rows[0] ?? null;
}

/* -------------------------------------------------------------------- */
/*  Domain helpers                                                      */
/* -------------------------------------------------------------------- */
function log_activity($actorType, $actorName, $action) {
    prepare_exec(
        'INSERT INTO activity_logs (actor_type, actor_name, action) VALUES (?,?,?)',
        'sss', [$actorType, $actorName, $action]
    );
}

/** Convert a percentage score into a letter grade */
function letter_grade($score, $max = 100) {
    $pct = $max > 0 ? ($score / $max) * 100 : 0;
    if ($pct >= 80) return 'A';
    if ($pct >= 70) return 'B+';
    if ($pct >= 60) return 'B';
    if ($pct >= 50) return 'C';
    if ($pct >= 40) return 'D';
    return 'F';
}

/** Children (students) linked to a parent */
function children_of_parent($parentId) {
    return fetch_all(
        'SELECT s.*, sc.name AS school_name
           FROM students s
           JOIN student_guardians g ON g.student_id = s.id
           JOIN schools sc ON sc.id = s.school_id
          WHERE g.parent_id = ?
          ORDER BY s.name',
        'i', [$parentId]
    );
}

/** Attendance percentage for a student */
function attendance_percentage($studentId) {
    $row = fetch_one(
        'SELECT
            SUM(status="present") AS present,
            COUNT(*)             AS total
         FROM attendance WHERE student_id = ?',
        'i', [$studentId]
    );
    $total = (int)($row['total'] ?? 0);
    if ($total === 0) return 0;
    return round(($row['present'] / $total) * 100);
}

/** Behaviour summary -> good % based on rating >= 4 */
function behavior_summary($studentId) {
    $row = fetch_one(
        'SELECT AVG(rating) AS avg_rating,
                SUM(rating>=4) AS good,
                COUNT(*) AS total
           FROM behavior WHERE student_id = ?',
        'i', [$studentId]
    );
    $total = (int)($row['total'] ?? 0);
    $goodPct = $total ? round(($row['good'] / $total) * 100) : 0;
    $avg = round((float)($row['avg_rating'] ?? 0), 1);
    $label = $avg >= 4 ? 'Good' : ($avg >= 3 ? 'Fair' : ($avg > 0 ? 'Needs improvement' : 'No data'));
    return ['good_pct' => $goodPct, 'avg' => $avg, 'label' => $label, 'total' => $total];
}

/** Render a lightweight CSS bar chart (no external libraries) */
function render_bar_chart($labels, $values, $maxValue = 100) {
    $maxValue = max($maxValue, 1);
    $html = '<div class="bar-chart">';
    foreach ($labels as $i => $label) {
        $val = (float)($values[$i] ?? 0);
        $h   = max(2, round(($val / $maxValue) * 100));
        $html .= '<div class="bar-col">'
              .  '<div class="bar-value">' . e(round($val)) . '</div>'
              .  '<div class="bar" style="height:' . $h . '%"></div>'
              .  '<div class="bar-label">' . e($label) . '</div>'
              .  '</div>';
    }
    $html .= '</div>';
    return $html;
}

/** Handle profile-picture upload; returns stored filename or null */
function handle_profile_upload($field, $prefix) {
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    $allowed = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif', 'webp' => 'image/webp'];
    $ext = strtolower(pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION));
    if (!isset($allowed[$ext])) return null;
    if ($_FILES[$field]['size'] > 3 * 1024 * 1024) return null; // 3 MB cap

    if (!is_dir(UPLOAD_DIR)) {
        @mkdir(UPLOAD_DIR, 0777, true);
    }
    $filename = $prefix . '_' . time() . '_' . mt_rand(1000, 9999) . '.' . $ext;
    if (move_uploaded_file($_FILES[$field]['tmp_name'], UPLOAD_DIR . $filename)) {
        return $filename;
    }
    return null;
}

/** URL for a school building photo (assets/school/), or null if none */
function school_image_url($name) {
    static $map = [
        'kibaha'    => 'Kibaha_secondary_school.png',
        'iloru'     => 'iboru_secondary_school.png',
        'ilboru'    => 'iboru_secondary_school.png',
        'iboru'     => 'iboru_secondary_school.png',
        'kigamboni' => 'kigamboni_secondary_school.png',
        'nyamagana' => 'nyamagana_secondary_school.png',
    ];
    $first = strtolower(strtok(trim((string)$name), ' '));
    if (isset($map[$first]) && file_exists(__DIR__ . '/../assets/school/' . $map[$first])) {
        return 'assets/school/' . $map[$first];
    }
    return null;
}

/** URL for a profile image (falls back to placeholder) */
function profile_image_url($filename) {
    if ($filename && file_exists(UPLOAD_DIR . $filename)) {
        return UPLOAD_URL . $filename;
    }
    return 'assets/images/avatar-placeholder.png';
}

function flash($key, $msg = null) {
    if ($msg !== null) {
        $_SESSION['flash'][$key] = $msg;
        return null;
    }
    if (!empty($_SESSION['flash'][$key])) {
        $m = $_SESSION['flash'][$key];
        unset($_SESSION['flash'][$key]);
        return $m;
    }
    return null;
}
