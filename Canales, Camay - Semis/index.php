<?php
require_once 'config.php';
require_once 'classes/User.php';
require_once 'classes/Product.php';
require_once 'classes/Category.php';
require_once 'classes/Cart.php';

$user = new User();
$product = new Product();
$category = new Category();
$cart = new Cart();

$categories = $category->getAllCategories();
$products = $product->getAllProducts();

$category_filter = $_GET['category'] ?? null;
$search_query = $_GET['search'] ?? null;

if ($category_filter) {
    $products = $product->getProductsByCategory($category_filter);
}

if ($search_query) {
    $products = $product->searchProducts($search_query);
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    if (!$user->isLoggedIn()) {
        header('Location: login.php');
        exit;
    }

    $product_id = $_POST['product_id'];
    $quantity = $_POST['quantity'] ?? 1;
    $user_id = $_SESSION['user_id'];

    if ($cart->addToCart($user_id, $product_id, $quantity)) {
        $message = 'Product added to cart successfully.';
    } else {
        $message = 'Failed to add product to cart.';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mini E-Commerce - Shop with Style</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%) !important;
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

        .search-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 80px 0;
            color: white;
            margin-bottom: 40px;
        }

        .search-form {
            max-width: 600px;
            margin: 0 auto;
        }

        .search-input {
            border: 3px solid white;
            border-radius: 50px 0 0 50px;
            padding: 15px 25px;
            font-size: 18px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            border-right: none;
        }

        .search-input:focus {
            border-color: #ffd700;
            box-shadow: 0 0 0 0.2rem rgba(255, 215, 0, 0.25);
        }

        .search-btn {
            background: linear-gradient(135deg, #ffd700 0%, #ffb347 100%);
            border: 3px solid white;
            border-radius: 0 50px 50px 0;
            padding: 15px 30px;
            font-weight: bold;
            color: #333;
            transition: all 0.3s ease;
        }

        .search-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 5px 15px rgba(255, 215, 0, 0.4);
        }

        .category-sidebar {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .category-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            text-align: center;
            margin: 0;
        }

        .category-list .list-group-item {
            border: none;
            padding: 15px 20px;
            transition: all 0.3s ease;
            font-weight: 500;
        }

        .category-list .list-group-item:hover {
            background: linear-gradient(135deg, #ff9a9e 0%, #fecfef 100%);
            color: white;
            transform: translateX(5px);
        }

        .category-list .list-group-item.active {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-color: transparent;
        }

        .product-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            overflow: hidden;
            transition: all 0.3s ease;
            height: 100%;
        }

        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }

        .stock-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            background: #28a745;
            color: white;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            z-index: 2;
        }

        .product-image {
            height: 200px;
            background: #f8f9fa;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        .product-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .product-body {
            padding: 20px;
        }

        .product-title {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 10px;
            color: #333;
        }

        .product-price {
            font-size: 20px;
            font-weight: bold;
            color: #28a745;
            margin-bottom: 10px;
        }

        .product-description {
            color: #666;
            margin-bottom: 15px;
            line-height: 1.5;
        }

        .btn-add-cart {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 0 25px 25px 0;
            color: white;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-add-cart:hover {
            background: linear-gradient(135deg, #5a6fd8 0%, #6a4190 100%);
            transform: scale(1.05);
        }

        .btn-login-shop {
            background: linear-gradient(135deg, #ff9a9e 0%, #fecfef 100%);
            border: none;
            color: white;
            font-weight: 600;
            width: 100%;
            border-radius: 25px;
            transition: all 0.3s ease;
        }

        .btn-login-shop:hover {
            background: linear-gradient(135deg, #ff7a8a 0%, #febfdd 100%);
            transform: translateY(-2px);
        }

        .alert-custom {
            border-radius: 15px;
            border: none;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .no-products {
            text-align: center;
            padding: 80px 20px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .no-products i {
            font-size: 4rem;
            color: #6c757d;
            margin-bottom: 20px;
        }

        .no-products h3 {
            color: #333;
            margin-bottom: 15px;
        }

        .no-products p {
            color: #666;
            font-size: 18px;
        }

        @media (max-width: 768px) {
            .search-section {
                padding: 40px 0;
            }

            .display-4 {
                font-size: 2rem;
            }

            .product-card {
                margin-bottom: 20px;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark" style="background-color: #7c3aed;">
        <div class="container">
            <a class="navbar-brand" href="index.php">Mini E-Commerce</a>
            <div class="navbar-nav me-auto">
                <a class="nav-link active" href="index.php">Products</a>
                <?php if ($user->isLoggedIn()): ?>
                    <a class="nav-link" href="cart.php">Cart</a>
                    <a class="nav-link" href="orders.php">My Orders</a>
                    <?php if ($user->isAdminLoggedIn()): ?>
                    <?php endif; ?>
                    <a class="nav-link" href="logout.php">Logout</a>
                <?php else: ?>
                    <a class="nav-link" href="login.php">Login</a>
                    <a class="nav-link" href="register.php">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <div class="search-section">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-8 text-center">
                    <h1 class="display-4 fw-bold text-dark mb-4">
                        <i class="fas fa-shopping-basket text-white me-3"></i>
                        Discover Amazing Products
                    </h1>
                    <p class="lead text-white mb-4">Find the perfect items for your lifestyle</p>
                    <form method="GET" class="search-form">
                        <div class="input-group">
                            <input type="text" name="search" class="form-control search-input" placeholder="Search for products..." value="<?= htmlspecialchars($search_query ?? '') ?>">
                            <button type="submit" class="btn search-btn">
                                <i class="fas fa-search me-2"></i>Search
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="row">
            <div class="col-md-3">
                <div class="category-sidebar sticky-top" style="top: 20px;">
                    <div class="category-header">
                        <i class="fas fa-tags fa-lg me-2"></i>
                        <strong>Categories</strong>
                    </div>
                    <div class="list-group category-list list-group-flush">
                        <a href="index.php" class="list-group-item list-group-item-action <?= !$category_filter && !$search_query ? 'active' : '' ?>">
                            <i class="fas fa-th-large me-2"></i>All Categories
                        </a>
                        <?php foreach ($categories as $cat): ?>
                            <a href="index.php?category=<?= $cat['id'] ?>" class="list-group-item list-group-item-action <?= $category_filter == $cat['id'] ? 'active' : '' ?>">
                                <i class="fas fa-tag me-2"></i><?= htmlspecialchars($cat['name']) ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <div class="col-md-9">
                <?php if ($message): ?>
                    <div class="alert alert-custom alert-success d-flex align-items-center mb-4">
                        <i class="fas fa-check-circle fa-lg me-3"></i>
                        <div><?= $message ?></div>
                    </div>
                <?php endif; ?>

                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2 class="mb-0">
                        <i class="fas fa-boxes me-2 text-primary"></i>
                        <?php
                        if ($search_query) {
                            echo "Search Results for '" . htmlspecialchars($search_query) . "'";
                        } elseif ($category_filter) {
                            $cat_name = '';
                            foreach ($categories as $cat) {
                                if ($cat['id'] == $category_filter) {
                                    $cat_name = $cat['name'];
                                    break;
                                }
                            }
                            echo htmlspecialchars($cat_name) . " Products";
                        } else {
                            echo "All Products";
                        }
                        ?>
                    </h2>
                    <span class="badge bg-primary fs-6"><?= count($products) ?> product(s)</span>
                </div>

                <?php if (!empty($products)): ?>
                    <div class="row">
                        <?php foreach ($products as $prod): ?>
                            <div class="col-lg-4 col-md-6 mb-4">
                                <div class="product-card position-relative">
                                    <?php if ($prod['stock'] > 0): ?>
                                        <div class="stock-badge">
                                            <i class="fas fa-check-circle me-1"></i>In Stock
                                        </div>
                                    <?php else: ?>
                                        <div class="stock-badge bg-danger">
                                            <i class="fas fa-times-circle me-1"></i>Out of Stock
                                        </div>
                                    <?php endif; ?>
                                    <div class="product-image">
                                        <?php if ($prod['image']): ?>
                                            <img src="images/<?= $prod['image'] ?>" alt="<?= htmlspecialchars($prod['name']) ?>">
                                        <?php else: ?>
                                            <i class="fas fa-image fa-3x text-muted"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div class="product-body">
                                        <h5 class="product-title">
                                            <i class="fas fa-cube me-2 text-primary"></i>
                                            <?= htmlspecialchars($prod['name']) ?>
                                        </h5>
                                        <div class="product-price">
                                            <i class="fas fa-peso-sign me-1"></i>
                                            ₱<?= number_format($prod['price'], 2) ?>
                                        </div>
                                        <div class="product-description">
                                            <?= htmlspecialchars(substr($prod['description'], 0, 80)) ?>...
                                        </div>
                                        <div class="mb-3">
                                            <small class="text-muted">
                                                <i class="fas fa-warehouse me-1"></i>
                                                Stock: <?= $prod['stock'] ?> units
                                            </small>
                                        </div>
                                        <?php if ($user->isLoggedIn()): ?>
                                            <?php if ($prod['stock'] > 0): ?>
                                                <form method="POST" class="mb-2">
                                                    <input type="hidden" name="product_id" value="<?= $prod['id'] ?>">
                                                    <div class="input-group">
                                                        <span class="input-group-text">
                                                            <i class="fas fa-plus-minus"></i>
                                                        </span>
                                                        <input type="number" name="quantity" class="form-control" value="1" min="1" max="<?= $prod['stock'] ?>" style="border-radius: 0;">
                                                        <button type="submit" name="add_to_cart" class="btn btn-add-cart">
                                                            <i class="fas fa-cart-plus me-1"></i>Add to Cart
                                                        </button>
                                                    </div>
                                                </form>
                                            <?php else: ?>
                                                <button class="btn btn-secondary w-100" disabled>
                                                    <i class="fas fa-times-circle me-1"></i>Out of Stock
                                                </button>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <a href="login.php" class="btn btn-login-shop">
                                                <i class="fas fa-sign-in-alt me-1"></i>Login to Shop
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="no-products">
                        <i class="fas fa-search"></i>
                        <h3>No products found</h3>
                        <p class="mb-4">Try adjusting your search or browse all categories</p>
                        <a href="index.php" class="btn btn-primary">
                            <i class="fas fa-home me-2"></i>Browse All Products
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
