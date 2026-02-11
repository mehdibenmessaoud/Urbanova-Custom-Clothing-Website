<?php
// Admin Clothes Design - CSRF Protection
require_once __DIR__ . '/config.php';

function generate_csrf_token() {
    if (empty($_SESSION[$GLOBALS['csrf_token_name']])) {
        $_SESSION[$GLOBALS['csrf_token_name']] = bin2hex(random_bytes(32));
    }
    return $_SESSION[$GLOBALS['csrf_token_name']];
}

function validate_csrf_token($token) {
    return isset($_SESSION[$GLOBALS['csrf_token_name']]) && hash_equals($_SESSION[$GLOBALS['csrf_token_name']], $token);
}

function csrf_input() {
    $token = generate_csrf_token();
    echo '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token) . '">';
} 
