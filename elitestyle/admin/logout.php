<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/admin-auth.php';

$adminAuth->logout();
header("Location: login.php");
exit();