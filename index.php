<?php
session_start();

// Redirect to dashboard if already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard/index.php');
    exit();
}

// Otherwise redirect to login
header('Location: auth/login.php');
exit();
?>
