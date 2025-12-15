<?php
require_once '../../includes/functions.php';

if (!isset($_GET['id'])) {
    redirect('restaurants.php');
}

$restaurant_id = $_GET['id'];
$db = (new Database())->getConnection();

// Get restaurant details
$query = "SELECT r.*, c.name as category_name, c.color as category_color 
          FROM restaurants r
          LEFT JOIN restaurant_categories c ON r.category_id = c.id
          WHERE r.id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(":id", $restaurant_id);
$stmt->execute();
$restaurant = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$restaurant) {
    redirect('restaurants.php');
}

// Get statistics
$stats = getRestaurantStatistics($restaurant_id);

// Get latest reviews
$query = "SELECT r.*, CONCAT(u.firstname, ' ', u.lastname) as user_name 
          FROM reviews r
          JOIN users u ON r.user_id = u.id
          WHERE r.restaurant_id = :id AND r.status = 'approved'
          ORDER BY r.created_at DESC 
          LIMIT 20";
$stmt = $db->prepare($query);
$stmt->bindParam(":id", $restaurant_id);
$stmt->execute();
$reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($restaurant['name']); ?> - إحصائيات</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { font-family: 'Cairo', sans-serif; }
        .rating-box { background: linear-gradient(135deg, #ff6b35, #2a9d8f); color: white; }
        .rating-chart { max-width: 400px; margin: 0 auto; }
    </style>
</head>
<body>
    <?php include '../../includes/header.php'; ?>
    
    <div class="container py-5">
        <!-- Restaurant Header -->
        <div class="card mb-4">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-md-2 text-center">
                        <div class="display-1">
                            <i class="<?php echo $restaurant['category_icon'] ?? 'fas fa-utensils'; ?>"></i>
                        </div>
                    </div>
                    <div class="col-md-8">
                        <h1 class="mb-1"><?php echo htmlspecialchars($restaurant['name']); ?></h1>
                        <p class="text-muted mb-2">
                            <i class="fas fa-map-marker-alt"></i> <?php echo $restaurant['city']; ?>
                            <span class="badge ms-2" style="background-color: <?php echo $restaurant['category_color'] ?? '#ff6b35'; ?>">
                                <?php echo $restaurant['category_name'] ?? 'غير مصنف'; ?>
                            </span>
                        </p>
                        <p><?php echo htmlspecialchars($restaurant['description'] ?? ''); ?></p>
                    </div>
                    <div class="col-md-2 text-center">
                        <div class="rating-box p-3 rounded">
                            <h3 class="mb-0"><?php echo number_format($stats['avg_rating'], 1); ?></h3>
                            <div class="mb-2">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star<?php echo $i <= floor($stats['avg_rating']) ? '' : '-o'; ?>"></i>
                                <?php endfor; ?>
                            </div>
                            <small><?php echo $stats['total_reviews']; ?> تقييم</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="row">
            <!-- Statistics -->
            <div class="col-md-4">
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-chart-bar"></i> الإحصائيات</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <h6>توزيع التقييمات</h6>
                            <canvas id="ratingChart" class="rating-chart"></canvas>
                        </div>
                        
                        <div class="list-group">
                            <div class="list-group-item d-flex justify-content-between">
                                <span>إجمالي التقييمات</span>
                                <strong><?php echo $stats['total_reviews']; ?></strong>
                            </div>
                            <div class="list-group-item d-flex justify-content-between">
                                <span>متوسط التقييم</span>
                                <strong><?php echo number_format($stats['avg_rating'], 1); ?>/5</strong>
                            </div>
                            <div class="list-group-item d-flex justify-content-between">
                                <span>إجمالي الزوار</span>
                                <strong><?php echo number_format($restaurant['total_visitors']); ?></strong>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Quick Actions -->
                <?php if (isLoggedIn() && getUserRole() == 'member'): ?>
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="fas fa-tasks"></i> مهام متاحة</h5>
                    </div>
                    <div class="card-body">
                        <?php
                        $query = "SELECT * FROM tasks 
                                 WHERE restaurant_id = :id 
                                 AND status = 'available'
                                 AND available_slots > booked_slots
                                 LIMIT 3";
                        $stmt = $db->prepare($query);
                        $stmt->bindParam(":id", $restaurant_id);
                        $stmt->execute();
                        $tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        ?>
                        
                        <?php if (empty($tasks)): ?>
                            <p class="text-muted text-center">لا توجد مهام حالياً</p>
                        <?php else: ?>
                            <?php foreach ($tasks as $task): ?>
                                <div class="card mb-2">
                                    <div class="card-body">
                                        <h6><?php echo htmlspecialchars($task['title']); ?></h6>
                                        <p class="mb-1"><strong>النقاط:</strong> <?php echo $task['points_reward']; ?></p>
                                        <p class="mb-2"><strong>الخصم:</strong> <?php echo $task['discount_percentage']; ?>%</p>
                                        <button class="btn btn-sm btn-primary w-100" 
                                                onclick="bookTask(<?php echo $task['id']; ?>)">
                                            حجز المهمة
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Reviews -->
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header bg-secondary text-white">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="mb-0"><i class="fas fa-comments"></i> آخر التقييمات</h5>
                            <?php if (isLoggedIn() && getUserRole() == 'member'): ?>
                            <button class="btn btn-light btn-sm" data-bs-toggle="modal" data-bs-target="#addReviewModal">
                                <i class="fas fa-plus"></i> إضافة تقييم
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if (empty($reviews)): ?>
                            <p class="text-center text-muted">لا توجد تقييمات بعد</p>
                        <?php else: ?>
                            <?php foreach ($reviews as $review): ?>
                                <div class="card mb-3">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <div>
                                                <h6 class="mb-0"><?php echo htmlspecialchars($review['user_name']); ?></h6>
                                                <small class="text-muted"><?php echo $review['created_at']; ?></small>
                                            </div>
                                            <div>
                                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                                    <i class="fas fa-star<?php echo $i <= $review['rating'] ? ' text-warning' : '-o text-muted'; ?>"></i>
                                                <?php endfor; ?>
                                            </div>
                                        </div>
                                        <p class="mb-0"><?php echo nl2br(htmlspecialchars($review['comment'])); ?></p>
                                        
                                        <?php if ($review['reply']): ?>
                                            <div class="mt-3 p-3 bg-light rounded">
                                                <strong><i class="fas fa-reply"></i> رد المطعم:</strong>
                                                <p class="mb-0"><?php echo nl2br(htmlspecialchars($review['reply'])); ?></p>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Add Review Modal -->
    <div class="modal fade" id="addReviewModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">إضافة تقييم</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="../../api/reviews.php" method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="restaurant_id" value="<?php echo $restaurant_id; ?>">
                        <input type="hidden" name="user_id" value="<?php echo $_SESSION['user_id'] ?? ''; ?>">
                        
                        <div class="mb-3">
                            <label class="form-label">التقييم</label>
                            <div class="rating-stars">
                                <?php for ($i = 5; $i >= 1; $i--): ?>
                                    <input type="radio" id="star<?php echo $i; ?>" name="rating" value="<?php echo $i; ?>" required>
                                    <label for="star<?php echo $i; ?>"><i class="fas fa-star"></i></label>
                                <?php endfor; ?>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">التعليق</label>
                            <textarea class="form-control" name="comment" rows="4" required 
                                      minlength="<?php echo getSetting('min_review_length') ?: 20; ?>"
                                      placeholder="اكتب تعليقك هنا (<?php echo getSetting('min_review_length') ?: 20; ?> حرف على الأقل)"></textarea>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-exclamation-circle"></i>
                            <small>أنت مسؤول قانونياً عن محتوى هذا التقييم.</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                        <button type="submit" class="btn btn-primary">نشر التقييم</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    // Initialize rating chart
    const ctx = document.getElementById('ratingChart').getContext('2d');
    const ratingDistribution = <?php echo json_encode($stats['distribution']); ?>;
    
    // Create distribution array for all 5 ratings
    const distribution = [0, 0, 0, 0, 0];
    ratingDistribution.forEach(item => {
        distribution[5 - item.rating] = item.count;
    });
    
    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['5 نجوم', '4 نجوم', '3 نجوم', '2 نجوم', '1 نجمة'],
            datasets: [{
                data: distribution,
                backgroundColor: [
                    '#4caf50',
                    '#8bc34a',
                    '#ffc107',
                    '#ff9800',
                    '#f44336'
                ]
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    rtl: true,
                    position: 'bottom'
                }
            }
        }
    });
    
    function bookTask(taskId) {
        if (confirm('هل تريد حجز هذه المهمة؟ سيتم خصم نقاط تأمينية مؤقتاً.')) {
            fetch('../../api/tasks.php?action=book', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    task_id: taskId,
                    user_id: <?php echo $_SESSION['user_id'] ?? 0; ?>
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('تم حجز المهمة بنجاح! كود الخصم: ' + data.discount_code);
                    location.reload();
                } else {
                    alert(data.message);
                }
            });
        }
    }
    </script>
    
    <style>
    .rating-stars {
        direction: ltr;
        unicode-bidi: bidi-override;
    }
    .rating-stars input {
        display: none;
    }
    .rating-stars label {
        color: #ddd;
        font-size: 2rem;
        padding: 0 5px;
        cursor: pointer;
        transition: all 0.3s;
    }
    .rating-stars input:checked ~ label,
    .rating-stars label:hover,
    .rating-stars label:hover ~ label {
        color: #ffc107;
    }
    </style>
</body>
</html>