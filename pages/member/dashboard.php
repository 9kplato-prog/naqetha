<?php
require_once '../../includes/functions.php';
require_once '../../classes/User.php';
require_once '../../classes/Task.php';

if (!isLoggedIn() || !in_array(getUserRole(), ['member', 'moderator'])) {
    redirect('/nuqtaha/index.php?page=login');
}

$userObj = new User();
$taskObj = new Task();

$userId = $_SESSION['user_id'];
$user = $userObj->getUserById($userId);

// Get user statistics
$completedTasks = $userObj->getCompletedTasks($userId);
$activeTasks = $userObj->getActiveTasks($userId);
$totalPoints = $user['points'];

// Get available tasks
$tasks = $taskObj->getAvailableTasks($user['city']);

// Get restaurants in user's city
$db = (new Database())->getConnection();
$query = "SELECT r.*, c.name as category_name, c.color as category_color 
          FROM restaurants r
          LEFT JOIN restaurant_categories c ON r.category_id = c.id
          WHERE r.city = :city AND r.status = 'active'
          ORDER BY r.rating DESC 
          LIMIT 6";
$stmt = $db->prepare($query);
$stmt->bindParam(":city", $user['city']);
$stmt->execute();
$restaurants = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="container py-4">
    <!-- Welcome Section -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h2 class="mb-2">مرحباً <?php echo htmlspecialchars($user['firstname']); ?>!</h2>
                            <p class="text-muted mb-0">استمر في اكتشاف المطاعم وكسب النقاط لتحصل على مكافآت قيمة.</p>
                        </div>
                        <div class="col-md-4 text-end">
                            <div class="display-4 text-primary fw-bold"><?php echo number_format($totalPoints); ?></div>
                            <p class="text-muted mb-0">نقطة</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-4 mb-3">
            <div class="card h-100">
                <div class="card-body text-center">
                    <div class="display-5 mb-2" style="color: var(--primary-color);">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <h3><?php echo $completedTasks; ?></h3>
                    <p class="text-muted mb-0">المهام المكتملة</p>
                </div>
            </div>
        </div>
        
        <div class="col-md-4 mb-3">
            <div class="card h-100">
                <div class="card-body text-center">
                    <div class="display-5 mb-2" style="color: var(--secondary-color);">
                        <i class="fas fa-spinner"></i>
                    </div>
                    <h3><?php echo $activeTasks; ?></h3>
                    <p class="text-muted mb-0">المهام النشطة</p>
                </div>
            </div>
        </div>
        
        <div class="col-md-4 mb-3">
            <div class="card h-100">
                <div class="card-body text-center">
                    <div class="display-5 mb-2" style="color: var(--info-color);">
                        <i class="fas fa-exchange-alt"></i>
                    </div>
                    <h3>0</h3>
                    <p class="text-muted mb-0">النقاط المسحوبة</p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Top Restaurants in Your City -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4 class="mb-0"><i class="fas fa-utensils"></i> أفضل المطاعم في <?php echo htmlspecialchars($user['city']); ?></h4>
                    <a href="index.php?page=restaurants" class="btn btn-sm btn-outline-primary">عرض الكل</a>
                </div>
                <div class="card-body">
                    <?php if (empty($restaurants)): ?>
                        <p class="text-center text-muted">لا توجد مطاعم في مدينتك بعد</p>
                    <?php else: ?>
                        <div class="row">
                            <?php foreach ($restaurants as $restaurant): ?>
                            <div class="col-md-6 col-lg-4 mb-3">
                                <div class="card h-100">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start mb-3">
                                            <div>
                                                <h5 class="mb-1"><?php echo htmlspecialchars($restaurant['name']); ?></h5>
                                                <span class="badge" style="background-color: <?php echo $restaurant['category_color']; ?>;">
                                                    <?php echo $restaurant['category_name']; ?>
                                                </span>
                                            </div>
                                            <div class="rating-badge" style="background-color: var(--primary-color); color: white; padding: 3px 8px; border-radius: 15px; font-weight: 600;">
                                                <?php echo number_format($restaurant['rating'], 1); ?>
                                                <i class="fas fa-star" style="font-size: 0.8em;"></i>
                                            </div>
                                        </div>
                                        <p class="text-muted mb-3">
                                            <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($restaurant['address'] ?? $restaurant['city']); ?>
                                        </p>
                                        <div class="d-flex justify-content-between">
                                            <a href="index.php?page=restaurant_stats&id=<?php echo $restaurant['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                التفاصيل
                                            </a>
                                            <a href="#" onclick="openGoogleMaps('<?php echo urlencode($restaurant['name'] . ' ' . $restaurant['city']); ?>')" class="btn btn-sm btn-outline-secondary">
                                                <i class="fas fa-map-marker-alt"></i> خريطة
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Available Tasks -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4 class="mb-0"><i class="fas fa-tasks"></i> المهام المتاحة لك</h4>
                    <a href="index.php?page=member-tasks" class="btn btn-sm btn-outline-primary">عرض جميع المهام</a>
                </div>
                <div class="card-body">
                    <?php if (empty($tasks)): ?>
                        <p class="text-center text-muted">لا توجد مهام متاحة حالياً. تحقق لاحقاً!</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>المطعم</th>
                                        <th>المهمة</th>
                                        <th>النقاط</th>
                                        <th>الخصم</th>
                                        <th>المتبقي</th>
                                        <th>الإجراء</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($tasks as $task): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($task['restaurant_name']); ?></td>
                                        <td><?php echo htmlspecialchars($task['title']); ?></td>
                                        <td><span class="badge bg-primary"><?php echo $task['points_reward']; ?> نقطة</span></td>
                                        <td><span class="badge bg-success"><?php echo $task['discount_percentage']; ?>%</span></td>
                                        <td>
                                            <?php 
                                            $available = $task['available_slots'] - $task['booked_slots'];
                                            $percentage = ($available / $task['available_slots']) * 100;
                                            ?>
                                            <div class="progress" style="height: 10px;">
                                                <div class="progress-bar bg-<?php echo $percentage > 50 ? 'success' : ($percentage > 20 ? 'warning' : 'danger'); ?>" 
                                                     style="width: <?php echo $percentage; ?>%"></div>
                                            </div>
                                            <small><?php echo $available; ?> من <?php echo $task['available_slots']; ?></small>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-primary" onclick="bookTask(<?php echo $task['id']; ?>)">
                                                حجز المهمة
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function bookTask(taskId) {
    if (confirm('هل تريد حجز هذه المهمة؟ سيتم خصم نقاط تأمينية مؤقتاً.')) {
        $.ajax({
            url: 'api/tasks.php',
            method: 'POST',
            data: JSON.stringify({
                action: 'book',
                task_id: taskId,
                user_id: userId
            }),
            contentType: 'application/json',
            success: function(response) {
                if (response.success) {
                    showNotification('تم حجز المهمة بنجاح! كود الخصم: ' + response.discount_code, 'success');
                    setTimeout(() => {
                        location.reload();
                    }, 2000);
                } else {
                    showNotification(response.message, 'error');
                }
            },
            error: function() {
                showNotification('حدث خطأ في الاتصال', 'error');
            }
        });
    }
}

function openGoogleMaps(query) {
    window.open('https://www.google.com/maps/search/?api=1&query=' + query, '_blank');
}
</script>