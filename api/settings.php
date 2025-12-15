<?php
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'غير مصرح']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$action = $data['action'] ?? '';

$db = (new Database())->getConnection();

switch ($action) {
    case 'update_theme':
        $darkMode = $data['dark_mode'] ?? 0;
        $userId = $data['user_id'] ?? 0;
        
        // Update in admin settings for site-wide theme
        $query = "INSERT INTO admin_settings (setting_key, setting_value, setting_type) 
                  VALUES ('dark_mode_enabled', :value, 'boolean') 
                  ON DUPLICATE KEY UPDATE setting_value = :value";
        $stmt = $db->prepare($query);
        $stmt->bindParam(":value", $darkMode);
        $stmt->execute();
        
        echo json_encode(['success' => true]);
        break;
        
    case 'update_color':
        $color = $data['color'] ?? '';
        $key = $data['key'] ?? '';
        
        if (empty($color) || empty($key)) {
            echo json_encode(['success' => false, 'message' => 'بيانات ناقصة']);
            break;
        }
        
        $query = "INSERT INTO admin_settings (setting_key, setting_value, setting_type) 
                  VALUES (:key, :value, 'color') 
                  ON DUPLICATE KEY UPDATE setting_value = :value";
        $stmt = $db->prepare($query);
        $stmt->bindParam(":key", $key);
        $stmt->bindParam(":value", $color);
        $stmt->execute();
        
        echo json_encode(['success' => true]);
        break;
        
    case 'save_design':
        $elementName = $data['element_name'] ?? '';
        $elementType = $data['element_type'] ?? '';
        $color = $data['color'] ?? '';
        $backgroundColor = $data['background_color'] ?? '';
        $fontSize = $data['font_size'] ?? '';
        $customCSS = $data['custom_css'] ?? '';
        
        if (empty($elementName) || empty($elementType)) {
            echo json_encode(['success' => false, 'message' => 'بيانات ناقصة']);
            break;
        }
        
        $query = "INSERT INTO design_settings 
                  (element_name, element_type, color, background_color, font_size, custom_css, created_by) 
                  VALUES (:name, :type, :color, :bg, :font, :css, :user) 
                  ON DUPLICATE KEY UPDATE 
                  color = :color, 
                  background_color = :bg, 
                  font_size = :font, 
                  custom_css = :css,
                  updated_at = NOW()";
        $stmt = $db->prepare($query);
        $stmt->bindParam(":name", $elementName);
        $stmt->bindParam(":type", $elementType);
        $stmt->bindParam(":color", $color);
        $stmt->bindParam(":bg", $backgroundColor);
        $stmt->bindParam(":font", $fontSize);
        $stmt->bindParam(":css", $customCSS);
        $stmt->bindParam(":user", $_SESSION['user_id']);
        $stmt->execute();
        
        echo json_encode(['success' => true]);
        break;
        
    case 'toggle_element':
        $elementId = $data['element_id'] ?? 0;
        $isActive = $data['is_active'] ?? 0;
        
        $query = "UPDATE design_settings SET is_active = :active WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(":active", $isActive);
        $stmt->bindParam(":id", $elementId);
        $stmt->execute();
        
        echo json_encode(['success' => true]);
        break;
        
    default:
        echo json_encode([
            'success' => false,
            'message' => 'إجراء غير معروف'
        ]);
}
?>