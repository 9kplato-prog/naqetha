<?php
require_once '../../includes/functions.php';
require_once '../../classes/User.php';

if (!isLoggedIn() || !in_array(getUserRole(), ['member', 'moderator'])) {
    redirect('/nuqtaha/index.php?page=login');
}

$userObj = new User();
$userId = $_SESSION['user_id'];
$user = $userObj->getUserById($userId);

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_profile'])) {
        $firstName = $_POST['firstname'];
        $lastName = $_POST['lastname'];
        $phone = $_POST['phone'];
        $city = $_POST['city'];
        $currentPassword = $_POST['current_password'];
        $newPassword = $_POST['new_password'];
        $confirmPassword = $_POST['confirm_password'];
        
        $errors = [];
        
        // Basic validation
        if (empty($firstName) || empty($lastName) || empty($phone) || empty($city)) {
            $errors[] = 'جميع الحقول الإلزامية مطلوبة';
        }
        
        // Password change if provided
        if (!empty($currentPassword) || !empty($newPassword) || !empty($confirmPassword)) {
            if (empty($currentPassword)) {
                $errors[] = 'يجب إدخال كلمة المرور الحالية';
            } elseif (!password_verify($currentPassword, $user['password'])) {
                $errors[] = 'كلمة المرور الحالية غير صحيحة';
            } elseif ($newPassword !== $confirmPassword) {
                $errors[] = 'كلمة المرور الجديدة غير متطابقة';
            } elseif (strlen($newPassword) < 8) {
                $errors[] = 'كلمة المرور الجديدة يجب أن تكون 8 أحرف على الأقل';
            }
        }
        
        if (empty($errors)) {
            $db = (new Database())->getConnection();
            
            // Prepare update query
            $query = "UPDATE users SET firstname = :firstname, lastname = :lastname, 
                      phone = :phone, city = :city";
            
            $params = [
                ':firstname' => $firstName,
                ':lastname' => $lastName,
                ':phone' => $phone,
                ':city' => $city,
                ':id' => $userId
            ];
            
            // Add password if changing
            if (!empty($newPassword)) {
                $query .= ", password = :password";
                $params[':password'] = password_hash($newPassword, PASSWORD_DEFAULT);
            }
            
            $query .= " WHERE id = :id";
            $params[':id'] = $userId;
            
            $stmt = $db->prepare($query);
            $success = $stmt->execute($params);
            
            if ($success) {
                showNotification('تم تحديث الملف الشخصي بنجاح', 'success');
                // Refresh user data
                $user = $userObj->getUserById($userId);
            } else {
                showNotification('حدث خطأ أثناء تحديث الملف الشخصي', 'error');
            }
        } else {
            foreach ($errors as $error) {
                showNotification($error, 'error');
            }
        }
    } elseif (isset($_POST['update_bank'])) {
        $bankName = $_POST['bank_name'];
        $accountOwner = $_POST['account_owner'];
        $iban = $_POST['iban'];
        
        $success = $userObj->updateBankInfo($userId, $bankName, $accountOwner, $iban);
        
        if ($success) {
            showNotification('تم تحديث معلومات البنك بنجاح', 'success');
            // Refresh user data
            $user = $userObj->getUserById($userId);
        } else {
            showNotification('حدث خطأ أثناء تحديث معلومات البنك', 'error');
        }
    }
}
?>

<div class="container py-4">
    <h2 class="mb-4"><i class="fas fa-user"></i> الملف الشخصي</h2>
    
    <div class="row">
        <!-- Personal Information -->
        <div class="col-md-6 mb-4">
            <div class="card">
                <div class="card-header">
                    <h4 class="mb-0"><i class="fas fa-user-cog"></i> المعلومات الشخصية</h4>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">الاسم الأول *</label>
                                <input type="text" class="form-control" name="firstname" 
                                       value="<?php echo htmlspecialchars($user['firstname']); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">الاسم الأخير *</label>
                                <input type="text" class="form-control" name="lastname" 
                                       value="<?php echo htmlspecialchars($user['lastname']); ?>" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">البريد الإلكتروني</label>
                            <input type="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
                            <small class="text-muted">لا يمكن تغيير البريد الإلكتروني</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">رقم الجوال *</label>
                            <input type="tel" class="form-control" name="phone" 
                                   value="<?php echo htmlspecialchars($user['phone']); ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">المدينة *</label>
                            <select class="form-control" name="city" required>
                                <option value="">اختر المدينة</option>
                                <option value="الرياض" <?php echo $user['city'] == 'الرياض' ? 'selected' : ''; ?>>الرياض</option>
                                <option value="جدة" <?php echo $user['city'] == 'جدة' ? 'selected' : ''; ?>>جدة</option>
                                <option value="الدمام" <?php echo $user['city'] == 'الدمام' ? 'selected' : ''; ?>>الدمام</option>
                                <option value="مكة" <?php echo $user['city'] == 'مكة' ? 'selected' : ''; ?>>مكة</option>
                                <option value="المدينة" <?php echo $user['city'] == 'المدينة' ? 'selected' : ''; ?>>المدينة</option>
                                <option value="الطائف" <?php echo $user['city'] == 'الطائف' ? 'selected' : ''; ?>>الطائف</option>
                                <option value="أبها" <?php echo $user['city'] == 'أبها' ? 'selected' : ''; ?>>أبها</option>
                                <option value="تبوك" <?php echo $user['city'] == 'تبوك' ? 'selected' : ''; ?>>تبوك</option>
                                <option value="حائل" <?php echo $user['city'] == 'حائل' ? 'selected' : ''; ?>>حائل</option>
                            </select>
                        </div>
                        
                        <hr class="my-4">
                        
                        <h5 class="mb-3">تغيير كلمة المرور</h5>
                        
                        <div class="mb-3">
                            <label class="form-label">كلمة المرور الحالية</label>
                            <input type="password" class="form-control" name="current_password">
                            <small class="text-muted">اتركه فارغاً إذا لم ترغب في التغيير</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">كلمة المرور الجديدة</label>
                            <input type="password" class="form-control" name="new_password" minlength="8">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">تأكيد كلمة المرور الجديدة</label>
                            <input type="password" class="form-control" name="confirm_password" minlength="8">
                        </div>
                        
                        <button type="submit" name="update_profile" class="btn btn-primary">
                            <i class="fas fa-save"></i> حفظ التغييرات
                        </button>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- Bank Information -->
        <div class="col-md-6 mb-4">
            <div class="card">
                <div class="card-header">
                    <h4 class="mb-0"><i class="fas fa-university"></i> معلومات البنك</h4>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i>
                            هذه المعلومات تستخدم لتحويل الأموال عند طلب سحب النقاط.
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">اسم البنك *</label>
                            <input type="text" class="form-control" name="bank_name" 
                                   value="<?php echo htmlspecialchars($user['bank_name'] ?? ''); ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">اسم صاحب الحساب (كما هو في البنك) *</label>
                            <input type="text" class="form-control" name="account_owner" 
                                   value="<?php echo htmlspecialchars($user['bank_account_owner'] ?? ''); ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">رقم الآيبان (IBAN) *</label>
                            <input type="text" class="form-control" name="iban" 
                                   value="<?php echo htmlspecialchars($user['iban'] ?? ''); ?>" 
                                   placeholder="SAXXXXXXXXXXXXXXXXXXXX" required
                                   pattern="^SA[0-9]{22}$"
                                   title="يجب أن يبدأ بـ SA ويتبع بـ 22 رقم">
                            <small class="text-muted">مثال: SA4420000001234567891234</small>
                        </div>
                        
                        <button type="submit" name="update_bank" class="btn btn-primary">
                            <i class="fas fa-save"></i> حفظ معلومات البنك
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- Account Statistics -->
            <div class="card mt-4">
                <div class="card-header">
                    <h4 class="mb-0"><i class="fas fa-chart-line"></i> إحصائيات الحساب</h4>
                </div>
                <div class="card-body">
                    <?php
                    $completedTasks = $userObj->getCompletedTasks($userId);
                    $activeTasks = $userObj->getActiveTasks($userId);
                    ?>
                    
                    <div class="row text-center">
                        <div class="col-6 mb-3">
                            <div class="display-5 text-primary"><?php echo number_format($user['points']); ?></div>
                            <small class="text-muted">النقاط الحالية</small>
                        </div>
                        <div class="col-6 mb-3">
                            <div class="display-5 text-success"><?php echo $completedTasks; ?></div>
                            <small class="text-muted">المهام المكتملة</small>
                        </div>
                        <div class="col-6">
                            <div class="display-5 text-info"><?php echo $activeTasks; ?></div>
                            <small class="text-muted">المهام النشطة</small>
                        </div>
                        <div class="col-6">
                            <div class="display-5 text-warning">
                                <?php 
                                $joinedDate = new DateTime($user['created_at']);
                                $now = new DateTime();
                                $interval = $now->diff($joinedDate);
                                echo $interval->m + ($interval->y * 12);
                                ?>
                            </div>
                            <small class="text-muted">أشهر في المنصة</small>
                        </div>
                    </div>
                    
                    <hr class="my-3">
                    
                    <div class="text-center">
                        <small class="text-muted">
                            <i class="fas fa-calendar-alt"></i>
                            تاريخ الانضمام: <?php echo date('Y-m-d', strtotime($user['created_at'])); ?>
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Delete Account (Danger Zone) -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card border-danger">
                <div class="card-header bg-danger text-white">
                    <h4 class="mb-0"><i class="fas fa-exclamation-triangle"></i> منطقة الخطر</h4>
                </div>
                <div class="card-body">
                    <h5 class="text-danger">حذف الحساب</h5>
                    <p class="text-muted">
                        عند حذف حسابك، سيتم حذف جميع بياناتك الشخصية وستفقد جميع النقاط والمهام.
                        هذا الإجراء لا يمكن التراجع عنه.
                    </p>
                    
                    <button class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#deleteAccountModal">
                        <i class="fas fa-trash"></i> حذف حسابي
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Delete Account Modal -->
<div class="modal fade" id="deleteAccountModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title">تأكيد حذف الحساب</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle"></i>
                    <strong>تحذير!</strong> هذا الإجراء لا يمكن التراجع عنه.
                </div>
                
                <p>سيتم حذف:</p>
                <ul>
                    <li>جميع بياناتك الشخصية</li>
                    <li>جميع المهام والتقييمات</li>
                    <li>جميع النقاط والمكافآت</li>
                    <li>جميع سجلات التحويلات</li>
                </ul>
                
                <div class="mb-3">
                    <label class="form-label">اكتب "حذف حسابي" للتأكيد</label>
                    <input type="text" class="form-control" id="deleteConfirmation" 
                           placeholder="حذف حسابي">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                <button type="button" class="btn btn-danger" id="confirmDelete" disabled>
                    حذف الحساب نهائياً
                </button>
            </div>
        </div>
    </div>
</div>

<script>
// Confirm delete account
document.getElementById('deleteConfirmation').addEventListener('input', function(e) {
    const confirmBtn = document.getElementById('confirmDelete');
    confirmBtn.disabled = e.target.value !== 'حذف حسابي';
});

document.getElementById('confirmDelete').addEventListener('click', function() {
    if (confirm('هل أنت متأكد من حذف حسابك نهائياً؟ هذا الإجراء لا يمكن التراجع عنه.')) {
        $.ajax({
            url: 'api/user.php',
            method: 'POST',
            data: JSON.stringify({
                action: 'delete_account',
                user_id: userId
            }),
            contentType: 'application/json',
            success: function(response) {
                if (response.success) {
                    showNotification('تم حذف حسابك بنجاح', 'success');
                    setTimeout(() => {
                        window.location.href = 'index.php?page=landing';
                    }, 2000);
                } else {
                    showNotification(response.message, 'error');
                }
            }
        });
    }
});

// Form validation
document.querySelectorAll('form').forEach(form => {
    form.addEventListener('submit', function(e) {
        let isValid = true;
        
        // Check required fields
        const requiredFields = this.querySelectorAll('[required]');
        requiredFields.forEach(field => {
            if (!field.value.trim()) {
                field.classList.add('is-invalid');
                isValid = false;
            } else {
                field.classList.remove('is-invalid');
            }
        });
        
        // Check IBAN format
        const ibanField = this.querySelector('input[name="iban"]');
        if (ibanField && ibanField.value) {
            const ibanRegex = /^SA[0-9]{22}$/;
            if (!ibanRegex.test(ibanField.value)) {
                ibanField.classList.add('is-invalid');
                isValid = false;
            } else {
                ibanField.classList.remove('is-invalid');
            }
        }
        
        // Check password match
        const newPassword = this.querySelector('input[name="new_password"]');
        const confirmPassword = this.querySelector('input[name="confirm_password"]');
        
        if (newPassword && confirmPassword && newPassword.value && confirmPassword.value) {
            if (newPassword.value !== confirmPassword.value) {
                confirmPassword.classList.add('is-invalid');
                isValid = false;
            } else {
                confirmPassword.classList.remove('is-invalid');
            }
        }
        
        if (!isValid) {
            e.preventDefault();
            showNotification('يرجى تصحيح الأخطاء في النموذج', 'error');
        }
    });
});
</script>