<?php
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'غير مصرح']);
    exit;
}

$action = $_GET['action'] ?? '';
$userId = $_SESSION['user_id'];

$db = (new Database())->getConnection();

switch ($action) {
    case 'book':
        $data = json_decode(file_get_contents('php://input'), true);
        $taskId = $data['task_id'] ?? 0;
        
        // Check if task exists and has available slots
        $query = "SELECT t.*, r.name as restaurant_name 
                  FROM tasks t 
                  JOIN restaurants r ON t.restaurant_id = r.id
                  WHERE t.id = :task_id 
                  AND t.status = 'available'
                  AND t.available_slots > t.booked_slots";
        $stmt = $db->prepare($query);
        $stmt->bindParam(":task_id", $taskId);
        $stmt->execute();
        
        if ($stmt->rowCount() === 0) {
            echo json_encode([
                'success' => false,
                'message' => 'المهمة غير متاحة'
            ]);
            break;
        }
        
        $task = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Check if user already has this task active
        $query = "SELECT id FROM user_tasks 
                  WHERE user_id = :user_id 
                  AND task_id = :task_id 
                  AND status = 'booked'";
        $stmt = $db->prepare($query);
        $stmt->bindParam(":user_id", $userId);
        $stmt->bindParam(":task_id", $taskId);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            echo json_encode([
                'success' => false,
                'message' => 'لديك هذه المهمة نشطة بالفعل'
            ]);
            break;
        }
        
        // Generate discount code
        $discountCode = 'NQT-' . strtoupper(substr(md5(time() . $userId), 0, 8));
        
        // Start transaction
        $db->beginTransaction();
        
        try {
            // Create user task
            $query = "INSERT INTO user_tasks (user_id, task_id, discount_code, status) 
                      VALUES (:user_id, :task_id, :code, 'booked')";
            $stmt = $db->prepare($query);
            $stmt->bindParam(":user_id", $userId);
            $stmt->bindParam(":task_id", $taskId);
            $stmt->bindParam(":code", $discountCode);
            $stmt->execute();
            
            // Update task slots
            $query = "UPDATE tasks SET booked_slots = booked_slots + 1 WHERE id = :task_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(":task_id", $taskId);
            $stmt->execute();
            
            // Check if task is now full
            $query = "SELECT available_slots, booked_slots FROM tasks WHERE id = :task_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(":task_id", $taskId);
            $stmt->execute();
            $taskStatus = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($taskStatus['available_slots'] <= $taskStatus['booked_slots']) {
                $query = "UPDATE tasks SET status = 'active' WHERE id = :task_id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(":task_id", $taskId);
                $stmt->execute();
            }
            
            $db->commit();
            
            echo json_encode([
                'success' => true,
                'discount_code' => $discountCode,
                'message' => 'تم حجز المهمة بنجاح'
            ]);
            
        } catch (Exception $e) {
            $db->rollBack();
            echo json_encode([
                'success' => false,
                'message' => 'حدث خطأ: ' . $e->getMessage()
            ]);
        }
        break;
        
    case 'complete':
        $data = json_decode(file_get_contents('php://input'), true);
        $taskId = $data['task_id'] ?? 0;
        $reviewLink = $data['review_link'] ?? '';
        $rating = $data['rating'] ?? 0;
        $comment = $data['comment'] ?? '';
        
        // Validate inputs
        if (empty($reviewLink)) {
            echo json_encode(['success' => false, 'message' => 'رابط التقييم مطلوب']);
            break;
        }
        
        if ($rating < 1 || $rating > 5) {
            echo json_encode(['success' => false, 'message' => 'التقييم يجب أن يكون بين 1 و 5']);
            break;
        }
        
        // Get user task
        $query = "SELECT ut.*, t.points_reward, t.restaurant_id 
                  FROM user_tasks ut
                  JOIN tasks t ON ut.task_id = t.id
                  WHERE ut.id = :task_id 
                  AND ut.user_id = :user_id 
                  AND ut.status = 'booked'";
        $stmt = $db->prepare($query);
        $stmt->bindParam(":task_id", $taskId);
        $stmt->bindParam(":user_id", $userId);
        $stmt->execute();
        
        if ($stmt->rowCount() === 0) {
            echo json_encode(['success' => false, 'message' => 'المهمة غير موجودة أو غير نشطة']);
            break;
        }
        
        $userTask = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Start transaction
        $db->beginTransaction();
        
        try {
            // Update user task
            $query = "UPDATE user_tasks 
                      SET google_review_link = :link, 
                          rating = :rating, 
                          review_comment = :comment,
                          status = 'completed',
                          completed_at = NOW()
                      WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(":link", $reviewLink);
            $stmt->bindParam(":rating", $rating);
            $stmt->bindParam(":comment", $comment);
            $stmt->bindParam(":id", $taskId);
            $stmt->execute();
            
            // Add points to user
            $query = "UPDATE users SET points = points + :points WHERE id = :user_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(":points", $userTask['points_reward']);
            $stmt->bindParam(":user_id", $userId);
            $stmt->execute();
            
            // Create review
            $query = "INSERT INTO reviews (user_id, restaurant_id, rating, comment, is_verified, status) 
                      VALUES (:user_id, :restaurant_id, :rating, :comment, 1, 'approved')";
            $stmt = $db->prepare($query);
            $stmt->bindParam(":user_id", $userId);
            $stmt->bindParam(":restaurant_id", $userTask['restaurant_id']);
            $stmt->bindParam(":rating", $rating);
            $stmt->bindParam(":comment", $comment);
            $stmt->execute();
            
            // Update restaurant statistics
            $query = "UPDATE restaurants 
                      SET total_reviews = total_reviews + 1,
                          rating = (SELECT AVG(rating) FROM reviews WHERE restaurant_id = :restaurant_id)
                      WHERE id = :restaurant_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(":restaurant_id", $userTask['restaurant_id']);
            $stmt->execute();
            
            $db->commit();
            
            echo json_encode([
                'success' => true,
                'message' => 'تم إكمال المهمة بنجاح',
                'points' => $userTask['points_reward']
            ]);
            
        } catch (Exception $e) {
            $db->rollBack();
            echo json_encode([
                'success' => false,
                'message' => 'حدث خطأ: ' . $e->getMessage()
            ]);
        }
        break;
        
    case 'cancel':
        $data = json_decode(file_get_contents('php://input'), true);
        $taskId = $data['task_id'] ?? 0;
        
        // Get user task
        $query = "SELECT * FROM user_tasks 
                  WHERE id = :task_id 
                  AND user_id = :user_id 
                  AND status = 'booked'";
        $stmt = $db->prepare($query);
        $stmt->bindParam(":task_id", $taskId);
        $stmt->bindParam(":user_id", $userId);
        $stmt->execute();
        
        if ($stmt->rowCount() === 0) {
            echo json_encode(['success' => false, 'message' => 'المهمة غير موجودة أو غير نشطة']);
            break;
        }
        
        $userTask = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Start transaction
        $db->beginTransaction();
        
        try {
            // Update user task
            $query = "UPDATE user_tasks SET status = 'cancelled' WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(":id", $taskId);
            $stmt->execute();
            
            // Update task slots
            $query = "UPDATE tasks SET booked_slots = booked_slots - 1 WHERE id = :task_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(":task_id", $userTask['task_id']);
            $stmt->execute();
            
            // Check if task should be available again
            $query = "SELECT available_slots, booked_slots FROM tasks WHERE id = :task_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(":task_id", $userTask['task_id']);
            $stmt->execute();
            $taskStatus = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($taskStatus['available_slots'] > $taskStatus['booked_slots']) {
                $query = "UPDATE tasks SET status = 'available' WHERE id = :task_id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(":task_id", $userTask['task_id']);
                $stmt->execute();
            }
            
            $db->commit();
            
            echo json_encode([
                'success' => true,
                'message' => 'تم إلغاء المهمة بنجاح'
            ]);
            
        } catch (Exception $e) {
            $db->rollBack();
            echo json_encode([
                'success' => false,
                'message' => 'حدث خطأ: ' . $e->getMessage()
            ]);
        }
        break;
        
    default:
        echo json_encode([
            'success' => false,
            'message' => 'إجراء غير معروف'
        ]);
}
?>