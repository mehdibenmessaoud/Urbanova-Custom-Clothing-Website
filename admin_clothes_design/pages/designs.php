<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/url_helpers.php';
if (!function_exists('base_url')) {
    function base_url($path = '') {
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
        $domain = $_SERVER['HTTP_HOST'];
        
        // Detect local environment
        $isLocal = in_array($domain, ['localhost', '127.0.0.1']);
        
        // Adjust base path
        $base = $protocol . $domain . ($isLocal ? '/Urbanova/' : '/');
        
        return $base . ltrim($path, '/');
    }
}
$auth = new AdminAuth();
// $auth->requireAdmin();
$active = 'designs';
include __DIR__ . '/../includes/header.php';

$pdo = (new Database())->getPdo();
$search = trim($_GET['search'] ?? '');
$user_id = $_GET['user_id'] ?? '';
$user_search = trim($_GET['user_search'] ?? '');
$product_type = $_GET['product_type'] ?? '';
$status = $_GET['status'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 10;
$offset = ($page - 1) * $per_page;

// Remove: $user_stmt = $pdo->query('SELECT id, username FROM users ORDER BY username');
// Remove: $users = $user_stmt->fetchAll();

$where = '1';
$params = [];
if ($search) {
    $where .= ' AND (designs.name LIKE ? OR designs.color LIKE ? OR designs.size LIKE ? OR users.username LIKE ? OR users.email LIKE ?)';
    $params = array_merge($params, array_fill(0, 5, "%$search%"));
}
if ($user_id) {
    $where .= ' AND designs.user_id = ?';
    $params[] = $user_id;
}
if ($product_type) {
    $where .= ' AND designs.product_type = ?';
    $params[] = $product_type;
}
if ($status) {
    $where .= ' AND designs.status = ?';
    $params[] = $status;
}
$total = $pdo->prepare("SELECT COUNT(*) FROM designs LEFT JOIN users ON designs.user_id = users.id WHERE $where");
$total->execute($params);
$total_designs = $total->fetchColumn();

$stmt = $pdo->prepare("SELECT designs.*, users.username FROM designs LEFT JOIN users ON designs.user_id = users.id WHERE $where ORDER BY designs.created_at DESC LIMIT $per_page OFFSET $offset");
$stmt->execute($params);
$designs = $stmt->fetchAll();
$total_pages = ceil($total_designs / $per_page);
?>
<link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
<div class="d-flex">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="flex-grow-1 p-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="mb-0">Designs Management</h1>
            <a href="#" class="btn btn-primary disabled">Add Design</a>
        </div>
        <form class="row g-3 mb-3" method="get" id="filterForm">
            <div class="col-md-4">
                <input type="text" class="form-control" name="search" placeholder="Search designs..." value="<?= htmlspecialchars($search) ?>">
            </div>
            <div class="col-md-3">
                <select class="form-select" name="product_type">
                    <option value="">All Product Types</option>
                    <option value="tshirt" <?= $product_type==='tshirt'?'selected':'' ?>>T-Shirt</option>
                    <option value="hoodie" <?= $product_type==='hoodie'?'selected':'' ?>>Hoodie</option>
                    <option value="cap" <?= $product_type==='cap'?'selected':'' ?>>Cap</option>
                </select>
            </div>
            <div class="col-md-2">
                <button class="btn btn-outline-secondary w-100" type="submit">Filter</button>
            </div>
        </form>
        <?php if (!$designs): ?>
            <div class="alert alert-info text-center">No designs found.</div>
        <?php else: ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-8 mb-4">
            <?php foreach ($designs as $d): ?>
                <?php echo '<!-- ' . print_r($d, true) . ' -->'; ?>
                <?php
                $stmt = $pdo->prepare('SELECT * FROM designs WHERE id = ?');
                $stmt->execute([$d['id']]);
                $full_design = $stmt->fetch(PDO::FETCH_ASSOC);
                $breakdown = $full_design ? calculate_design_price_breakdown($full_design, $pdo) : ['final_price' => $d['price']];
                ?>
                <?php
                $link = '';
                if (!empty($d['slug'])) {
                    $link = design_preview_url($d);
                } elseif (!empty($d['id'])) {
                    $link = base_url('design-preview/' . $d['id']);
                } else {
                    $link = '#';
                }
                ?>
                <div class="bg-white rounded-xl shadow-lg overflow-hidden hover:shadow-2xl transition-all duration-200 border border-gray-200 flex flex-col h-full product-card relative cursor-pointer" onclick="window.open('<?= $link ?>', '_blank')">
                    <div class="p-4 flex-1 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <h3 class="text-lg font-semibold text-gray-800 mb-0 truncate" style="margin-bottom: 0;" title="<?= htmlspecialchars($d['name']) ?>">
                                    <?php
                                        $words = explode(' ', htmlspecialchars($d['name']));
                                        if (count($words) > 3) {
                                            echo implode(' ', array_slice($words, 0, 3)) . '...';
                                        } else {
                                            echo htmlspecialchars($d['name']);
                                        }
                                    ?>
                                </h3>
                            </div>
                            <div class="text-sm text-gray-500 mb-3" style="margin-top: 0.5rem;">by <?= htmlspecialchars($d['username']) ?></div>
                            <div class="mb-2 flex gap-2 flex-wrap">
                                <span class="badge bg-primary product-badge">
                                    <i class="fas fa-tshirt"></i> <?= ucfirst($d['product_type']) ?>
                                </span>
                                <span class="badge bg-secondary product-badge">
                                    <?= ucfirst($d['color']) ?> - <?= strtoupper($d['size']) ?>
                                </span>
                            </div>
                            <div class="mb-3 flex justify-center">
                                <img src="/Urbanova/<?= ltrim($d['front_preview'] ?? '', '/') ?>" alt="Design Preview" class="rounded shadow-sm border border-gray-100" style="max-width:180px;max-height:180px;background:#f8f9fa;object-fit:contain;">
                            </div>
                            <div class="mb-2 text-center">
                                <span class="text-indigo-600 font-bold text-xl">$<?= number_format($breakdown['final_price'], 2) ?></span>
                            </div>
                            <div class="mb-2 text-center">
                                <span class="badge bg-<?= $d['editable_by_others'] ? 'success' : 'secondary' ?>">
                                    <?= $d['editable_by_others'] ? 'Editable by Others' : 'Not Editable' ?>
                                </span>
                                <span class="badge bg-info">Status: <?= htmlspecialchars($d['status']) ?></span>
                                <?php if ($d['status'] === 'pending'): ?>
                                    <form method="POST" action="designs_pending_action.php" style="display:inline-block;">
                                        <input type="hidden" name="design_id" value="<?= $d['id'] ?>">
                                        <button name="action" value="approve" class="btn btn-success btn-sm">Approve</button>
                                        <button name="action" value="reject" class="btn btn-danger btn-sm">Reject</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="flex gap-2 mt-2 justify-center" onclick="event.stopPropagation();">
                            <a href="designs_edit.php?id=<?= $d['id'] ?>" class="btn btn-outline-primary btn-sm flex-1">Edit</a>
                            <a href="designs_delete.php?id=<?= $d['id'] ?>" class="btn btn-outline-danger btn-sm flex-1" onclick="return confirm('Are you sure you want to delete this design?');">Delete</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <nav>
            <ul class="pagination">
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <li class="page-item <?= $i==$page?'active':'' ?>">
                        <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page'=>$i])) ?>"> <?= $i ?> </a>
                    </li>
                <?php endfor; ?>
            </ul>
        </nav>
    </main>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?> 
