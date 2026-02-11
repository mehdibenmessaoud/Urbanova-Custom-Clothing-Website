<?php
/**
 * Image Helper Functions for Product Management
 */

/**
 * Process and save product images
 * @param array $files $_FILES array
 * @param string $product_slug Product slug for naming
 * @param string $category_slug Category slug for folder mapping
 * @param string $color Color for naming (default: black)
 * @return array Array with front_image and back_image paths
 */
function processProductImages($files, $product_slug, $category_slug, $color = 'black') {
    $result = [
        'front_image' => null,
        'back_image' => null,
        'errors' => []
    ];
    
    // Map category slugs to folder names
    $folder_mapping = [
        'tshirt' => 't-shirts',
        'hoodie' => 'hoodie', 
        'cap' => 'caps',
        'accessories' => 'accessories'
    ];
    
    $folder_name = $folder_mapping[$category_slug] ?? 't-shirts';
    $upload_dir = __DIR__ . '/../assets/images/' . $folder_name . '/';
    
    // Ensure upload directory exists
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    // Process front image
    if (isset($files['front_image']) && $files['front_image']['error'] === UPLOAD_ERR_OK) {
        $front_result = processSingleImage($files['front_image'], $upload_dir, $product_slug, $color, 'front');
        if ($front_result['success']) {
            $result['front_image'] = $front_result['filename'];
        } else {
            $result['errors'][] = 'Front image: ' . $front_result['error'];
        }
    }
    
    // Process back image
    if (isset($files['back_image']) && $files['back_image']['error'] === UPLOAD_ERR_OK) {
        $back_result = processSingleImage($files['back_image'], $upload_dir, $product_slug, $color, 'back');
        if ($back_result['success']) {
            $result['back_image'] = $back_result['filename'];
        } else {
            $result['errors'][] = 'Back image: ' . $back_result['error'];
        }
    }
    
    return $result;
}

/**
 * Process a single image file
 * @param array $file $_FILES array element
 * @param string $upload_dir Upload directory path
 * @param string $product_slug Product slug
 * @param string $color Color
 * @param string $side 'front' or 'back'
 * @return array Result array with success status and filename/error
 */
function processSingleImage($file, $upload_dir, $product_slug, $color, $side) {
    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
    $max_size = 5 * 1024 * 1024; // 5MB
    
    // Validate file type
    if (!in_array($file['type'], $allowed_types)) {
        return ['success' => false, 'error' => 'Invalid file type. Only JPG, PNG, and GIF are allowed.'];
    }
    
    // Validate file size
    if ($file['size'] > $max_size) {
        return ['success' => false, 'error' => 'File too large. Maximum size is 5MB.'];
    }
    
    // Generate filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = $product_slug . '_' . $color . '_' . $side . '.' . $extension;
    $filepath = $upload_dir . $filename;
    
    // Check if file already exists and create backup
    if (file_exists($filepath)) {
        $backup_filename = $product_slug . '_' . $color . '_' . $side . '_backup_' . time() . '.' . $extension;
        rename($filepath, $upload_dir . $backup_filename);
    }
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        // Create duplicate for different colors if needed
        createColorVariants($filepath, $upload_dir, $product_slug, $side);
        
        return ['success' => true, 'filename' => $filename];
    } else {
        return ['success' => false, 'error' => 'Failed to save file.'];
    }
}

/**
 * Create color variants of the uploaded image
 * @param string $source_path Source image path
 * @param string $upload_dir Upload directory
 * @param string $product_slug Product slug
 * @param string $side 'front' or 'back'
 */
function createColorVariants($source_path, $upload_dir, $product_slug, $side) {
    $colors = ['white', 'gray', 'navy', 'red', 'green', 'blue'];
    $extension = pathinfo($source_path, PATHINFO_EXTENSION);
    
    foreach ($colors as $color) {
        $variant_filename = $product_slug . '_' . $color . '_' . $side . '.' . $extension;
        $variant_path = $upload_dir . $variant_filename;
        
        // Only create if it doesn't exist
        if (!file_exists($variant_path)) {
            copy($source_path, $variant_path);
        }
    }
}

/**
 * Delete product images
 * @param string $front_image Front image filename
 * @param string $back_image Back image filename
 * @param string $category_slug Category slug
 */
function deleteProductImages($front_image, $back_image, $category_slug) {
    $folder_mapping = [
        'tshirt' => 't-shirts',
        'hoodie' => 'hoodie', 
        'cap' => 'caps',
        'accessories' => 'accessories'
    ];
    
    $folder_name = $folder_mapping[$category_slug] ?? 't-shirts';
    $upload_dir = __DIR__ . '/../assets/images/' . $folder_name . '/';
    
    if ($front_image && file_exists($upload_dir . $front_image)) {
        unlink($upload_dir . $front_image);
    }
    
    if ($back_image && file_exists($upload_dir . $back_image)) {
        unlink($upload_dir . $back_image);
    }
}

/**
 * Get category folder mapping
 * @param string $category_slug Category slug
 * @return string Folder name
 */
function getCategoryFolder($category_slug) {
    $folder_mapping = [
        'tshirt' => 't-shirts',
        'hoodie' => 'hoodie', 
        'cap' => 'caps',
        'accessories' => 'accessories'
    ];
    
    return $folder_mapping[$category_slug] ?? 't-shirts';
}

/**
 * Get category slug from category ID
 * @param PDO $pdo Database connection
 * @param int $category_id Category ID
 * @return string Category slug
 */
function getCategorySlug($pdo, $category_id) {
    $stmt = $pdo->prepare('SELECT slug FROM categories WHERE id = ?');
    $stmt->execute([$category_id]);
    $result = $stmt->fetch();
    return $result ? $result['slug'] : 'tshirt';
} 