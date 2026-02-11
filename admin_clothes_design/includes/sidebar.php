<?php
// Admin Clothes Design - Sidebar
$active = $active ?? '';
?>
<nav class="d-flex flex-column flex-shrink-0 p-3 bg-light" style="width: 250px; min-height: 100vh;">
    <a href="dashboard.php" class="d-flex align-items-center mb-3 mb-md-0 me-md-auto link-dark text-decoration-none">
        <span class="fs-4">Admin Panel</span>
    </a>
    <hr>
    <ul class="nav nav-pills flex-column mb-auto">
        <li class="nav-item"><a href="dashboard.php" class="nav-link <?= $active=='dashboard'?'active':'' ?>">🏠 Dashboard</a></li>
        <li><a href="users.php" class="nav-link <?= $active=='users'?'active':'' ?>">👤 Users</a></li>
        <li><a href="categories.php" class="nav-link <?= $active=='categories'?'active':'' ?>">📂 Categories</a></li>
        <li><a href="products.php" class="nav-link <?= $active=='products'?'active':'' ?>">🛍️ Products</a></li>

        <li><a href="manage-suggestion-images.php" class="nav-link <?= $active=='suggestion_images'?'active':'' ?>">💡 Suggestion Images</a></li>
        <li><a href="designs.php" class="nav-link <?= $active=='designs'?'active':'' ?>">🎨 Designs</a></li>
        <li><a href="reports.php" class="nav-link <?= $active=='reports'?'active':'' ?>">🚩 Reports</a></li>
        <li><a href="custom_designs.php" class="nav-link <?= $active=='custom_designs'?'active':'' ?>">✨ Custom Designs</a></li>
        <li><a href="orders.php" class="nav-link <?= $active=='orders'?'active':'' ?>">📦 Orders</a></li>
        <li><a href="carts.php" class="nav-link <?= $active=='carts'?'active':'' ?>">🛒 Carts</a></li>
        <li><a href="activity_logs.php" class="nav-link <?= $active=='logs'?'active':'' ?>">📝 Activity Logs</a></li>
        <li><a href="profile.php" class="nav-link <?= $active=='profile'?'active':'' ?>">👤 Profile</a></li>
        <li><a href="export.php" class="nav-link <?= $active=='export'?'active':'' ?>">⬇️ Export</a></li>
        <li><a href="blog_list.php" class="nav-link <?= $active=='blog_list'?'active':'' ?>">📝 Blog</a></li>
        <li><a href="blog_category_list.php" class="nav-link <?= $active=='blog_categories'?'active':'' ?>">📚 Blog Categories</a></li>
        <li><a href="pricing.php" class="nav-link <?= $active=='pricing'?'active':'' ?>">💸 Pricing Management</a></li>
        <li><a href="offers.php" class="nav-link <?= $active=='offers'?'active':'' ?>">🎁 Offers & Promotions</a></li>
        <li><a href="logout.php" class="nav-link">🚪 Logout</a></li>
    </ul>
</nav> 
