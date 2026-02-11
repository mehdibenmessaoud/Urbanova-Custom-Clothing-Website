<?php
require_once 'config/config.php';
require_once 'config/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
include 'includes/header.php';

$auth = new Auth($pdo);
if (!$auth->is_logged_in()) {
    $_SESSION['redirect_after_login'] = 'favorites.php';
    header('Location: login.php');
    exit;
}

// Fetch user's favorite designs
$stmt = $pdo->prepare("
    SELECT d.*, u.username, f.created_at as favorite_added_at 
    FROM favorites f 
    JOIN designs d ON f.design_id = d.id 
    JOIN users u ON d.user_id = u.id 
    WHERE f.user_id = ? AND d.is_public = 1 
");
$stmt->execute([$_SESSION['user_id']]);
$favorites = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Favorites - <?php echo SITE_NAME; ?></title>
    <!-- Updated to modern fonts and styling -->
    <link href="https://fonts.googleapis.com/css2?family=Work+Sans:wght@300;400;500;600;700&family=Open+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #ea580c;
            --primary-hover: #dc2626;
            --text-dark: #1f2937;
            --text-muted: #6b7280;
            --border-light: #e5e7eb;
            --bg-light: #f9fafb;
        }
        
        body {
            font-family: 'Open Sans', sans-serif;
            background-color: #ffffff;
            color: var(--text-dark);
        }
        
        h1, h2, h3, h4, h5, h6 {
            font-family: 'Work Sans', sans-serif;
            font-weight: 600;
        }
        
        .hero-section {
            background: linear-gradient(135deg, var(--primary-color) 0%, #f97316 100%);
            color: white;
            padding: 4rem 0 3rem;
            margin-bottom: 3rem;
            text-align: center;
        }
        
        .hero-section h1 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
        }
        
        .filter-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            border: 1px solid var(--border-light);
            padding: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .product-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            border: 1px solid var(--border-light);
            transition: all 0.3s ease;
            overflow: hidden;
            height: 100%;
        }
        
        .product-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        
        .like-btn {
            background: white;
            border: none;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
        }
        
        .like-btn:hover {
            transform: scale(1.1);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        
        .like-btn.liked {
            color: #ef4444;
        }
        
        .btn-primary {
            background: var(--primary-color);
            border-color: var(--primary-color);
            font-weight: 500;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
        }
        
        .btn-primary:hover {
            background: var(--primary-hover);
            border-color: var(--primary-hover);
        }
        
        .btn-outline-primary {
            color: var(--primary-color);
            border-color: var(--primary-color);
            font-weight: 500;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
        }
        
        .btn-outline-primary:hover {
            background: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .form-control, .form-select {
            border-radius: 8px;
            border: 1px solid var(--border-light);
            padding: 0.75rem 1rem;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(234, 88, 12, 0.25);
        }
        
        .badge {
            font-weight: 500;
            padding: 0.5rem 0.75rem;
            border-radius: 6px;
        }
        
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            border: 1px solid var(--border-light);
        }
        
        .empty-state i {
            font-size: 4rem;
            color: var(--text-muted);
            margin-bottom: 1.5rem;
            opacity: 0.5;
        }
        
        @keyframes fadeOut {
            from { 
                opacity: 1; 
                transform: scale(1); 
            }
            to { 
                opacity: 0; 
                transform: scale(0.9); 
            }
        }
        
        .fade-out {
            animation: fadeOut 0.3s ease;
        }
        
        @media (max-width: 768px) {
            .hero-section {
                padding: 3rem 0 2rem;
            }
            
            .hero-section h1 {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
    <!-- Updated hero section with modern styling -->
    <div class="hero-section">
        <div class="container">
            <h1><i class="fas fa-heart me-3"></i>My Favorites</h1>
            <p class="lead mb-0">Your collection of saved designs and inspiration</p>
        </div>
    </div>

    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div></div>
            <a href="<?= base_url('shop') ?>" class="btn btn-outline-primary">
                <i class="fas fa-arrow-left me-2"></i>Back to Shop
            </a>
        </div>

        <!-- Updated filters with modern styling -->
        <div class="filter-card">
            <div class="row g-3 align-items-center">
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Search by tag</label>
                    <input type="text" id="searchInput" class="form-control" placeholder="Search by tag...">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Filter by editability</label>
                    <select id="editableFilter" class="form-select">
                        <option value="">All Designs</option>
                        <option value="1">Editable</option>
                        <option value="0">Non-editable</option>
                    </select>
                </div>
            </div>
        </div>

        <?php if (empty($favorites)): ?>
            <!-- Updated empty state with modern styling -->
            <div class="empty-state">
                <i class="fas fa-heart"></i>
                <h3 class="mb-3">No favorites yet</h3>
                <p class="text-muted mb-4">Start exploring designs and add them to your favorites to see them here!</p>
                <a href="<?= base_url('shop') ?>" class="btn btn-primary">
                    <i class="fas fa-search me-2"></i>Browse Designs
                </a>
            </div>
        <?php else: ?>
            <!-- Updated product grid with modern styling -->
            <div id="designContainer" class="row g-4">
                <?php foreach ($favorites as $design): ?>
                    <div class="col-md-6 col-lg-4 design-card"
                         data-tags="<?= htmlspecialchars($design['tags'] ?? '') ?>"
                         data-editable="<?= $design['editable_by_others'] ?>">
                        <div class="product-card position-relative" style="cursor: pointer;" onclick="window.open('<?= design_preview_url($design) ?>', '_blank')">
                            <!-- Heart Icon -->
                            <button class="like-btn liked position-absolute top-0 end-0 m-3" 
                                    onclick="event.stopPropagation(); toggleLike(<?= $design['id'] ?>)" 
                                    title="Remove from Favorites"
                                    style="z-index: 10;">
                                <i class="fas fa-heart" id="heart-<?= $design['id'] ?>" style="color: #ef4444;"></i>
                            </button>

                            <!-- Product Image -->
                            <div class="bg-light d-flex align-items-center justify-content-center" style="height: 200px;">
                                <img src="<?= htmlspecialchars($design['front_preview'] ?? '') ?>" 
                                     alt="Design Preview" 
                                     class="img-fluid p-3" style="max-height: 100%; object-fit: contain;">
                            </div>

                            <!-- Product Info -->
                            <div class="p-3">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <h5 class="fw-semibold mb-0"><?= htmlspecialchars($design['name'] ?? 'Untitled') ?></h5>
                                </div>

                                <p class="text-muted small mb-2">by <?= htmlspecialchars($design['username'] ?? 'Unknown') ?></p>

                                <div class="d-flex gap-2 flex-wrap mb-3">
                                    <span class="badge bg-primary">
                                        <i class="fas fa-tshirt me-1"></i><?= ucfirst($design['product_type'] ?? '') ?>
                                    </span>
                                    <span class="badge bg-secondary">
                                        <?= ucfirst($design['color'] ?? '') ?> - <?= strtoupper($design['size'] ?? '') ?>
                                    </span>
                                </div>

                                <?php
                                $stmt2 = $pdo->prepare('SELECT * FROM designs WHERE id = ?');
                                $stmt2->execute([$design['id']]);
                                $full_design = $stmt2->fetch(PDO::FETCH_ASSOC);
                                $breakdown = $full_design ? calculate_design_price_breakdown($full_design, $pdo) : ['final_price' => $design['price'] ?? 0];
                                // compute auto-applied discount (no coupon present on favorites page)
                                $discounted = $full_design ? get_discounted_price_for_design($full_design, $pdo, null, $_SESSION['user_id'] ?? null) : null;
                                ?>
                                <div class="text-center mb-3">
                                    <?php if ($discounted !== null && $discounted < $breakdown['final_price']): ?>
                                        <div style="text-decoration:line-through;color:#777;"><?= number_format($breakdown['final_price'], 2) ?> TND</div>
                                        <div class="h5 text-success fw-bold" style="color:#0b6623;"><?= number_format($discounted, 2) ?> TND</div>
                                    <?php else: ?>
                                        <span class="h5 text-primary fw-bold"><?= number_format($breakdown['final_price'], 2) ?> TND</span>
                                    <?php endif; ?>
                                </div>

                                <?php if (!empty($design['editable_by_others'])): ?>
                                    <div onclick="event.stopPropagation();">
                                        <a href="<?= base_url('design-studio?edit=' . $design['id']) ?>" class="btn btn-outline-primary btn-sm w-100">
                                            <i class="fas fa-edit me-2"></i>Edit Design
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Updated pagination with modern styling -->
            <div class="d-flex justify-content-center mt-5">
                <nav>
                    <ul class="pagination">
                        <li class="page-item">
                            <button id="prevPage" class="page-link">
                                <i class="fas fa-chevron-left"></i>
                            </button>
                        </li>
                        <li class="page-item">
                            <button id="nextPage" class="page-link">
                                <i class="fas fa-chevron-right"></i>
                            </button>
                        </li>
                    </ul>
                </nav>
            </div>
        <?php endif; ?>
    </div>

    <script>
        const searchInput = document.getElementById('searchInput');
        const editableFilter = document.getElementById('editableFilter');
        const designs = document.querySelectorAll('.design-card');

        const pageSize = 10;
        let currentPage = 1;

        function updateFilters() {
            const query = searchInput.value.toLowerCase();
            const editable = editableFilter.value;

            let filtered = Array.from(designs).filter(card => {
                const tags = card.dataset.tags.toLowerCase();
                const isEditable = card.dataset.editable;
                return tags.includes(query) && (editable === '' || editable === isEditable);
            });

            designs.forEach(card => card.style.display = 'none');

            const start = (currentPage - 1) * pageSize;
            const end = currentPage * pageSize;

            filtered.slice(start, end).forEach(card => {
                card.style.display = 'block';
            });
        }

        searchInput.addEventListener('input', () => {
            currentPage = 1;
            updateFilters();
        });
        editableFilter.addEventListener('change', () => {
            currentPage = 1;
            updateFilters();
        });

        document.getElementById('prevPage').addEventListener('click', () => {
            if (currentPage > 1) {
                currentPage--;
                updateFilters();
            }
        });

        document.getElementById('nextPage').addEventListener('click', () => {
            const designsVisible = Array.from(designs).filter(card => card.style.display === 'block');
            if ((currentPage * pageSize) < designsVisible.length) {
                currentPage++;
                updateFilters();
            }
        });

        updateFilters();

        function toggleLike(designId) {
            const heartIcon = document.getElementById('heart-' + designId);
            const likeBtn = heartIcon.parentElement;

            fetch('ajax/toggle-favorite.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'design_id=' + designId
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    const card = likeBtn.closest('.design-card');
                    card.style.animation = 'fadeOut 0.3s ease';
                    setTimeout(() => card.remove(), 300);
                    showNotification('Removed from favorites', 'success');
                } else {
                    showNotification(data.message || 'Error removing', 'error');
                }
            }).catch(err => {
                console.error(err);
                showNotification('Error removing from favorites', 'error');
            });
        }

        function showNotification(message, type) {
            const notification = document.createElement('div');
            notification.className = `alert alert-${type === 'success' ? 'success' : 'danger'} alert-dismissible fade show position-fixed`;
            notification.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
            notification.innerHTML = `${message}<button type="button" class="btn-close" data-bs-dismiss="alert"></button>`;
            document.body.appendChild(notification);
            setTimeout(() => notification.remove(), 3000);
        }
    </script>
</body>
</html>

<?php include 'includes/footer.php'; ?>
