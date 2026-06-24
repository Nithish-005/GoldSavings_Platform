<?php
// clear_sessions.php
require_once 'includes/config.php';
session_start();

// Destroy all sessions
session_destroy();

// Clear session files
$session_path = session_save_path();
if ($session_path && is_dir($session_path)) {
    $files = glob($session_path . '/sess_*');
    foreach ($files as $file) {
        if (is_file($file)) {
            unlink($file);
        }
    }
}

echo "All sessions cleared. <a href='login.php'>Login again</a>";
?>