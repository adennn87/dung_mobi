<?php
require_once 'config/database.php';

// Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$page_title = 'Đặt hàng thành công';
$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;

if (!$order_id) {
    header('Location: index.php');
    exit;
}

$pdo = getConnection();

// Lấy thông tin đơn hàng
$stmt = $pdo->prepare("SELECT o.*, u.full_name, u.email FROM orders o 
                       JOIN users u ON o.user_id = u.id 
                       WHERE o.id = ? AND o.user_id = ?");
$stmt->execute([$order_id, $_SESSION['user_id']]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    header('Location: index.php');
    exit;
}

// Lấy chi tiết đơn hàng
$stmt = $pdo->prepare("SELECT oi.*, p.name, p.image FROM order_items oi 
                       JOIN products p ON oi.product_id = p.id 
                       WHERE oi.order_id = ?");
$stmt->execute([$order_id]);
$order_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

include 'includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <!-- Success Message -->
            <div class="text-center mb-5">
                <div class="success-icon mb-4">
                    <i class="fas fa-check-circle fa-5x text-success"></i>
                </div>
                <h2 class="text-success mb-3">Đặt hàng thành công!</h2>
                <p class="text-muted">Cảm ơn bạn đã tin tưởng và mua sắm tại Dũng Mobi</p>
            </div>
            
            <!-- Order Info -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-receipt me-2"></i>Thông tin đơn hàng #<?php echo $order['id']; ?>
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="text-primary mb-3">Thông tin khách hàng</h6>
                            <p class="mb-2"><strong>Họ tên:</strong> <?php echo htmlspecialchars($order['full_name']); ?></p>
                            <p class="mb-2"><strong>Email:</strong> <?php echo htmlspecialchars($order['email']); ?></p>
                            <p class="mb-2"><strong>Điện thoại:</strong> <?php echo htmlspecialchars($order['phone']); ?></p>
                            <p class="mb-0"><strong>Địa chỉ:</strong> <?php echo htmlspecialchars($order['shipping_address']); ?></p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-primary mb-3">Chi tiết đơn hàng</h6>
                            <p class="mb-2"><strong>Ngày đặt:</strong> <?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></p>
                            <p class="mb-2"><strong>Tổng tiền:</strong> <span class="text-success fw-bold"><?php echo number_format($order['total_amount']); ?>đ</span></p>
                            <p class="mb-2"><strong>Thanh toán:</strong> 
                                <?php echo $order['payment_method'] == 'cod' ? 'Thanh toán khi nhận hàng' : 'Chuyển khoản ngân hàng'; ?>
                            </p>
                            <p class="mb-0"><strong>Trạng thái:</strong> 
                                <span class="badge bg-warning">Chờ xử lý</span>
                            </p>
                        </div>
                    </div>
                    
                    <?php if($order['notes']): ?>
                        <hr>
                        <h6 class="text-primary">Ghi chú:</h6>
                        <p class="mb-0"><?php echo htmlspecialchars($order['notes']); ?></p>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Order Items -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-light">
                    <h5 class="mb-0">
                        <i class="fas fa-list me-2"></i>Sản phẩm đã đặt
                    </h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-borderless mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th>Sản phẩm</th>
                                    <th>Đơn giá</th>
                                    <th>Số lượng</th>
                                    <th>Thành tiền</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($order_items as $item): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <img src="https://images.pexels.com/photos/699122/pexels-photo-699122.jpeg" 
                                                 class="me-3 rounded" style="width: 50px; height: 50px; object-fit: cover;"
                                                 alt="<?php echo htmlspecialchars($item['name']); ?>">
                                            <span><?php echo htmlspecialchars($item['name']); ?></span>
                                        </div>
                                    </td>
                                    <td><?php echo number_format($item['price']); ?>đ</td>
                                    <td><?php echo $item['quantity']; ?></td>
                                    <td class="fw-bold"><?php echo number_format($item['price'] * $item['quantity']); ?>đ</td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot class="bg-light">
                                <tr>
                                    <th colspan="3">Tổng cộng:</th>
                                    <th class="text-success"><?php echo number_format($order['total_amount']); ?>đ</th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
            
            <!-- Payment Info for Bank Transfer -->
            <?php if($order['payment_method'] == 'bank'): ?>
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-university me-2"></i>Thông tin chuyển khoản
                    </h5>
                </div>
                <div class="card-body">
                    <div class="alert alert-warning">
                        <h6><i class="fas fa-exclamation-triangle me-2"></i>Vui lòng chuyển khoản để hoàn tất đơn hàng</h6>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <p class="mb-2"><strong>Ngân hàng:</strong> Vietcombank</p>
                            <p class="mb-2"><strong>Số tài khoản:</strong> 1234567890</p>
                            <p class="mb-2"><strong>Chủ tài khoản:</strong> DUNG MOBI</p>
                        </div>
                        <div class="col-md-6">
                            <p class="mb-2"><strong>Số tiền:</strong> <span class="text-danger fw-bold"><?php echo number_format($order['total_amount']); ?>đ</span></p>
                            <p class="mb-2"><strong>Nội dung:</strong> Thanh toan don hang <?php echo $order['id']; ?></p>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Next Steps -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-info-circle me-2"></i>Bước tiếp theo
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4 text-center mb-3">
                            <i class="fas fa-clock fa-2x text-primary mb-2"></i>
                            <h6>Xử lý đơn hàng</h6>
                            <small class="text-muted">Chúng tôi sẽ xử lý đơn hàng trong vòng 2-4 giờ</small>
                        </div>
                        <div class="col-md-4 text-center mb-3">
                            <i class="fas fa-shipping-fast fa-2x text-warning mb-2"></i>
                            <h6>Giao hàng</h6>
                            <small class="text-muted">Đơn hàng sẽ được giao trong 1-3 ngày làm việc</small>
                        </div>
                        <div class="col-md-4 text-center mb-3">
                            <i class="fas fa-phone fa-2x text-success mb-2"></i>
                            <h6>Hỗ trợ</h6>
                            <small class="text-muted">Liên hệ 0123.456.789 nếu cần hỗ trợ</small>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Action Buttons -->
            <div class="text-center">
                <a href="profile.php#order-history" class="btn btn-primary me-3">
                    <i class="fas fa-history me-2"></i>Xem lịch sử đơn hàng
                </a>
                <a href="products.php" class="btn btn-outline-primary">
                    <i class="fas fa-shopping-bag me-2"></i>Tiếp tục mua sắm
                </a>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>