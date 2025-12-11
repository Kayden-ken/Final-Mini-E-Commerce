<?php
require_once 'config.php';
require_once 'classes/User.php';

$user = new User();
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    if ($user->loginAdmin($email, $password)) {
        header('Location: admin/index.php');
        exit;
    } else {
        $message = 'Invalid admin credentials.';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Mini E-Commerce</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            background: linear-gradient(135deg, #1a1f3a 0%, #2d1b4e 100%); 
            min-height: 100vh; 
            display: flex; 
            align-items: center; 
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            position: relative;
            overflow: hidden;
        }
        
        body::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 100%;
            height: 100%;
            background: radial-gradient(circle, rgba(124, 58, 237, 0.15) 1px, transparent 1px);
            background-size: 50px 50px;
            pointer-events: none;
        }

        .login-container {
            position: relative;
            z-index: 1;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            max-width: 1000px;
            width: 100%;
            padding: 20px;
        }

        .login-info {
            color: white;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 20px;
        }

        .admin-badge {
            display: inline-flex;
            align-items: center;
            background: rgba(124, 58, 237, 0.3);
            color: #a78bfa;
            padding: 8px 16px;
            border-radius: 50px;
            font-size: 0.9rem;
            font-weight: 600;
            margin-bottom: 20px;
            width: fit-content;
        }

        .admin-badge i {
            margin-right: 8px;
        }

        .login-info h1 {
            font-size: 2.5rem;
            font-weight: 800;
            margin-bottom: 20px;
            background: linear-gradient(135deg, #a78bfa 0%, #7c3aed 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .login-info p {
            font-size: 1.1rem;
            color: #cbd5e1;
            margin-bottom: 30px;
            line-height: 1.6;
        }

        .feature-list {
            list-style: none;
        }

        .feature-list li {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
            color: #cbd5e1;
        }

        .feature-list i {
            color: #7c3aed;
            margin-right: 12px;
            font-size: 1.2rem;
        }

        .login-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(124, 58, 237, 0.2);
        }

        .login-header {
            background: linear-gradient(135deg, #7c3aed 0%, #6d28d9 100%);
            color: white;
            padding: 35px;
            text-align: center;
            border-bottom: 3px solid #5a1fa5;
        }

        .login-header i {
            font-size: 2.5rem;
            margin-bottom: 12px;
            display: block;
        }

        .login-header h2 {
            margin: 0;
            font-weight: 800;
            font-size: 1.8rem;
        }

        .login-header p {
            margin: 8px 0 0 0;
            opacity: 0.9;
            font-size: 0.95rem;
        }

        .login-body {
            padding: 35px;
        }

        .form-label {
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 8px;
            font-size: 0.95rem;
        }

        .form-control {
            border-radius: 10px;
            border: 2px solid #e5e7eb;
            padding: 12px 16px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            border-color: #7c3aed;
            box-shadow: 0 0 0 3px rgba(124, 58, 237, 0.1);
        }

        .form-control::placeholder {
            color: #9ca3af;
        }

        .btn-admin {
            background: linear-gradient(135deg, #7c3aed 0%, #6d28d9 100%);
            border: none;
            color: white;
            padding: 14px 20px;
            border-radius: 10px;
            font-weight: 700;
            font-size: 1rem;
            transition: all 0.3s ease;
            cursor: pointer;
            box-shadow: 0 4px 15px rgba(124, 58, 237, 0.3);
        }

        .btn-admin:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(124, 58, 237, 0.4);
            background: linear-gradient(135deg, #6d28d9 0%, #5a1fa5 100%);
        }

        .btn-admin:active {
            transform: translateY(0);
        }

        .login-footer {
            padding: 0 35px 35px;
            text-align: center;
        }

        .footer-links {
            display: flex;
            justify-content: space-between;
            font-size: 0.9rem;
            gap: 15px;
        }

        .footer-links a {
            color: #7c3aed;
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s ease;
        }

        .footer-links a:hover {
            color: #6d28d9;
            text-decoration: underline;
        }

        .alert {
            border-radius: 10px;
            border: none;
            margin-bottom: 20px;
        }

        .alert-danger {
            background-color: #fee2e2;
            color: #991b1b;
        }

        @media (max-width: 768px) {
            .login-container {
                grid-template-columns: 1fr;
            }

            .login-info {
                display: none;
            }

            .login-info h1 {
                font-size: 1.8rem;
            }

            .login-card {
                width: 100%;
                max-width: 450px;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-info">
            <div class="admin-badge">
                <i class="fas fa-shield-alt"></i>
                Admin Portal
            </div>
            <h1>Secure Access</h1>
            <p>Manage your store with advanced tools and analytics.</p>
            <ul class="feature-list">
                <li><i class="fas fa-box"></i> Complete product management</li>
                <li><i class="fas fa-list"></i> Category organization</li>
                <li><i class="fas fa-chart-bar"></i> Sales analytics & reports</li>
                <li><i class="fas fa-truck"></i> Order management & tracking</li>
                <li><i class="fas fa-users"></i> Customer overview</li>
            </ul>
        </div>

        <div class="login-card">
            <div class="login-header">
                <i class="fas fa-lock"></i>
                <h2>Admin Login</h2>
                <p>Enter your credentials to continue</p>
            </div>
            <div class="login-body">
                <?php if ($message): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle me-2"></i>
                        <?= htmlspecialchars($message) ?>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <div class="mb-4">
                        <label class="form-label">
                            <i class="fas fa-envelope me-2 text-primary"></i>Email Address
                        </label>
                        <input type="email" name="email" class="form-control" placeholder="admin@example.com" required autofocus>
                    </div>
                    <div class="mb-4">
                        <label class="form-label">
                            <i class="fas fa-key me-2 text-primary"></i>Password
                        </label>
                        <input type="password" name="password" class="form-control" placeholder="Enter your password" required>
                    </div>
                    <div class="d-grid mb-4">
                        <button type="submit" class="btn btn-admin btn">
                            <i class="fas fa-sign-in-alt me-2"></i>Sign In
                        </button>
                    </div>
                </form>
            </div>
            <div class="login-footer">
                <div class="footer-links">
                    <a href="login.php"><i class="fas fa-user me-1"></i>User Login</a>
                    <a href="../index.php"><i class="fas fa-home me-1"></i>Back to Store</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
