<?php
// 🔐 Authentication Check - Har protected page pe yeh include karo
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    // Agar login nahi hai toh login page pe bhej do
    header('Location: login.php');
    exit();
}

// Optional: Session timeout check (24 hours)
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 86400)) {
    // Session expired (24 hours ke baad)
    session_unset();
    session_destroy();
    header('Location: login.php?expired=1');
    exit();
}

// Update last activity time
$_SESSION['last_activity'] = time();
?>
