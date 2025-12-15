<?php
// Installation file - Run once then delete

if (file_exists('config/database.php')) {
    die('تم تثبيت النظام مسبقاً. إذا كنت تريد إعادة التثبيت، احذف ملف config/database.php أولاً.');
}

$error = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $host = $_POST['host'] ?? 'localhost';
    $username = $_POST['username'] ?? 'root';
    $password = $_POST['password'] ?? '';
    $database = $_POST['database'] ?? 'nuqtaha';
    $adminEmail = $_POST['admin_email'] ?? '';
    $adminPassword = $_POST['admin_password'] ?? '';
    
    try {
        // Test database connection
        $conn = new PDO("mysql:host=$host", $username, $password);
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Create database
        $conn->exec("CREATE DATABASE IF NOT EXISTS `$database` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $conn->exec("USE `$database`");
        
        // Read SQL file
        $sql = file_get_contents('nuqtaha.sql');
        
        // Execute SQL
        $conn->exec($sql);
        
        // Update admin user
        $hashedPassword = password_hash($adminPassword, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET email = :email, password = :password WHERE role = 'admin'");
        $stmt->bindParam(':email', $adminEmail);
        $stmt->bindParam(':password', $hashedPassword);
        $stmt->execute();
        
        // Create config file
        $configContent = "<?php
class Database {
    private \$host = \"$host\";
    private \$db_name = \"$database\";
    private \$username = \"$username\";
    private \$password = \"$password\";
    private \$conn;
    
    public function getConnection() {
        \$this->conn = null;
        
        try {
            \$this->conn = new PDO(
                \"mysql:host=\" . \$this->host . \";dbname=\" . \$this->db_name . \";charset=utf8mb4\",
                \$this->username,
                \$this->password
            );
            \$this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            \$this->conn->exec(\"set names utf8mb4\");
        } catch(PDOException \$exception) {
            echo \"Connection error: \" . \$exception->getMessage();
        }
        
        return \$this->conn;
    }
}
?>";
        
        file_put_contents('config/database.php', $configContent);
        
        $success = true;
        
    } catch (Exception $e) {
        $error = 'خطأ: ' . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تثبيت منصة نقطها</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-light">
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card shadow-lg">
                    <div class="card-header bg-primary text-white text-center">
                        <h2 class="mb-0"><i class="fas fa-download"></i> تثبيت منصة نقطها</h2>
                    </div>
                    
                    <?php if ($success): ?>
                    <div class="card-body">
                        <div class="alert alert-success">
                            <h4 class="alert-heading"><i class="fas fa-check-circle"></i> تم التثبيت بنجاح!</h4>
                            <p>تم تثبيت النظام بنجاح. يرجى حذف ملف install.php لأسباب أمنية.</p>
                            <hr>
                            <div class="mb-3">
                                <strong>بيانات الدخول كأدمن:</strong><br>
                                البريد: <?php echo htmlspecialchars($adminEmail); ?><br>
                                كلمة المرور: التي أدخلتها
                            </div>
                            <a href="index.php" class="btn btn-success">
                                <i class="fas fa-play"></i> ابدأ باستخدام النظام
                            </a>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="card-body">
                        <?php if ($error): ?>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
                        </div>
                        <?php endif; ?>
                        
                        <form method="POST">
                            <h4 class="mb-4"><i class="fas fa-database"></i> إعدادات قاعدة البيانات</h4>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">اسم الخادم *</label>
                                    <input type="text" class="form-control" name="host" value="localhost" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">اسم المستخدم *</label>
                                    <input type="text" class="form-control" name="username" value="root" required>
                                </div>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">كلمة المرور</label>
                                    <input type="password" class="form-control" name="password">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">اسم قاعدة البيانات *</label>
                                    <input type="text" class="form-control" name="database" value="nuqtaha" required>
                                </div>
                            </div>
                            
                            <hr class="my-4">
                            
                            <h4 class="mb-4"><i class="fas fa-user-shield"></i> حساب الأدمن الرئيسي</h4>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">البريد الإلكتروني للأدمن *</label>
                                    <input type="email" class="form-control" name="admin_email" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">كلمة المرور للأدمن *</label>
                                    <input type="password" class="form-control" name="admin_password" minlength="8" required>
                                </div>
                            </div>
                            
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle"></i>
                                <strong>ملاحظة:</strong> سيتم إنشاء قاعدة البيانات وجميع الجداول تلقائياً.
                                تأكد من أن مستخدم قاعدة البيانات لديه صلاحيات إنشاء قواعد البيانات.
                            </div>
                            
                            <div class="alert alert-warning">
                                <i class="fas fa-exclamation-triangle"></i>
                                <strong>تحذير أمني:</strong> بعد التثبيت الناجح، يجب حذف ملف install.php فوراً.
                            </div>
                            
                            <div class="text-center">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fas fa-download"></i> بدء التثبيت
                                </button>
                            </div>
                        </form>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>