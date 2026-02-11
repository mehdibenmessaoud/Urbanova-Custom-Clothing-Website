<?php
require_once 'config/config.php';
require_once 'config/db.php';
require_once 'includes/auth.php';

$auth = new Auth($pdo);
if (!$auth->is_logged_in()) {
    header('Location: login.php');
    exit();
}
$user_id = $_SESSION['user_id'];

// Fetch user reviews
$stmt = $pdo->prepare("
    SELECT dr.*, d.name as design_name, d.product_type, d.color, d.size, d.front_preview, d.back_preview, d.price,
           u.username, u.first_name, u.last_name
    FROM design_reviews dr
    JOIN designs d ON dr.design_id = d.id
    JOIN users u ON d.user_id = u.id
    WHERE dr.user_id = ?
    ORDER BY dr.created_at DESC
");
$stmt->execute([$user_id]);
$reviews = $stmt->fetchAll();

// Fetch review stats
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_reviews,
        AVG(rating) as avg_rating,
        COUNT(CASE WHEN rating = 5 THEN 1 END) as five_star,
        COUNT(CASE WHEN rating = 4 THEN 1 END) as four_star,
        COUNT(CASE WHEN rating = 3 THEN 1 END) as three_star,
        COUNT(CASE WHEN rating = 2 THEN 1 END) as two_star,
        COUNT(CASE WHEN rating = 1 THEN 1 END) as one_star
    FROM design_reviews 
    WHERE user_id = ?
");
$stmt->execute([$user_id]);
$stats = $stmt->fetch();
?>
    <?php include 'includes/header.php'; ?>
    
<!-- Main Content -->
<div class="container py-5">
    <div class="row mb-4">
        <div class="col-12 text-center">
            <h2 style="color: black;"class="fw-bold mb-2" style="letter-spacing:1px;">My Reviews</h2>
            <p class="text-muted mb-0">All your product and design feedback in one place</p>
        </div>
                </div>
    <div class="row mb-5 justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="card shadow-sm border-0 bg-light">
                <div class="card-body d-flex flex-wrap justify-content-between align-items-center">
                    <div>
                        <span class="fs-5 fw-semibold text-primary me-3">Total Reviews:</span>
                        <span class="fs-5 fw-bold"><?= $stats['total_reviews'] ?></span>
                </div>
                    <div>
                        <span class="fs-5 fw-semibold text-warning me-3">Avg. Rating:</span>
                        <span class="fs-5 fw-bold"><?= number_format($stats['avg_rating'] ?? 0, 1) ?> <i class="bi bi-star-fill text-warning"></i></span>
                </div>
                </div>
            </div>
        </div>
    </div>
    <div class="row g-4">
        <?php if (empty($reviews)): ?>
            <div class="col-12 text-center">
                <div class="alert alert-info py-4 shadow-sm">You haven't left any reviews yet. Start shopping and share your feedback!</div>
        </div>
        <?php else: ?>
        <?php foreach ($reviews as $review): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100 border-0 shadow-sm review-card position-relative">
                        <div class="card-body pb-2">
                            <div class="d-flex align-items-center mb-2">
                                <img src="<?= htmlspecialchars($review['front_preview']) ?>" alt="Design preview" class="rounded me-3" style="width:56px;height:56px;object-fit:cover;box-shadow:0 2px 8px rgba(0,0,0,0.08);">
                                <div>
                                    <h5 class="mb-0 fw-semibold text-dark" style="font-size:1.1rem;"><?= htmlspecialchars($review['design_name']) ?></h5>
                                    <small class="text-muted">Type: <?= htmlspecialchars($review['product_type']) ?> | Color: <?= htmlspecialchars($review['color']) ?> | Size: <?= htmlspecialchars($review['size']) ?></small>
                        </div>
                    </div>
                            <div class="mb-2">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="bi bi-star<?= $i <= $review['rating'] ? '-fill text-warning' : ' text-secondary' ?>"></i>
                                <?php endfor; ?>
                                <span class="ms-2 text-muted small">(<?= $review['rating'] ?> / 5)</span>
                            </div>
                            <p class="card-text text-secondary mb-2" style="min-height:48px;">"<?= nl2br(htmlspecialchars($review['comment'])) ?>"</p>
                            <div class="d-flex justify-content-between align-items-center mt-2">
                                <span class="badge bg-primary bg-opacity-10 text-primary fw-normal">Reviewed on <?= date('M d, Y', strtotime($review['created_at'])) ?></span>
                                <a href="<?= base_url('design-preview?id=' . $review['design_id']) ?>#reviews-section" class="btn btn-sm btn-outline-secondary">Edit or Delete Review</a>
                            </div>
                        </div>
                        </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>

<style>
.reviews-container { max-width: 900px; margin: 0 auto; }
.stats-card { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border-radius: 15px; padding: 2rem; box-shadow: 0 10px 30px rgba(0,0,0,0.2); }
.stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.5rem; margin-top: 1.5rem; }
.stat-item { text-align: center; padding: 1rem; background: rgba(255,255,255,0.1); border-radius: 10px; backdrop-filter: blur(10px); }
.stat-number { font-size: 2rem; font-weight: bold; margin-bottom: 0.5rem; }
.stat-label { font-size: 0.9rem; opacity: 0.9; }
.review-card {
    transition: box-shadow 0.2s, transform 0.2s;
    border-radius: 1rem;
}
.review-card:hover {
    box-shadow: 0 8px 32px rgba(0,0,0,0.12);
    transform: translateY(-4px) scale(1.02);
}
.edit-review-btn {
    transition: background 0.2s, color 0.2s;
}
.edit-review-btn:hover {
    background: var(--primary);
    color: #fff;
}
.review-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem; }
.design-info { flex: 1; min-width: 300px; }
.design-title { font-size: 1.3rem; font-weight: 600; color: #333; margin-bottom: 0.5rem; }
.design-meta { display: flex; gap: 1rem; flex-wrap: wrap; margin-bottom: 1rem; }
.meta-item { display: flex; align-items: center; gap: 0.5rem; color: #666; font-size: 0.9rem; }
.design-preview { display: flex; gap: 1rem; margin-bottom: 1rem; }
.preview-image { width: 80px; height: 80px; border-radius: 10px; object-fit: cover; border: 2px solid #e9ecef; }
.rating-section { text-align: right; min-width: 150px; }
.rating-stars { color: #ffc107; font-size: 1.2rem; margin-bottom: 0.5rem; }
.rating-number { font-size: 1.5rem; font-weight: bold; color: #333; }
.review-content { background: #f8f9fa; padding: 1.5rem; border-radius: 10px; margin-bottom: 1rem; }
.review-text { color: #333; line-height: 1.6; margin-bottom: 1rem; }
.review-date { color: #666; font-size: 0.9rem; }
.review-actions { display: flex; gap: 1rem; justify-content: flex-end; }
.btn-sm { padding: 0.5rem 1rem; font-size: 0.9rem; }
.empty-state { text-align: center; padding: 4rem 2rem; color: #666; }
.empty-state i { font-size: 4rem; color: #ddd; margin-bottom: 1rem; }
.empty-state h3 { color: #333; margin-bottom: 1rem; }
@media (max-width: 768px) { .review-header { flex-direction: column; align-items: stretch; } .rating-section { text-align: left; } .design-meta { flex-direction: column; gap: 0.5rem; } .design-preview { justify-content: center; } }
</style>

    <script>
        // Star rating functionality
        function updateStars(rating) {
            document.querySelectorAll('.star-label i').forEach((star, index) => {
                if (index < rating) {
                    star.className = 'fas fa-star';
                    star.style.color = '#ffc107';
                } else {
                    star.className = 'fas fa-star-o';
                    star.style.color = '#ddd';
                }
            });
        }
document.querySelectorAll('.star-label').forEach((label, index) => {
    label.addEventListener('click', () => {
        const rating = index + 1;
        document.querySelector(`input[value="${rating}"]`).checked = true;
        updateStars(rating);
    });
});
        function editReview(designId, rating, comment) {
            document.getElementById('reviewDesignId').value = designId;
            document.getElementById('reviewComment').value = comment;
            document.querySelector(`input[value="${rating}"]`).checked = true;
            updateStars(rating);
            new bootstrap.Modal(document.getElementById('reviewModal')).show();
        }
        function submitReview() {
            const designId = document.getElementById('reviewDesignId').value;
            const rating = document.querySelector('input[name="rating"]:checked')?.value;
            const comment = document.getElementById('reviewComment').value;
    if (!rating) { alert('Please select a rating'); return; }
    if (!comment.trim()) { alert('Please enter a comment'); return; }
            const formData = new FormData();
            formData.append('design_id', designId);
            formData.append('rating', rating);
            formData.append('comment', comment);
            formData.append('action', 'add');
            fetch('ajax/toggle-review.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
        if (data.success) { location.reload(); }
        else { alert('Error: ' + data.message); }
            })
    .catch(error => { console.error('Error:', error); alert('An error occurred while saving the review'); });
        }
        function removeReview(designId) {
    if (!confirm('Are you sure you want to remove this review?')) return;
            const formData = new FormData();
            formData.append('design_id', designId);
            formData.append('action', 'remove');
            fetch('ajax/toggle-review.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
        if (data.success) { location.reload(); }
        else { alert('Error: ' + data.message); }
            })
    .catch(error => { console.error('Error:', error); alert('An error occurred while removing the review'); });
        }
    </script>