<?php
require_once '../config.php';
require_once '../classes/User.php';
require_once '../classes/Product.php';
require_once '../classes/Category.php';

$user = new User();
$product = new Product();
$category = new Category();

if (!$user->isAdminLoggedIn()) {
    header('Location: ../admin_login.php');
    exit;
}

$message = '';
$products = $product->getAllProducts();
$categories = $category->getAllCategories();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add'])) {
        $name = $_POST['name'];
        $description = $_POST['description'];
        $price = $_POST['price'];
        $stock = $_POST['stock'];
        $category_id = $_POST['category_id'];
        $image = $_POST['image'] ?? null;

        if ($product->addProduct($name, $description, $price, $stock, $category_id, $image)) {
            $message = 'Product added successfully.';
            $products = $product->getAllProducts();
        } else {
            $message = 'Failed to add product.';
        }
    } elseif (isset($_POST['edit'])) {
        $id = $_POST['id'];
        $name = $_POST['name'];
        $description = $_POST['description'];
        $price = $_POST['price'];
        $stock = $_POST['stock'];
        $category_id = $_POST['category_id'];
        $image = $_POST['image'] ?? null;

        if ($product->updateProduct($id, $name, $description, $price, $stock, $category_id, $image)) {
            $message = 'Product updated successfully.';
            $products = $product->getAllProducts();
        } else {
            $message = 'Failed to update product.';
        }
    } elseif (isset($_POST['delete'])) {
        $id = $_POST['id'];
        if ($product->deleteProduct($id)) {
            $message = 'Product deleted successfully.';
            $products = $product->getAllProducts();
        } else {
            $message = 'Failed to delete product.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Management - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        /* Page-local forced modal visibility when Bootstrap show() doesn't add 'show' class */
        #editProductModal.force-visible {
            display: block !important;
            opacity: 1 !important;
        }
        #editProductModal.force-visible .modal-dialog {
            transform: none !important;
        }
        .custom-modal-backdrop {
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(0,0,0,0.5);
            z-index: 1040;
        }
    </style>
    <!-- Font Awesome (used in navbar icons) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark" style="background: linear-gradient(135deg, #7c3aed 0%, #6d28d9 100%); box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
        <div class="container">
            <a class="navbar-brand" href="index.php" style="font-weight: bold; font-size: 1.5rem;">
                <i class="fas fa-cube me-2" style="color: #ffd700;"></i>Mini E-Commerce Admin
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="index.php" style="color: white; font-weight: 500; transition: all 0.3s ease;">
                    <i class="fas fa-chart-line me-1"></i>Dashboard
                </a>
                <a class="nav-link active" href="products.php" style="color: white; font-weight: 500;">
                    <i class="fas fa-cube me-1"></i>Products
                </a>
                <a class="nav-link" href="categories.php" style="color: white; font-weight: 500; transition: all 0.3s ease;">
                    <i class="fas fa-list me-1"></i>Categories
                </a>
                <a class="nav-link" href="orders.php" style="color: white; font-weight: 500; transition: all 0.3s ease;">
                    <i class="fas fa-shopping-bag me-1"></i>Orders
                </a>
                <a class="nav-link" href="analytics.php" style="color: white; font-weight: 500; transition: all 0.3s ease;">
                    <i class="fas fa-chart-bar me-1"></i>Analytics
                </a>
                <a class="nav-link" href="../admin_logout.php" style="color: white; font-weight: 500; transition: all 0.3s ease;">
                    <i class="fas fa-sign-out-alt me-1"></i>Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <h2>Product Management</h2>

        <?php if ($message): ?>
            <div class="alert alert-info"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <button class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#addProductModal">Add New Product</button>

        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Category</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $prod): ?>
                        <tr>
                            <td><?= htmlspecialchars($prod['id']) ?></td>
                            <td><?= htmlspecialchars($prod['name']) ?></td>
                            <td>₱<?= number_format($prod['price'], 2) ?></td>
                            <td><?= htmlspecialchars($prod['stock']) ?></td>
                            <td><?= htmlspecialchars($prod['category_name'] ?? 'N/A') ?></td>
                            <td>
                                <button type="button" class="btn btn-sm btn-warning" onclick="editProduct(<?= htmlspecialchars($prod['id']) ?>)">Edit</button>
                                <form method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this product?');">
                                    <input type="hidden" name="id" value="<?= htmlspecialchars($prod['id']) ?>">
                                    <button type="submit" name="delete" class="btn btn-sm btn-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($products)): ?>
                        <tr>
                            <td colspan="6" class="text-center">No products found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Add Product Modal -->
    <div class="modal fade" id="addProductModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Product</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="name" class="form-label">Name</label>
                                    <input type="text" class="form-control" id="name" name="name" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="price" class="form-label">Price</label>
                                    <input type="number" step="0.01" class="form-control" id="price" name="price" required>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="stock" class="form-label">Stock</label>
                                    <input type="number" class="form-control" id="stock" name="stock" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="category_id" class="form-label">Category</label>
                                    <select class="form-control" id="category_id" name="category_id" required>
                                        <option value="">Select Category</option>
                                        <?php foreach ($categories as $cat): ?>
                                            <option value="<?= htmlspecialchars($cat['id']) ?>"><?= htmlspecialchars($cat['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="image" class="form-label">Image URL</label>
                            <input type="text" class="form-control" id="image" name="image" placeholder="e.g., product.jpg">
                        </div>
                    </div><!-- /.modal-body -->
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add" class="btn btn-primary">Add Product</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Product Modal -->
    <div class="modal fade" id="editProductModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Product</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST">
                    <input type="hidden" id="editId" name="id">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="editName" class="form-label">Name</label>
                                    <input type="text" class="form-control" id="editName" name="name" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="editPrice" class="form-label">Price</label>
                                    <input type="number" step="0.01" class="form-control" id="editPrice" name="price" required>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="editStock" class="form-label">Stock</label>
                                    <input type="number" class="form-control" id="editStock" name="stock" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="editCategory" class="form-label">Category</label>
                                    <select class="form-control" id="editCategory" name="category_id" required>
                                        <option value="">Select Category</option>
                                        <?php foreach ($categories as $cat): ?>
                                            <option value="<?= htmlspecialchars($cat['id']) ?>"><?= htmlspecialchars($cat['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="editDescription" class="form-label">Description</label>
                            <textarea class="form-control" id="editDescription" name="description" rows="3"></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="editImage" class="form-label">Image URL</label>
                            <input type="text" class="form-control" id="editImage" name="image" placeholder="e.g., product.jpg">
                        </div>
                    </div><!-- /.modal-body -->
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="edit" class="btn btn-primary">Update Product</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // products data
        const products = <?= json_encode($products) ?>;

        function editProduct(id) {
            try {
                // find product by id (loose equality in case types differ)
                const product = products.find(p => p.id == id);
                if (!product) {
                    alert('Product not found.');
                    return;
                }

                const setIf = (id, value) => {
                    const el = document.getElementById(id);
                    if (el) el.value = value ?? '';
                };

                setIf('editId', product.id);
                setIf('editName', product.name);
                setIf('editDescription', product.description);
                setIf('editPrice', product.price);
                setIf('editStock', product.stock);
                setIf('editCategory', product.category_id ?? '');
                setIf('editImage', product.image ?? '');

                // ensure Bootstrap modal API is available
                if (typeof bootstrap !== 'undefined' && typeof bootstrap.Modal === 'function') {
                    const modalEl = document.getElementById('editProductModal');
                    const modal = new bootstrap.Modal(modalEl);
                    try {
                        modal.show();
                    } catch (err) {
                        console.error('bootstrap modal.show() threw', err);
                    }

                    // if modal didn't get the .show class (some parent may be display:none), fallback
                    setTimeout(() => {
                        const el = document.getElementById('editProductModal');
                        const hasShow = el ? el.classList.contains('show') : false;
                        if (el && !hasShow) {
                            forceShowModal(el);
                        }
                    }, 60);
                } else {
                    // fallback: show modal manually
                    const modalEl = document.getElementById('editProductModal');
                    forceShowModal(modalEl);
                }
            } catch (err) {
                console.error('editProduct error', err);
                alert('An error occurred opening the edit dialog.');
            }
        }

        // fallback modal if Bootstrap fails or parent prevents CSS from showing it
        function forceShowModal(el) {
            if (!el) return;

            el.classList.add('show');
            el.classList.add('force-visible');
            el.style.display = 'block';
            el.setAttribute('aria-modal', 'true');
            el.removeAttribute('aria-hidden');
            document.body.classList.add('modal-open');

            // create backdrop
            let backdrop = document.createElement('div');
            backdrop.className = 'modal-backdrop fade show';
            document.body.appendChild(backdrop);

            // cleanup function
            const cleanup = () => {
                try {
                    el.classList.remove('show', 'force-visible');
                    el.style.display = 'none';
                    el.setAttribute('aria-hidden', 'true');
                    document.body.classList.remove('modal-open');
                    if (backdrop) backdrop.parentElement.removeChild(backdrop);
                } catch (err) {
                    console.error('cleanup error', err);
                }
            };

            // attach cleanup to dismiss buttons
            el.querySelectorAll('[data-bs-dismiss]').forEach(btn => {
                btn.addEventListener('click', cleanup);
            });

            // close on backdrop click
            backdrop.addEventListener('click', cleanup);
        }
    </script>
</body>
</html>
