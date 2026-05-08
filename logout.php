<?php
require_once 'includes/db.php';

// Logout handler
session_destroy();
header("Location: login.php?logout=1");
exit();
?>
