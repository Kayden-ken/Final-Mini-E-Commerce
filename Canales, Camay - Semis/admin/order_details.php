<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../classes/User.php';
require_once __DIR__ . '/../classes/Order.php';

$user = new User();
$order = new Order();

if (!$user->isAdminLoggedIn()) {
    header('Location: ../admin_login.php');
    exit;
}

$order_id = $_GET['order_id'] ?? null;
if (!$order_id) {
    header('Location: orders.php');
    exit;
}

$details = $order->getOrderDetailsAdmin($order_id);
if (empty($details)) {
    header('Location: orders.php');
    exit;
}

$total = $details[0]['total'];
$current_status = $details[0]['status'];
$message = '';

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $new_status = $_POST['status'];
    $db = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME,
        DB_USER,
        DB_PASS
    );
    $stmt = $db->prepare("UPDATE orders SET status = ? WHERE id = ?");
    if ($stmt->execute([$new_status, $order_id])) {
        $current_status = $new_status;
        $message = 'Order status updated successfully.';
    } else {
        $message = 'Failed to update order status.';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Details - Admin</title>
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

        .nav-link {
            color: white !important;
            font-weight: 500;
        }

        .nav-link:hover {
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

        .status-badge {
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
            display: inline-block;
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

        .table {
            margin-bottom: 0;
        }

        .table thead {
            background: #f9fafb;
        }

        .table th {
            color: #6b7280;
            font-weight: 600;
            padding: 12px;
            border: none;
        }

        .table td {
            padding: 12px;
            color: #4b5563;
            border: none;
        }

        .order-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }

        .info-item {
            padding: 15px;
            background: #f9fafb;
            border-radius: 8px;
            border-left: 4px solid #7c3aed;
        }

        .info-label {
            color: #6b7280;
            font-size: 0.85rem;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .info-value {
            color: #1f2937;
            font-size: 1.1rem;
            font-weight: 600;
        }

        .total-section {
            text-align: right;
            padding: 20px;
            background: #f9fafb;
            border-radius: 8px;
            margin-top: 15px;
        }

        .total-label {
            color: #6b7280;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .total-amount {
            font-size: 1.8rem;
            font-weight: 800;
            color: #7c3aed;
        }

        .status-form {
            padding: 20px;
            background: #f9fafb;
            border-radius: 8px;
        }

        .form-select {
            border-radius: 8px;
            border: 2px solid #e5e7eb;
            padding: 10px 15px;
        }

        .form-select:focus {
            border-color: #7c3aed;
            box-shadow: 0 0 0 3px rgba(124, 58, 237, 0.1);
        }

        .btn-update {
            background: linear-gradient(135deg, #7c3aed 0%, #6d28d9 100%);
            border: none;
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-update:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(124, 58, 237, 0.3);
        }

        .btn-back {
            background: white;
            border: 2px solid #e5e7eb;
            color: #7c3aed;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-block;
        }

        .btn-back:hover {
            border-color: #7c3aed;
            background: #f9fafb;
            color: #6d28d9;
        }

        .alert {
            border-radius: 10px;
            border: none;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-shopping-bag me-2"></i>Mini E-Commerce Admin
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="index.php">Dashboard</a>
                <a class="nav-link" href="orders.php">Orders</a>
                <a class="nav-link" href="../admin_logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="page-header">
            <h2><i class="fas fa-file-invoice me-2 text-primary"></i>Order #<?= $order_id ?></h2>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i><?= $message ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Order Information -->
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-info-circle me-2"></i>Order Information</h5>
            </div>
            <div class="card-body">
                <div class="order-info">
                    <div class="info-item">
                        <div class="info-label">Order ID</div>
                        <div class="info-value">#<?= $order_id ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Total Amount</div>
                        <div class="info-value" style="color: #10b981;">₱<?= number_format($total, 2) ?></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Order Items -->
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-shopping-cart me-2"></i>Order Items</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Price</th>
                                <th>Quantity</th>
                                <th>Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($details as $item): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($item['name']) ?></strong></td>
                                    <td>₱<?= number_format($item['price'], 2) ?></td>
                                    <td><?= $item['quantity'] ?></td>
                                    <td><strong>₱<?= number_format($item['price'] * $item['quantity'], 2) ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="total-section">
                    <div class="total-label">Order Total:</div>
                    <div class="total-amount">₱<?= number_format($total, 2) ?></div>
                </div>
            </div>
        </div>

        <!-- Status Management -->
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-tasks me-2"></i>Order Status Management</h5>
            </div>
            <div class="card-body">
                <div class="status-form">
                    <div class="row align-items-end">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label fw-600 mb-2">Current Status:</label>
                                <div>
                                    <span class="status-badge status-<?= strtolower($current_status) ?>">
                                        <i class="fas fa-check-circle me-1"></i><?= ucfirst($current_status) ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6"></div>
                    </div>
                    <hr>
                    <form method="POST" class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label fw-600">Update Status:</label>
                            <select name="status" class="form-select">
                                <option value="pending" <?= $current_status === 'pending' ? 'selected' : '' ?>>Pending</option>
                                <option value="completed" <?= $current_status === 'completed' ? 'selected' : '' ?>>Completed</option>
                                <option value="cancelled" <?= $current_status === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <button type="submit" name="update_status" class="btn btn-update w-100">
                                <i class="fas fa-save me-1"></i>Update Status
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="mt-4 mb-5">
            <a href="orders.php" class="btn-back">
                <i class="fas fa-arrow-left me-1"></i>Back to Orders
            </a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
