<?php
// admin/logout.php
require_once '../db.php';
require_once 'auth.php';

logoutAdmin();

// If no customer session remains, destroy entirely
if (!isLoggedIn()) {
    session_destroy();
}

header('Location: login.php');
exit;