<?php
// Load settings from database
$db = (new Database())->getConnection();
$query = "SELECT setting_key, setting_value FROM admin_settings";
$stmt = $db->prepare($query);
$stmt->execute();
$settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

// Get user info if logged in
$userName = '';
$userPoints = 0;
$userAvatar = '';
if (isset($_SESSION['user_id'])) {
    $query = "SELECT firstname, lastname, points, avatar FROM users WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":id", $_SESSION['user_id']);
    $stmt->execute();
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user) {
        $userName = $user['firstname'] . ' ' . $user['lastname'];
        $userPoints = $user['points'];
        $userAvatar = $user['avatar'] ?: substr($user['firstname'], 0, 1);
    }
}

// Get categories for menu
$categories = getCategories();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle ?? 'نقطها - منصة مهام وتقييمات المطاعم'; ?></title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700&family=Tajawal:wght@300;400;500;700;800&display=swap" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/main.css">
    
    <!-- Page-specific CSS -->
    <style>
        :root {
            --primary-color: <?php echo htmlspecialchars($settings['primary_color'] ?? '#ff6b35'); ?>;
            --secondary-color: <?php echo htmlspecialchars($settings['secondary_color'] ?? '#2a9d8f'); ?>;
        }
        
        <?php
        // Load custom CSS from design settings
        $query = "SELECT custom_css FROM design_settings WHERE is_active = 1";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $customCSS = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        foreach ($customCSS as $css) {
            echo $css . "\n";
        }
        ?>
    </style>
    
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body class="<?php echo ($settings['dark_mode_enabled'] ?? '0') == '1' ? 'dark-mode' : ''; ?>">
    
    <!-- Top Bar (for landing page) -->
    <?php if (!isset($_SESSION['user_id'])): ?>
    <div class="top-bar" style="background: linear-gradient(135deg, var(--primary-color), var(--secondary-color)); color: white; padding: 10px 0;">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center">
                <div class="logo">
                    <h1 class="h4 mb-0" style="color: white;">نقطها</h1>
                </div>
                <div class="auth-buttons">
                    <a href="index.php?page=login" class="btn btn-outline-light btn-sm me-2">
                        <i class="fas fa-sign-in-alt"></i> تسجيل دخول
                    </a>
                    <a href="index.php?page=register" class="btn btn-light btn-sm">
                        <i class="fas fa-user-plus"></i> إنشاء حساب
                    </a>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Main Header (for logged in users) -->
    <?php if (isset($_SESSION['user_id'])): ?>
    <header class="main-header" style="background: white; box-shadow: var(--shadow-md); position: sticky; top: 0; z-index: 1000;">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center py-2">
                <!-- Logo and Menu Button -->
                <div class="d-flex align-items-center">
                    <button class="btn btn-primary btn-sm me-3" id="sidebarToggle">
                        <i class="fas fa-bars"></i>
                    </button>
                    <div class="logo">
                        <h1 class="h4 mb-0" style="color: var(--primary-color);">نقطها</h1>
                    </div>
                </div>
                
                <!-- User Info -->
                <div class="user-info d-flex align-items-center">
                    <div class="user-avatar me-2" style="width: 40px; height: 40px; background: linear-gradient(135deg, var(--primary-color), var(--secondary-color)); color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold;">
                        <?php echo htmlspecialchars($userAvatar); ?>
                    </div>
                    <div>
                        <div class="user-name" style="font-weight: 600;"><?php echo htmlspecialchars($userName); ?></div>
                        <small class="user-points" style="color: var(--gray-color);"><?php echo number_format($userPoints); ?> نقطة</small>
                    </div>
                </div>
            </div>
        </div>
    </header>
    <?php endif; ?>
    
    <!-- Sidebar Overlay -->
    <div class="sidebar-overlay" id="sidebarOverlay" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 999;"></div>
    
    <!-- Sidebar -->
    <?php if (isset($_SESSION['user_id'])): ?>
    <aside class="sidebar" id="mainSidebar" style="transform: translateX(100%);">
        <div class="sidebar-header" style="background: linear-gradient(120deg, var(--primary-color), var(--secondary-color)); color: white; padding: 20px; text-align: center;">
            <h4>لوحة التحكم</h4>
            <p class="mb-1">مرحباً <?php echo htmlspecialchars(explode(' ', $userName)[0]); ?></p>
            <small>
                <?php
                switch ($_SESSION['role']) {
                    case 'admin': echo 'أدمن النظام'; break;
                    case 'moderator': echo 'مشرف'; break;
                    case 'restaurant_owner': echo 'صاحب مطعم'; break;
                    default: echo 'عضو نشط';
                }
                ?>
            </small>
        </div>
        
        <div class="sidebar-menu" style="padding: 15px 0; flex: 1; overflow-y: auto;">
            <!-- Role-based menu -->
            <?php if ($_SESSION['role'] == 'admin'): ?>
                <p class="menu-title" style="font-size: 0.85rem; color: var(--gray-color); padding: 10px 20px; margin-bottom: 5px; text-transform: uppercase;">الإدارة</p>
                <a href="index.php?page=admin-home" class="menu-item">
                    <i class="fas fa-home"></i> الصفحة الرئيسية
                </a>
                <a href="index.php?page=admin-restaurants" class="menu-item">
                    <i class="fas fa-plus-circle"></i> إضافة مطاعم
                </a>
                <a href="index.php?page=admin-categories" class="menu-item">
                    <i class="fas fa-tags"></i> أقسام المطاعم
                </a>
                <a href="index.php?page=admin-store" class="menu-item">
                    <i class="fas fa-store"></i> إدارة المتجر
                </a>
                <a href="index.php?page=admin-tasks" class="menu-item">
                    <i class="fas fa-tasks"></i> إدارة المهام
                </a>
                <a href="index.php?page=admin-users" class="menu-item">
                    <i class="fas fa-users-cog"></i> صلاحيات المشرفين
                </a>
                <a href="index.php?page=admin-comments" class="menu-item">
                    <i class="fas fa-comment-slash"></i> التعليقات المبلغ عنها
                </a>
                <a href="index.php?page=admin-design" class="menu-item">
                    <i class="fas fa-palette"></i> تنسيق الصفحات
                </a>
                <a href="index.php?page=admin-reports" class="menu-item">
                    <i class="fas fa-chart-bar"></i> التقارير
                </a>
                
            <?php elseif ($_SESSION['role'] == 'restaurant_owner'): ?>
                <p class="menu-title" style="font-size: 0.85rem; color: var(--gray-color); padding: 10px 20px; margin-bottom: 5px; text-transform: uppercase;">إدارة المطعم</p>
                <a href="index.php?page=owner-home" class="menu-item">
                    <i class="fas fa-home"></i> الصفحة الرئيسية
                </a>
                <a href="index.php?page=owner-ratings" class="menu-item">
                    <i class="fas fa-star"></i> التقييمات
                </a>
                <a href="index.php?page=owner-reports" class="menu-item">
                    <i class="fas fa-chart-bar"></i> التقارير
                </a>
                <a href="index.php?page=owner-profile" class="menu-item">
                    <i class="fas fa-user"></i> حسابي
                </a>
                
            <?php else: ?>
                <p class="menu-title" style="font-size: 0.85rem; color: var(--gray-color); padding: 10px 20px; margin-bottom: 5px; text-transform: uppercase;">القوائم</p>
                <a href="index.php?page=member-home" class="menu-item">
                    <i class="fas fa-home"></i> الصفحة الرئيسية
                </a>
                <a href="index.php?page=member-tasks" class="menu-item">
                    <i class="fas fa-tasks"></i> المهام
                </a>
                <a href="index.php?page=member-store" class="menu-item">
                    <i class="fas fa-gift"></i> متجر النقاط
                </a>
                <a href="index.php?page=member-bank" class="menu-item">
                    <i class="fas fa-university"></i> البنك والتحويلات
                </a>
                <a href="index.php?page=member-statistics" class="menu-item">
                    <i class="fas fa-chart-line"></i> الإحصائيات
                </a>
                <a href="index.php?page=member-profile" class="menu-item">
                    <i class="fas fa-user"></i> حسابي
                </a>
            <?php endif; ?>
            
            <!-- Common Menu Items -->
            <p class="menu-title" style="font-size: 0.85rem; color: var(--gray-color); padding: 10px 20px; margin-bottom: 5px; text-transform: uppercase;">عام</p>
            <a href="index.php?page=landing" class="menu-item">
                <i class="fas fa-home"></i> الرئيسية
            </a>
            <a href="index.php?page=restaurants" class="menu-item">
                <i class="fas fa-utensils"></i> المطاعم
            </a>
            <div class="menu-item" onclick="toggleDarkMode()" style="cursor: pointer;">
                <i class="fas fa-moon"></i> الوضع الليلي
                <div class="theme-toggle" style="margin-right: auto;">
                    <div class="toggle-switch" style="width: 40px; height: 20px; background: #ccc; border-radius: 10px; position: relative;">
                        <div class="toggle-knob" style="width: 16px; height: 16px; background: white; border-radius: 50%; position: absolute; top: 2px; left: 2px; transition: transform 0.3s;"></div>
                    </div>
                </div>
            </div>
            <a href="index.php?page=logout" class="menu-item text-danger">
                <i class="fas fa-sign-out-alt"></i> تسجيل خروج
            </a>
        </div>
        
        <div class="sidebar-footer" style="padding: 15px; border-top: 1px solid rgba(0,0,0,0.1);">
            <small class="text-muted">الإصدار 1.0.0</small>
        </div>
    </aside>
    <?php endif; ?>
    
    <!-- Main Content Area -->
    <main class="main-content" id="mainContent">