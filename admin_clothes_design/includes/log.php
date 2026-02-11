<?php
// admin_clothes_design/includes/log.php
// Helper for logging admin actions to admin_logs table

require_once __DIR__ . '/db.php';

function log_admin_action($admin_id, $action, $entity = null, $entity_id = null, $description = null) {
    global $pdo;
    if (!$admin_id) return;
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? null;
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? null;
    $stmt = $pdo->prepare("INSERT INTO admin_logs (admin_id, action, entity, entity_id, description, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$admin_id, $action, $entity, $entity_id, $description, $ip_address, $user_agent]);
} 
