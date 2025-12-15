<?php
require_once '../includes/functions.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $action = $data['action'] ?? '';
    
    $db = (new Database())->getConnection();
    
    switch ($action) {
        case 'login':
            $email = $data['email'] ?? '';
            $password = $data['password'] ?? '';
            
            $query = "SELECT * FROM users WHERE email = :email AND status = 'active'";
            $stmt = $db->prepare($query);
            $stmt->bindParam(":email", $email);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (password_verify($password, $user['password'])) {
                    // Start session
                    session_start();
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['role'] = $user['role'];
                    $_SESSION['email'] = $user['email'];
                    
                    echo json_encode([
                        'success' => true,
                        'message' => 'تم تسجيل الدخول بنجاح',
                        'user' => [
                            'id' => $user['id'],
                            'firstname' => $user['firstname'],
                            'lastname' => $user['lastname'],
                            'email' => $user['email'],
                            'role' => $user['role'],
                            'points' => $user['points']
                        ]
                    ]);
                } else {
                    echo json_encode([
                        'success' => false,
                        'message' => 'كلمة المرور غير صحيحة'
                    ]);
                }
            } else {
                echo json_encode([
                    'success' => false,
                    'message' => 'البريد الإلكتروني غير مسجل'
                ]);
            }
            break;
            
        case 'register':
            $firstname = $data['firstname'] ?? '';
            $lastname = $data['lastname'] ?? '';
            $email = $data['email'] ?? '';
            $phone = $data['phone'] ?? '';
            $city = $data['city'] ?? '';
            $password = $data['password'] ?? '';
            
            // Validation
            $errors = [];
            
            if (empty($firstname)) $errors[] = 'الاسم الأول مطلوب';
            if (empty($lastname)) $errors[] = 'الاسم الأخير مطلوب';
            if (empty($email)) $errors[] = 'البريد الإلكتروني مطلوب';
            if (empty($phone)) $errors[] = 'رقم الجوال مطلوب';
            if (empty($city)) $errors[] = 'المدينة مطلوبة';
            if (empty($password)) $errors[] = 'كلمة المرور مطلوبة';
            
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'البريد الإلكتروني غير صحيح';
            }
            
            if (strlen($password) < 8) {
                $errors[] = 'كلمة المرور يجب أن تكون 8 أحرف على الأقل';
            }
            
            if (!empty($errors)) {
                echo json_encode([
                    'success' => false,
                    'message' => implode('<br>', $errors)
                ]);
                break;
            }
            
            // Check if email exists
            $query = "SELECT id FROM users WHERE email = :email";
            $stmt = $db->prepare($query);
            $stmt->bindParam(":email", $email);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                echo json_encode([
                    'success' => false,
                    'message' => 'البريد الإلكتروني مسجل مسبقاً'
                ]);
                break;
            }
            
            // Create user
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $avatar = substr($firstname, 0, 1);
            
            $query = "INSERT INTO users (firstname, lastname, email, phone, city, password, avatar) 
                      VALUES (:firstname, :lastname, :email, :phone, :city, :password, :avatar)";
            $stmt = $db->prepare($query);
            $stmt->bindParam(":firstname", $firstname);
            $stmt->bindParam(":lastname", $lastname);
            $stmt->bindParam(":email", $email);
            $stmt->bindParam(":phone", $phone);
            $stmt->bindParam(":city", $city);
            $stmt->bindParam(":password", $hashedPassword);
            $stmt->bindParam(":avatar", $avatar);
            
            if ($stmt->execute()) {
                // Start session
                $userId = $db->lastInsertId();
                session_start();
                $_SESSION['user_id'] = $userId;
                $_SESSION['role'] = 'member';
                $_SESSION['email'] = $email;
                
                echo json_encode([
                    'success' => true,
                    'message' => 'تم إنشاء الحساب بنجاح',
                    'user' => [
                        'id' => $userId,
                        'firstname' => $firstname,
                        'lastname' => $lastname,
                        'email' => $email,
                        'role' => 'member'
                    ]
                ]);
            } else {
                echo json_encode([
                    'success' => false,
                    'message' => 'حدث خطأ أثناء إنشاء الحساب'
                ]);
            }
            break;
            
        case 'logout':
            session_start();
            session_destroy();
            echo json_encode([
                'success' => true,
                'message' => 'تم تسجيل الخروج بنجاح'
            ]);
            break;
            
        default:
            echo json_encode([
                'success' => false,
                'message' => 'إجراء غير معروف'
            ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => 'طريقة الطلب غير مسموحة'
    ]);
}
?>