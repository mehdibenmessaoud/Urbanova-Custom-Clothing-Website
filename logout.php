<?php
require_once 'config/config.php';
require_once 'includes/auth.php';

$auth = new Auth($pdo);
$auth->logout();

// Redirect to home page
header('Location: ' . base_url());
exit; 
