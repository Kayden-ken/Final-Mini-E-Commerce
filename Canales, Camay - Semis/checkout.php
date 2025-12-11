<?php
require_once 'config.php';
require_once 'classes/User.php';
require_once 'classes/Cart.php';
require_once 'classes/Order.php';

$user = new User();
$cart = new Cart();
$order = new Order();

if (!$user->isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$cart_items = $cart->getCartItems($user_id);
$total = $cart->getCartTotal($user_id);

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $shipping_address = $_POST['shipping_address'] ?? '';
    $payment_method = $_POST['payment_method'] ?? '';

    if (empty($shipping_address) || empty($payment_method)) {
        $message = 'Please fill in all required fields.';
    } elseif (empty($cart_items)) {
        $message = 'Your cart is empty.';
    } else {
        // createOrder expects ($user_id, $cart_items)
        $order_id = $order->createOrder($user_id, $cart_items);
        if ($order_id) {
            $cart->clearCart($user_id);
            header('Location: order_success.php?order_id=' . $order_id);
            exit;
        } else {
            $message = 'Failed to create order.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - Mini E-Commerce</title>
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

        .checkout-header {
            background: linear-gradient(135deg, #a8edea 0%, #fed6e3 100%);
            color: white;
            padding: 60px 0;
            margin-bottom: 40px;
            text-align: center;
        }

        .checkout-header h1 {
            font-size: 3rem;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .checkout-header p {
            font-size: 1.2rem;
            opacity: 0.9;
        }

        .checkout-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            overflow: hidden;
            margin-bottom: 40px;
        }

        .order-summary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
        }

        .order-summary h3 {
            font-weight: 700;
            margin-bottom: 20px;
        }

        .summary-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid rgba(255,255,255,0.2);
        }

        .summary-item:last-child {
            border-bottom: none;
            font-size: 1.5rem;
            font-weight: bold;
            color: #ffd700;
        }

        .checkout-form {
            padding: 40px;
        }

        .form-section {
            margin-bottom: 40px;
        }

        .form-section h4 {
            color: #333;
            font-weight: 600;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
        }

        .form-section h4 i {
            margin-right: 10px;
            color: #667eea;
        }

        .form-control {
            border: 2px solid #e1e5e9;
            border-radius: 10px;
            padding: 12px 15px;
            font-size: 16px;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }

        .form-check-input:checked {
            background-color: #667eea;
            border-color: #667eea;
        }

        .btn-place-order {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 15px;
            padding: 15px 40px;
            font-size: 18px;
            font-weight: 700;
            color: white;
            width: 100%;
            transition: all 0.3s ease;
        }

        .btn-place-order:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.4);
        }

        .btn-place-order:disabled {
            background: #6c757d;
            transform: none;
        }

        .empty-cart-message {
            text-align: center;
            padding: 80px 20px;
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .empty-cart-message i {
            font-size: 5rem;
            color: #6c757d;
            margin-bottom: 30px;
        }

        .empty-cart-message h2 {
            color: #333;
            margin-bottom: 20px;
        }

        .empty-cart-message p {
            color: #666;
            font-size: 18px;
            margin-bottom: 30px;
        }

        .alert-custom {
            border-radius: 15px;
            border: none;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .payment-methods {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }

        .payment-method {
            border: 2px solid #e1e5e9;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .payment-method:hover {
            border-color: #667eea;
            background: #f8f9fa;
        }

        .payment-method.selected {
            border-color: #667eea;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .payment-method i {
            font-size: 2rem;
            margin-bottom: 10px;
        }

        @media (max-width: 768px) {
            .checkout-header h1 {
                font-size: 2rem;
            }

            .checkout-container {
                margin: 20px;
            }

            .order-summary,
            .checkout-form {
                padding: 20px;
            }

            .payment-methods {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-credit-card me-2"></i>Mini E-Commerce
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="index.php">Products</a>
                <a class="nav-link" href="cart.php">Cart</a>
                <a class="nav-link active" href="checkout.php">Checkout</a>
                <?php if ($user->isAdminLoggedIn()): ?>
                    
                <?php endif; ?>
                <a class="nav-link" href="logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="checkout-header">
        <div class="container">
            <h1><i class="fas fa-credit-card me-3"></i>Secure Checkout</h1>
            <p>Complete your purchase safely and securely</p>
        </div>
    </div>

    <div class="container">
        <?php if ($message): ?>
            <div class="alert alert-custom alert-danger d-flex align-items-center mb-4">
                <i class="fas fa-exclamation-triangle fa-lg me-3"></i>
                <div><?= $message ?></div>
            </div>
        <?php endif; ?>

        <?php if (empty($cart_items)): ?>
            <div class="empty-cart-message">
                <i class="fas fa-shopping-cart"></i>
                <h2>Your cart is empty</h2>
                <p>Add some products to your cart before proceeding to checkout.</p>
                <a href="index.php" class="btn btn-primary btn-lg">
                    <i class="fas fa-shopping-bag me-2"></i>Start Shopping
                </a>
            </div>
        <?php else: ?>
            <div class="row">
                <div class="col-lg-8">
                    <div class="checkout-container">
                        <div class="checkout-form">
                            <form method="POST">
                                <div class="form-section">
                                    <h4><i class="fas fa-map-marker-alt"></i>Shipping Information</h4>
                                    <div class="mb-3">
                                        <label for="shipping_address" class="form-label fw-bold">Shipping Address</label>
                                        <textarea class="form-control" id="shipping_address" name="shipping_address" rows="4" placeholder="Enter your complete shipping address" required></textarea>
                                    </div>
                                </div>

                                <div class="form-section">
                                    <h4><i class="fas fa-credit-card"></i>Payment Method</h4>
                                    <div class="payment-methods">
                                        <div class="payment-method" data-method="credit_card">
                                            <i class="fas fa-credit-card"></i>
                                            <div>Credit Card</div>
                                            <input type="radio" name="payment_method" value="credit_card" required style="display: none;">
                                        </div>
                                        <div class="payment-method" data-method="paypal">
                                            <i class="fab fa-paypal"></i>
                                            <div>PayPal</div>
                                            <input type="radio" name="payment_method" value="paypal" required style="display: none;">
                                        </div>
                                        <div class="payment-method" data-method="bank_transfer">
                                            <i class="fas fa-university"></i>
                                            <div>Bank Transfer</div>
                                            <input type="radio" name="payment_method" value="bank_transfer" required style="display: none;">
                                        </div>
                                        <div class="payment-method" data-method="cash_on_delivery">
                                            <i class="fas fa-money-bill-wave"></i>
                                            <div>Cash on Delivery</div>
                                            <input type="radio" name="payment_method" value="cash_on_delivery" required style="display: none;">
                                        </div>
                                    </div>
                                </div>

                                <button type="submit" class="btn btn-place-order">
                                    <i class="fas fa-lock me-2"></i>Place Order Securely
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="checkout-container">
                        <div class="order-summary">
                            <h3><i class="fas fa-receipt me-2"></i>Order Summary</h3>
                            <?php foreach ($cart_items as $item): ?>
                                <div class="summary-item">
                                    <span><?= htmlspecialchars($item['name']) ?> (x<?= $item['quantity'] ?>)</span>
                                    <span>₱<?= number_format($item['price'] * $item['quantity'], 2) ?></span>
                                </div>
                            <?php endforeach; ?>
                            <div class="summary-item">
                                <span><strong>Total Amount</strong></span>
                                <span><strong>₱<?= number_format($total, 2) ?></strong></span>
                            </div>
                        </div>
                    </div>

                    <div class="mt-3">
                        <div class="alert alert-info">
                            <i class="fas fa-shield-alt me-2"></i>
                            <strong>Secure Checkout</strong><br>
                            Your payment information is encrypted and secure.
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Payment method selection
        document.querySelectorAll('.payment-method').forEach(method => {
            method.addEventListener('click', function() {
                document.querySelectorAll('.payment-method').forEach(m => m.classList.remove('selected'));
                this.classList.add('selected');
                const radio = this.querySelector('input[type="radio"]');
                radio.checked = true;
            });
        });
    </script>
</body>
</html>
