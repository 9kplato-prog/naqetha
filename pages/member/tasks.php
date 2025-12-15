<?php
require_once '../../includes/functions.php';
require_once '../../classes/Task.php';
require_once '../../classes/User.php';

if (!isLoggedIn() || !in_array(getUserRole(), ['member', 'moderator'])) {
    redirect('/nuqtaha/index.php?page=login');
}

$taskObj = new Task();
$userObj = new User();
$userId = $_SESSION['user_id'];

// Handle task actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['complete_task'])) {
        $taskId = $_POST['task_id'];
        $reviewLink = $_POST['review_link'];
        $rating = $_POST['rating'];
        $comment = $_POST['comment'];
        
        // Complete the task
        $result = $taskObj->completeTask($taskId, $userId, $reviewLink, $rating, $comment);
        
        if ($result['success']) {
            showNotification('تم إكمال المهمة بنجاح! ' . $result['points'] . ' نقطة مضافة لحسابك.', 'success');
            redirect('index.php?page=member-tasks');
        } else {
            showNotification($result['message'], 'error');
        }
    }
}

// Get user's tasks in different statuses
$availableTasks = $taskObj->getAvailableTasksForUser($userId);
$activeTasks = $taskObj->getActiveTasksForUser($userId);
$completedTasks = $taskObj->getCompletedTasksForUser($userId);
?>

<div class="container py-4">
    <h2 class="mb-4"><i class="fas fa-tasks"></i> المهام</h2>
    
    <!-- Tabs -->
    <ul class="nav nav-tabs mb-4" id="tasksTab" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="available-tab" data-bs-toggle="tab" data-bs-target="#available" type="button">
                المهام المتاحة <span class="badge bg-primary"><?php echo count($availableTasks); ?></span>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="active-tab" data-bs-toggle="tab" data-bs-target="#active" type="button">
                قيد التنفيذ <span class="badge bg-warning"><?php echo count($activeTasks); ?></span>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="completed-tab" data-bs-toggle="tab" data-bs-target="#completed" type="button">
                المكتملة <span class="badge bg-success"><?php echo count($completedTasks); ?></span>
            </button>
        </li>
    </ul>
    
    <div class="tab-content" id="tasksTabContent">
        <!-- Available Tasks -->
        <div class="tab-pane fade show active" id="available" role="tabpanel">
            <?php if (empty($availableTasks)): ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i> لا توجد مهام متاحة حالياً. تحقق لاحقاً!
                </div>
            <?php else: ?>
                <div class="row">
                    <?php foreach ($availableTasks as $task): ?>
                    <div class="col-md-6 col-lg-4 mb-4">
                        <div class="card h-100">
                            <div class="card-header" style="background-color: var(--primary-color); color: white;">
                                <h5 class="mb-0"><?php echo htmlspecialchars($task['title']); ?></h5>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <h6><i class="fas fa-store"></i> <?php echo htmlspecialchars($task['restaurant_name']); ?></h6>
                                    <p class="text-muted mb-2">
                                        <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($task['city']); ?>
                                    </p>
                                </div>
                                
                                <div class="mb-3">
                                    <p><strong>وصف المهمة:</strong></p>
                                    <p class="mb-2"><?php echo nl2br(htmlspecialchars($task['description'])); ?></p>
                                </div>
                                
                                <?php if ($task['requirements']): ?>
                                <div class="mb-3">
                                    <p><strong>المتطلبات:</strong></p>
                                    <p class="mb-2"><?php echo nl2br(htmlspecialchars($task['requirements'])); ?></p>
                                </div>
                                <?php endif; ?>
                                
                                <div class="row mb-3">
                                    <div class="col-6">
                                        <div class="text-center">
                                            <div class="display-6 text-primary"><?php echo $task['points_reward']; ?></div>
                                            <small>نقطة</small>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="text-center">
                                            <div class="display-6 text-success"><?php echo $task['discount_percentage']; ?>%</div>
                                            <small>خصم</small>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <p><strong>المتبقي:</strong></p>
                                    <?php 
                                    $available = $task['available_slots'] - $task['booked_slots'];
                                    $percentage = ($available / $task['available_slots']) * 100;
                                    ?>
                                    <div class="progress" style="height: 8px;">
                                        <div class="progress-bar bg-<?php echo $percentage > 50 ? 'success' : ($percentage > 20 ? 'warning' : 'danger'); ?>" 
                                             style="width: <?php echo $percentage; ?>%"></div>
                                    </div>
                                    <small class="text-muted"><?php echo $available; ?> من <?php echo $task['available_slots']; ?></small>
                                </div>
                                
                                <?php if ($task['expiry_date']): ?>
                                <div class="alert alert-warning">
                                    <i class="fas fa-clock"></i> تنتهي في: <?php echo date('Y-m-d', strtotime($task['expiry_date'])); ?>
                                </div>
                                <?php endif; ?>
                            </div>
                            <div class="card-footer">
                                <button class="btn btn-primary w-100" onclick="bookTask(<?php echo $task['id']; ?>)">
                                    <i class="fas fa-bookmark"></i> حجز المهمة
                                </button>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Active Tasks -->
        <div class="tab-pane fade" id="active" role="tabpanel">
            <?php if (empty($activeTasks)): ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i> لا توجد مهام قيد التنفيذ حالياً.
                </div>
            <?php else: ?>
                <div class="row">
                    <?php foreach ($activeTasks as $task): ?>
                    <div class="col-md-6 mb-4">
                        <div class="card h-100">
                            <div class="card-header bg-warning text-dark">
                                <h5 class="mb-0"><?php echo htmlspecialchars($task['title']); ?></h5>
                            </div>
                            <div class="card-body">
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <h6><i class="fas fa-store"></i> <?php echo htmlspecialchars($task['restaurant_name']); ?></h6>
                                        <p class="text-muted">
                                            <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($task['city']); ?>
                                        </p>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="alert alert-info">
                                            <h6 class="mb-1">كود الخصم</h6>
                                            <h4 class="mb-0 text-center"><?php echo htmlspecialchars($task['discount_code']); ?></h4>
                                            <small class="text-muted">عرضه لصاحب المطعم عند الدفع</small>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <p><strong>تعليمات:</strong></p>
                                    <ol>
                                        <li>اذهب إلى المطعم</li>
                                        <li>عرض كود الخصم عند الدفع</li>
                                        <li>التقط صورة للفواتير (اختياري)</li>
                                        <li>اكتب تقييماً على خرائط جوجل</li>
                                        <li>أرفع رابط التقييم هنا</li>
                                    </ol>
                                </div>
                                
                                <!-- Complete Task Form -->
                                <form method="POST" class="needs-validation" novalidate>
                                    <input type="hidden" name="task_id" value="<?php echo $task['id']; ?>">
                                    
                                    <div class="mb-3">
                                        <label class="form-label">رابط تقييمك على خرائط جوجل *</label>
                                        <input type="url" class="form-control" name="review_link" required 
                                               placeholder="https://maps.google.com/...">
                                        <div class="invalid-feedback">
                                            يرجى إدخال رابط التقييم
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">تقييمك للمطعم *</label>
                                        <div class="rating-stars">
                                            <?php for ($i = 5; $i >= 1; $i--): ?>
                                                <input type="radio" id="star<?php echo $task['id'] . $i; ?>" 
                                                       name="rating" value="<?php echo $i; ?>" required>
                                                <label for="star<?php echo $task['id'] . $i; ?>">
                                                    <i class="fas fa-star"></i>
                                                </label>
                                            <?php endfor; ?>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">تعليقك (اختياري)</label>
                                        <textarea class="form-control" name="comment" rows="3" 
                                                  placeholder="اكتب تعليقك عن تجربتك..."></textarea>
                                    </div>
                                    
                                    <div class="alert alert-warning">
                                        <i class="fas fa-exclamation-triangle"></i>
                                        <strong>ملاحظة:</strong> أنت مسؤول قانونياً عن صحة التقييم الذي تقدمه.
                                    </div>
                                    
                                    <button type="submit" name="complete_task" class="btn btn-success w-100">
                                        <i class="fas fa-check-circle"></i> إنهاء المهمة
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Completed Tasks -->
        <div class="tab-pane fade" id="completed" role="tabpanel">
            <?php if (empty($completedTasks)): ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i> لم تكمل أي مهام بعد.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>التاريخ</th>
                                <th>المطعم</th>
                                <th>المهمة</th>
                                <th>النقاط</th>
                                <th>التقييم</th>
                                <th>الحالة</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($completedTasks as $task): ?>
                            <tr>
                                <td><?php echo date('Y-m-d', strtotime($task['completed_at'])); ?></td>
                                <td><?php echo htmlspecialchars($task['restaurant_name']); ?></td>
                                <td><?php echo htmlspecialchars($task['title']); ?></td>
                                <td><span class="badge bg-primary">+<?php echo $task['points_earned']; ?></span></td>
                                <td>
                                    <?php if ($task['rating']): ?>
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <i class="fas fa-star<?php echo $i <= $task['rating'] ? ' text-warning' : '-o text-muted'; ?>"></i>
                                        <?php endfor; ?>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($task['status'] == 'verified'): ?>
                                        <span class="badge bg-success">تم التحقق</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning">بانتظار التحقق</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-info" onclick="viewTaskDetails(<?php echo $task['id']; ?>)">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <?php if ($task['review_link']): ?>
                                    <a href="<?php echo htmlspecialchars($task['review_link']); ?>" 
                                       target="_blank" class="btn btn-sm btn-secondary">
                                        <i class="fas fa-external-link-alt"></i>
                                    </a>
                                    <?php endif; ?>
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

<script>
function bookTask(taskId) {
    if (confirm('قبل الحصول على كود الخصم، يجب الموافقة على أنك تتحمل المسؤولية الكاملة عن التقييم الذي سترفعه. هل توافق؟')) {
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
            }
        });
    }
}

function viewTaskDetails(taskId) {
    $.ajax({
        url: 'api/tasks.php',
        method: 'POST',
        data: JSON.stringify({
            action: 'get_details',
            task_id: taskId
        }),
        contentType: 'application/json',
        success: function(response) {
            if (response.success) {
                // Show details in modal
                $('#taskDetailsModal .modal-body').html(response.html);
                $('#taskDetailsModal').modal('show');
            }
        }
    });
}

// Form validation
(function() {
    'use strict';
    var forms = document.querySelectorAll('.needs-validation');
    Array.prototype.slice.call(forms).forEach(function(form) {
        form.addEventListener('submit', function(event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        }, false);
    });
})();
</script>

<!-- Task Details Modal -->
<div class="modal fade" id="taskDetailsModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">تفاصيل المهمة</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <!-- Content loaded via AJAX -->
            </div>
        </div>
    </div>
</div>