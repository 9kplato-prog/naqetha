<?php
header('Content-Type: application/json; charset=utf-8');
require_once '../includes/functions.php';

if (!isLoggedIn() || getUserRole() != 'admin') {
    echo json_encode(['success' => false, 'message' => 'غير مصرح']);
    exit;
}

$action = $_GET['action'] ?? '';

try {
    $db = (new Database())->getConnection();
    
    switch ($action) {
        case 'update_product_order':
            $data = json_decode(file_get_contents('php://input'), true);
            $query = "UPDATE store_products SET sort_order = :order WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(":order", $data['sort_order']);
            $stmt->bindParam(":id", $data['product_id']);
            $stmt->execute();
            echo json_encode(['success' => true]);
            break;
            
        case 'delete_product':
            $data = json_decode(file_get_contents('php://input'), true);
            $query = "UPDATE store_products SET is_active = 0 WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(":id", $data['product_id']);
            $stmt->execute();
            echo json_encode(['success' => true]);
            break;
            
        case 'update_category_order':
            $data = json_decode(file_get_contents('php://input'), true);
            $query = "UPDATE restaurant_categories SET sort_order = :order WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(":order", $data['sort_order']);
            $stmt->bindParam(":id", $data['category_id']);
            $stmt->execute();
            echo json_encode(['success' => true]);
            break;
            
        case 'delete_category':
            $data = json_decode(file_get_contents('php://input'), true);
            // Don't delete, just deactivate
            $query = "UPDATE restaurant_categories SET is_active = 0 WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(":id", $data['category_id']);
            $stmt->execute();
            echo json_encode(['success' => true]);
            break;
            
        case 'update_design_setting':
            $data = json_decode(file_get_contents('php://input'), true);
            $query = "INSERT INTO admin_settings (setting_key, setting_value, setting_type) 
                      VALUES (:key, :value, 'color') 
                      ON DUPLICATE KEY UPDATE setting_value = :value, updated_at = NOW()";
            $stmt = $db->prepare($query);
            $stmt->bindParam(":key", $data['key']);
            $stmt->bindParam(":value", $data['value']);
            $stmt->execute();
            echo json_encode(['success' => true]);
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'إجراء غير معروف']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>