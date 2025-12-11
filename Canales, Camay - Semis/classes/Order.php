<?php
require_once __DIR__ . '/../config.php';

class Order {
    private $pdo;

    public function __construct() {
        $this->pdo = $GLOBALS['pdo'];
    }

    public function createOrder($user_id, $cart_items) {
        $this->pdo->beginTransaction();
        try {
            // Calculate total
            $total = 0;
            foreach ($cart_items as $item) {
                $total += $item['price'] * $item['quantity'];
            }

            // Create order
            $stmt = $this->pdo->prepare("INSERT INTO orders (user_id, total) VALUES (?, ?)");
            $stmt->execute([$user_id, $total]);
            $order_id = $this->pdo->lastInsertId();

            // Add order items and update stock
            foreach ($cart_items as $item) {
                $stmt = $this->pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
                $stmt->execute([$order_id, $item['product_id'], $item['quantity'], $item['price']]);

                // Decrease stock
                $stmt = $this->pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
                $stmt->execute([$item['quantity'], $item['product_id']]);
            }

            $this->pdo->commit();
            return $order_id;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            return false;
        }
    }

    public function getUserOrders($user_id) {
        $stmt = $this->pdo->prepare("SELECT o.*, COUNT(oi.id) as item_count FROM orders o LEFT JOIN order_items oi ON o.id = oi.order_id WHERE o.user_id = ? GROUP BY o.id ORDER BY o.created_at DESC");
        $stmt->execute([$user_id]);
        return $stmt->fetchAll();
    }

    public function getOrderDetails($order_id, $user_id) {
        $stmt = $this->pdo->prepare("SELECT o.*, oi.*, p.name, p.image FROM orders o JOIN order_items oi ON o.id = oi.order_id JOIN products p ON oi.product_id = p.id WHERE o.id = ? AND o.user_id = ?");
        $stmt->execute([$order_id, $user_id]);
        return $stmt->fetchAll();
    }

    // Admin: get order details regardless of user
    public function getOrderDetailsAdmin($order_id) {
        $stmt = $this->pdo->prepare("SELECT o.*, oi.*, p.name, p.image FROM orders o JOIN order_items oi ON o.id = oi.order_id JOIN products p ON oi.product_id = p.id WHERE o.id = ?");
        $stmt->execute([$order_id]);
        return $stmt->fetchAll();
    }

    public function getAllOrders() {
        $stmt = $this->pdo->prepare("SELECT o.*, u.username, COUNT(oi.id) as item_count FROM orders o JOIN users u ON o.user_id = u.id LEFT JOIN order_items oi ON o.id = oi.order_id GROUP BY o.id ORDER BY o.created_at DESC");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function updateOrderStatus($order_id, $status) {
        $stmt = $this->pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
        return $stmt->execute([$status, $order_id]);
    }
}
?>
