<?php
require_once __DIR__ . '/../includes/auth.php';
// requireAdmin();
$auth = new AdminAuth();
$auth->logout();
header('Location: login.php');
exit; 
