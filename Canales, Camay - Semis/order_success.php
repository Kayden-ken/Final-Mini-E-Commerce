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

$order_id = $_GET['order_id'] ?? null;
if (!$order_id) {
    header('Location: index.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$order_details = $order->getOrderDetails($order_id, $user_id);

if (empty($order_details)) {
    header('Location: index.php');
    exit;
}

$total = $order_details[0]['total'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Success - Mini E-Commerce</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark" style="background-color: #7c3aed;">
        <div class="container">
            <a class="navbar-brand" href="index.php">Mini E-Commerce</a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="index.php">Products</a>
                <a class="nav-link" href="cart.php">Cart</a>
                    <?php if ($user->isAdminLoggedIn()): ?>
                        <a class="nav-link" href="admin/orders.php">My Orders</a>
                    <?php else: ?>
                        <a class="nav-link" href="orders.php">My Orders</a>
                    <?php endif; ?>
                <?php if ($user->isAdmin()): ?>
                        <a class="nav-link" href="admin/index.php">Admin</a>
                    <?php endif; ?>
                <a class="nav-link" href="logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="alert alert-success">
            <h4 class="alert-heading">Order Placed Successfully!</h4>
            <p>Thank you for your purchase. Your order has been placed and is being processed.</p>
        </div>

        <div class="card">
            <div class="card-header">
                <h5>Order Details - Order #<?= $order_id ?></h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Price</th>
                                <th>Quantity</th>
                                <th>Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($order_details as $item): ?>
                                <tr>
                                    <td><?= htmlspecialchars($item['name']) ?></td>
                                    <td>₱<?= number_format($item['price'], 2) ?></td>
                                    <td><?= $item['quantity'] ?></td>
                                    <td>₱<?= number_format($item['price'] * $item['quantity'], 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <h4 class="text-end">Total: ₱<?= number_format($total, 2) ?></h4>
            </div>
        </div>

        <div class="mt-3">
            <a href="index.php" class="btn btn-primary">Continue Shopping</a>
            <a href="orders.php" class="btn btn-secondary">View All Orders</a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
