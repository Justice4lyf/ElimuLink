<?php
require_once __DIR__ . '/php/functions.php';
$u = current_user();
if ($u) log_activity($u['role'], $u['name'], 'Logged out');
logout();
redirect('index.php');
