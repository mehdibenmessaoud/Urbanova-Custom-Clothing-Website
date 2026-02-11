<?php
require_once __DIR__ . '/../config/config.php';

class Products {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    // Category methods
    public function get_categories() {
        try {
            $stmt = $this->pdo->query("SELECT * FROM categories ORDER BY name");
            return $stmt->fetchAll();
        } catch (Exception $e) {
            throw new Exception("Failed to get categories: " . $e->getMessage());
        }
    }
    
    public function get_category($category_id) {
        try {
            $stmt = $this->pdo->prepare("SELECT * FROM categories WHERE id = ?");
            $stmt->execute([$category_id]);
            return $stmt->fetch();
        } catch (Exception $e) {
            throw new Exception("Failed to get category: " . $e->getMessage());
        }
    }
    
    public function add_category($name, $description = '') {
        try {
            $slug = generate_slug($name);
            
            $stmt = $this->pdo->prepare("
                INSERT INTO categories (name, slug, description)
                VALUES (?, ?, ?)
            ");
            
            $stmt->execute([$name, $slug, $description]);
            return $this->pdo->lastInsertId();
            
        } catch (Exception $e) {
            throw new Exception("Failed to add category: " . $e->getMessage());
        }
    }
    
    // Product methods
    public function get_products($category_id = null, $limit = 12, $offset = 0, $search = '') {
        try {
            $params = [];
            $where = [];
            
            if ($category_id) {
                $where[] = "p.category_id = ?";
                $params[] = $category_id;
            }
            
            if ($search) {
                $where[] = "(p.name LIKE ? OR p.description LIKE ?)";
                $params[] = "%$search%";
                $params[] = "%$search%";
            }
            
            $where_clause = $where ? "WHERE " . implode(" AND ", $where) : "";
            
            // Get products with their variants
            $stmt = $this->pdo->prepare("
                SELECT p.*, c.name as category_name,
                       GROUP_CONCAT(
                           JSON_OBJECT(
                               'id', v.id,
                               'size', v.size,
                               'color', v.color,
                               'stock', v.stock
                           )
                       ) as variants_json
                FROM products p
                LEFT JOIN categories c ON p.category_id = c.id
                LEFT JOIN product_variants v ON p.id = v.product_id
                $where_clause
                GROUP BY p.id
                ORDER BY p.created_at DESC
                LIMIT ? OFFSET ?
            ");
            
            $params[] = $limit;
            $params[] = $offset;
            
            $stmt->execute($params);
            $products = $stmt->fetchAll();
            
            // Process variants JSON
            foreach ($products as &$product) {
                $product['variants'] = $product['variants_json'] ? json_decode('[' . $product['variants_json'] . ']', true) : [];
                unset($product['variants_json']);
            }
            
            return $products;
            
        } catch (Exception $e) {
            throw new Exception("Failed to get products: " . $e->getMessage());
        }
    }
    
    public function get_product($product_id) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT p.*, c.name as category_name
                FROM products p
                LEFT JOIN categories c ON p.category_id = c.id
                WHERE p.id = ?
            ");
            
            $stmt->execute([$product_id]);
            return $stmt->fetch();
            
        } catch (Exception $e) {
            throw new Exception("Failed to get product: " . $e->getMessage());
        }
    }
    
    public function add_product($data) {
        try {
            $this->pdo->beginTransaction();
            
            // Insert product
            $stmt = $this->pdo->prepare("
                INSERT INTO products (
                    category_id, name, slug, description,
                    price, sale_price, stock, image, is_featured
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $data['category_id'],
                $data['name'],
                generate_slug($data['name']),
                $data['description'],
                $data['price'],
                $data['sale_price'] ?? null,
                $data['stock'],
                $data['image'] ?? null,
                $data['is_featured'] ?? false
            ]);
            
            $product_id = $this->pdo->lastInsertId();
            
            // Add variants if provided
            if (!empty($data['variants'])) {
                $stmt = $this->pdo->prepare("
                    INSERT INTO product_variants (product_id, size, color, stock)
                    VALUES (?, ?, ?, ?)
                ");
                
                foreach ($data['variants'] as $variant) {
                    $stmt->execute([
                        $product_id,
                        $variant['size'],
                        $variant['color'],
                        $variant['stock']
                    ]);
                }
            }
            
            $this->pdo->commit();
            return $product_id;
            
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw new Exception("Failed to add product: " . $e->getMessage());
        }
    }
    
    public function update_product($product_id, $data) {
        try {
            $this->pdo->beginTransaction();
            
            // Update product
            $updates = [];
            $values = [];
            
            $allowed_fields = [
                'category_id', 'name', 'description', 'price',
                'sale_price', 'stock', 'image', 'is_featured'
            ];
            
            foreach ($data as $field => $value) {
                if (in_array($field, $allowed_fields)) {
                    if ($field === 'name') {
                        $updates[] = "slug = ?";
                        $values[] = generate_slug($value);
                    }
                    $updates[] = "$field = ?";
                    $values[] = $value;
                }
            }
            
            if (!empty($updates)) {
                $values[] = $product_id;
                
                $stmt = $this->pdo->prepare("
                    UPDATE products
                    SET " . implode(", ", $updates) . "
                    WHERE id = ?
                ");
                
                $stmt->execute($values);
            }
            
            // Update variants if provided
            if (!empty($data['variants'])) {
                // Delete existing variants
                $stmt = $this->pdo->prepare("DELETE FROM product_variants WHERE product_id = ?");
                $stmt->execute([$product_id]);
                
                // Add new variants
                $stmt = $this->pdo->prepare("
                    INSERT INTO product_variants (product_id, size, color, stock)
                    VALUES (?, ?, ?, ?)
                ");
                
                foreach ($data['variants'] as $variant) {
                    $stmt->execute([
                        $product_id,
                        $variant['size'],
                        $variant['color'],
                        $variant['stock']
                    ]);
                }
            }
            
            $this->pdo->commit();
            return true;
            
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw new Exception("Failed to update product: " . $e->getMessage());
        }
    }
    
    public function delete_product($product_id) {
        try {
            $stmt = $this->pdo->prepare("DELETE FROM products WHERE id = ?");
            $stmt->execute([$product_id]);
            return true;
        } catch (Exception $e) {
            throw new Exception("Failed to delete product: " . $e->getMessage());
        }
    }
    
    // Variant methods
    public function get_variants($product_id) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT * FROM product_variants
                WHERE product_id = ?
                ORDER BY size, color
            ");
            
            $stmt->execute([$product_id]);
            return $stmt->fetchAll();
            
        } catch (Exception $e) {
            throw new Exception("Failed to get variants: " . $e->getMessage());
        }
    }
    
    // Review methods
    public function get_reviews($product_id) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT r.*, u.username, u.first_name, u.last_name
                FROM reviews r
                LEFT JOIN users u ON r.user_id = u.id
                WHERE r.product_id = ?
                ORDER BY r.created_at DESC
            ");
            
            $stmt->execute([$product_id]);
            return $stmt->fetchAll();
            
        } catch (Exception $e) {
            throw new Exception("Failed to get reviews: " . $e->getMessage());
        }
    }
    
    public function add_review($product_id, $user_id, $rating, $comment) {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO reviews (product_id, user_id, rating, comment)
                VALUES (?, ?, ?, ?)
            ");
            
            $stmt->execute([$product_id, $user_id, $rating, $comment]);
            return $this->pdo->lastInsertId();
            
        } catch (Exception $e) {
            throw new Exception("Failed to add review: " . $e->getMessage());
        }
    }
    
    // Search methods
    /*public function search_products($query, $category_id = null, $min_price = null, $max_price = null) {
        try {
            $params = [];
            $where = ["(p.name LIKE ? OR p.description LIKE ?)"];
            $params[] = "%$query%";
            $params[] = "%$query%";
            
            if ($category_id) {
                $where[] = "p.category_id = ?";
                $params[] = $category_id;
            }
            
            if ($min_price !== null) {
                $where[] = "p.price >= ?";
                $params[] = $min_price;
            }
            
            if ($max_price !== null) {
                $where[] = "p.price <= ?";
                $params[] = $max_price;
            }
            
            $stmt = $this->pdo->prepare("
                SELECT p.*, c.name as category_name
                FROM products p
                LEFT JOIN categories c ON p.category_id = c.id
                WHERE " . implode(" AND ", $where) . "
                ORDER BY p.created_at DESC
            ");
            
            $stmt->execute($params);
            return $stmt->fetchAll();
            
        } catch (Exception $e) {
            throw new Exception("Failed to search products: " . $e->getMessage());
        }
    }*/
    
    // Featured products
    public function get_featured_products($limit = 4) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT p.*, c.name as category_name
                FROM products p
                LEFT JOIN categories c ON p.category_id = c.id
                WHERE p.is_featured = true
                ORDER BY p.created_at DESC
                LIMIT ?
            ");
            
            $stmt->execute([$limit]);
            return $stmt->fetchAll();
            
        } catch (Exception $e) {
            throw new Exception("Failed to get featured products: " . $e->getMessage());
        }
    }

    public function get_products_filtered($category_id = null, $min_price = null, $max_price = null, $sort = 'newest', $limit = 12, $offset = 0) {
    $query = "SELECT * FROM products WHERE 1";
    $params = [];

    if ($category_id) {
        $query .= " AND category_id = ?";
        $params[] = $category_id;
    }

    if ($min_price !== null) {
        $query .= " AND price >= ?";
        $params[] = $min_price;
    }

    if ($max_price !== null) {
        $query .= " AND price <= ?";
        $params[] = $max_price;
    }

    switch ($sort) {
        case 'price_low':
            $query .= " ORDER BY price ASC";
            break;
        case 'price_high':
            $query .= " ORDER BY price DESC";
            break;
        case 'popular':
            $query .= " ORDER BY views DESC"; // You must have a `views` column for this to work
            break;
        default:
            $query .= " ORDER BY created_at DESC";
            break;
    }

    $query .= " LIMIT ? OFFSET ?";
    $params[] = (int)$limit;
    $params[] = (int)$offset;

    $stmt = $this->pdo->prepare($query);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

public function count_products_filtered($category_id = null, $min_price = null, $max_price = null) {
    $query = "SELECT COUNT(*) FROM products WHERE 1";
    $params = [];

    if ($category_id) {
        $query .= " AND category_id = ?";
        $params[] = $category_id;
    }

    if ($min_price !== null) {
        $query .= " AND price >= ?";
        $params[] = $min_price;
    }

    if ($max_price !== null) {
        $query .= " AND price <= ?";
        $params[] = $max_price;
    }

    $stmt = $this->pdo->prepare($query);
    $stmt->execute($params);
    return $stmt->fetchColumn();
}

public function search_products($search, $category_id = null, $min_price = null, $max_price = null, $sort = 'newest', $limit = 12, $offset = 0) {
    $query = "SELECT * FROM products WHERE name LIKE ?";
    $params = ['%' . $search . '%'];

    if ($category_id) {
        $query .= " AND category_id = ?";
        $params[] = $category_id;
    }

    if ($min_price !== null) {
        $query .= " AND price >= ?";
        $params[] = $min_price;
    }

    if ($max_price !== null) {
        $query .= " AND price <= ?";
        $params[] = $max_price;
    }

    switch ($sort) {
        case 'price_low':
            $query .= " ORDER BY price ASC";
            break;
        case 'price_high':
            $query .= " ORDER BY price DESC";
            break;
        case 'popular':
            $query .= " ORDER BY views DESC";
            break;
        default:
            $query .= " ORDER BY created_at DESC";
            break;
    }

    $query .= " LIMIT ? OFFSET ?";
    $params[] = (int)$limit;
    $params[] = (int)$offset;

    $stmt = $this->pdo->prepare($query);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

public function count_search_products($search, $category_id = null, $min_price = null, $max_price = null) {
    $query = "SELECT COUNT(*) FROM products WHERE name LIKE ?";
    $params = ['%' . $search . '%'];

    if ($category_id) {
        $query .= " AND category_id = ?";
        $params[] = $category_id;
    }

    if ($min_price !== null) {
        $query .= " AND price >= ?";
        $params[] = $min_price;
    }

    if ($max_price !== null) {
        $query .= " AND price <= ?";
        $params[] = $max_price;
    }

    $stmt = $this->pdo->prepare($query);
    $stmt->execute($params);
    return $stmt->fetchColumn();
}
public function get_filtered_products($category_id = null, $search = '', $min_price = null, $max_price = null, $sort = 'newest', $limit = 12, $offset = 0) {
    $sql = "SELECT * FROM products WHERE 1=1";
    $params = [];

    if (!empty($category_id)) {
        $sql .= " AND category_id = :category_id";
        $params[':category_id'] = $category_id;
    }

    if (!empty($search)) {
        $sql .= " AND name LIKE :search";
        $params[':search'] = "%" . $search . "%";
    }

    if (!empty($min_price)) {
        $sql .= " AND (IFNULL(sale_price, price)) >= :min_price";
        $params[':min_price'] = $min_price;
    }

    if (!empty($max_price)) {
        $sql .= " AND (IFNULL(sale_price, price)) <= :max_price";
        $params[':max_price'] = $max_price;
    }

    switch ($sort) {
        case 'price_low':
            $sql .= " ORDER BY IFNULL(sale_price, price) ASC";
            break;
        case 'price_high':
            $sql .= " ORDER BY IFNULL(sale_price, price) DESC";
            break;
        case 'popular':
            $sql .= " ORDER BY views DESC";
            break;
        case 'newest':
        default:
            $sql .= " ORDER BY created_at DESC";
            break;
    }

    $sql .= " LIMIT :limit OFFSET :offset";
    $stmt = $this->pdo->prepare($sql);

    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }

    $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

public function count_filtered_products($category_id = null, $search = '', $min_price = null, $max_price = null) {
    $sql = "SELECT COUNT(*) FROM products WHERE 1=1";
    $params = [];

    if (!empty($category_id)) {
        $sql .= " AND category_id = :category_id";
        $params[':category_id'] = $category_id;
    }

    if (!empty($search)) {
        $sql .= " AND name LIKE :search";
        $params[':search'] = "%" . $search . "%";
    }

    if (!empty($min_price)) {
        $sql .= " AND (IFNULL(sale_price, price)) >= :min_price";
        $params[':min_price'] = $min_price;
    }

    if (!empty($max_price)) {
        $sql .= " AND (IFNULL(sale_price, price)) <= :max_price";
        $params[':max_price'] = $max_price;
    }

    $stmt = $this->pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchColumn();
}
public function get_productss($category_id = null, $min_price = null, $max_price = null, $sort = 'newest', $limit = 12, $offset = 0) {
    $sql = "SELECT * FROM products WHERE 1=1";

    // Category filter
    if ($category_id !== null) {
        $sql .= " AND category_id = :category_id";
    }

    // Price filtering (considering both price and sale_price)
    if ($min_price !== null) {
        $sql .= " AND ((sale_price > 0 AND sale_price >= :min_price1) OR price >= :min_price2)";
    }
    if ($max_price !== null) {
        $sql .= " AND ((sale_price > 0 AND sale_price <= :max_price1) OR price <= :max_price2)";
    }

    // Sorting
    switch ($sort) {
        case 'price_low':
            $sql .= " ORDER BY COALESCE(NULLIF(sale_price, 0), price) ASC";
            break;
        case 'price_high':
            $sql .= " ORDER BY COALESCE(NULLIF(sale_price, 0), price) DESC";
            break;
        case 'popular':
            $sql .= " ORDER BY is_featured DESC"; // Using is_featured as popularity indicator
            break;
        case 'newest':
        default:
            $sql .= " ORDER BY created_at DESC";
            break;
    }

    // Pagination
    $sql .= " LIMIT :limit OFFSET :offset";

    $stmt = $this->pdo->prepare($sql);

    // Bind parameters
    if ($category_id !== null) {
        $stmt->bindParam(':category_id', $category_id, PDO::PARAM_INT);
    }
    if ($min_price !== null) {
        $stmt->bindParam(':min_price1', $min_price, PDO::PARAM_STR);
        $stmt->bindParam(':min_price2', $min_price, PDO::PARAM_STR);
    }
    if ($max_price !== null) {
        $stmt->bindParam(':max_price1', $max_price, PDO::PARAM_STR);
        $stmt->bindParam(':max_price2', $max_price, PDO::PARAM_STR);
    }

    $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);

    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}


    public function get_filtered_productss($category_id = null, $search = '', $min_price = null, $max_price = null, $sort = 'newest', $limit = 12, $offset = 0) {
    $sql = "SELECT * FROM products WHERE 1=1";
    $params = [];

    if (!empty($category_id)) {
        $sql .= " AND category_id = :category_id";
        $params[':category_id'] = $category_id;
    }

    if (!empty($search)) {
        $sql .= " AND name LIKE :search";
        $params[':search'] = "%" . $search . "%";
    }

    if (!empty($min_price)) {
        $sql .= " AND (IFNULL(sale_price, price)) >= :min_price";
        $params[':min_price'] = $min_price;
    }

    if (!empty($max_price)) {
        $sql .= " AND (IFNULL(sale_price, price)) <= :max_price";
        $params[':max_price'] = $max_price;
    }

    switch ($sort) {
        case 'price_low':
            $sql .= " ORDER BY IFNULL(sale_price, price) ASC";
            break;
        case 'price_high':
            $sql .= " ORDER BY IFNULL(sale_price, price) DESC";
            break;
        case 'popular':
            $sql .= " ORDER BY views DESC";
            break;
        case 'newest':
        default:
            $sql .= " ORDER BY created_at DESC";
            break;
    }

    $sql .= " LIMIT :limit OFFSET :offset";

    $stmt = $this->pdo->prepare($sql);

    // Bind values
    foreach ($params as $key => $value) {
        if (is_int($value)) {
            $stmt->bindValue($key, $value, PDO::PARAM_INT);
        } else {
            $stmt->bindValue($key, $value, PDO::PARAM_STR);
        }
    }

    // Always bind limit and offset separately
    $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);

    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
public function count_filtered_productss($category_id = null, $search = '', $min_price = null, $max_price = null) {
    $sql = "SELECT COUNT(*) FROM products WHERE 1=1";
    $params = [];

    if (!empty($category_id)) {
        $sql .= " AND category_id = :category_id";
        $params[':category_id'] = $category_id;
    }

    if (!empty($search)) {
        $sql .= " AND name LIKE :search";
        $params[':search'] = "%" . $search . "%";
    }

    if (!empty($min_price)) {
        $sql .= " AND (IFNULL(sale_price, price)) >= :min_price";
        $params[':min_price'] = $min_price;
    }

    if (!empty($max_price)) {
        $sql .= " AND (IFNULL(sale_price, price)) <= :max_price";
        $params[':max_price'] = $max_price;
    }

    $stmt = $this->pdo->prepare($sql);

    foreach ($params as $key => $value) {
        if (is_int($value)) {
            $stmt->bindValue($key, $value, PDO::PARAM_INT);
        } else {
            $stmt->bindValue($key, $value, PDO::PARAM_STR);
        }
    }

    $stmt->execute();
    return $stmt->fetchColumn();
}

    public function get_product_by_slug($slug) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT p.*, c.name as category_name
                FROM products p
                LEFT JOIN categories c ON p.category_id = c.id
                WHERE p.slug = ?
            ");
            $stmt->execute([$slug]);
            return $stmt->fetch();
        } catch (Exception $e) {
            throw new Exception("Failed to get product by slug: " . $e->getMessage());
        }
    }

    public function get_related_products($category_id, $exclude_id = null, $limit = 4) {
        try {
            $sql = "SELECT * FROM products WHERE category_id = ?";
            $params = [$category_id];
            if ($exclude_id) {
                $sql .= " AND id != ?";
                $params[] = $exclude_id;
            }
            $sql .= " ORDER BY RAND() LIMIT ?";
            $params[] = $limit;
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (Exception $e) {
            throw new Exception("Failed to get related products: " . $e->getMessage());
        }
    }


}

class Blog {
    private $pdo;
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    public function get_article_by_slug($slug) {
        try {
            $stmt = $this->pdo->prepare("SELECT * FROM blog_articles WHERE slug = ?");
            $stmt->execute([$slug]);
            return $stmt->fetch();
        } catch (Exception $e) {
            throw new Exception("Failed to get article by slug: " . $e->getMessage());
        }
    }
    public function get_article($id) {
        try {
            $stmt = $this->pdo->prepare("SELECT * FROM blog_articles WHERE id = ?");
            $stmt->execute([$id]);
            return $stmt->fetch();
        } catch (Exception $e) {
            throw new Exception("Failed to get article: " . $e->getMessage());
        }
    }
    public function get_recent_articles($limit = 5) {
        try {
            $stmt = $this->pdo->prepare("SELECT * FROM blog_articles ORDER BY published_date DESC LIMIT ?");
            $stmt->execute([$limit]);
            return $stmt->fetchAll();
        } catch (Exception $e) {
            throw new Exception("Failed to get recent articles: " . $e->getMessage());
        }
    }
    public function get_related_articles($tags, $exclude_id = null, $limit = 3) {
        try {
            $where = '';
            $params = [];
            if ($tags) {
                $tagList = explode(',', $tags);
                $tagWhere = [];
                foreach ($tagList as $tag) {
                    $tagWhere[] = "FIND_IN_SET(?, tags)";
                    $params[] = trim($tag);
                }
                $where = 'WHERE (' . implode(' OR ', $tagWhere) . ')';
            }
            if ($exclude_id) {
                $where .= ($where ? ' AND ' : 'WHERE ') . 'id != ?';
                $params[] = $exclude_id;
            }
            $sql = "SELECT * FROM blog_articles $where ORDER BY published_date DESC LIMIT ?";
            $params[] = $limit;
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (Exception $e) {
            throw new Exception("Failed to get related articles: " . $e->getMessage());
        }
    }
}

class BlogComments {
    private $pdo;
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    public function add_comment($blog_id, $author, $email, $content, $status = 'approved') {
        $stmt = $this->pdo->prepare('INSERT INTO blog_comments (blog_id, author, email, content, status, created_at) VALUES (?, ?, ?, ?, ?, NOW())');
        return $stmt->execute([$blog_id, $author, $email, $content, $status]);
    }
    public function get_comments($blog_id, $status = 'approved') {
        $stmt = $this->pdo->prepare("SELECT * FROM blog_comments WHERE blog_id = ? AND status = ? ORDER BY created_at DESC");
        $stmt->execute([$blog_id, $status]);
        return $stmt->fetchAll();
    }
    public function get_pending_comments() {
        $stmt = $this->pdo->query("SELECT * FROM blog_comments WHERE status = 'pending' ORDER BY created_at DESC");
        return $stmt->fetchAll();
    }
    public function approve_comment($id) {
        $stmt = $this->pdo->prepare("UPDATE blog_comments SET status = 'approved' WHERE id = ?");
        return $stmt->execute([$id]);
    }
    public function delete_comment($id) {
        $stmt = $this->pdo->prepare("UPDATE blog_comments SET status = 'deleted' WHERE id = ?");
        return $stmt->execute([$id]);
    }
}
