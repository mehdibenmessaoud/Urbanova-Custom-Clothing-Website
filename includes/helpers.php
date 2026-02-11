<?php
/**
 * Format a price with currency symbol
 * 
 * @param float $price The price to format
 * @param string $currency The currency symbol to use (default: $)
 * @return string The formatted price
 */
function format_price($price, $currency = '$') {
    return $currency . number_format($price, 2);
}

/**
 * Set a flash message in the session
 * 
 * @param string $type The type of message (success, error, warning, info)
 * @param string $message The message to display
 */
function set_flash_message($type, $message) {
    $_SESSION['flash_message'] = $message;
    $_SESSION['flash_type'] = $type;
}

/**
 * Get the current page URL with query parameters
 * 
 * @return string The current URL
 */
function get_current_url() {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    return $protocol . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
}

/**
 * Sanitize user input
 * 
 * @param string $input The input to sanitize
 * @return string The sanitized input
 */
function sanitize_input($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/**
 * Check if a string is a valid email address
 * 
 * @param string $email The email to validate
 * @return bool Whether the email is valid
 */
function is_valid_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Format a date to a readable format
 * 
 * @param string $date The date to format
 * @param string $format The format to use (default: 'F j, Y')
 * @return string The formatted date
 */
function format_date($date, $format = 'F j, Y') {
    return date($format, strtotime($date));
}

/**
 * Truncate text to a specified length
 * 
 * @param string $text The text to truncate
 * @param int $length The maximum length
 * @param string $append The string to append if truncated (default: '...')
 * @return string The truncated text
 */
function truncate_text($text, $length = 100, $append = '...') {
    if (strlen($text) <= $length) {
        return $text;
    }
    
    $text = substr($text, 0, $length);
    $text = substr($text, 0, strrpos($text, ' '));
    
    return $text . $append;
} 
