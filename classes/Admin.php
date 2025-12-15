<?php
class Admin {
    private $conn;
    
    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }
    
    public function addRestaurantCategory($name, $icon, $color, $created_by) {
        $query = "INSERT INTO restaurant_categories (name, icon, color, created_by) 
                  VALUES (:name, :icon, :color, :created_by)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":name", $name);
        $stmt->bindParam(":icon", $icon);
        $stmt->bindParam(":color", $color);
        $stmt->bindParam(":created_by", $created_by);
        return $stmt->execute();
    }
    
    public function getAllCategories() {
        $query = "SELECT * FROM restaurant_categories ORDER BY sort_order, name";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function addStoreProduct($name, $description, $category, $points_required, $quantity, $created_by) {
        $query = "INSERT INTO store_products 
                  (name, description, category, points_required, quantity, created_by) 
                  VALUES (:name, :desc, :cat, :points, :qty, :created_by)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":name", $name);
        $stmt->bindParam(":desc", $description);
        $stmt->bindParam(":cat", $category);
        $stmt->bindParam(":points", $points_required);
        $stmt->bindParam(":qty", $quantity);
        $stmt->bindParam(":created_by", $created_by);
        return $stmt->execute();
    }
    
    public function getAllStoreProducts() {
        $query = "SELECT * FROM store_products ORDER BY sort_order, created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getPendingOrders() {
        $query = "SELECT o.*, p.name as product_name, 
                  CONCAT(u.firstname, ' ', u.lastname) as user_name, 
                  u.email as user_email 
                  FROM store_orders o
                  JOIN store_products p ON o.product_id = p.id
                  JOIN users u ON o.user_id = u.id
                  WHERE o.status = 'pending' 
                  AND p.category IN ('mobile_credit', 'coupons', 'tickets')
                  ORDER BY o.created_at ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function updateOrderStatus($order_id, $status, $delivery_code, $notes, $processed_by) {
        $query = "UPDATE store_orders 
                  SET status = :status, 
                      delivery_code = :code, 
                      delivery_notes = :notes,
                      processed_by = :processed_by,
                      processed_at = NOW()
                  WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":status", $status);
        $stmt->bindParam(":code", $delivery_code);
        $stmt->bindParam(":notes", $notes);
        $stmt->bindParam(":processed_by", $processed_by);
        $stmt->bindParam(":id", $order_id);
        return $stmt->execute();
    }
    
    public function getStatistics() {
        $stats = [];
        
        // Total users
        $query = "SELECT COUNT(*) as count FROM users WHERE role = 'member'";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $stats['total_users'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        // Total restaurants
        $query = "SELECT COUNT(*) as count FROM restaurants";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $stats['total_restaurants'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        // Total reviews today
        $query = "SELECT COUNT(*) as count FROM reviews WHERE DATE(created_at) = CURDATE()";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $stats['reviews_today'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        // Pending tasks
        $query = "SELECT COUNT(*) as count FROM tasks WHERE status = 'available'";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $stats['pending_tasks'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        return $stats;
    }
}
?>