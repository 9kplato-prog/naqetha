<?php
require_once '../../includes/functions.php';
require_once '../../classes/Admin.php';

if (!isLoggedIn() || getUserRole() != 'admin') {
    redirect('/nuqtaha/pages/auth/login.php');
}

$admin = new Admin();

// Handle adding new product
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_product'])) {
        $name = $_POST['name'];
        $description = $_POST['description'];
        $category = $_POST['category'];
        $points_required = $_POST['points_required'];
        $quantity = $_POST['quantity'];
        
        $result = $admin->addStoreProduct($name, $description, $category, $points_required, $quantity, $_SESSION['user_id']);
        
        if ($result) {
            showNotification('success', 'تمت إضافة المنتج بنجاح');
            redirect('store.php');
        } else {
            showNotification('error', 'حدث خطأ أثناء إضافة المنتج');
        }
    }
    
    // Handle sending gift card code
    if (isset($_POST['send_code'])) {
        $order_id = $_POST['order_id'];
        $delivery_code = $_POST['delivery_code'];
        $notes = $_POST['delivery_notes'];
        
        $result = $admin->updateOrderStatus($order_id, 'completed', $delivery_code, $notes, $_SESSION['user_id']);
        
        if ($result) {
            // Get user info to send notification
            $db = (new Database())->getConnection();
            $query = "SELECT u.email, p.name FROM store_orders o
                     JOIN users u ON o.user_id = u.id
                     JOIN store_products p ON o.product_id = p.id
                     WHERE o.id = :order_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(":order_id", $order_id);
            $stmt->execute();
            $order = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Here you would send an email with the code
            showNotification('success', 'تم إرسال الكود إلى العضو: ' . $order['email']);
            redirect('store.php');
        }
    }
}

// Get all products
$products = $admin->getAllStoreProducts();

// Get pending orders (for gift cards)
$pending_orders = $admin->getPendingOrders();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة المتجر - نقطها</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --primary-color: #ff6b35; }
        .card { border-radius: 15px; }
        .category-badge { font-size: 0.8rem; }
    </style>
</head>
<body>
    <?php include '../../includes/admin_header.php'; ?>
    
    <div class="container-fluid">
        <div class="row">
            <?php include '../../includes/admin_sidebar.php'; ?>
            
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                <h2 class="mb-4"><i class="fas fa-store"></i> إدارة متجر النقاط</h2>
                
                <!-- Add New Product Form -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-plus-circle"></i> إضافة منتج جديد</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">اسم المنتج</label>
                                <input type="text" class="form-control" name="name" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">التصنيف</label>
                                <select class="form-control" name="category" required>
                                    <option value="mobile_credit">رصيد جوال</option>
                                    <option value="bank_transfer">تحويل بنكي</option>
                                    <option value="coupons">كوبونات</option>
                                    <option value="tickets">تذاكر</option>
                                    <option value="other">أخرى</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">النقاط المطلوبة</label>
                                <input type="number" class="form-control" name="points_required" required min="100">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">الكمية (-1 تعني غير محدود)</label>
                                <input type="number" class="form-control" name="quantity" value="-1">
                            </div>
                            <div class="col-12">
                                <label class="form-label">الوصف</label>
                                <textarea class="form-control" name="description" rows="3"></textarea>
                            </div>
                            <div class="col-12">
                                <button type="submit" name="add_product" class="btn btn-primary">
                                    <i class="fas fa-plus"></i> إضافة المنتج
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Products List -->
                <div class="card mb-4">
                    <div class="card-header bg-secondary text-white">
                        <h5 class="mb-0"><i class="fas fa-boxes"></i> قائمة المنتجات</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>الترتيب</th>
                                        <th>الاسم</th>
                                        <th>التصنيف</th>
                                        <th>النقاط</th>
                                        <th>الحالة</th>
                                        <th>الإجراءات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($products as $product): ?>
                                        <tr>
                                            <td>
                                                <input type="number" class="form-control form-control-sm" 
                                                       style="width: 70px;" 
                                                       value="<?php echo $product['sort_order']; ?>"
                                                       onchange="updateSortOrder(<?php echo $product['id']; ?>, this.value)">
                                            </td>
                                            <td><?php echo htmlspecialchars($product['name']); ?></td>
                                            <td>
                                                <span class="badge bg-info category-badge">
                                                    <?php echo $product['category']; ?>
                                                </span>
                                            </td>
                                            <td><?php echo number_format($product['points_required']); ?></td>
                                            <td>
                                                <?php if ($product['is_active']): ?>
                                                    <span class="badge bg-success">نشط</span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger">غير نشط</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <button class="btn btn-sm btn-warning" 
                                                        onclick="editProduct(<?php echo $product['id']; ?>)">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button class="btn btn-sm btn-danger" 
                                                        onclick="deleteProduct(<?php echo $product['id']; ?>)">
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
                
                <!-- Pending Orders for Gift Cards -->
                <div class="card">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="mb-0"><i class="fas fa-gift"></i> طلبات البطاقات المشحونة</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($pending_orders)): ?>
                            <p class="text-center text-muted">لا توجد طلبات معلقة</p>
                        <?php else: ?>
                            <?php foreach ($pending_orders as $order): ?>
                                <div class="card mb-3">
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col-md-8">
                                                <h6><?php echo htmlspecialchars($order['product_name']); ?></h6>
                                                <p class="mb-1"><strong>العضو:</strong> <?php echo $order['user_name']; ?></p>
                                                <p class="mb-1"><strong>البريد:</strong> <?php echo $order['user_email']; ?></p>
                                                <p class="mb-1"><strong>النقاط:</strong> <?php echo number_format($order['points_paid']); ?></p>
                                                <p class="mb-0"><strong>التاريخ:</strong> <?php echo $order['created_at']; ?></p>
                                            </div>
                                            <div class="col-md-4">
                                                <form method="POST">
                                                    <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                                    <div class="mb-2">
                                                        <label class="form-label">كود الشحن</label>
                                                        <input type="text" class="form-control" name="delivery_code" required>
                                                    </div>
                                                    <div class="mb-2">
                                                        <label class="form-label">ملاحظات</label>
                                                        <textarea class="form-control" name="delivery_notes" rows="2"></textarea>
                                                    </div>
                                                    <button type="submit" name="send_code" class="btn btn-success w-100">
                                                        <i class="fas fa-paper-plane"></i> إرسال الكود
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    function updateSortOrder(productId, order) {
        fetch('../../api/admin.php?action=update_product_order', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                product_id: productId,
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
    
    function editProduct(id) {
        window.location.href = 'edit_product.php?id=' + id;
    }
    
    function deleteProduct(id) {
        if (confirm('هل تريد حذف هذا المنتج؟')) {
            fetch('../../api/admin.php?action=delete_product', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ product_id: id })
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