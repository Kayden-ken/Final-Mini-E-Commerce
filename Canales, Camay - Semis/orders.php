<?php
require_once 'config.php';
require_once 'classes/User.php';
require_once 'classes/Order.php';

$user = new User();
$order = new Order();

if (!$user->isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$orders = $order->getUserOrders($user_id);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders - Mini E-Commerce</title>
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
        }

        .nav-link:hover {
            color: #ffd700 !important;
        }

        .nav-link.active {
            color: #ffd700 !important;
        }

        .orders-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 60px 0;
            margin-bottom: 40px;
            text-align: center;
        }

        .orders-header h1 {
            font-size: 3rem;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .orders-header p {
            font-size: 1.2rem;
            opacity: 0.9;
        }

        .orders-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            overflow: hidden;
            margin-bottom: 40px;
        }

        .order-card {
            border: none;
            border-radius: 15px;
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            overflow: hidden;
        }

        .order-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }

        .order-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
        }

        .order-header h5 {
            margin: 0;
            font-weight: 600;
        }

        .order-status {
            display: inline-block;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .status-pending {
            background: #ffc107;
            color: #212529;
        }

        .status-processing {
            background: #17a2b8;
            color: white;
        }

        .status-shipped {
            background: #28a745;
            color: white;
        }

        .status-delivered {
            background: #6f42c1;
            color: white;
        }

        .status-cancelled {
            background: #dc3545;
            color: white;
        }

        .order-body {
            padding: 20px;
        }

        .order-item {
            display: flex;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid #e9ecef;
        }

        .order-item:last-child {
            border-bottom: none;
        }

        .item-image {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
            margin-right: 15px;
        }

        .item-details h6 {
            margin: 0 0 5px 0;
            font-weight: 600;
            color: #333;
        }

        .item-price {
            color: #28a745;
            font-weight: bold;
        }

        .item-quantity {
            color: #6c757d;
            font-size: 14px;
        }

        .order-footer {
            background: #f8f9fa;
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .order-total {
            font-size: 18px;
            font-weight: bold;
            color: #dc3545;
        }

        .btn-view-details {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            color: white;
            border-radius: 8px;
            padding: 8px 16px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-view-details:hover {
            transform: scale(1.05);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .no-orders {
            text-align: center;
            padding: 80px 20px;
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .no-orders i {
            font-size: 5rem;
            color: #6c757d;
            margin-bottom: 30px;
        }

        .no-orders h2 {
            color: #333;
            margin-bottom: 20px;
        }

        .no-orders p {
            color: #666;
            font-size: 18px;
            margin-bottom: 30px;
        }

        .order-date {
            color: #6c757d;
            font-size: 14px;
        }

        .order-id {
            font-weight: bold;
            color: #ffd700;
        }

        @media (max-width: 768px) {
            .orders-header h1 {
                font-size: 2rem;
            }

            .order-item {
                flex-direction: column;
                text-align: center;
            }

            .item-image {
                margin-bottom: 10px;
                margin-right: 0;
            }

            .order-footer {
                flex-direction: column;
                gap: 15px;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-shopping-bag me-2"></i>Mini E-Commerce
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="index.php">Products</a>
                <a class="nav-link" href="cart.php">Cart</a>
                <a class="nav-link active" href="orders.php">My Orders</a>
                <?php if ($user->isAdminLoggedIn()): ?>
                <?php endif; ?>
                <a class="nav-link" href="logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="orders-header">
        <div class="container">
            <h1><i class="fas fa-receipt me-3"></i>My Orders</h1>
            <p>Track and manage your purchase history</p>
        </div>
    </div>

    <div class="container">
        <?php if (empty($orders)): ?>
            <div class="no-orders">
                <i class="fas fa-shopping-cart"></i>
                <h2>No orders yet</h2>
                <p>You haven't placed any orders yet. Start shopping to see your orders here!</p>
                <a href="index.php" class="btn btn-primary btn-lg">
                    <i class="fas fa-shopping-bag me-2"></i>Start Shopping
                </a>
            </div>
        <?php else: ?>
            <div class="orders-container">
                <?php foreach ($orders as $ord): ?>
                    <div class="order-card">
                        <div class="order-header">
                            <div class="d-flex justify-content-between align-items-center">
                                <h5>
                                    <i class="fas fa-hashtag me-2"></i>
                                    Order <span class="order-id">#<?= $ord['id'] ?></span>
                                </h5>
                                <span class="order-status status-<?= strtolower($ord['status']) ?>">
                                    <?= ucfirst($ord['status']) ?>
                                </span>
                            </div>
                            <div class="order-date">
                                <i class="fas fa-calendar me-1"></i>
                                Ordered on <?= date('F j, Y', strtotime($ord['created_at'])) ?>
                            </div>
                        </div>

                        <div class="order-body">
                            <?php
                            $order_items = $order->getOrderDetails($ord['id'], $user_id);
                            foreach ($order_items as $item):
                            ?>
                                <div class="order-item">
                                    <div class="d-flex align-items-center">
                                        <?php if (!empty($item['image'])): ?>
                                            <img src="images/<?= $item['image'] ?>" alt="<?= htmlspecialchars($item['name']) ?>" class="item-image">
                                        <?php else: ?>
                                            <div class="item-image bg-light d-flex align-items-center justify-content-center">
                                                <i class="fas fa-image fa-lg text-muted"></i>
                                            </div>
                                        <?php endif; ?>
                                        <div class="item-details">
                                            <h6><?= htmlspecialchars($item['name']) ?></h6>
                                            <div class="item-price">₱<?= number_format($item['price'], 2) ?> each</div>
                                            <div class="item-quantity">Quantity: <?= $item['quantity'] ?></div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="order-footer">
                            <div class="order-total">
                                <i class="fas fa-peso-sign me-1"></i>
                                Total: ₱<?= number_format($ord['total'], 2) ?>
                            </div>
                            <a href="order_details.php?order_id=<?= $ord['id'] ?>" class="btn btn-view-details">
                                <i class="fas fa-eye me-1"></i>View Details
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
