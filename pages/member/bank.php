<?php
require_once '../../includes/functions.php';
require_once '../../classes/User.php';

if (!isLoggedIn() || getUserRole() != 'member') {
    redirect('/nuqtaha/pages/auth/login.php');
}

$user = new User();
$userData = $user->getUserById($_SESSION['user_id']);

// Handle bank transfer request
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['request_transfer'])) {
    $amount = $_POST['amount'];
    $bank_name = $_POST['bank_name'];
    $account_owner = $_POST['account_owner'];
    $iban = $_POST['iban'];
    
    // Calculate points needed (1 point = 0.1 SAR)
    $points_needed = $amount * 10;
    
    if ($userData['points'] >= $points_needed) {
        $db = (new Database())->getConnection();
        $query = "INSERT INTO bank_transfers 
                  (user_id, amount, points_used, bank_name, account_owner, iban, status) 
                  VALUES (:user_id, :amount, :points, :bank, :owner, :iban, 'pending')";
        $stmt = $db->prepare($query);
        $stmt->bindParam(":user_id", $_SESSION['user_id']);
        $stmt->bindParam(":amount", $amount);
        $stmt->bindParam(":points", $points_needed);
        $stmt->bindParam(":bank", $bank_name);
        $stmt->bindParam(":owner", $account_owner);
        $stmt->bindParam(":iban", $iban);
        
        if ($stmt->execute()) {
            // Deduct points from user
            $query = "UPDATE users SET points = points - :points WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(":points", $points_needed);
            $stmt->bindParam(":id", $_SESSION['user_id']);
            $stmt->execute();
            
            showNotification('success', 'تم تقديم طلب التحويل بنجاح! سيتم معالجته خلال 24 ساعة.');
            redirect('bank.php');
        }
    } else {
        showNotification('error', 'نقاطك غير كافية لهذا التحويل.');
    }
}

// Get user's bank transfer history
$db = (new Database())->getConnection();
$query = "SELECT * FROM bank_transfers 
          WHERE user_id = :user_id 
          ORDER BY created_at DESC";
$stmt = $db->prepare($query);
$stmt->bindParam(":user_id", $_SESSION['user_id']);
$stmt->execute();
$transfers = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>البنك - نقطها</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: <?php echo getSetting('primary_color') ?: '#ff6b35'; ?>;
            --secondary-color: <?php echo getSetting('secondary_color') ?: '#2a9d8f'; ?>;
        }
        body { font-family: 'Cairo', sans-serif; background-color: #f8f9fa; }
        .card { border-radius: 15px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        .btn-primary { background-color: var(--primary-color); border-color: var(--primary-color); }
    </style>
</head>
<body>
    <?php include '../../includes/header.php'; ?>
    
    <div class="container py-5">
        <div class="row">
            <div class="col-md-8 mx-auto">
                <h2 class="mb-4 text-center"><i class="fas fa-university"></i> البنك والتحويلات</h2>
                
                <!-- Points Balance -->
                <div class="card mb-4">
                    <div class="card-body text-center">
                        <h4>رصيد النقاط الحالي</h4>
                        <h1 class="text-primary"><?php echo number_format($userData['points']); ?> نقطة</h1>
                        <p class="text-muted">كل 10 نقاط = 1 ريال سعودي</p>
                    </div>
                </div>
                
                <!-- Request Bank Transfer -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-exchange-alt"></i> طلب تحويل بنكي</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label">المبلغ المطلوب (ريال)</label>
                                <input type="number" class="form-control" name="amount" min="10" max="1000" required>
                                <div class="form-text">أقل مبلغ: 10 ريال، أعلى مبلغ: 1000 ريال</div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">اسم البنك</label>
                                <input type="text" class="form-control" name="bank_name" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">اسم صاحب الحساب (كما هو في البنك)</label>
                                <input type="text" class="form-control" name="account_owner" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">رقم الآيبان (IBAN)</label>
                                <input type="text" class="form-control" name="iban" placeholder="SAXXXXXXXXXXXXXXXXXXXX" required>
                            </div>
                            
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle"></i>
                                <strong>ملاحظة:</strong> سيتم خصم النقاط المكافئة للمبلغ فور تقديم الطلب.
                            </div>
                            
                            <button type="submit" name="request_transfer" class="btn btn-primary w-100">
                                <i class="fas fa-paper-plane"></i> تقديم طلب التحويل
                            </button>
                        </form>
                    </div>
                </div>
                
                <!-- Transfer History -->
                <div class="card">
                    <div class="card-header bg-secondary text-white">
                        <h5 class="mb-0"><i class="fas fa-history"></i> سجل التحويلات</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($transfers)): ?>
                            <p class="text-center text-muted">لا توجد تحويلات سابقة</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>التاريخ</th>
                                            <th>المبلغ</th>
                                            <th>النقاط</th>
                                            <th>الحالة</th>
                                            <th>الإجراء</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($transfers as $transfer): ?>
                                            <tr>
                                                <td><?php echo date('Y-m-d', strtotime($transfer['created_at'])); ?></td>
                                                <td><?php echo number_format($transfer['amount'], 2); ?> ريال</td>
                                                <td><?php echo number_format($transfer['points_used']); ?> نقطة</td>
                                                <td>
                                                    <?php 
                                                    $status_badge = [
                                                        'pending' => 'warning',
                                                        'approved' => 'info',
                                                        'transferred' => 'success',
                                                        'rejected' => 'danger'
                                                    ][$transfer['status']] ?? 'secondary';
                                                    ?>
                                                    <span class="badge bg-<?php echo $status_badge; ?>">
                                                        <?php echo $transfer['status']; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php if ($transfer['transfer_receipt']): ?>
                                                        <a href="<?php echo $transfer['transfer_receipt']; ?>" 
                                                           class="btn btn-sm btn-info" target="_blank">
                                                            <i class="fas fa-receipt"></i> إيصال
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
        </div>
    </div>
    
    <?php include '../../includes/footer.php'; ?>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <?php displayNotification(); ?>
</body>
</html>