<?php
require_once 'config.php';
require_once 'classes/User.php';
require_once 'classes/Cart.php';

$user = new User();
$cart = new Cart();

if (!$user->isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$cart_items = $cart->getCartItems($user_id);
$total = $cart->getCartTotal($user_id);

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update'])) {
        $product_id = $_POST['product_id'];
        $quantity = $_POST['quantity'];
        $cart->updateCartItem($user_id, $product_id, $quantity);
        header('Location: cart.php');
        exit;
    } elseif (isset($_POST['remove'])) {
        $product_id = $_POST['product_id'];
        $cart->removeFromCart($user_id, $product_id);
        header('Location: cart.php');
        exit;
    } elseif (isset($_POST['clear'])) {
        $cart->clearCart($user_id);
        header('Location: cart.php');
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart - Mini E-Commerce</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark" style="background-color: #7c3aed;">
        <div class="container">
            <a class="navbar-brand" href="index.php">Mini E-Commerce</a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="index.php">Products</a>
                <a class="nav-link active" href="cart.php">Cart</a>
                <?php if ($user->isAdminLoggedIn()): ?>
                    
                <?php endif; ?>
                <a class="nav-link" href="logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <h2>Shopping Cart</h2>

        <?php if (empty($cart_items)): ?>
            <div class="alert alert-info">Your cart is empty.</div>
            <a href="index.php" class="btn btn-primary">Continue Shopping</a>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Price</th>
                            <th>Quantity</th>
                            <th>Subtotal</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cart_items as $item): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <?php if ($item['image']): ?>
                                            <img src="images/<?= $item['image'] ?>" alt="<?= $item['name'] ?>" class="img-thumbnail me-3" style="width: 50px;">
                                        <?php endif; ?>
                                        <strong><?= htmlspecialchars($item['name']) ?></strong>
                                    </div>
                                </td>
                                <td>₱<?= number_format($item['price'], 2) ?></td>
                                <td>
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="product_id" value="<?= $item['product_id'] ?>">
                                        <input type="number" name="quantity" value="<?= $item['quantity'] ?>" min="1" class="form-control d-inline" style="width: 80px;">
                                        <button type="submit" name="update" class="btn btn-sm btn-outline-primary ms-1">Update</button>
                                    </form>
                                </td>
                                <td>₱<?= number_format($item['price'] * $item['quantity'], 2) ?></td>
                                <td>
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="product_id" value="<?= $item['product_id'] ?>">
                                        <button type="submit" name="remove" class="btn btn-sm btn-danger">Remove</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h4>Total: ₱<?= number_format($total, 2) ?></h4>
                </div>
                <div>
                    <form method="POST" class="d-inline me-2">
                        <button type="submit" name="clear" class="btn btn-warning">Clear Cart</button>
                    </form>
                    <a href="checkout.php" class="btn btn-success">Checkout</a>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
