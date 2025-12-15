<?php
require_once '../../includes/functions.php';
require_once '../../classes/User.php';

if (!isLoggedIn() || !in_array(getUserRole(), ['member', 'moderator'])) {
    redirect('/nuqtaha/index.php?page=login');
}

$userObj = new User();
$userId = $_SESSION['user_id'];
$user = $userObj->getUserById($userId);

// Get statistics
$db = (new Database())->getConnection();

// Get points history
$query = "SELECT DATE(created_at) as date, SUM(points_earned) as points
          FROM user_tasks 
          WHERE user_id = :user_id AND status = 'verified'
          GROUP BY DATE(created_at)
          ORDER BY date DESC
          LIMIT 30";
$stmt = $db->prepare($query);
$stmt->bindParam(":user_id", $userId);
$stmt->execute();
$pointsHistory = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get tasks by status
$query = "SELECT status, COUNT(*) as count
          FROM user_tasks 
          WHERE user_id = :user_id
          GROUP BY status";
$stmt = $db->prepare($query);
$stmt->bindParam(":user_id", $userId);
$stmt->execute();
$tasksByStatus = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

// Get points earned per restaurant
$query = "SELECT r.name, SUM(ut.points_earned) as points
          FROM user_tasks ut
          JOIN tasks t ON ut.task_id = t.id
          JOIN restaurants r ON t.restaurant_id = r.id
          WHERE ut.user_id = :user_id AND ut.status = 'verified'
          GROUP BY r.id
          ORDER BY points DESC
          LIMIT 10";
$stmt = $db->prepare($query);
$stmt->bindParam(":user_id", $userId);
$stmt->execute();
$pointsPerRestaurant = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get monthly statistics
$query = "SELECT 
            DATE_FORMAT(ut.created_at, '%Y-%m') as month,
            COUNT(*) as tasks,
            SUM(ut.points_earned) as points,
            AVG(ut.rating) as avg_rating
          FROM user_tasks ut
          WHERE ut.user_id = :user_id AND ut.status = 'verified'
          GROUP BY DATE_FORMAT(ut.created_at, '%Y-%m')
          ORDER BY month DESC
          LIMIT 6";
$stmt = $db->prepare($query);
$stmt->bindParam(":user_id", $userId);
$stmt->execute();
$monthlyStats = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="container py-4">
    <h2 class="mb-4"><i class="fas fa-chart-line"></i> إحصائيات الحساب</h2>
    
    <!-- Summary Cards -->
    <div class="row mb-4">
        <div class="col-md-3 col-sm-6 mb-3">
            <div class="card h-100">
                <div class="card-body text-center">
                    <div class="display-4 text-primary mb-2"><?php echo number_format($user['points']); ?></div>
                    <p class="text-muted mb-0">النقاط الحالية</p>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 col-sm-6 mb-3">
            <div class="card h-100">
                <div class="card-body text-center">
                    <?php $completed = $tasksByStatus['verified'] ?? 0; ?>
                    <div class="display-4 text-success mb-2"><?php echo $completed; ?></div>
                    <p class="text-muted mb-0">المهام المكتملة</p>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 col-sm-6 mb-3">
            <div class="card h-100">
                <div class="card-body text-center">
                    <?php $active = $tasksByStatus['booked'] ?? 0; ?>
                    <div class="display-4 text-warning mb-2"><?php echo $active; ?></div>
                    <p class="text-muted mb-0">المهام النشطة</p>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 col-sm-6 mb-3">
            <div class="card h-100">
                <div class="card-body text-center">
                    <div class="display-4 text-info mb-2">
                        <?php 
                        $joinedDate = new DateTime($user['created_at']);
                        $now = new DateTime();
                        $interval = $now->diff($joinedDate);
                        echo $interval->m + ($interval->y * 12);
                        ?>
                    </div>
                    <p class="text-muted mb-0">أشهر في المنصة</p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Points History Chart -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="mb-0"><i class="fas fa-chart-area"></i> تاريخ النقاط (آخر 30 يوم)</h4>
                </div>
                <div class="card-body">
                    <?php if (empty($pointsHistory)): ?>
                        <p class="text-center text-muted">لا توجد بيانات بعد</p>
                    <?php else: ?>
                        <canvas id="pointsChart" height="100"></canvas>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Monthly Statistics -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="mb-0"><i class="fas fa-calendar-alt"></i> الإحصائيات الشهرية</h4>
                </div>
                <div class="card-body">
                    <?php if (empty($monthlyStats)): ?>
                        <p class="text-center text-muted">لا توجد بيانات بعد</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>الشهر</th>
                                        <th>عدد المهام</th>
                                        <th>النقاط</th>
                                        <th>متوسط التقييم</th>
                                        <th>الإيراد (ريال)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($monthlyStats as $month): ?>
                                    <tr>
                                        <td><?php echo $month['month']; ?></td>
                                        <td><?php echo $month['tasks']; ?></td>
                                        <td><span class="badge bg-primary"><?php echo number_format($month['points']); ?></span></td>
                                        <td>
                                            <?php if ($month['avg_rating']): ?>
                                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                                    <i class="fas fa-star<?php echo $i <= round($month['avg_rating']) ? ' text-warning' : '-o text-muted'; ?>"></i>
                                                <?php endfor; ?>
                                                <small class="text-muted">(<?php echo number_format($month['avg_rating'], 1); ?>)</small>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo number_format($month['points'] * 0.1, 2); ?> ريال</td>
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
    
    <!-- Points Per Restaurant -->
    <div class="row">
        <div class="col-md-6 mb-4">
            <div class="card h-100">
                <div class="card-header">
                    <h4 class="mb-0"><i class="fas fa-store"></i> النقاط حسب المطعم</h4>
                </div>
                <div class="card-body">
                    <?php if (empty($pointsPerRestaurant)): ?>
                        <p class="text-center text-muted">لا توجد بيانات بعد</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>المطعم</th>
                                        <th>النقاط</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($pointsPerRestaurant as $restaurant): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($restaurant['name']); ?></td>
                                        <td><span class="badge bg-primary"><?php echo number_format($restaurant['points']); ?></span></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Tasks Distribution -->
        <div class="col-md-6 mb-4">
            <div class="card h-100">
                <div class="card-header">
                    <h4 class="mb-0"><i class="fas fa-tasks"></i> توزيع المهام</h4>
                </div>
                <div class="card-body">
                    <?php if (empty($tasksByStatus)): ?>
                        <p class="text-center text-muted">لا توجد بيانات بعد</p>
                    <?php else: ?>
                        <canvas id="tasksChart" height="200"></canvas>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
$(document).ready(function() {
    // Points History Chart
    <?php if (!empty($pointsHistory)): ?>
    const pointsCtx = document.getElementById('pointsChart').getContext('2d');
    const pointsChart = new Chart(pointsCtx, {
        type: 'line',
        data: {
            labels: [<?php 
                echo implode(', ', array_map(function($item) {
                    return "'" . $item['date'] . "'";
                }, array_reverse($pointsHistory)));
            ?>],
            datasets: [{
                label: 'النقاط المكتسبة',
                data: [<?php 
                    echo implode(', ', array_map(function($item) {
                        return $item['points'];
                    }, array_reverse($pointsHistory)));
                ?>],
                borderColor: 'var(--primary-color)',
                backgroundColor: 'rgba(255, 107, 53, 0.1)',
                fill: true,
                tension: 0.3
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    rtl: true,
                    labels: {
                        font: {
                            family: "'Cairo', 'Tajawal', sans-serif"
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return value.toLocaleString();
                        }
                    }
                }
            }
        }
    });
    <?php endif; ?>
    
    // Tasks Distribution Chart
    <?php if (!empty($tasksByStatus)): ?>
    const tasksCtx = document.getElementById('tasksChart').getContext('2d');
    const tasksChart = new Chart(tasksCtx, {
        type: 'doughnut',
        data: {
            labels: ['مكتملة', 'نشطة', 'ملغاة'],
            datasets: [{
                data: [
                    <?php echo $tasksByStatus['verified'] ?? 0; ?>,
                    <?php echo $tasksByStatus['booked'] ?? 0; ?>,
                    <?php echo $tasksByStatus['cancelled'] ?? 0; ?>
                ],
                backgroundColor: [
                    'var(--success-color)',
                    'var(--warning-color)',
                    'var(--danger-color)'
                ]
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    rtl: true,
                    position: 'bottom',
                    labels: {
                        font: {
                            family: "'Cairo', 'Tajawal', sans-serif"
                        }
                    }
                }
            }
        }
    });
    <?php endif; ?>
});
</script>