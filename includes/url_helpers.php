<?php
/**
 * Enhanced URL generation functions for GEO optimization
 */

/**
 * Generate canonical product URL
 */
function product_url($product) {
    if (isset($product['slug']) && !empty($product['slug'])) {
        return base_url('product/' . $product['slug']);
    }
    // Fallback for products without slugs
    return base_url('product/' . $product['id']);
}

/**
 * Generate canonical design preview URL
 */
function design_preview_url($design) {
    if (isset($design['slug']) && !empty($design['slug'])) {
        return base_url('design-preview/' . $design['slug']);
    }
    // Fallback for designs without slugs
    return base_url('design-preview/' . $design['id']);
}

/**
 * Generate canonical blog URL
 */
function blog_url($article) {
    if (isset($article['slug']) && !empty($article['slug'])) {
        return base_url('blog/' . $article['slug']);
    }
    return base_url('blog/' . $article['id']);
}

/**
 * Generate canonical pagination URL
 */
function pagination_url($base_path, $page, $params = []) {
    $url = base_url($base_path);
    
    if ($page > 1) {
        $url .= '/page/' . $page;
    }
    
    if (!empty($params)) {
        $url .= '?' . http_build_query($params);
    }
    
    return $url;
}

/**
 * Generate canonical tag URL
 */
function tag_url($tag) {
    return base_url('blog/tag/' . urlencode($tag));
}

/**
 * Generate canonical category URL
 */
function category_url($category) {
    return base_url('blog/category/' . urlencode($category));
}

/**
 * Check if current URL is canonical
 */
function is_canonical_url($expected_url) {
    $current_url = $_SERVER['REQUEST_URI'];
    $canonical_url = parse_url($expected_url, PHP_URL_PATH);
    
    return $current_url === $canonical_url;
}

/**
 * Redirect to canonical URL if needed
 */
function redirect_to_canonical($canonical_url, $status_code = 301) {
    if (!is_canonical_url($canonical_url)) {
        header("Location: " . $canonical_url, true, $status_code);
        exit();
    }
}

if (!function_exists('generate_slug')) {
/**
 * Generate URL-friendly slug
 */
function generate_slug($text) {
    // Convert to lowercase
    $slug = strtolower($text);
    
    // Replace spaces with hyphens
    $slug = preg_replace('/\s+/', '-', $slug);
    
    // Remove special characters except hyphens
    $slug = preg_replace('/[^a-z0-9-]/', '', $slug);
    
    // Remove multiple consecutive hyphens
    $slug = preg_replace('/-+/', '-', $slug);
    
    // Remove leading and trailing hyphens
    $slug = trim($slug, '-');
    
    return $slug;
}
}

if (!function_exists('ensure_unique_slug')) {
/**
 * Ensure unique slug
 */
function ensure_unique_slug($table, $slug, $exclude_id = null) {
    global $pdo;
    
    $original_slug = $slug;
    $counter = 1;
    
    do {
        $sql = "SELECT COUNT(*) FROM $table WHERE slug = ?";
        $params = [$slug];
        
        if ($exclude_id) {
            $sql .= " AND id != ?";
            $params[] = $exclude_id;
        }
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $exists = $stmt->fetchColumn() > 0;
        
        if ($exists) {
            $slug = $original_slug . '-' . $counter;
            $counter++;
        }
    } while ($exists);
    
    return $slug;
}
}

/**
 * Generate clean internal links
 */
function clean_internal_link($type, $data, $params = []) {
    switch ($type) {
        case 'product':
            return product_url($data);
        case 'design':
            return design_preview_url($data);
        case 'blog':
            return blog_url($data);
        case 'tag':
            return tag_url($data);
        case 'category':
            return category_url($data);
        case 'pagination':
            return pagination_url($params['base'], $params['page'], $params['extra'] ?? []);
        default:
            return base_url($type);
    }
}

/**
 * Validate and clean URL parameters
 */
function clean_url_params($params, $allowed_params = []) {
    $clean_params = [];
    
    foreach ($params as $key => $value) {
        if (in_array($key, $allowed_params)) {
            $clean_params[$key] = htmlspecialchars($value);
        }
    }
    
    return $clean_params;
}

/**
 * Generate breadcrumb URLs
 */
function breadcrumb_url($type, $data = null) {
    switch ($type) {
        case 'home':
            return base_url();
        case 'shop':
            return base_url('shop');
        case 'blog':
            return base_url('blog');
        case 'product':
            return product_url($data);
        case 'category':
            return category_url($data);
        case 'tag':
            return tag_url($data);
        default:
            return base_url($type);
    }
}
?> 