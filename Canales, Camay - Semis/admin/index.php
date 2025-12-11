<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../classes/User.php';
require_once __DIR__ . '/../classes/Order.php';
require_once __DIR__ . '/../classes/Product.php';

$user = new User();
$order = new Order();
$product = new Product();

if (!$user->isAdminLoggedIn()) {
    header('Location: ../admin_login.php');
    exit;
}

// Get dashboard statistics
$db = new PDO(
    "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME,
    DB_USER,
    DB_PASS
);

// Total sales
$stmt = $db->query("SELECT SUM(total) as total_sales FROM orders");
$total_sales = $stmt->fetch()['total_sales'] ?? 0;

// Total orders
$stmt = $db->query("SELECT COUNT(*) as order_count FROM orders");
$total_orders = $stmt->fetch()['order_count'] ?? 0;

// Total products
$stmt = $db->query("SELECT COUNT(*) as product_count FROM products");
$total_products = $stmt->fetch()['product_count'] ?? 0;

// Low stock products
$stmt = $db->query("SELECT COUNT(*) as low_stock FROM products WHERE stock < 5");
$low_stock = $stmt->fetch()['low_stock'] ?? 0;

// Recent orders
$stmt = $db->query("SELECT o.id, o.total, o.status, u.username, COUNT(oi.id) as items FROM orders o 
                   JOIN users u ON o.user_id = u.id 
                   LEFT JOIN order_items oi ON o.id = oi.order_id 
                   GROUP BY o.id ORDER BY o.created_at DESC LIMIT 5");
$recent_orders = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Mini E-Commerce</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { 
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .navbar {
            background: linear-gradient(135deg, #7c3aed 0%, #6d28d9 100%) !important;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .navbar-brand {
            font-weight: bold;
            font-size: 1.5rem;
        }

        .navbar-brand i {
            color: #ffd700;
        }

        .nav-link {
            transition: all 0.3s ease;
            font-weight: 500;
            color: white !important;
        }

        .nav-link:hover {
            color: #ffd700 !important;
        }

        .dashboard-header {
            background: linear-gradient(135deg, #7c3aed 0%, #6d28d9 100%);
            color: white;
            padding: 30px 0;
            margin-bottom: 40px;
            border-radius: 0 0 15px 15px;
        }

        .dashboard-header h1 {
            font-weight: 800;
            font-size: 2rem;
        }

        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            border-left: 5px solid #7c3aed;
            transition: all 0.3s ease;
            margin-bottom: 20px;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.12);
        }

        .stat-card.warning {
            border-left-color: #f59e0b;
        }

        .stat-card.success {
            border-left-color: #10b981;
        }

        .stat-card.info {
            border-left-color: #3b82f6;
        }

        .stat-icon {
            font-size: 2rem;
            margin-bottom: 10px;
        }

        .stat-card.warning .stat-icon {
            color: #f59e0b;
        }

        .stat-card.success .stat-icon {
            color: #10b981;
        }

        .stat-card.info .stat-icon {
            color: #3b82f6;
        }

        .stat-card.purple .stat-icon {
            color: #7c3aed;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 800;
            color: #1f2937;
            margin-bottom: 5px;
        }

        .stat-label {
            color: #6b7280;
            font-size: 0.9rem;
            font-weight: 600;
        }

        .quick-action-btn {
            background: linear-gradient(135deg, #7c3aed 0%, #6d28d9 100%);
            border: none;
            color: white;
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s ease;
            margin: 10px 5px 10px 0;
        }

        .quick-action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(124, 58, 237, 0.3);
        }

        .quick-action-btn i {
            margin-right: 8px;
        }

        .section-title {
            font-weight: 700;
            color: #1f2937;
            margin-top: 30px;
            margin-bottom: 20px;
            font-size: 1.3rem;
        }

        .recent-orders-table {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            overflow: hidden;
        }

        .table {
            margin-bottom: 0;
        }

        .table thead {
            background: #f9fafb;
            border-bottom: 2px solid #e5e7eb;
        }

        .table th {
            color: #6b7280;
            font-weight: 600;
            padding: 15px;
        }

        .table td {
            padding: 15px;
            color: #4b5563;
        }

        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .status-pending {
            background: #fef3c7;
            color: #92400e;
        }

        .status-completed {
            background: #d1fae5;
            color: #065f46;
        }

        .status-cancelled {
            background: #fee2e2;
            color: #991b1b;
        }

        .btn-view {
            background: #7c3aed;
            color: white;
            padding: 6px 12px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 0.85rem;
            transition: all 0.3s ease;
        }

        .btn-view:hover {
            background: #6d28d9;
            color: white;
        }

        .empty-state {
            text-align: center;
            padding: 40px;
            color: #6b7280;
        }

        @media (max-width: 768px) {
            .dashboard-header h1 {
                font-size: 1.5rem;
            }

            .stat-number {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-lock-open me-2"></i>Mini E-Commerce Admin
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="products.php">
                    <i class="fas fa-cube me-1"></i>Products
                </a>
                <a class="nav-link" href="categories.php">
                    <i class="fas fa-list me-1"></i>Categories
                </a>
                <a class="nav-link" href="orders.php">
                    <i class="fas fa-shopping-bag me-1"></i>Orders
                </a>
                <a class="nav-link" href="../admin_logout.php">
                    <i class="fas fa-sign-out-alt me-1"></i>Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="dashboard-header">
        <div class="container">
            <h1>
                <i class="fas fa-chart-line me-3"></i>
                Welcome back, <?= htmlspecialchars($_SESSION['admin_username'] ?? 'Admin') ?>
            </h1>
            <p class="mb-0 mt-2">Here's your store overview at a glance</p>
        </div>
    </div>

    <div class="container">
        <!-- Statistics Cards -->
        <div class="row">
            <div class="col-lg-3 col-md-6">
                <div class="stat-card purple">
                    <div class="stat-icon">
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                    <div class="stat-number">₱<?= number_format($total_sales, 2) ?></div>
                    <div class="stat-label">Total Sales</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="stat-card success">
                    <div class="stat-icon">
                        <i class="fas fa-shopping-bag"></i>
                    </div>
                    <div class="stat-number"><?= $total_orders ?></div>
                    <div class="stat-label">Total Orders</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="stat-card info">
                    <div class="stat-icon">
                        <i class="fas fa-box"></i>
                    </div>
                    <div class="stat-number"><?= $total_products ?></div>
                    <div class="stat-label">Total Products</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="stat-card warning">
                    <div class="stat-icon">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <div class="stat-number"><?= $low_stock ?></div>
                    <div class="stat-label">Low Stock Items</div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="mt-4">
            <h2 class="section-title">Quick Actions</h2>
            <div>
                <a href="products.php" class="quick-action-btn">
                    <i class="fas fa-plus-circle"></i>Add Product
                </a>
                <a href="categories.php" class="quick-action-btn">
                    <i class="fas fa-plus-circle"></i>Add Category
                </a>
                <a href="orders.php" class="quick-action-btn">
                    <i class="fas fa-eye"></i>View All Orders
                </a>
            </div>
        </div>

        <!-- Recent Orders -->
        <h2 class="section-title">Recent Orders</h2>
        <div class="recent-orders-table">
            <?php if (!empty($recent_orders)): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Total</th>
                            <th>Items</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_orders as $ord): ?>
                            <tr>
                                <td><strong>#<?= $ord['id'] ?></strong></td>
                                <td><?= htmlspecialchars($ord['username']) ?></td>
                                <td><strong>₱<?= number_format($ord['total'], 2) ?></strong></td>
                                <td><?= $ord['items'] ?> item(s)</td>
                                <td>
                                    <span class="status-badge status-<?= strtolower($ord['status']) ?>">
                                        <?= ucfirst($ord['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="order_details.php?order_id=<?= $ord['id'] ?>" class="btn-view">
                                        <i class="fas fa-eye me-1"></i>View
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-inbox fa-3x mb-3" style="color: #d1d5db;"></i>
                    <p>No orders yet. Check back when you have customers!</p>
                </div>
            <?php endif; ?>
        </div>

        <div style="margin-bottom: 40px;"></div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
