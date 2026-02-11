<?php
require_once 'config/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

require_login();

$stmt = $pdo->prepare("SELECT * FROM designs WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$designs = $stmt->fetchAll();
?>

<?php include 'includes/header.php'; ?>

<h2>My Designs</h2>

<?php foreach ($designs as $d): ?>
    <div style="border:1px solid #ccc;padding:10px;margin:10px;">
        <img src="<?= $d['front_preview'] ?>" width="150" />
        <h4><?= htmlspecialchars($d['name']) ?></h4>
        <?php
            // compute breakdown and discounted price (auto offers only in listing; coupon could be passed via GET)
            $break = calculate_design_price_breakdown($d, $pdo);
            $discounted = get_discounted_price_for_design($d, $pdo, $_GET['coupon_code'] ?? null, $_SESSION['user_id'] ?? null);
        ?>
        <div style="margin-bottom:8px;">
            Price:
            <?php if ($discounted !== null && $discounted < ($break['final_price'] ?? ($d['price'] ?? 0))): ?>
                <span style="text-decoration:line-through;color:#777;"><?= number_format($break['final_price'],2) ?> TND</span>
                <span style="font-weight:bold;margin-left:8px;color:#0b6623;"><?= number_format($discounted,2) ?> TND</span>
            <?php else: ?>
                <span style="font-weight:bold;"><?= number_format($break['final_price'],2) ?> TND</span>
            <?php endif; ?>
        </div>
        <form method="POST" action="<?= BASE_URL ?>/handle_design_action">
            <input type="hidden" name="design_id" value="<?= $d['id'] ?>">
            <a href="<?= BASE_URL ?>/design-studio?edit=<?= $d['id'] ?>" class="btn btn-primary">Edit</a>
            <button name="action" value="delete">Delete</button>
            <button name="action" value="cart">Add to Cart</button>
        </form>
    </div>
<?php endforeach; ?>

<?php include 'includes/footer.php'; ?>
