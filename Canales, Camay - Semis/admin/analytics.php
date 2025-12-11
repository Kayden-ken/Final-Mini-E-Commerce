<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../classes/User.php';

$user = new User();

if (!$user->isAdminLoggedIn()) {
    header('Location: ../admin_login.php');
    exit;
}

$db = new PDO(
    "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME,
    DB_USER,
    DB_PASS
);

// Get sales data for the last 7 days
$stmt = $db->query("
    SELECT DATE(created_at) as date, SUM(total) as daily_sales, COUNT(*) as order_count 
    FROM orders 
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) 
    GROUP BY DATE(created_at) 
    ORDER BY date ASC
");
$sales_data = $stmt->fetchAll();

// Get top selling products
$stmt = $db->query("
    SELECT p.id, p.name, SUM(oi.quantity) as total_sold, SUM(oi.quantity * oi.price) as revenue
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    GROUP BY p.id, p.name
    ORDER BY total_sold DESC
    LIMIT 10
");
$top_products = $stmt->fetchAll();

// Get low stock products
$stmt = $db->query("
    SELECT id, name, stock, price 
    FROM products 
    WHERE stock < 5 
    ORDER BY stock ASC
");
$low_stock_products = $stmt->fetchAll();

// Get order status breakdown
$stmt = $db->query("
    SELECT status, COUNT(*) as count, SUM(total) as total_amount
    FROM orders
    GROUP BY status
");
$order_status_breakdown = $stmt->fetchAll();

// Calculate total customers
$stmt = $db->query("SELECT COUNT(*) as total_customers FROM users WHERE role = 'user'");
$total_customers = $stmt->fetch()['total_customers'] ?? 0;

// Calculate average order value
$stmt = $db->query("SELECT AVG(total) as avg_value FROM orders");
$avg_order_value = $stmt->fetch()['avg_value'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics - Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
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

        .nav-link {
            color: white !important;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .nav-link:hover, .nav-link.active {
            color: #ffd700 !important;
        }

        .page-header {
            background: white;
            padding: 30px 0;
            margin-bottom: 30px;
            border-bottom: 3px solid #7c3aed;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }

        .page-header h2 {
            color: #1f2937;
            font-weight: 800;
            margin: 0;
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

        .stat-icon {
            font-size: 2rem;
            margin-bottom: 10px;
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

        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            margin-bottom: 25px;
        }

        .card-header {
            background: linear-gradient(135deg, #7c3aed 0%, #6d28d9 100%);
            color: white;
            border: none;
            padding: 20px;
            border-radius: 12px 12px 0 0;
        }

        .card-header h5 {
            margin: 0;
            font-weight: 700;
        }

        .table {
            margin-bottom: 0;
        }

        .table thead {
            background: #f9fafb;
        }

        .table th {
            color: #6b7280;
            font-weight: 600;
            padding: 15px;
            border: none;
        }

        .table td {
            padding: 15px;
            color: #4b5563;
            border: none;
        }

        .progress-bar {
            background: linear-gradient(90deg, #7c3aed 0%, #6d28d9 100%);
        }

        .chart-container {
            position: relative;
            height: 300px;
            margin-bottom: 20px;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #6b7280;
        }

        .empty-state i {
            font-size: 3rem;
            color: #d1d5db;
            margin-bottom: 15px;
        }

        .section-title {
            font-weight: 700;
            color: #1f2937;
            margin-top: 30px;
            margin-bottom: 20px;
            font-size: 1.3rem;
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
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-chart-line me-2"></i>Mini E-Commerce Admin
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="index.php">
                    <i class="fas fa-chart-line me-1"></i>Dashboard
                </a>
                <a class="nav-link" href="products.php">
                    <i class="fas fa-cube me-1"></i>Products
                </a>
                <a class="nav-link" href="categories.php">
                    <i class="fas fa-list me-1"></i>Categories
                </a>
                <a class="nav-link" href="orders.php">
                    <i class="fas fa-shopping-bag me-1"></i>Orders
                </a>
                <a class="nav-link active" href="analytics.php">
                    <i class="fas fa-chart-bar me-1"></i>Analytics
                </a>
                <a class="nav-link" href="../admin_logout.php">
                    <i class="fas fa-sign-out-alt me-1"></i>Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="page-header">
            <h2><i class="fas fa-chart-bar me-2 text-primary"></i>Analytics & Reports</h2>
        </div>

        <!-- Key Metrics -->
        <h3 class="section-title">Key Metrics</h3>
        <div class="row">
            <div class="col-lg-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-users"></i></div>
                    <div class="stat-number"><?= $total_customers ?></div>
                    <div class="stat-label">Total Customers</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-dollar-sign"></i></div>
                    <div class="stat-number">₱<?= number_format($avg_order_value, 2) ?></div>
                    <div class="stat-label">Average Order Value</div>
                </div>
            </div>
        </div>

        <!-- Sales Chart -->
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-chart-line me-2"></i>Sales Trend (Last 7 Days)</h5>
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="salesChart"></canvas>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Order Status Breakdown -->
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-tasks me-2"></i>Order Status Breakdown</h5>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($order_status_breakdown)): ?>
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Status</th>
                                        <th>Count</th>
                                        <th>Revenue</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($order_status_breakdown as $status): ?>
                                        <tr>
                                            <td>
                                                <span class="status-badge status-<?= strtolower($status['status']) ?>">
                                                    <?= ucfirst($status['status']) ?>
                                                </span>
                                            </td>
                                            <td><?= $status['count'] ?></td>
                                            <td><strong>₱<?= number_format($status['total_amount'], 2) ?></strong></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <div class="empty-state">
                                <p>No orders data available</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Low Stock Products -->
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-exclamation-triangle me-2"></i>Low Stock Alert</h5>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($low_stock_products)): ?>
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Product</th>
                                        <th>Stock</th>
                                        <th>Price</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($low_stock_products as $product): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($product['name']) ?></td>
                                            <td>
                                                <span style="color: #dc2626; font-weight: 600;">
                                                    <?= $product['stock'] ?> units
                                                </span>
                                            </td>
                                            <td>₱<?= number_format($product['price'], 2) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <div class="empty-state" style="padding: 40px 20px;">
                                <i class="fas fa-check-circle" style="color: #10b981;"></i>
                                <p>All products have adequate stock</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Top Selling Products -->
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-star me-2"></i>Top Selling Products</h5>
            </div>
            <div class="card-body">
                <?php if (!empty($top_products)): ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Rank</th>
                                <th>Product</th>
                                <th>Units Sold</th>
                                <th>Revenue</th>
                                <th>Progress</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $rank = 1; foreach ($top_products as $product): ?>
                                <tr>
                                    <td>
                                        <span style="background: #7c3aed; color: white; padding: 4px 8px; border-radius: 50%; font-weight: 600;">
                                            <?= $rank ?>
                                        </span>
                                    </td>
                                    <td><strong><?= htmlspecialchars($product['name']) ?></strong></td>
                                    <td><?= $product['total_sold'] ?></td>
                                    <td>₱<?= number_format($product['revenue'], 2) ?></td>
                                    <td>
                                        <div class="progress" style="height: 25px;">
                                            <div class="progress-bar" style="width: <?= ($rank / count($top_products)) * 100 ?>%"></div>
                                        </div>
                                    </td>
                                </tr>
                            <?php $rank++; endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <p>No sales data available yet</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div style="margin-bottom: 40px;"></div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Sales Chart
        const salesChartCtx = document.getElementById('salesChart')?.getContext('2d');
        if (salesChartCtx) {
            const salesData = <?= json_encode(array_map(fn($d) => $d['daily_sales'] ?? 0, $sales_data)) ?>;
            const salesDates = <?= json_encode(array_map(fn($d) => date('M d', strtotime($d['date'])), $sales_data)) ?>;

            new Chart(salesChartCtx, {
                type: 'line',
                data: {
                    labels: salesDates,
                    datasets: [{
                        label: 'Daily Sales (₱)',
                        data: salesData,
                        borderColor: '#7c3aed',
                        backgroundColor: 'rgba(124, 58, 237, 0.1)',
                        borderWidth: 3,
                        fill: true,
                        tension: 0.4,
                        pointRadius: 5,
                        pointBackgroundColor: '#7c3aed',
                        pointBorderColor: '#fff',
                        pointBorderWidth: 2,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: true,
                            labels: {
                                font: { size: 12, weight: 'bold' },
                                padding: 15
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return '₱' + value.toLocaleString();
                                }
                            }
                        }
                    }
                }
            });
        }
    </script>
</body>
</html>
