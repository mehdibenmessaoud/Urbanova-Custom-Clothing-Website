<?php
// Start output buffering to prevent any accidental output before JSON
ob_start();
require_once '../config/config.php';
require_once '../includes/color_helper.php';

header('Content-Type: application/json');

// Check if user is logged in
session_start();
if (!isset($_SESSION['user_id'])) {
    ob_end_clean();
    echo json_encode(['success' => false, 'message' => 'User not authenticated']);
    exit;
}

// Get parameters
$product_id = (int)($_POST['product_id'] ?? 0);
$color_id = (int)($_POST['color_id'] ?? 0);
$product_slug = trim($_POST['product_slug'] ?? '');
$category_slug = trim($_POST['category_slug'] ?? '');

if (!$product_id || !$color_id || !$product_slug || !$category_slug) {
    ob_end_clean();
    echo json_encode(['success' => false, 'message' => 'Missing required parameters']);
    exit;
}

try {
    $pdo = (new Database())->getPdo();
    
    // Get color information
    $stmt = $pdo->prepare('SELECT * FROM product_colors WHERE id = ? AND product_id = ?');
    $stmt->execute([$color_id, $product_id]);
    $color = $stmt->fetch();
    
    if (!$color) {
        ob_end_clean();
        echo json_encode(['success' => false, 'message' => 'Color not found']);
        exit;
    }
    
    // Get category folder mapping - use the same mapping as color_helper.php
    $folder_name = getCategoryFolder($category_slug);
    $upload_dir = __DIR__ . '/../assets/images/' . $folder_name . '/';
    
    // Debug information
    error_log("Category slug: {$category_slug}");
    error_log("Mapped folder: {$folder_name}");
    error_log("Upload directory: {$upload_dir}");
    
    // Ensure upload directory exists
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
        error_log("Created directory: {$upload_dir}");
    }
    
    $duplicated_files = [];
    $errors = [];
    
    // Duplicate front image if it exists
    if ($color['front_image']) {
        $source_path = $upload_dir . $color['front_image'];
        $color_name_lower = strtolower($color['color_name']);
        $new_filename = $product_slug . '_' . $color_name_lower . '_front.png';
        $destination_path = $upload_dir . $new_filename;
        
        if (file_exists($source_path)) {
            if (copy($source_path, $destination_path)) {
                error_log("Successfully duplicated front image: {$source_path} → {$destination_path}");
                $duplicated_files[] = [
                    'type' => 'front',
                    'original' => $color['front_image'],
                    'new' => $new_filename,
                    'path' => $destination_path
                ];
            } else {
                error_log("Failed to duplicate front image: {$source_path} → {$destination_path}");
                $errors[] = 'Failed to duplicate front image: ' . $color['front_image'];
            }
        } else {
            error_log("Source front image not found: {$source_path}");
            $errors[] = 'Source front image not found: ' . $source_path;
        }
    }
    
    // Duplicate back image if it exists
    if ($color['back_image']) {
        $source_path = $upload_dir . $color['back_image'];
        $color_name_lower = strtolower($color['color_name']);
        $new_filename = $product_slug . '_' . $color_name_lower . '_back.png';
        $destination_path = $upload_dir . $new_filename;
        
        if (file_exists($source_path)) {
            if (copy($source_path, $destination_path)) {
                error_log("Successfully duplicated back image: {$source_path} → {$destination_path}");
                $duplicated_files[] = [
                    'type' => 'back',
                    'original' => $color['back_image'],
                    'new' => $new_filename,
                    'path' => $destination_path
                ];
            } else {
                error_log("Failed to duplicate back image: {$source_path} → {$destination_path}");
                $errors[] = 'Failed to duplicate back image: ' . $color['back_image'];
            }
        } else {
            error_log("Source back image not found: {$source_path}");
            $errors[] = 'Source back image not found: ' . $source_path;
        }
    }
    
    // If no images to duplicate, create placeholder images
    if (empty($duplicated_files) && empty($errors)) {
        $color_name_lower = strtolower($color['color_name']);
        
        // Create a simple placeholder image for front
        $front_filename = $product_slug . '_' . $color_name_lower . '_front.png';
        $front_path = $upload_dir . $front_filename;
        if (createPlaceholderImage($front_path, $color['color_code'])) {
            $duplicated_files[] = [
                'type' => 'front',
                'original' => 'placeholder',
                'new' => $front_filename,
                'path' => $front_path
            ];
        }
        
        // Create a simple placeholder image for back
        $back_filename = $product_slug . '_' . $color_name_lower . '_back.png';
        $back_path = $upload_dir . $back_filename;
        if (createPlaceholderImage($back_path, $color['color_code'])) {
            $duplicated_files[] = [
                'type' => 'back',
                'original' => 'placeholder',
                'new' => $back_filename,
                'path' => $back_path
            ];
        }
    }
    
    ob_end_clean();
    echo json_encode([
        'success' => true,
        'message' => 'Images duplicated successfully',
        'duplicated_files' => $duplicated_files,
        'errors' => $errors,
        'color_info' => [
            'color_name' => $color['color_name'],
            'color_code' => $color['color_code'],
            'folder' => $folder_name
        ]
    ]);
    
} catch (Exception $e) {
    ob_end_clean();
    echo json_encode([
        'success' => false,
        'message' => 'Failed to duplicate images: ' . $e->getMessage()
    ]);
}

/**
 * Create a simple placeholder image
 */
function createPlaceholderImage($path, $color_code) {
    // Create a 550x550 image with the color background
    $width = 550;
    $height = 550;
    
    // Create image
    $image = imagecreatetruecolor($width, $height);
    
    // Convert hex color to RGB
    $color_code = ltrim($color_code, '#');
    $r = hexdec(substr($color_code, 0, 2));
    $g = hexdec(substr($color_code, 2, 2));
    $b = hexdec(substr($color_code, 4, 2));
    
    // Create color
    $bg_color = imagecolorallocate($image, $r, $g, $b);
    
    // Fill background
    imagefill($image, 0, 0, $bg_color);
    
    // Add a simple border
    $border_color = imagecolorallocate($image, 200, 200, 200);
    imagerectangle($image, 0, 0, $width-1, $height-1, $border_color);
    
    // Save image
    $result = imagepng($image, $path);
    imagedestroy($image);
    
    return $result;
}
ob_end_clean();
?> 