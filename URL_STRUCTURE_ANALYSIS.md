# URL Structure & Consistency Analysis for GEO Optimization

## Current State Analysis

### ✅ **Good Practices Already Implemented**

#### 1. Clean URL Generation Function
```php
// Found in includes/header.php
function base_url($path = '') {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
    $domain = $_SERVER['HTTP_HOST'];
    $base = $protocol . $domain . BASE_URL . '/';
    return $base . ltrim($path, '/');
}
```

#### 2. .htaccess Clean URL Rules
```apache
# Clean URLs for products and blogs
RewriteRule ^products/([a-zA-Z0-9-]+)/?$ product.php?slug=$1 [L,QSA]
RewriteRule ^blog/([a-zA-Z0-9-]+)/?$ blog.php?slug=$1 [L,QSA]

# Blog tag and category clean URLs
RewriteRule ^blog/tag/([^/]+)/?$ blog/tag.php?tag=$1 [L,QSA]
RewriteRule ^blog/category/([^/]+)/?$ blog/category.php?category=$1 [L,QSA]
```

### ❌ **Issues Found Requiring Fixes**

#### 1. Inconsistent Product URL Generation
**Problem**: Some product links still use ID-based URLs instead of slugs

**Current problematic code found:**
```php
// In blog.php - Lines 297, 302
<a href="<?= base_url('product?id=' . $prod['id']) ?>">
<a href="<?= base_url('product?id=' . $prod['id']) ?>"><?= htmlspecialchars($prod['name']) ?></a>

// In index.php - Lines 231, 256, 296, 321
<a href="<?= base_url('design-preview?id=' . $design['id']) ?>" class="overlay-btn">
<a href="<?= base_url('design-preview?id=' . $design['id']) ?>" class="view-btn">
```

**Should be:**
```php
<a href="<?= base_url('product/' . $prod['slug']) ?>">
<a href="<?= base_url('design-preview/' . $design['slug']) ?>">
```

#### 2. Missing Canonical URL Redirects
**Problem**: No 301 redirects for old URL formats

**Missing redirects needed:**
- `product.php?id=X` → `product/X-slug`
- `design-preview.php?id=X` → `design-preview/X-slug`
- `blog/index.php?page=1` → `blog/`
- `blog/tag.php?tag=clothe` → `blog/tag/clothe`

#### 3. Pagination URLs with Parameters
**Problem**: Pagination still uses query parameters instead of clean URLs

**Current:**
```php
// In shop.php - Lines 319, 335, 347
<a href="<?= base_url('shop?page=' . ($page - 1)) ?>"
<a href="<?= base_url('shop?page=' . $i) ?>"
<a href="<?= base_url('shop?page=' . ($page + 1)) ?>"
```

**Should be:**
```php
<a href="<?= base_url('shop/page/' . ($page - 1)) ?>"
<a href="<?= base_url('shop/page/' . $i) ?>"
<a href="<?= base_url('shop/page/' . ($page + 1)) ?>"
```

## Implementation Plan

### 1. Enhanced URL Generation Functions

Create a new file: `includes/url_helpers.php`

```php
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
?>
```

### 2. Enhanced .htaccess Rules

Update `.htaccess` with comprehensive redirect rules:

```apache
RewriteEngine On
RewriteBase /Urbanova/

# Force HTTPS (comment out on localhost if you don't use SSL)
# RewriteCond %{HTTPS} !=on
# RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]

# Redirect old product URLs to clean URLs
RewriteCond %{QUERY_STRING} ^id=([0-9]+)$
RewriteRule ^product\.php$ /Urbanova/product/$1? [R=301,L]

# Redirect old design preview URLs to clean URLs
RewriteCond %{QUERY_STRING} ^id=([0-9]+)$
RewriteRule ^design-preview\.php$ /Urbanova/design-preview/$1? [R=301,L]

# Redirect old blog URLs to clean URLs
RewriteCond %{QUERY_STRING} ^id=([0-9]+)$
RewriteRule ^blog\.php$ /Urbanova/blog/$1? [R=301,L]

# Redirect old pagination URLs
RewriteCond %{QUERY_STRING} ^page=([0-9]+)$
RewriteRule ^shop\.php$ /Urbanova/shop/page/$1? [R=301,L]

RewriteCond %{QUERY_STRING} ^page=([0-9]+)$
RewriteRule ^blog/index\.php$ /Urbanova/blog/page/$1? [R=301,L]

# Redirect old tag URLs
RewriteCond %{QUERY_STRING} ^tag=([^&]+)$
RewriteRule ^blog/tag\.php$ /Urbanova/blog/tag/$1? [R=301,L]

# Redirect old category URLs
RewriteCond %{QUERY_STRING} ^category=([^&]+)$
RewriteRule ^blog/category\.php$ /Urbanova/blog/category/$1? [R=301,L]

# Clean URLs for products and blogs
RewriteRule ^products/([a-zA-Z0-9-]+)/?$ product.php?slug=$1 [L,QSA]
RewriteRule ^product/([a-zA-Z0-9-]+)/?$ product.php?slug=$1 [L,QSA]
RewriteRule ^blog/([a-zA-Z0-9-]+)/?$ blog.php?slug=$1 [L,QSA]

# Clean URLs for design previews
RewriteRule ^design-preview/([a-zA-Z0-9-]+)/?$ design-preview.php?slug=$1 [L,QSA]

# Clean pagination URLs
RewriteRule ^shop/page/([0-9]+)/?$ shop.php?page=$1 [L,QSA]
RewriteRule ^blog/page/([0-9]+)/?$ blog/index.php?page=$1 [L,QSA]

# Blog tag and category clean URLs
RewriteRule ^blog/tag/([^/]+)/?$ blog/tag.php?tag=$1 [L,QSA]
RewriteRule ^blog/category/([^/]+)/?$ blog/category.php?category=$1 [L,QSA]

# Main pages (existing rules)
RewriteRule ^/?$ index.php [L,QSA]
RewriteRule ^cart/?$ cart.php [L,QSA]
RewriteRule ^checkout/?$ checkout.php [L,QSA]
RewriteRule ^account/?$ account.php [L,QSA]
RewriteRule ^about/?$ about.php [L,QSA]
RewriteRule ^contact/?$ contact.php [L,QSA]
RewriteRule ^faq/?$ faq.php [L,QSA]
RewriteRule ^login/?$ login.php [L,QSA]
RewriteRule ^register/?$ register.php [L,QSA]
RewriteRule ^logout/?$ logout.php [L,QSA]
RewriteRule ^my-designs/?$ my-designs.php [L,QSA]
RewriteRule ^orders/?$ orders.php [L,QSA]
RewriteRule ^profile/?$ profile.php [L,QSA]
RewriteRule ^favorites/?$ favorites.php [L,QSA]
RewriteRule ^reviews/?$ reviews.php [L,QSA]
RewriteRule ^designs/?$ designs.php [L,QSA]
RewriteRule ^pricing/?$ pricing.php [L,QSA]
RewriteRule ^terms/?$ terms.php [L,QSA]
RewriteRule ^reset-password/?$ reset-password.php [L,QSA]
RewriteRule ^forgot-password/?$ forgot-password.php [L,QSA]
RewriteRule ^resend-verification/?$ resend-verification.php [L,QSA]
RewriteRule ^verify/?$ verify.php [L,QSA]
RewriteRule ^verify-email/?$ verify-email.php [L,QSA]
RewriteRule ^resend_code/?$ resend_code.php [L,QSA]
RewriteRule ^save_design/?$ save_design.php [L,QSA]
RewriteRule ^load_design/?$ load_design.php [L,QSA]
RewriteRule ^design-preview/?$ design-preview.php [L,QSA]
RewriteRule ^design-studio/?$ design-studio.php [L,QSA]
RewriteRule ^order-confirmation/?$ order-confirmation.php [L,QSA]
RewriteRule ^my-reports/?$ my-reports.php [L,QSA]
RewriteRule ^debug-orders/?$ debug-orders.php [L,QSA]
RewriteRule ^privacy/?$ privacy.php [L,QSA]

# Shop and pagination
RewriteRule ^shop/?$ shop.php [L,QSA]

# Remove trailing slashes from URLs (except directories)
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)/$ /$1 [L,R=301]

DirectoryIndex index.php

# Handle 404 errors
ErrorDocument 404 /index.php

# Security headers
<IfModule mod_headers.c>
    Header always set X-Content-Type-Options nosniff
    Header always set X-Frame-Options DENY
    Header always set X-XSS-Protection "1; mode=block"
</IfModule>

# Prevent access to sensitive files
<FilesMatch "\\.(env|log|sql|config\\.php)$">
    Require all denied
</FilesMatch>

# GZIP Compression
<IfModule mod_deflate.c>
    AddOutputFilterByType DEFLATE text/html text/css application/javascript application/json image/svg+xml
</IfModule>

# Browser Caching
<IfModule mod_expires.c>
    ExpiresActive On
    ExpiresByType image/webp "access plus 1 year"
    ExpiresByType image/png "access plus 1 year"
    ExpiresByType image/jpeg "access plus 1 year"
    ExpiresByType image/gif "access plus 1 year"
    ExpiresByType text/css "access plus 1 month"
    ExpiresByType application/javascript "access plus 1 month"
    ExpiresByType application/json "access plus 1 month"
</IfModule>
```

### 3. PHP Redirect Implementation

Add redirect logic to key files:

#### A. product.php - Add canonical redirect
```php
// Add at the beginning of product.php after getting product data
if (isset($product['slug']) && !empty($product['slug'])) {
    $canonical_url = base_url('product/' . $product['slug']);
    redirect_to_canonical($canonical_url);
}
```

#### B. blog.php - Add canonical redirect
```php
// Add at the beginning of blog.php after getting article data
if (isset($article['slug']) && !empty($article['slug'])) {
    $canonical_url = base_url('blog/' . $article['slug']);
    redirect_to_canonical($canonical_url);
}
```

#### C. design-preview.php - Add canonical redirect
```php
// Add at the beginning of design-preview.php after getting design data
if (isset($design['slug']) && !empty($design['slug'])) {
    $canonical_url = base_url('design-preview/' . $design['slug']);
    redirect_to_canonical($canonical_url);
}
```

### 4. Update Existing Files

#### A. Fix blog.php product links
```php
// Replace lines 297, 302 in blog.php
<a href="<?= product_url($prod) ?>">
<img src="<?= htmlspecialchars($prod['image_url'] ?? base_url('assets/images/placeholder.jpg')) ?>" class="card-img-top" alt="<?= htmlspecialchars($prod['name']) ?>">
</a>
<a href="<?= product_url($prod) ?>"><?= htmlspecialchars($prod['name']) ?></a>
```

#### B. Fix index.php design preview links
```php
// Replace design preview links in index.php
<a href="<?= design_preview_url($design) ?>" class="overlay-btn">Preview design: <?= htmlspecialchars($design['name']) ?></a>
<a href="<?= design_preview_url($design) ?>" class="view-btn">View design: <?= htmlspecialchars($design['name']) ?></a>
```

#### C. Fix shop.php pagination
```php
// Replace pagination links in shop.php
<a href="<?= pagination_url('shop', $page - 1) ?>" class="page-link">
<a href="<?= pagination_url('shop', $i) ?>" class="page-link">
<a href="<?= pagination_url('shop', $page + 1) ?>" class="page-link">
```

### 5. Database Schema Updates

Add slug fields to tables if missing:

```sql
-- Add slug field to products table if not exists
ALTER TABLE products ADD COLUMN slug VARCHAR(255) UNIQUE;
ALTER TABLE products ADD INDEX idx_slug (slug);

-- Add slug field to designs table if not exists
ALTER TABLE designs ADD COLUMN slug VARCHAR(255) UNIQUE;
ALTER TABLE designs ADD INDEX idx_slug (slug);

-- Add slug field to blog_posts table if not exists
ALTER TABLE blog_posts ADD COLUMN slug VARCHAR(255) UNIQUE;
ALTER TABLE blog_posts ADD INDEX idx_slug (slug);
```

### 6. Slug Generation Function

Add to `includes/url_helpers.php`:

```php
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
```

## Implementation Checklist

### ✅ **Immediate Actions Required**

1. **Create `includes/url_helpers.php`** with enhanced URL generation functions
2. **Update `.htaccess`** with comprehensive redirect rules
3. **Add redirect logic** to product.php, blog.php, and design-preview.php
4. **Fix existing links** in blog.php, index.php, and shop.php
5. **Add slug fields** to database tables if missing
6. **Implement slug generation** for new content

### 🎯 **GEO Benefits**

- **Clean URLs**: Better AI crawler understanding
- **Consistent Structure**: Reduced ambiguity for AI models
- **301 Redirects**: Proper canonical URL handling
- **Slug-based URLs**: More descriptive and SEO-friendly
- **Pagination Clean URLs**: Better content organization

### 📊 **Expected Impact**

- **Improved AI Discovery**: Clean URLs are easier for AI models to parse
- **Better SEO**: Consistent URL structure improves search rankings
- **Reduced Duplicate Content**: Proper canonical URL handling
- **Enhanced User Experience**: Cleaner, more professional URLs
- **GEO Optimization**: Better content structure for AI comprehension

This implementation ensures your PHP project has clean, canonical URLs that are optimized for both human users and AI models like Google's Gemini. 