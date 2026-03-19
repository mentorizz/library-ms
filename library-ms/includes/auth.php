<?php
session_start();
function require_login() {
    if (!isset($_SESSION['admin_logged_in'])) {
        header('Location: ../admin/login.php'); // Create basic login.php if needed
        exit;
    }
}
?>
