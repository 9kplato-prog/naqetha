<?php
require_once '../../includes/functions.php';
require_once '../../classes/Admin.php';

if (!isLoggedIn() || getUserRole() != 'admin') {
    redirect('/nuqtaha/pages/auth/login.php');
}

$admin = new Admin();

// Handle adding new category
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_category'])) {
    $name = $_POST['name'];
    $icon = $_POST['icon'];
    $color = $_POST['color'];
    
    $result = $admin->addRestaurantCategory($name, $icon, $color, $_SESSION['user_id']);
    
    if ($result) {
        showNotification('success', 'تمت إضافة القسم بنجاح');
        redirect('categories.php');
    } else {
        showNotification('error', 'حدث خطأ أثناء إضافة القسم');
    }
}

// Get all categories
$categories = $admin->getAllCategories();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الأقسام - نقطها</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .color-preview { width: 30px; height: 30px; border-radius: 5px; }
        .icon-preview { font-size: 1.5rem; }
    </style>
</head>
<body>
    <?php include '../../includes/admin_header.php'; ?>
    
    <div class="container-fluid">
        <div class="row">
            <?php include '../../includes/admin_sidebar.php'; ?>
            
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                <h2 class="mb-4"><i class="fas fa-tags"></i> إدارة أقسام المطاعم</h2>
                
                <!-- Add New Category -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-plus-circle"></i> إضافة قسم جديد</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">اسم القسم</label>
                                <input type="text" class="form-control" name="name" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">الأيقونة (Font Awesome)</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i id="iconPreview" class="fas fa-utensils"></i></span>
                                    <input type="text" class="form-control" name="icon" value="fas fa-utensils" 
                                           oninput="document.getElementById('iconPreview').className = this.value">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">اللون</label>
                                <div class="input-group">
                                    <input type="color" class="form-control" name="color" value="#ff6b35" 
                                           oninput="document.getElementById('colorPreview').style.backgroundColor = this.value">
                                    <span class="input-group-text">
                                        <div id="colorPreview" class="color-preview" style="background-color: #ff6b35;"></div>
                                    </span>
                                </div>
                            </div>
                            <div class="col-12">
                                <button type="submit" name="add_category" class="btn btn-primary">
                                    <i class="fas fa-plus"></i> إضافة القسم
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Categories List -->
                <div class="card">
                    <div class="card-header bg-secondary text-white">
                        <h5 class="mb-0"><i class="fas fa-list"></i> قائمة الأقسام</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>الترتيب</th>
                                        <th>الاسم</th>
                                        <th>الأيقونة</th>
                                        <th>اللون</th>
                                        <th>الحالة</th>
                                        <th>الإجراءات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($categories as $category): ?>
                                        <tr>
                                            <td>
                                                <input type="number" class="form-control form-control-sm" 
                                                       style="width: 70px;" 
                                                       value="<?php echo $category['sort_order']; ?>"
                                                       onchange="updateCategoryOrder(<?php echo $category['id']; ?>, this.value)">
                                            </td>
                                            <td><?php echo htmlspecialchars($category['name']); ?></td>
                                            <td>
                                                <i class="<?php echo $category['icon']; ?> icon-preview" 
                                                   style="color: <?php echo $category['color']; ?>"></i>
                                            </td>
                                            <td>
                                                <div class="color-preview" style="background-color: <?php echo $category['color']; ?>"></div>
                                            </td>
                                            <td>
                                                <?php if ($category['is_active']): ?>
                                                    <span class="badge bg-success">نشط</span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger">غير نشط</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <button class="btn btn-sm btn-warning" 
                                                        onclick="editCategory(<?php echo $category['id']; ?>)">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button class="btn btn-sm btn-danger" 
                                                        onclick="deleteCategory(<?php echo $category['id']; ?>)">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    function updateCategoryOrder(categoryId, order) {
        fetch('../../api/admin.php?action=update_category_order', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                category_id: categoryId,
                sort_order: order
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('تم تحديث الترتيب بنجاح');
            }
        });
    }
    
    function editCategory(id) {
        window.location.href = 'edit_category.php?id=' + id;
    }
    
    function deleteCategory(id) {
        if (confirm('هل تريد حذف هذا القسم؟ جميع المطاعم المرتبطة به ستظهر بدون تصنيف.')) {
            fetch('../../api/admin.php?action=delete_category', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ category_id: id })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                }
            });
        }
    }
    </script>
    <?php displayNotification(); ?>
</body>
</html>