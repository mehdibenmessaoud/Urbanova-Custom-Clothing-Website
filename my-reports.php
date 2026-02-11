<?php
require_once 'config/config.php';
require_once 'config/db.php';
require_once 'includes/auth.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Get user's reports with design details
$stmt = $pdo->prepare("
    SELECT 
        dr.*,
        d.name as design_name,
        d.product_type,
        d.color,
        d.size,
        d.front_preview,
        d.price,
        u.username as designer_name
    FROM design_reports dr
    JOIN designs d ON dr.design_id = d.id
    JOIN users u ON d.user_id = u.id
    WHERE dr.reporter_id = ?
    ORDER BY dr.created_at DESC
");
$stmt->execute([$user_id]);
$reports = $stmt->fetchAll();

// Get report statistics
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_reports,
        COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_reports,
        COUNT(CASE WHEN status = 'reviewed' THEN 1 END) as reviewed_reports,
        COUNT(CASE WHEN status = 'resolved' THEN 1 END) as resolved_reports,
        COUNT(CASE WHEN status = 'dismissed' THEN 1 END) as dismissed_reports
    FROM design_reports 
    WHERE reporter_id = ?
");
$stmt->execute([$user_id]);
$stats = $stmt->fetch();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Reports - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #6366f1;
            --primary-dark: #4f46e5;
            --secondary-color: #64748b;
            --success-color: #10b981;
            --danger-color: #ef4444;
            --warning-color: #f59e0b;
            --info-color: #3b82f6;
            --light-color: #f8fafc;
            --dark-color: #1e293b;
            --border-color: #e2e8f0;
            --text-color: #334155;
            --text-muted: #64748b;
            --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
            --shadow: 0 1px 3px 0 rgb(0 0 0 / 0.1), 0 1px 2px -1px rgb(0 0 0 / 0.1);
            --shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background-color: #f8fafc;
            color: var(--text-color);
            line-height: 1.6;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 1rem;
        }

        .page-header {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
            border-radius: 0 0 1rem 1rem;
        }

        .page-header h1 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .page-header p {
            font-size: 1.1rem;
            opacity: 0.9;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 1rem;
            box-shadow: var(--shadow);
            text-align: center;
            transition: transform 0.2s ease;
        }

        .stat-card:hover {
            transform: translateY(-2px);
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: var(--text-muted);
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .stat-pending { color: var(--warning-color); }
        .stat-reviewed { color: var(--info-color); }
        .stat-resolved { color: var(--success-color); }
        .stat-dismissed { color: var(--danger-color); }
        .stat-total { color: var(--primary-color); }

        .reports-section {
            background: white;
            border-radius: 1rem;
            box-shadow: var(--shadow);
            overflow: hidden;
        }

        .reports-header {
            padding: 1.5rem;
            border-bottom: 1px solid var(--border-color);
            background: var(--light-color);
        }

        .reports-header h2 {
            font-size: 1.3rem;
            font-weight: 600;
            color: var(--text-color);
            margin: 0;
        }

        .report-item {
            padding: 1.5rem;
            border-bottom: 1px solid var(--border-color);
            transition: background-color 0.2s ease;
        }

        .report-item:hover {
            background-color: var(--light-color);
        }

        .report-item:last-child {
            border-bottom: none;
        }

        .report-header {
            display: flex;
            justify-content: between;
            align-items: flex-start;
            margin-bottom: 1rem;
            gap: 1rem;
        }

        .report-design {
            display: flex;
            align-items: center;
            gap: 1rem;
            flex: 1;
        }

        .design-image {
            width: 60px;
            height: 60px;
            border-radius: 0.5rem;
            object-fit: cover;
            box-shadow: var(--shadow-sm);
        }

        .design-info h4 {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 0.25rem;
        }

        .design-info p {
            color: var(--text-muted);
            font-size: 0.9rem;
            margin: 0;
        }

        .report-status {
            padding: 0.5rem 1rem;
            border-radius: 2rem;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .status-pending {
            background-color: #fef3c7;
            color: #92400e;
        }

        .status-reviewed {
            background-color: #dbeafe;
            color: #1e40af;
        }

        .status-resolved {
            background-color: #d1fae5;
            color: #065f46;
        }

        .status-dismissed {
            background-color: #fee2e2;
            color: #991b1b;
        }

        .report-details {
            margin-bottom: 1rem;
        }

        .report-reason {
            font-weight: 600;
            color: var(--text-color);
            margin-bottom: 0.5rem;
        }

        .report-details-text {
            color: var(--text-muted);
            font-size: 0.9rem;
            line-height: 1.5;
        }

        .report-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.8rem;
            color: var(--text-muted);
        }

        .report-date {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .admin-notes {
            background-color: var(--light-color);
            border-left: 4px solid var(--primary-color);
            padding: 1rem;
            margin-top: 1rem;
            border-radius: 0.5rem;
        }

        .admin-notes h5 {
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--primary-color);
            margin-bottom: 0.5rem;
        }

        .admin-notes p {
            font-size: 0.9rem;
            color: var(--text-color);
            margin: 0;
        }

        .empty-state {
            text-align: center;
            padding: 3rem 2rem;
            color: var(--text-muted);
        }

        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }

        .empty-state h3 {
            font-size: 1.3rem;
            margin-bottom: 0.5rem;
            color: var(--text-color);
        }

        .empty-state p {
            margin-bottom: 1.5rem;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 0.5rem;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: var(--shadow-lg);
        }

        @media (max-width: 768px) {
            .page-header h1 {
                font-size: 2rem;
            }
            
            .report-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .report-status {
                align-self: flex-start;
            }
            
            .report-meta {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.5rem;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="page-header">
        <div class="container">
            <h1><i class="fas fa-flag"></i> My Reports</h1>
            <p>Track the status of your design reports and view admin responses</p>
        </div>
    </div>

    <div class="container">
        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number stat-total"><?= $stats['total_reports'] ?></div>
                <div class="stat-label">Total Reports</div>
            </div>
            <div class="stat-card">
                <div class="stat-number stat-pending"><?= $stats['pending_reports'] ?></div>
                <div class="stat-label">Pending Review</div>
            </div>
            <div class="stat-card">
                <div class="stat-number stat-reviewed"><?= $stats['reviewed_reports'] ?></div>
                <div class="stat-label">Under Review</div>
            </div>
            <div class="stat-card">
                <div class="stat-number stat-resolved"><?= $stats['resolved_reports'] ?></div>
                <div class="stat-label">Resolved</div>
            </div>
            <div class="stat-card">
                <div class="stat-number stat-dismissed"><?= $stats['dismissed_reports'] ?></div>
                <div class="stat-label">Dismissed</div>
            </div>
        </div>

        <!-- Reports List -->
        <div class="reports-section">
            <div class="reports-header">
                <h2 style="color: black;"><i class="fas fa-list"></i> Report History</h2>
            </div>
            
            <?php if (empty($reports)): ?>
                <div class="empty-state">
                    <i class="fas fa-flag"></i>
                    <h3>No Reports Yet</h3>
                    <p>You haven't submitted any design reports yet.</p>
                    <a href="<?= base_url('shop') ?>" class="btn btn-primary">
                        <i class="fas fa-shopping-bag"></i> Browse Designs
                    </a>
                </div>
            <?php else: ?>
                <?php foreach ($reports as $report): ?>
                    <div class="report-item">
                        <div class="report-header">
                            <div class="report-design">
                                <img src="<?= htmlspecialchars($report['front_preview']) ?>" 
                                     alt="Design Preview" 
                                     class="design-image"
                                     onerror="this.src='assets/images/placeholder.jpg'">
                                <div class="design-info">
                                    <h4>
                                        <h4 style="color: black;"href="<?= base_url('design-preview?id=' . $report['design_id']) ?>" 
                                           style="text-decoration: none; color: inherit;">
                                            <?= htmlspecialchars($report['design_name']) ?>
                                        </h4>
                                    </h4>
                                    <p>
                                        by <?= htmlspecialchars($report['designer_name']) ?> • 
                                        <?= ucfirst($report['product_type']) ?> • 
                                        <?= ucfirst($report['color']) ?> • 
                                        Size <?= strtoupper($report['size']) ?>
                                    </p>
                                </div>
                            </div>
                            <span class="report-status status-<?= $report['status'] ?>">
                                <?= ucfirst($report['status']) ?>
                            </span>
                        </div>
                        
                        <div class="report-details">
                            <div style="color: Red;"class="report-reason">
                                <i class="fas fa-exclamation-triangle"></i>
                                Reason: <?= ucwords(str_replace('_', ' ', $report['reason'])) ?>
                            </div>
                            <?php if ($report['details']): ?>
                                <div class="report-details-text">
                                    <?= nl2br(htmlspecialchars($report['details'])) ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <?php if ($report['admin_notes']): ?>
                            <div class="admin-notes">
                                <h5><i class="fas fa-comment"></i> Admin Response</h5>
                                <p style="color: black;"><?= nl2br(htmlspecialchars($report['admin_notes'])) ?></p>
                            </div>
                        <?php endif; ?>
                        
                        <div class="report-meta">
                            <div class="report-date">
                                <i class="fas fa-calendar"></i>
                                Reported on <?= date('M j, Y \a\t g:i A', strtotime($report['created_at'])) ?>
                            </div>
                            <div class="report-id">
                                Report #<?= $report['id'] ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>
</body>
</html> 