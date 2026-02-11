<?php
/**
 * Color Helper Functions for Product Management
 */

/**
 * Get all available colors for a product
 * @param PDO $pdo Database connection
 * @param int $product_id Product ID
 * @return array Array of colors
 */
function getProductColors($pdo, $product_id) {
    $stmt = $pdo->prepare('SELECT * FROM product_colors WHERE product_id = ? AND is_active = 1 ORDER BY sort_order, color_name');
    $stmt->execute([$product_id]);
    return $stmt->fetchAll();
}

/**
 * Add a new color to a product
 * @param PDO $pdo Database connection
 * @param int $product_id Product ID
 * @param string $color_name Color name
 * @param string $color_code Color hex code
 * @param array $files $_FILES array for image uploads
 * @param string $product_slug Product slug for naming
 * @param string $category_slug Category slug for folder mapping
 * @return int Color ID
 */
function addProductColor($pdo, $product_id, $color_name, $color_code, $files, $product_slug, $category_slug) {
    // Process images for this color
    $image_result = processColorImages($files, $product_slug, $category_slug, strtolower($color_name));
    
    $stmt = $pdo->prepare('INSERT INTO product_colors (product_id, color_name, color_code, front_image, back_image, sort_order) VALUES (?, ?, ?, ?, ?, ?)');
    $stmt->execute([
        $product_id,
        $color_name,
        $color_code,
        $image_result['front_image'],
        $image_result['back_image'],
        getNextColorSortOrder($pdo, $product_id)
    ]);
    
    return $pdo->lastInsertId();
}

/**
 * Update a product color
 * @param PDO $pdo Database connection
 * @param int $color_id Color ID
 * @param string $color_name Color name
 * @param string $color_code Color hex code
 * @param array $files $_FILES array for image uploads
 * @param string $product_slug Product slug for naming
 * @param string $category_slug Category slug for folder mapping
 * @return bool Success status
 */
function updateProductColor($pdo, $color_id, $color_name, $color_code, $files, $product_slug, $category_slug) {
    // Get current color info
    $stmt = $pdo->prepare('SELECT * FROM product_colors WHERE id = ?');
    $stmt->execute([$color_id]);
    $current_color = $stmt->fetch();
    
    if (!$current_color) {
        return false;
    }
    
    // Store old image filenames for cleanup
    $old_front_image = $current_color['front_image'];
    $old_back_image = $current_color['back_image'];
    
    // Process new images if uploaded
    $image_result = processColorImages($files, $product_slug, $category_slug, strtolower($color_name));
    
    // Prepare image fields - keep existing if no new upload
    $front_image = $image_result['front_image'] ?: $current_color['front_image'];
    $back_image = $image_result['back_image'] ?: $current_color['back_image'];
    
    // Update the database
    $stmt = $pdo->prepare('UPDATE product_colors SET color_name = ?, color_code = ?, front_image = ?, back_image = ? WHERE id = ?');
    $update_success = $stmt->execute([$color_name, $color_code, $front_image, $back_image, $color_id]);
    
    // If update was successful and new images were uploaded, remove old images
    if ($update_success) {
        $folder_name = getCategoryFolder($category_slug);
        $upload_dir = __DIR__ . '/../assets/images/' . $folder_name . '/';
        
        // Remove old front image if a new one was uploaded
        if ($image_result['front_image'] && $old_front_image && $old_front_image !== $image_result['front_image']) {
            $old_front_path = $upload_dir . $old_front_image;
            if (file_exists($old_front_path)) {
                unlink($old_front_path);
                error_log("Removed old front image: {$old_front_path}");
            }
        }
        
        // Remove old back image if a new one was uploaded
        if ($image_result['back_image'] && $old_back_image && $old_back_image !== $image_result['back_image']) {
            $old_back_path = $upload_dir . $old_back_image;
            if (file_exists($old_back_path)) {
                unlink($old_back_path);
                error_log("Removed old back image: {$old_back_path}");
            }
        }
    }
    
    return $update_success;
}

/**
 * Delete a product color
 * @param PDO $pdo Database connection
 * @param int $color_id Color ID
 * @return bool Success status
 */
function deleteProductColor($pdo, $color_id) {
    // Get color info for image cleanup
    $stmt = $pdo->prepare('SELECT pc.*, p.slug as product_slug, c.slug as category_slug FROM product_colors pc JOIN products p ON pc.product_id = p.id JOIN categories c ON p.category_id = c.id WHERE pc.id = ?');
    $stmt->execute([$color_id]);
    $color = $stmt->fetch();
    
    if ($color) {
        // Delete color images
        if ($color['front_image'] || $color['back_image']) {
            deleteColorImages($color['front_image'], $color['back_image'], $color['category_slug']);
        }
        
        // Delete from database
        $stmt = $pdo->prepare('DELETE FROM product_colors WHERE id = ?');
        return $stmt->execute([$color_id]);
    }
    
    return false;
}

/**
 * Process images for a specific color
 * @param array $files $_FILES array
 * @param string $product_slug Product slug
 * @param string $category_slug Category slug
 * @param string $color_name Color name
 * @return array Result array
 */
function processColorImages($files, $product_slug, $category_slug, $color_name) {
    $result = [
        'front_image' => null,
        'back_image' => null,
        'errors' => []
    ];
    
    // Map category slugs to folder names - use the same mapping as getCategoryFolder
    $folder_name = getCategoryFolder($category_slug);
    $upload_dir = __DIR__ . '/../assets/images/' . $folder_name . '/';
    
    // Ensure upload directory exists
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    // Process front image
    if (isset($files['front_image']) && $files['front_image']['error'] === UPLOAD_ERR_OK) {
        $front_result = processSingleColorImage($files['front_image'], $upload_dir, $product_slug, $color_name, 'front');
        if ($front_result['success']) {
            $result['front_image'] = $front_result['filename'];
        } else {
            $result['errors'][] = 'Front image: ' . $front_result['error'];
        }
    }
    
    // Process back image
    if (isset($files['back_image']) && $files['back_image']['error'] === UPLOAD_ERR_OK) {
        $back_result = processSingleColorImage($files['back_image'], $upload_dir, $product_slug, $color_name, 'back');
        if ($back_result['success']) {
            $result['back_image'] = $back_result['filename'];
        } else {
            $result['errors'][] = 'Back image: ' . $back_result['error'];
        }
    }
    
    return $result;
}

/**
 * Process a single color image
 * @param array $file $_FILES array element
 * @param string $upload_dir Upload directory path
 * @param string $product_slug Product slug
 * @param string $color_name Color name
 * @param string $side 'front' or 'back'
 * @return array Result array
 */
function processSingleColorImage($file, $upload_dir, $product_slug, $color_name, $side) {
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

    // We will save everything as PNG, so force extension to .png
    $filename = $product_slug . '_' . $color_name . '_' . $side . '.png';
    $filepath = $upload_dir . $filename;

    // Remove existing file if it exists
    if (file_exists($filepath)) {
        unlink($filepath);
        error_log("Removed existing image before upload: {$filepath}");
    }

    // Detect image type using exif_imagetype for reliable detection
    $imageType = @exif_imagetype($file['tmp_name']);

    if (!$imageType) {
        return ['success' => false, 'error' => 'Could not determine image type.'];
    }

    // Convert image to PNG if needed and save
    switch ($imageType) {
        case IMAGETYPE_PNG:
            // If PNG, just move it
            if (move_uploaded_file($file['tmp_name'], $filepath)) {
                return ['success' => true, 'filename' => $filename];
            } else {
                return ['success' => false, 'error' => 'Failed to save PNG image.'];
            }

        case IMAGETYPE_JPEG:
            $img = imagecreatefromjpeg($file['tmp_name']);
            if ($img && imagepng($img, $filepath)) {
                imagedestroy($img);
                return ['success' => true, 'filename' => $filename];
            } else {
                return ['success' => false, 'error' => 'Failed to convert JPG to PNG.'];
            }

        case IMAGETYPE_GIF:
            $img = imagecreatefromgif($file['tmp_name']);
            if ($img && imagepng($img, $filepath)) {
                imagedestroy($img);
                return ['success' => true, 'filename' => $filename];
            } else {
                return ['success' => false, 'error' => 'Failed to convert GIF to PNG.'];
            }

        default:
            return ['success' => false, 'error' => 'Unsupported image format.'];
    }
}


/**
 * Delete color images
 * @param string $front_image Front image filename
 * @param string $back_image Back image filename
 * @param string $category_slug Category slug
 */
function deleteColorImages($front_image, $back_image, $category_slug) {
    $folder_name = getCategoryFolder($category_slug);
    $upload_dir = __DIR__ . '/../assets/images/' . $folder_name . '/';
    
    if ($front_image && file_exists($upload_dir . $front_image)) {
        unlink($upload_dir . $front_image);
    }
    
    if ($back_image && file_exists($upload_dir . $back_image)) {
        unlink($upload_dir . $back_image);
    }
}

/**
 * Get next sort order for colors
 * @param PDO $pdo Database connection
 * @param int $product_id Product ID
 * @return int Next sort order
 */
function getNextColorSortOrder($pdo, $product_id) {
    $stmt = $pdo->prepare('SELECT MAX(sort_order) FROM product_colors WHERE product_id = ?');
    $stmt->execute([$product_id]);
    $max_order = $stmt->fetchColumn();
    return ($max_order ?: 0) + 1;
}

/**
 * Get predefined color options
 * @return array Array of color options
 */
function getPredefinedColors() {
    return [
        ['name' => 'Black', 'code' => '#000000'],
        ['name' => 'White', 'code' => '#FFFFFF'],
        ['name' => 'Gray', 'code' => '#808080'],
        ['name' => 'Navy', 'code' => '#000080'],
        ['name' => 'Red', 'code' => '#FF0000'],
        ['name' => 'Green', 'code' => '#008000'],
        ['name' => 'Blue', 'code' => '#0000FF'],
        ['name' => 'Yellow', 'code' => '#FFFF00'],
        ['name' => 'Orange', 'code' => '#FFA500'],
        ['name' => 'Purple', 'code' => '#800080'],
        ['name' => 'Pink', 'code' => '#FFC0CB'],
        ['name' => 'Brown', 'code' => '#A52A2A']
    ];
}

/**
 * Get folder name for category slug
 * @param string $category_slug Category slug
 * @return string Folder name
 */
function getCategoryFolder($category_slug) {
    $normalized_slug = strtolower(trim($category_slug));
    
    $folder_mapping = [
        'tshirt' => 't-shirts',
        't-shirt' => 't-shirts',
        't-shirts' => 't-shirts',
        'shirt' => 't-shirts',
        'shirts' => 't-shirts',
        'hoodie' => 'hoodie',
        'hoodies' => 'hoodie',
        'cap' => 'caps',
        'caps' => 'caps',
        'hat' => 'caps',
        'hats' => 'caps',
        'accessories' => 'accessories',
        'accessory' => 'accessories'
    ];
    
    if (isset($folder_mapping[$normalized_slug])) {
        return $folder_mapping[$normalized_slug];
    }

    // Unknown category: return slug as folder name (folder will be created if missing)
    return $normalized_slug;
}
