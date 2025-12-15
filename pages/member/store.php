<?php
require_once '../../includes/functions.php';
require_once '../../classes/User.php';

if (!isLoggedIn() || !in_array(getUserRole(), ['member', 'moderator'])) {
    redirect('/nuqtaha/index.php?page=login');
}

$userObj = new User();
$userId = $_SESSION['user_id'];
$user = $userObj->getUserById($userId);

// Get store products
$db = (new Database())->getConnection();
$query = "SELECT * FROM store_products WHERE is_active = 1 ORDER BY sort_order, points_required";
$stmt = $db->prepare($query);
$stmt->execute();
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle product purchase
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['purchase_product'])) {
    $productId = $_POST['product_id'];
    
    // Get product details
    $query = "SELECT * FROM store_products WHERE id = :id AND is_active = 1";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":id", $productId);
    $stmt->execute();
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($product) {
        // Check if user has enough points
        if ($user['points'] >= $product['points_required']) {
            // Check quantity if not unlimited
            if ($product['quantity'] == -1 || $product['quantity'] > 0) {
                
                // Start transaction
                $db->beginTransaction();
                
                try {
                    // Create order
                    $query = "INSERT INTO store_orders (user_id, product_id, points_paid, status) 
                              VALUES (:user_id, :product_id, :points, 'pending')";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(":user_id", $userId);
                    $stmt->bindParam(":product_id", $productId);
                    $stmt->bindParam(":points", $product['points_required']);
                    $stmt->execute();
                    
                    // Deduct points from user
                    $query = "UPDATE users SET points = points - :points WHERE id = :id";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(":points", $product['points_required']);
                    $stmt->bindParam(":id", $userId);
                    $stmt->execute();
                    
                    // Update product quantity if not unlimited
                    if ($product['quantity'] > 0) {
                        $query = "UPDATE store_products SET quantity = quantity - 1 WHERE id = :id";
                        $stmt = $db->prepare($query);
                        $stmt->bindParam(":id", $productId);
                        $stmt->execute();
                    }
                    
                    $db->commit();
                    
                    showNotification('تم تقديم طلب الشراء بنجاح! سيصلك المنتج خلال 24 ساعة.', 'success');
                    redirect('index.php?page=member-store');
                    
                } catch (Exception $e) {
                    $db->rollBack();
                    showNotification('حدث خطأ أثناء معالجة الطلب: ' . $e->getMessage(), 'error');
                }
            } else {
                showNotification('عذراً، المنتج غير متوفر حالياً', 'error');
            }
        } else {
            showNotification('نقاطك غير كافية لشراء هذا المنتج', 'error');
        }
    }
}

// Get user's orders
$query = "SELECT o.*, p.name as product_name, p.category as product_category 
          FROM store_orders o
          JOIN store_products p ON o.product_id = p.id
          WHERE o.user_id = :user_id
          ORDER BY o.created_at DESC";
$stmt = $db->prepare($query);
$stmt->bindParam(":user_id", $userId);
$stmt->execute();
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="container py-4">
    <!-- Points Balance -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body text-center">
                    <h2 class="mb-3">رصيد النقاط الحالي</h2>
                    <div class="display-1 text-primary mb-2"><?php echo number_format($user['points']); ?></div>
                    <p class="text-muted">نقطة</p>
                    <small class="text-muted">كل 10 نقاط = 1 ريال سعودي</small>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Store Products -->
    <h3 class="mb-4"><i class="fas fa-gift"></i> متجر النقاط</h3>
    
    <?php if (empty($products)): ?>
        <div class="alert alert-info">
            <i class="fas fa-info-circle"></i> لا توجد منتجات في المتجر حالياً.
        </div>
    <?php else: ?>
        <div class="row">
            <?php foreach ($products as $product): 
                $canPurchase = $user['points'] >= $product['points_required'] && ($product['quantity'] == -1 || $product['quantity'] > 0);
                $iconClass = [
                    'mobile_credit' => 'fas fa-mobile-alt',
                    'bank_transfer' => 'fas fa-credit-card',
                    'coupons' => 'fas fa-ticket-alt',
                    'tickets' => 'fas fa-film',
                    'other' => 'fas fa-gift'
                ][$product['category']] ?? 'fas fa-gift';
                
                $categoryName = [
                    'mobile_credit' => 'رصيد جوال',
                    'bank_transfer' => 'تحويل بنكي',
                    'coupons' => 'كوبونات',
                    'tickets' => 'تذاكر',
                    'other' => 'أخرى'
                ][$product['category']] ?? 'أخرى';
            ?>
            <div class="col-md-6 col-lg-4 mb-4">
                <div class="card h-100">
                    <div class="card-header text-center">
                        <i class="<?php echo $iconClass; ?>" style="font-size: 3rem; color: var(--primary-color);"></i>
                    </div>
                    <div class="card-body text-center">
                        <h4 class="mb-3"><?php echo htmlspecialchars($product['name']); ?></h4>
                        <span class="badge bg-secondary mb-3"><?php echo $categoryName; ?></span>
                        
                        <?php if ($product['description']): ?>
                        <p class="text-muted mb-4"><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
                        <?php endif; ?>
                        
                        <div class="display-4 text-primary mb-3"><?php echo number_format($product['points_required']); ?></div>
                        <p class="text-muted mb-4">نقطة</p>
                        
                        <?php if ($product['quantity'] != -1): ?>
                        <p class="mb-3">
                            <strong>الكمية المتبقية:</strong> <?php echo $product['quantity']; ?>
                        </p>
                        <?php endif; ?>
                    </div>
                    <div class="card-footer">
                        <form method="POST" class="d-grid">
                            <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                            <button type="submit" name="purchase_product" 
                                    class="btn btn-primary btn-lg <?php echo !$canPurchase ? 'disabled' : ''; ?>"
                                    <?php echo !$canPurchase ? 'disabled' : ''; ?>>
                                <?php if ($canPurchase): ?>
                                    <i class="fas fa-shopping-cart"></i> شراء الآن
                                <?php else: ?>
                                    <?php if ($product['quantity'] <= 0 && $product['quantity'] != -1): ?>
                                        نفذت الكمية
                                    <?php else: ?>
                                        نقاط غير كافية
                                    <?php endif; ?>
                                <?php endif; ?>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    
    <!-- Purchase History -->
    <div class="row mt-5">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="mb-0"><i class="fas fa-history"></i> سجل المشتريات</h4>
                </div>
                <div class="card-body">
                    <?php if (empty($orders)): ?>
                        <p class="text-center text-muted">لا توجد مشتريات سابقة</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>التاريخ</th>
                                        <th>المنتج</th>
                                        <th>التصنيف</th>
                                        <th>النقاط</th>
                                        <th>الحالة</th>
                                        <th>الإجراءات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($orders as $order): ?>
                                    <tr>
                                        <td><?php echo date('Y-m-d', strtotime($order['created_at'])); ?></td>
                                        <td><?php echo htmlspecialchars($order['product_name']); ?></td>
                                        <td>
                                            <?php 
                                            $statusBadge = [
                                                'pending' => 'warning',
                                                'processing' => 'info',
                                                'completed' => 'success',
                                                'cancelled' => 'danger'
                                            ][$order['status']] ?? 'secondary';
                                            ?>
                                            <span class="badge bg-<?php echo $statusBadge; ?>">
                                                <?php echo $order['status']; ?>
                                            </span>
                                        </td>
                                        <td><span class="badge bg-primary"><?php echo number_format($order['points_paid']); ?></span></td>
                                        <td>
                                            <?php if ($order['delivery_code']): ?>
                                                <button class="btn btn-sm btn-info" onclick="showDeliveryCode('<?php echo $order['delivery_code']; ?>')">
                                                    <i class="fas fa-eye"></i> عرض الكود
                                                </button>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($order['delivery_notes']): ?>
                                                <button class="btn btn-sm btn-secondary" onclick="showDeliveryNotes('<?php echo htmlspecialchars($order['delivery_notes']); ?>')">
                                                    <i class="fas fa-sticky-note"></i>
                                                </button>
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
    </div>
</div>

<script>
function showDeliveryCode(code) {
    $('#deliveryCodeModal .modal-body').html(`
        <div class="text-center">
            <h3 class="mb-4">كود الشحن</h3>
            <div class="alert alert-info">
                <h4 class="mb-0">${code}</h4>
            </div>
            <p class="text-muted">استخدم هذا الكود لاستلام منتجك</p>
        </div>
    `);
    $('#deliveryCodeModal').modal('show');
}

function showDeliveryNotes(notes) {
    $('#deliveryNotesModal .modal-body').html(`
        <h5 class="mb-3">ملاحظات التسليم</h5>
        <div class="alert alert-info">
            ${notes.replace(/\n/g, '<br>')}
        </div>
    `);
    $('#deliveryNotesModal').modal('show');
}

// Confirm purchase
document.querySelectorAll('form').forEach(form => {
    form.addEventListener('submit', function(e) {
        if (this.querySelector('[name="purchase_product"]')) {
            if (!confirm('هل أنت متأكد من شراء هذا المنتج؟ سيتم خصم النقاط فوراً.')) {
                e.preventDefault();
            }
        }
    });
});
</script>

<!-- Modals -->
<div class="modal fade" id="deliveryCodeModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">كود الشحن</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <!-- Content loaded via JS -->
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="deliveryNotesModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">ملاحظات التسليم</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <!-- Content loaded via JS -->
            </div>
        </div>
    </div>
</div>