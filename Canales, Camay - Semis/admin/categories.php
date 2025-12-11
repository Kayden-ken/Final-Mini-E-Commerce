<?php
require_once '../config.php';
require_once '../classes/User.php';
require_once '../classes/Category.php';

$user = new User();
$category = new Category();

if (!$user->isAdminLoggedIn()) {
    header('Location: ../admin_login.php');
    exit;
}

$message = '';
$categories = $category->getAllCategories();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add'])) {
        $name = $_POST['name'];
        $description = $_POST['description'];

        if ($category->addCategory($name, $description)) {
            $message = 'Category added successfully.';
            $categories = $category->getAllCategories();
        } else {
            $message = 'Failed to add category.';
        }
    } elseif (isset($_POST['edit'])) {
        $id = $_POST['id'];
        $name = $_POST['name'];
        $description = $_POST['description'];

        if ($category->updateCategory($id, $name, $description)) {
            $message = 'Category updated successfully.';
            $categories = $category->getAllCategories();
        } else {
            $message = 'Failed to update category.';
        }
    } elseif (isset($_POST['delete'])) {
        $id = $_POST['id'];
        if ($category->deleteCategory($id)) {
            $message = 'Category deleted successfully.';
            $categories = $category->getAllCategories();
        } else {
            $message = 'Failed to delete category. It may have products assigned.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Category Management - Admin</title>
     <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark" style="background: linear-gradient(135deg, #7c3aed 0%, #6d28d9 100%); box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
        <div class="container">
            <a class="navbar-brand" href="index.php" style="font-weight: bold; font-size: 1.5rem;">
                <i class="fas fa-list me-2" style="color: #ffd700;"></i>Mini E-Commerce Admin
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
        <h2>Category Management</h2>

        <?php if ($message): ?>
            <div class="alert alert-info"><?= $message ?></div>
        <?php endif; ?>

        <button class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#addCategoryModal">Add New Category</button>

        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Description</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories as $cat): ?>
                        <tr>
                            <td><?= $cat['id'] ?></td>
                            <td><?= htmlspecialchars($cat['name']) ?></td>
                            <td><?= htmlspecialchars($cat['description']) ?></td>
                            <td>
                                <button class="btn btn-sm btn-warning" onclick="editCategory(<?= $cat['id'] ?>)">Edit</button>
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="id" value="<?= $cat['id'] ?>">
                                    <button type="submit" name="delete" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Add Category Modal -->
    <div class="modal fade" id="addCategoryModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Category</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="name" class="form-label">Name</label>
                            <input type="text" class="form-control" id="name" name="name" required>
                        </div>
                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add" class="btn btn-primary">Add Category</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Category Modal -->
    <div class="modal fade" id="editCategoryModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Category</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <input type="hidden" id="editId" name="id">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="editName" class="form-label">Name</label>
                            <input type="text" class="form-control" id="editName" name="name" required>
                        </div>
                        <div class="mb-3">
                            <label for="editDescription" class="form-label">Description</label>
                            <textarea class="form-control" id="editDescription" name="description" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="edit" class="btn btn-primary">Update Category</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const categories = <?= json_encode($categories) ?>;
        
        function editCategory(id) {
            const category = categories.find(c => c.id === id);
            if (category) {
                document.getElementById('editId').value = category.id;
                document.getElementById('editName').value = category.name;
                document.getElementById('editDescription').value = category.description;
                const modal = new bootstrap.Modal(document.getElementById('editCategoryModal'));
                modal.show();
            }
        }
    </script>
</body>
</html>
